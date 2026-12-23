<?php

// Isolated regression check. Uses an in-memory SQLite database only.
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EnverionsoneController;
use App\Models\DgpsSurvey;
use App\Models\LeaseApplication;
use App\Models\Scopes\BranchScope;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

config(['database.default' => 'scope_test', 'database.connections.scope_test' => [
    'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
]]);
$db = DB::connection('scope_test');
$db->getPdo()->sqliteCreateFunction('SUBSTRING_INDEX', static function ($value, $delimiter, $count) {
    $parts = explode($delimiter, $value);
    return $count < 0 ? implode($delimiter, array_slice($parts, $count)) : implode($delimiter, array_slice($parts, 0, $count));
}, 3);

$user = new class extends User {
    public function hasRole($roles, ?string $guard = null): bool { return false; }
    public function can($abilities, $arguments = []): bool {
        return in_array($abilities, ['application.view', 'mining.view', 'environment.view', 'ppt.view', 'dgps.view', 'drone.view', 'ec_compliance.view', 'customer.view'], true);
    }
};
$user->forceFill(['id' => 42, 'role_id' => 2, 'branch_id' => 2]);
Auth::setUser($user);

foreach (['lease_applications' => 'application_no', 'environment_projects' => 'project_code', 'dgps_surveys' => 'survey_no'] as $table => $column) {
    $db->statement("CREATE TABLE $table (id INTEGER PRIMARY KEY, $column TEXT UNIQUE, branch_id INTEGER, deleted_at TEXT, status TEXT)");
}
$year = date('Y');
foreach ([['lease_applications', 'application_no', "LA-DRAFT-$year-"], ['environment_projects', 'project_code', "ENV-DRAFT-$year-"], ['dgps_surveys', 'survey_no', "DGPS-$year-"]] as [$table, $column, $prefix]) {
    $db->table($table)->insert([
        [$column => $prefix . '0001', 'branch_id' => 1, 'deleted_at' => null],
        [$column => $prefix . '0002', 'branch_id' => 1, 'deleted_at' => '2026-01-01'],
    ]);
}
function checkNumber(string $label, string $actual, string $expected): void {
    if ($actual !== $expected) throw new RuntimeException("$label: expected $expected, got $actual");
    echo "PASS $label\n";
}
$method = new ReflectionMethod(CustomerController::class, 'generateDraftAppNumber');
checkNumber('Lease draft across branches and deleted rows', $method->invoke(new CustomerController), "LA-DRAFT-$year-0003");
$db->table('lease_applications')->insert([
    ['application_no' => "LA-$year-0001", 'branch_id' => 1, 'deleted_at' => null, 'status' => 'approved'],
    ['application_no' => "LA-$year-0002", 'branch_id' => 1, 'deleted_at' => '2026-01-01', 'status' => 'approved'],
]);
$official = new ReflectionMethod(CustomerController::class, 'generateOfficialAppNumber');
checkNumber('Lease official across branches and deleted rows', $official->invoke(new CustomerController), "LA-$year-0003");
checkNumber('Environment draft across branches and deleted rows', EnverionsoneController::nextDraftCode(), "ENV-DRAFT-$year-0003");
$last = DgpsSurvey::withoutGlobalScope(BranchScope::class)->withTrashed()
    ->where('survey_no', 'like', "DGPS-$year-%")
    ->orderByRaw("CAST(SUBSTRING_INDEX(survey_no, '-', -1) AS UNSIGNED) DESC")->first();
checkNumber('DGPS cross-branch lookup', $last->survey_no, "DGPS-$year-0002");
if (LeaseApplication::query()->exists()) throw new RuntimeException('Normal branch visibility changed');
echo "PASS normal branch visibility remains restricted\n";
$read = new ReflectionMethod(CustomerController::class, 'leaseReadQuery');
if ($read->invoke(new CustomerController)->count() !== 2) throw new RuntimeException('Cross-branch read count incorrect');
echo "PASS lease view permission grants cross-branch read access\n";
foreach ([
    App\Models\MiningApplication::class => 'mining.view',
    App\Models\EnvironmentProject::class => 'environment.view',
    App\Models\PptApplication::class => 'ppt.view',
    App\Models\DgpsSurvey::class => 'dgps.view',
    App\Models\DroneSurvey::class => 'drone.view',
    App\Models\EcCompliance::class => 'ec_compliance.view',
    App\Models\Customer::class => 'customer.view',
] as $model => $permission) {
    $table = (new $model)->getTable();
    if (!$db->getSchemaBuilder()->hasTable($table)) {
        $db->statement("CREATE TABLE $table (id INTEGER PRIMARY KEY, branch_id INTEGER, deleted_at TEXT)");
        $db->table($table)->insert(['id' => 1, 'branch_id' => 1]);
        if ($db->table($table)->count() !== 1) throw new RuntimeException("Fixture failed: $table");
        if (App\Support\BranchRead::query($model, $permission)->count() !== 1 || $model::count() !== 0) {
            throw new RuntimeException("Cross-branch read failed: $table");
        }
    } elseif (App\Support\BranchRead::query($model, $permission)->count() !== 1 || $model::count() !== 0) {
        throw new RuntimeException("Cross-branch read failed: $table");
    }
    echo "PASS $permission cross-branch read\n";
}
try {
    App\Support\BranchRead::query(DgpsSurvey::class, 'unavailable.view');
    throw new RuntimeException('Missing permission was accepted');
} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
    if ($e->getStatusCode() !== 403) throw $e;
    echo "PASS missing permission denied\n";
}
