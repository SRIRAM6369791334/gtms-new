<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Folder;
use App\Models\LeaseApplication;
use App\Models\Nabet\NabetApplication;
use App\Models\PptApplication;
use App\Models\User;
use App\Services\ApplicationEditAccess as Access;
use App\Services\ApplicationTrash;
use App\Services\CorrectionDocuments;
use App\Services\CorrectionFields;
use App\Services\CorrectionSchema;
use App\Support\LeaseChecklist;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ApplicationEditAccessTest extends TestCase
{
    private User $admin;

    private User $staff;

    private User $other;

    private const ROOT = '/application-corrections/';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'corrections_test', 'database.connections.corrections_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'session.driver' => 'array', 'cache.default' => 'array']);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->freezeTime();
        (require database_path('migrations/2026_07_06_113339_create_permission_tables.php'))->up();
        (require database_path('migrations/2026_12_23_210000_create_application_edit_grants.php'))->up();
        DB::statement('CREATE TABLE users (id integer primary key, user_code text, name text, email text, status integer, branch_id integer, role_id integer)');
        DB::statement('CREATE TABLE lease_survey_numbers (id integer primary key, lease_application_id integer, survey_no text,created_at text,updated_at text)');
        DB::statement('CREATE TABLE lease_application_land_parcels (id integer primary key,lease_application_id integer, sort_order integer,survey_number text, village text,updated_at text)');
        foreach (ApplicationTrash::TYPES as $module => [$class,$label,$key]) {
            $table = (new $class)->getTable();
            DB::statement("CREATE TABLE $table (id integer primary key,$key text, status text, survey_status text, branch_id integer, created_by integer, updated_at text,deleted_at text, submitted_at text,stage text, b1_stage text,category text,environment_project_id integer,revision_ppt_id integer,village text,location text,project_name text,organization_name text,applicant_name text,paid_amount numeric)");
            DB::table($table)->insert(['id' => 1, $key => 'TEST-'.$module, 'created_by' => 2, 'status' => 'approved', 'survey_status' => 'completed', 'stage' => '6.3', 'paid_amount' => 100,
                'submitted_at' => now(), 'branch_id' => 3, 'environment_project_id' => 1]);
            Permission::create(['name' => Access::permission($module)]);
        }
        (require database_path('migrations/2026_12_23_220000_expand_application_corrections.php'))->up();
        foreach (['districts', 'applicant_types', 'minerals', 'nature_of_works', 'plan_types', 'lease_categories'] as $lookup) {
            DB::statement("CREATE TABLE $lookup (id integer primary key, name text, status integer)");
            DB::table($lookup)->insert(['id' => 1, 'name' => 'Example', 'status' => 1]);
        }
        DB::statement('CREATE TABLE folders (id integer primary key, module_id integer, name text, status integer, sort_order integer)');
        DB::statement('CREATE TABLE modules (id integer primary key, code text)');
        DB::statement('CREATE TABLE application_handlers (id integer primary key, application_id integer, application_type text, sort_order integer, name text, role text, notes text, updated_at text)');
        foreach (ApplicationTrash::TYPES as $module => [$class]) {
            $record = new $class;
            $owner = $record->getForeignKey();
            $docs = $record->documents()->getRelated()->getTable();
            DB::statement("CREATE TABLE $docs (id integer primary key, $owner integer, deleted_at text, section text, is_custom integer, mime_type text, scrutiny_status text, scrutiny_remarks text, category_key text, document_title text, folder_category text, is_current integer default 1, folder_id integer, document_name text, file_name text, file_path text, file_size integer, file_type text, uploaded_by integer, uploaded_at text, reviewed_by integer, reviewed_at text, review_note text, status text, is_mandatory integer, updated_at text,created_at text)");
            foreach (CorrectionSchema::ROWS[$module] ?? [] as $table => [$label,$columns]) {
                if (in_array($table, ['lease_survey_numbers', 'lease_application_land_parcels'])) {
                    continue;
                }
                $extra = implode(' text, ', explode(' ', $columns)).' text';
                DB::statement("CREATE TABLE $table (id integer primary key, $owner integer, sort_order integer, $extra, deleted_at text, created_at text,updated_at text)");
            }
        }
        foreach (['lease', 'mining'] as $type) {
            DB::statement('CREATE TABLE '.$type.'_application_minerals (id integer primary key, '.$type.'_application_id integer, mineral_id integer)');
        }
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Manager', 'status' => 1, 'branch_id' => null],
            ['id' => 2, 'name' => 'Selected user', 'status' => 1, 'branch_id' => 3],
            ['id' => 3, 'name' => 'Other user', 'status' => 1, 'branch_id' => 3],
        ]);
        $this->admin = User::findOrFail(1);
        $this->admin->assignRole(Role::create(['name' => 'Super Admin']));
        $this->staff = User::findOrFail(2);
        $this->other = User::findOrFail(3);
        $this->staff->givePermissionTo(Permission::all());
        $this->other->givePermissionTo(Permission::all());
    }

    private function grant(string $module = 'lease', array $custom = []): object
    {
        $url = self::ROOT.$module.'/1/access';
        $this->actingAs($this->admin)->getJson($url)->assertOk()->assertSee('Selected user')->assertSee('Enable Edit');
        $this->postJson($url, $custom + ['action' => 'grant', 'duration' => '60', 'user_id' => 2])->assertOk()->assertSee('Revoke Access');

        return DB::table('application_edit_grants')->latest('id')->first();
    }

    #[TestWith(['create'])]
    #[TestWith(['edit'])]
    public function test_cross_branch_lease_resumes_and_saves_the_selected_draft_only(string $permission): void
    {
        foreach (['current_step', 'contact_person', 'contact_mobile', 'secondary_contact_person', 'secondary_contact_mobile'] as $column) {
            DB::statement("ALTER TABLE lease_applications ADD COLUMN $column text");
        }
        DB::statement('ALTER TABLE mimas_credentials ADD COLUMN portal_status text');
        foreach ([59, 60] as $id) {
            DB::table('lease_applications')->insert([
                'id' => $id, 'application_no' => 'DRAFT-'.$id, 'branch_id' => 4, 'created_by' => 3,
                'status' => 'draft', 'current_step' => 2,
            ]);
        }

        $this->actingAs($this->staff)->get('/application/59/resume')->assertForbidden();
        $this->staff->givePermissionTo(Permission::create(['name' => 'application.'.$permission]));
        if ($permission === 'edit') {
            $this->get('/step1')->assertForbidden();
        }
        $this->get('/application/59/resume')->assertRedirect('/step2')->assertSessionHas('lease_draft.application_id', 59);
        $this->get('/application/60/resume')->assertRedirect('/step2')->assertSessionHas('lease_draft.application_id', 60);
        $this->postJson('/step2', [
            'contact_person' => 'Updated', 'contact_mobile' => '9876543210',
            'mimas_user_id' => 'AB123', 'mimas_email' => 'mimas@example.org',
        ])->assertOk();
        $this->assertDatabaseHas('lease_applications', ['id' => 60, 'branch_id' => 4, 'contact_person' => 'Updated', 'created_by' => 3]);
        $this->assertDatabaseHas('lease_applications', ['id' => 59, 'contact_person' => null]);
        $this->assertDatabaseCount('lease_applications', 3);
        DB::table('lease_applications')->where('id', 60)->update(['status' => 'approved']);
        $this->postJson('/step2')->assertForbidden();
        $this->get('/application/60/resume')->assertForbidden();
        $this->staff->revokePermissionTo('application.'.$permission);
        $this->get('/application/59/resume')->assertForbidden();
        $this->actingAs($this->admin)->get('/application/59/resume')->assertRedirect('/step2');
        DB::table('lease_applications')->where('id', 59)->update(['deleted_at' => now()]);
        $this->get('/application/59/resume')->assertNotFound();
    }

    public function test_cross_branch_document_action_requires_the_matching_draft(): void
    {
        DB::table('dgps_surveys')->where('id', 1)->update(['branch_id' => 4, 'survey_status' => 'draft', 'submitted_at' => null]);
        DB::table('dgps_documents')->insert(['id' => 8, 'dgps_survey_id' => 1, 'is_mandatory' => 0]);
        $url = route('dgps-survey.documents.requirement');
        $data = ['doc_id' => 8, 'is_mandatory' => true];
        $this->actingAs($this->staff)->postJson($url, $data)->assertForbidden();
        $this->staff->givePermissionTo(Permission::create(['name' => 'dgps.edit']));
        $this->postJson($url, $data + ['survey_id' => 2])->assertForbidden();
        $this->assertDatabaseHas('dgps_documents', ['id' => 8, 'is_mandatory' => 0]);
        $this->postJson($url, $data)->assertOk();
        $this->assertDatabaseHas('dgps_documents', ['id' => 8, 'is_mandatory' => 1]);
        DB::table('dgps_surveys')->where('id', 1)->update(['survey_status' => 'completed']);
        $this->postJson($url, $data)->assertForbidden();
    }

    public function test_environment_editor_without_view_can_load_only_draft_documents(): void
    {
        DB::table('environment_projects')->where('id', 1)->update(['branch_id' => 4, 'project_code' => 'ENV-DRAFT-59']);
        $this->staff->revokePermissionTo('environment.view');
        $url = route('eviron.draft-documents', 1);
        $this->actingAs($this->staff)->getJson($url)->assertForbidden();
        $this->staff->givePermissionTo(Permission::create(['name' => 'environment.edit']));
        $this->getJson($url)->assertOk()->assertJson(['status' => 1]);
        DB::table('environment_projects')->where('id', 1)->update(['branch_id' => 3, 'project_code' => 'ENV-59']);
        $this->getJson($url)->assertForbidden();
    }

    public static function resumeModules(): iterable
    {
        foreach (['create', 'edit'] as $action) {
            foreach (['mining', 'environment', 'ppt', 'ec_certificate', 'dgps', 'drone', 'ec_compliance', 'nabet'] as $module) {
                yield "$module $action" => [$module, $action];
            }
        }
    }

    #[DataProvider('resumeModules')]
    public function test_resume_permission_saves_existing_draft_without_changing_branch(string $module, string $action): void
    {
        $this->workflowTables();
        [$class, , $key] = ApplicationTrash::TYPES[$module];
        $table = (new $class)->getTable();
        DB::statement("ALTER TABLE $table ADD COLUMN current_step integer");
        DB::table($table)->where('id', 1)->update([
            $key => 'ENV-DRAFT-59', 'branch_id' => 4, 'created_by' => 3, 'status' => 'draft',
            'survey_status' => 'draft', 'stage' => '6.1', 'submitted_at' => null, 'current_step' => 1,
        ]);
        $this->actingAs($this->staff);
        $route = match ($module) {
            'mining' => 'newapplication.autosave',
            'environment' => 'eviron.autosave',
            'nabet' => 'nabet.api.save-step',
            'ppt' => 'ppt-department.saveStep',
            'ec_certificate' => 'ec-certificate.saveStep',
            'ec_compliance' => 'ec-compliance.saveStep',
            default => $module.'-survey.saveStep',
        };
        $step = ['ppt' => 5, 'ec_certificate' => 4, 'ec_compliance' => 6, 'drone' => 4, 'dgps' => 4][$module] ?? null;
        $url = route($route, $step ? [$step] : []);
        $this->postJson($url, [])->assertForbidden();
        $this->staff->givePermissionTo(Permission::create(['name' => "$module.$action"]));
        if ($action === 'edit') {
            $this->postJson($url, [])->assertForbidden();
        }
        if ($step) {
            foreach (['handlerable_type', 'handlerable_id', 'created_at'] as $column) {
                DB::statement("ALTER TABLE application_handlers ADD COLUMN $column text");
            }
            $this->post($url, ['resume' => 1, 'exit' => 1, 'handlers' => [['person_name' => 'New handler', 'role' => 'Staff']]])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('application_handlers', ['name' => 'New handler', 'application_id' => 1]);
            $this->postJson($url, ['resume' => 999])->assertNotFound();
        } elseif ($module === 'mining') {
            $this->postJson($url, ['mining_app_id' => 1, 'village' => 'Changed'])->assertOk();
            $this->assertDatabaseHas($table, ['id' => 1, 'village' => 'Changed']);
        } elseif ($module === 'environment') {
            $this->postJson($url, ['resume_id' => 1, 'project_name' => 'Changed'])->assertOk();
            $this->assertDatabaseHas($table, ['id' => 1, 'project_name' => 'Changed']);
        } else {
            DB::statement("ALTER TABLE $table ADD COLUMN category_code text");
            DB::statement("ALTER TABLE $table ADD COLUMN category_name text");
            DB::statement("ALTER TABLE $table ADD COLUMN updated_by integer");
            $this->postJson($url, ['application_id' => 1, 'category_code' => 'EIA', 'step' => 1])->assertOk();
            $this->assertDatabaseHas($table, ['id' => 1, 'category_code' => 'EIA']);
        }
        $this->assertDatabaseCount($table, 1);
        $this->assertDatabaseHas($table, ['id' => 1, 'branch_id' => 4, 'created_by' => 3, 'status' => 'draft']);
    }

    private function workflowTables(): void
    {
        DB::statement('CREATE TABLE activity_logs (id integer primary key, loggable_type text, loggable_id integer, action text, description text, user_id integer, created_at text, ip_address text, user_agent text)');
        DB::statement('CREATE TABLE nabet_activity_logs (id integer primary key, nabet_application_id integer, action text, title text, details text, performed_by integer, created_at text, updated_at text)');
    }

    #[TestWith(['lease', 'application.document.status', 'status', 'validated'])]
    #[TestWith(['mining', 'mining.document.validate', 'action', 'pass'])]
    #[TestWith(['environment', 'eviron.documents.review', 'status', 'approved'])]
    #[TestWith(['environment', 'environment-b2.documents.review', 'status', 'validated'])]
    #[TestWith(['ppt', 'ppt-department.documents.status', 'status', 'validated'])]
    #[TestWith(['nabet', 'nabet.api.documents.scrutiny', 'scrutiny_status', 'verified'])]
    public function test_only_assigned_viewer_can_validate_pending_uploads_on_granted_record(string $module, string $route, string $field, string $value): void
    {
        $this->workflowTables();
        $class = ApplicationTrash::TYPES[$module][0];
        $class::whereKey(1)->update(['stage' => '6.4', 'status' => $module === 'environment' ? 'reported' : 'approved']);
        $app = $class::findOrFail(1);
        $relation = $app->documents();
        $table = $relation->getRelated()->getTable();
        $owner = $relation->getForeignKeyName();
        DB::statement("ALTER TABLE $table DROP COLUMN is_current");
        $doc = ['section' => 'application_doc', 'file_name' => 'test.pdf', 'file_path' => 'uploads/test.pdf',
            'uploaded_by' => 2, 'status' => 'uploaded', 'scrutiny_status' => 'pending'];
        DB::table($table)->insert(['id' => 12, $owner => 1] + $doc);
        DB::table($table)->insert(['id' => 13, $owner => 1] + $doc);
        $url = fn ($id) => route($route, $route === 'eviron.documents.review' ? [1, $id] : [$id]);
        $payload = [$field => $value];
        $this->actingAs($this->staff)->postJson($url(12), $payload)->assertForbidden();
        $grant = $this->grant($module);
        $this->actingAs($this->other)->postJson($url(12), $payload)->assertForbidden();
        $this->actingAs($this->staff);
        $this->assertTrue(Access::workflowButton($module, $app));
        $this->postJson($url(12), [$field => 'revision_required'])->assertForbidden();
        if ($route === 'eviron.documents.review') {
            $this->postJson(route($route, [2, 12]), $payload)->assertForbidden();
        }
        if ($module === 'nabet') {
            DB::table($table)->where('id', 13)->update(['section' => 'invoice_doc']);
            $this->postJson($url(13), $payload)->assertForbidden();
        }
        $result = $this->postJson($url(12), $payload);
        if (in_array($module, ['environment', 'mining'], true)) {
            $result->assertRedirect();
        } else {
            $result->assertOk();
        }
        $this->assertDatabaseHas($table, ['id' => 12, ($module === 'nabet' ? 'scrutiny_status' : 'status') => $value === 'pass' ? 'validated' : $value]);
        $this->assertDatabaseHas('application_edit_history', ['grant_id' => $grant->id, 'actor_id' => 2, 'action' => 'Document validated']);
        $this->assertSame($app->status, $app->fresh()->status);
        $this->postJson($url(12), $payload)->assertForbidden();
        $this->travel(60)->minutes();
        $this->postJson($url(13), $payload)->assertForbidden();
    }

    public function test_lease_grant_does_not_authorize_other_records_old_versions_or_approval(): void
    {
        DB::table('lease_applications')->insert(['id' => 2, 'branch_id' => 3, 'status' => 'approved']);
        foreach ([1, 2, 3] as $id) {
            DB::table('lease_documents')->insert(['id' => $id, 'lease_application_id' => $id === 2 ? 2 : 1,
                'is_current' => $id === 3 ? 0 : 1, 'status' => 'uploaded', 'file_path' => 'test.pdf']);
        }
        $grant = $this->grant();
        $this->actingAs($this->staff);
        foreach ([2, 3] as $id) {
            $this->postJson(route('application.document.status', $id), ['status' => 'validated'])->assertForbidden();
        }
        $this->postJson(route('application.approve', 1))->assertForbidden();
        $this->postJson(route('application.moveToMining', 2))->assertForbidden();
        $this->postJson(route('mining.document.validate', 1), ['action' => 'pass'])->assertForbidden();
        Access::revoke($grant, 'Revoked');
        $this->postJson(route('application.document.status', 1), ['status' => 'validated'])->assertForbidden();
        $this->postJson(route('application.moveToMining', 1))->assertForbidden();
    }

    public function test_dgps_grant_can_create_only_the_linked_drone_draft(): void
    {
        $this->workflowTables();
        foreach (['customer_id', 'lease_application_id', 'mining_application_id', 'dgps_survey_id', 'ec_certificate_id', 'lease_area', 'product_value', 'pending_amount', 'payment_status', 'common_id', 'master_project_id', 'created_at'] as $column) {
            DB::statement("ALTER TABLE drone_surveys ADD COLUMN $column text");
        }
        $url = route('dgps-survey.moveToDrone', 1);
        $this->grant('dgps');
        $this->actingAs($this->other)->postJson($url, ['survey_no' => 'NEW'])->assertForbidden();
        $this->actingAs($this->staff)->postJson($url, [])->assertUnprocessable();
        $this->postJson($url, ['survey_no' => 'NEW'])->assertOk()->assertJsonPath('stay_on_source', true)->assertJsonMissingPath('redirect');
        $this->assertDatabaseHas('drone_surveys', ['dgps_survey_id' => 1, 'survey_status' => 'draft', 'survey_no' => 'NEW', 'created_by' => 2]);
        $this->assertDatabaseHas('application_edit_history', ['action' => 'Move requested', 'actor_id' => 2]);
        $this->assertFalse($this->staff->can('drone.create'));
        $this->assertDatabaseMissing('application_edit_grants', ['module' => 'drone']);
        $this->travel(61)->minutes();
        $this->postJson($url, ['survey_no' => 'NEW2'])->assertForbidden();
    }

    public function test_mining_transfer_requires_64_and_obeys_work_type_and_document_checks(): void
    {
        $url = route('mining.application.moveToEnvironment', 1);
        $grant = $this->grant('mining');
        $this->actingAs($this->staff)->postJson($url)->assertForbidden();
        Access::revoke($grant, 'Revoked');
        DB::statement('ALTER TABLE mining_applications ADD COLUMN nature_of_work_id integer');
        DB::statement('ALTER TABLE environment_projects ADD COLUMN mining_application_id integer');
        DB::table('mining_applications')->update(['stage' => '6.4', 'nature_of_work_id' => 1]);
        $this->grant('mining');
        $this->actingAs($this->staff)->postJson($url)->assertUnprocessable()->assertJsonPath('gate', 'nature_of_work');
        DB::table('nature_of_works')->update(['name' => 'Mining Plan']);
        $this->postJson($url)->assertUnprocessable()->assertJsonPath('gate', 'stage');
        $this->postJson(route('mining.application.stage', 1), ['stage' => '6.2'])->assertForbidden();
        DB::table('environment_projects')->update(['mining_application_id' => 1]);
        $this->postJson($url)->assertOk()->assertJsonPath('already_moved', true)->assertJsonPath('stay_on_source', true);
        $this->assertDatabaseCount('environment_projects', 1);
        $this->staff->revokePermissionTo('mining.view');
        $this->postJson($url)->assertForbidden();
    }

    public function test_lease_transfer_still_requires_validated_documents_and_regular_permissions_are_preserved(): void
    {
        DB::statement('ALTER TABLE mining_applications ADD COLUMN lease_application_id integer');
        DB::table('lease_documents')->insert(['id' => 1, 'lease_application_id' => 1, 'status' => 'uploaded', 'file_path' => 'test.pdf']);
        $url = route('application.moveToMining', 1);
        $this->grant();
        $this->actingAs($this->staff)->postJson($url)->assertUnprocessable();
        $this->assertDatabaseMissing('application_edit_history', ['action' => 'Move requested']);
        $this->actingAs($this->admin)->postJson(route('application.document.status', 1), ['status' => 'validated'])->assertOk();
        DB::table('mining_applications')->update(['lease_application_id' => 1]);
        $this->actingAs($this->staff)->postJson($url)->assertOk()->assertJsonPath('already_moved', true);
        $this->assertDatabaseCount('mining_applications', 1);
        $this->other->givePermissionTo(Permission::create(['name' => 'application.edit']));
        $this->actingAs($this->other)->postJson($url)->assertOk();
        $this->postJson(route('application.document.status', 1), ['status' => 'uploaded'])->assertForbidden();
    }

    public function test_environment_transfers_require_current_review_and_block_repeat_submissions(): void
    {
        DB::statement('ALTER TABLE environment_projects ADD COLUMN ppt_stage_1_id integer');
        DB::table('environment_projects')->update(['status' => 'reported']);
        DB::table('environment_documents')->insert(['id' => 1, 'environment_project_id' => 1, 'status' => 'uploaded', 'file_path' => 'test.pdf']);
        $this->grant('environment');
        foreach (['eviron.submitSc1ToPpt', 'eviron.submitSc2ToPpt', 'eviron.submitB2ToPpt', 'eviron.moveToDgps'] as $name) {
            $this->actingAs($this->other)->postJson(route($name, 1))->assertForbidden();
            $this->actingAs($this->staff)->postJson(route($name, 1))->assertUnprocessable()->assertJsonFragment(['message' => 'Upload required documents and validate pending files before moving.']);
        }
        DB::table('environment_projects')->update(['ppt_stage_1_id' => 1]);
        $this->postJson(route('eviron.submitB2ToPpt', 1))->assertConflict();
        $this->postJson(route('eviron.advanceStage', 1), ['to' => 'approved'])->assertForbidden();
    }

    public function test_ec_certificate_grant_cannot_move_another_certificate_or_replace_existing_dgps(): void
    {
        DB::statement('ALTER TABLE dgps_surveys ADD COLUMN ec_certificate_id integer');
        DB::table('dgps_surveys')->update(['ec_certificate_id' => 1]);
        DB::table('ec_certificates')->update(['status' => 'active']);
        DB::table('ec_certificates')->insert(['id' => 2, 'environment_project_id' => 1, 'status' => 'active']);
        $this->grant('ec_certificate');
        $this->actingAs($this->staff)->postJson(route('ec-certificate.moveToDgps', 2))->assertForbidden();
        $this->postJson(route('ec-certificate.moveToDgps', 1))->assertOk()->assertJsonPath('already_moved', true)->assertJsonPath('stay_on_source', true);
        $this->assertDatabaseCount('dgps_surveys', 1);
        DB::table('ec_certificates')->where('id', 1)->update(['status' => 'revoked']);
        $this->postJson(route('ec-certificate.moveToDgps', 1))->assertForbidden();
    }

    private function form(string $module): array
    {
        $response = $this->actingAs($this->staff)->getJson(self::ROOT.$module.'/1/edit')->assertOk()->assertSee('Submit Correction');
        $data = [];
        foreach (['grant' => 'grant_id', 'version' => 'version', 'base' => 'base'] as $name => $key) {
            preg_match('/data-'.$name.'="([^"]+)"/', $response->json('html'), $matches);
            $data[$key] = $matches[1];
        }

        return $data;
    }

    public static function documentSchemas(): iterable
    {
        foreach (array_keys(ApplicationTrash::TYPES) as $module) {
            yield "$module with is_current" => [$module, true];
            yield "$module without is_current" => [$module, false];
        }
    }

    #[DataProvider('documentSchemas')]
    public function test_edit_documents_follow_each_module_schema(string $module, bool $versioned): void
    {
        [$class] = ApplicationTrash::TYPES[$module];
        $relation = (new $class)->documents();
        $table = $relation->getRelated()->getTable();
        $owner = $relation->getForeignKeyName();
        if (! $versioned) {
            DB::statement("ALTER TABLE $table DROP COLUMN is_current");
        }
        $rows = DB::table($table);
        $rows->insert(['id' => 1, $owner => 1, 'section' => 'application_doc', 'file_name' => 'selected.pdf']);
        $rows->insert(['id' => 2, $owner => 2, 'section' => 'application_doc', 'file_name' => 'unrelated.pdf']);
        if ($versioned) {
            $rows->insert(['id' => 3, $owner => 1, 'section' => 'application_doc', 'file_name' => 'obsolete.pdf', 'is_current' => 0]);
        }
        if ($module === 'nabet') {
            $rows->insert(['id' => 4, $owner => 1, 'section' => 'invoice_doc', 'file_name' => 'invoice.pdf']);
        }
        if ($module === 'lease') {
            $rows->insert(['id' => 5, $owner => 1, 'deleted_at' => now(), 'file_name' => 'removed.pdf']);
        }
        $this->grant($module);
        $url = self::ROOT.$module.'/1/edit';
        $this->actingAs($this->staff)->getJson($url)->assertOk()->assertSee('selected.pdf')
            ->assertDontSee('unrelated.pdf')->assertDontSee('obsolete.pdf')->assertDontSee('invoice.pdf')->assertDontSee('removed.pdf');
        $this->postJson($url, $this->form($module) + ['action' => 'draft', 'fields' => []])->assertOk();
    }

    public static function cases(): array
    {
        return [['lease', 'village', 'submitted'], ['lease', 'village', 'under_scrutiny'], ['lease', 'village', 'approved'],
            ['mining', 'village', 'scrutiny'], ['environment', 'location', 'draft'], ['environment', 'location', 'approved'],
            ['ppt', 'project_name', 'approved'], ['ec_certificate', 'applicant_name', 'active'], ['ec_compliance', 'project_name', 'uploaded_to_parivesh'],
            ['dgps', 'location', 'completed'], ['drone', 'location', 'report_signed'], ['nabet', 'organization_name', 'accredited']];
    }

    #[DataProvider('cases')]
    public function test_timed_access_allows_repeated_submits_and_keeps_status_and_payments(string $module, string $key, string $status): void
    {
        [$class] = ApplicationTrash::TYPES[$module];
        $table = (new $class)->getTable();
        $statusField = in_array($module, ['dgps', 'drone']) ? 'survey_status' : 'status';
        DB::table($table)->update([$statusField => $status, 'category' => $status === 'approved' ? 'B2' : 'B1']);
        $url = self::ROOT.$module.'/1/edit';
        $grant = $this->grant($module);
        $this->assertSame(now()->addHour()->toDateTimeString(), $grant->expires_at);
        $this->actingAs($this->other)->getJson($url)->assertForbidden();
        $form = $this->form($module);
        $button = Access::button($module, $class::findOrFail(1));
        $this->assertSame(route('corrections.wizard', [$module, 1, 1, 'grant' => $grant->id]), $button['url']);
        $this->getJson(self::ROOT.$module.'/1/wizard/1?grant=999')->assertForbidden();
        $this->actingAs($this->other)->getJson($button['url'])->assertForbidden();
        $this->actingAs($this->staff);
        foreach (['paid_amount', 'status', 'branch_id', 'customer_id', 'invoice_id', 'document_id'] as $forbidden) {
            $this->postJson($url, $form + ['action' => 'submit', 'fields' => [$key => 'Wrong', $forbidden => '123']])->assertUnprocessable();
        }
        $this->postJson($url, $form + ['action' => 'draft', 'fields' => [$key => 'Draft value']])->assertOk();
        $this->assertNull(DB::table($table)->value($key));
        $this->getJson($url)->assertSee('Draft value');
        $this->postJson($url, $form + ['action' => 'submit', 'fields' => [$key => 'Old tab']])->assertConflict();
        foreach (['First', 'Second'] as $value) {
            $this->travel(15)->minutes();
            $this->postJson($url, $this->form($module) + ['action' => 'submit', 'fields' => [$key => $value]])->assertOk();
        }
        $this->assertSame('Second', DB::table($table)->value($key));
        $this->assertSame($status, DB::table($table)->value($statusField));
        $this->assertEquals(100, DB::table($table)->value('paid_amount'));
        $this->assertSame(2, DB::table('application_edit_history')->where('action', 'Submitted')->count());
        $this->assertSame($grant->expires_at, DB::table('application_edit_grants')->value('expires_at'));
        $form = $this->form($module);
        $this->travel(30)->minutes();
        $this->getJson($button['url'])->assertForbidden();
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, $form + ['action' => 'submit', 'fields' => [$key => 'Late']])->assertForbidden();
        $this->assertSame('Second', DB::table($table)->value($key));
        $this->actingAs($this->admin)->getJson(self::ROOT.$module.'/1/access')->assertOk()->assertSee('First')->assertSee('Second');
    }

    public function test_multipart_edits_keep_customer_changes_on_the_selected_application_only(): void
    {
        DB::statement('ALTER TABLE lease_applications ADD COLUMN customer_id integer');
        DB::statement('CREATE TABLE customers (id integer primary key, branch_id integer default 3, mimas_no text, customer_name text, company_name text, email text, deleted_at text)');
        DB::table('customers')->insert(['id' => 9, 'customer_name' => 'Original', 'email' => 'first@example.test']);
        DB::table('lease_applications')->update(['customer_id' => 9]);
        DB::table('lease_applications')->insert(['id' => 2, 'customer_id' => 9, 'branch_id' => 3]);
        $this->grant();
        $this->post(self::ROOT.'lease/1/edit', $this->form('lease') + [
            'action' => 'submit', 'fields_json' => json_encode(['customer_customer_name' => 'Corrected', 'customer_email' => 'new@example.test', 'village' => 'Hill']),
        ], ['Accept' => 'application/json'])->assertOk();
        $master = Customer::findOrFail(9);
        $this->assertSame('Original', $master->customer_name);
        $this->assertSame('first@example.test', $master->email);
        $app = LeaseApplication::findOrFail(1);
        $this->assertSame('Corrected', $app->applicationCustomer($master)->customer_name);
        $this->assertSame('new@example.test', $app->applicationCustomer($master)->email);
        $this->assertSame('Hill', $app->village);
        $this->assertSame('Original', LeaseApplication::findOrFail(2)->applicationCustomer($master)->customer_name);
        $this->assertSame('Original', $master->customer_name);
        $this->getJson(self::ROOT.'lease/1/edit')->assertSee('Corrected');
    }

    #[TestWith(['mining'])]
    #[TestWith(['environment'])]
    #[TestWith(['ppt'])]
    #[TestWith(['dgps'])]
    #[TestWith(['drone'])]
    #[TestWith(['ec_certificate'])]
    #[TestWith(['ec_compliance'])]
    #[TestWith(['nabet'])]
    public function test_other_module_add_document_uses_only_its_own_active_folders(string $module): void
    {
        $root = sys_get_temp_dir().'/gtms-corrections-'.Str::uuid();
        app()->usePublicPath($root);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
        [$class] = ApplicationTrash::TYPES[$module];
        $record = $class::findOrFail(1);
        DB::table('modules')->insert([['id' => 38, 'code' => $module], ['id' => 1, 'code' => 'lease']]);
        foreach ([[1, 1, 'Documents', 1], [67, 38, 'Documents', 1], [68, 38, 'Disabled', 0], [81, 38, 'Baseline Study', 1]] as [$id, $parent, $name, $status]) {
            DB::table('folders')->insert(['id' => $id, 'module_id' => $parent, 'name' => $name, 'status' => $status]);
        }
        $this->grant($module);
        $this->actingAs($this->staff);
        $url = self::ROOT.$module.'/1/edit';
        $upload = fn ($folder) => $this->post($url, $this->form($module) + [
            'action' => 'submit', 'fields_json' => '{}',
            'new_document' => ['title' => 'New attachment', 'folder' => (string) $folder],
            'uploads' => ['new' => UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\n%%EOF")],
        ], ['Accept' => 'application/json']);
        $target = match ($module) {
            'ec_certificate' => 'documents',
            'ec_compliance' => 'site_analysis',
            'nabet' => array_key_first(NabetApplication::APPLICATION_DOC_CATEGORIES),
            default => 67,
        };
        if (is_int($target) && $module !== 'nabet') {
            $this->assertSame(67, Folder::uploadId($module, null));
            $upload(1)->assertUnprocessable();
            $upload(68)->assertUnprocessable();
        }
        if ($module === 'environment') {
            $upload(81)->assertUnprocessable();
        }
        $upload('invoice_doc')->assertUnprocessable();
        $upload($target)->assertOk();
        $saved = $record->documents()->sole();
        $this->assertFileExists(public_path($saved->file_path));
        if ($module === 'nabet') {
            $this->assertSame('application_doc', $saved->section);
            $this->assertEquals($target, $saved->category_key);
        } elseif ($module === 'ec_compliance') {
            $this->assertSame($target, $saved->folder_category);
        } elseif ($module !== 'ec_certificate') {
            $this->assertSame($target, $saved->folder_id);
        }
        $key = 'doc_'.$saved->id;
        $remove = ['fields' => [], 'action' => 'remove', 'slot' => $key];
        $this->getJson($url)->assertSee('Remove your upload for New attachment');
        $first = $this->form($module);
        $this->actingAs($this->other)->postJson($url, $first + $remove)->assertForbidden();
        $this->actingAs($this->staff)->postJson($url, $first + array_replace($remove, ['slot' => 'doc_999']))->assertForbidden();
        $table = DB::table($saved->getTable())->where('id', $saved->id);
        $table->update(['uploaded_by' => $this->other->id]);
        $this->getJson($url)->assertDontSee('Remove your upload for New attachment');
        $this->postJson($url, $this->form($module) + $remove)->assertForbidden();
        $review = $module === 'nabet' ? ['scrutiny_status' => 'approved', 'scrutiny_remarks' => 'Reviewed'] : ['status' => 'approved'];
        $table->update(['uploaded_by' => $this->staff->id] + $review);
        $this->postJson($url, $this->form($module) + $remove)->assertForbidden();

        // A mistaken replacement restores the original bytes and its review result.
        $this->post($url, $this->form($module) + [
            'action' => 'submit', 'fields_json' => '{}',
            'uploads' => [$key => UploadedFile::fake()->createWithContent('mistake.pdf', "%PDF-1.4\n%%EOF")],
        ], ['Accept' => 'application/json'])->assertOk();
        $this->postJson($url, $this->form($module) + $remove)->assertOk();
        $this->assertSame($saved->file_path, $table->value('file_path'));
        foreach ($review as $column => $value) {
            $this->assertSame($value, $table->value($column));
        }
        $this->postJson($url, $this->form($module) + $remove)->assertForbidden();
        $table->update($module === 'nabet' ? ['scrutiny_status' => 'pending', 'scrutiny_remarks' => null] : ['status' => 'uploaded']);
        $this->postJson($url, $first + $remove)->assertConflict();
        $this->postJson($url, $this->form($module) + $remove)->assertOk();
        $this->assertSame(0, $record->documents()->count());
        $this->assertFileExists(public_path($saved->file_path));
        $this->assertSame(2, DB::table('application_document_originals')->where('slot', 'removed_'.$key)->count());
        $this->assertEquals(100, $record->fresh()->paid_amount);
        $this->assertSame($record->status, $record->fresh()->status);
    }

    #[TestWith(['mining'])]
    #[TestWith(['environment'])]
    #[TestWith(['ppt'])]
    #[TestWith(['dgps'])]
    #[TestWith(['drone'])]
    #[TestWith(['ec_certificate'])]
    #[TestWith(['ec_compliance'])]
    public function test_removing_a_checklist_upload_keeps_its_slot_and_preserves_drafts(string $module): void
    {
        [$class] = ApplicationTrash::TYPES[$module];
        $relation = (new $class)->documents();
        $table = $relation->getRelated()->getTable();
        DB::statement("ALTER TABLE $table DROP COLUMN is_current");
        if (in_array($module, ['drone', 'dgps', 'ec_certificate'])) {
            DB::statement("ALTER TABLE $table DROP COLUMN deleted_at");
        }
        if (in_array($module, ['drone', 'dgps'])) {
            DB::statement("ALTER TABLE $table DROP COLUMN file_type");
            DB::statement("ALTER TABLE $table DROP COLUMN uploaded_at");
        }
        DB::table($table)->insert(['id' => 21, $relation->getForeignKeyName() => 1, 'status' => 'uploaded',
            'file_name' => 'wrong.pdf', 'file_path' => 'uploads/corrections/'.$module.'/1/wrong.pdf',
            'is_mandatory' => 1, 'is_custom' => 0, 'uploaded_by' => $this->staff->id]);
        $this->grant($module);
        $url = self::ROOT.$module.'/1/edit';
        $field = array_values(array_filter(self::cases(), fn ($row) => $row[0] === $module))[0][1];
        $this->postJson($url, $this->form($module) + ['fields' => [$field => 'Draft text'], 'action' => 'draft'])->assertOk();
        $this->postJson($url, $this->form($module) + ['fields' => [], 'action' => 'remove', 'slot' => 'doc_21'])->assertOk();
        $row = DB::table($table)->sole();
        $this->assertSame('pending', $row->status);
        $this->assertSame(1, $row->is_mandatory);
        $this->assertNull($row->file_path);
        $this->assertNull($row->uploaded_by);
        $this->getJson($url)->assertSee('Draft text')->assertDontSee('data-remove-slot');
    }

    #[TestWith(['ec_compliance', 'ec_certificate_file'])]
    #[TestWith(['ppt', 'agenda_pdf_8'])]
    public function test_standalone_attachments_require_proof_of_uploader_and_restore_original(string $module, string $key): void
    {
        $root = sys_get_temp_dir().'/gtms-corrections-'.Str::uuid();
        app()->usePublicPath($root);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
        if ($module === 'ppt') {
            DB::statement('ALTER TABLE ppt_agendas ADD COLUMN agenda_pdf text');
            DB::table('ppt_agendas')->insert(['id' => 8, 'ppt_application_id' => 1, 'agenda_pdf' => 'old/agenda.pdf']);
        } else {
            DB::statement('ALTER TABLE ec_compliances ADD COLUMN ec_certificate_file text');
            DB::statement('ALTER TABLE ec_compliances ADD COLUMN ec_certificate_name text');
            DB::table('ec_compliances')->update(['ec_certificate_file' => 'old/ec.pdf', 'ec_certificate_name' => 'Original EC.pdf']);
        }
        $grant = $this->grant($module);
        $url = self::ROOT.$module.'/1/edit';
        $remove = ['action' => 'remove', 'slot' => $key, 'fields' => []];
        $this->postJson($url, $this->form($module) + $remove)->assertForbidden();
        $this->post($url, $this->form($module) + [
            'action' => 'submit', 'fields_json' => '{}',
            'uploads' => [$key => UploadedFile::fake()->createWithContent('wrong.pdf', "%PDF-1.4\n%%EOF")],
        ], ['Accept' => 'application/json'])->assertOk();
        $this->getJson($url)->assertSee('data-remove-slot');
        DB::table('application_edit_history')->where('action', 'Submitted')->update(['actor_id' => $this->other->id]);
        $this->postJson($url, $this->form($module) + $remove)->assertForbidden();
        DB::table('application_edit_history')->where('action', 'Submitted')->update(['actor_id' => $grant->user_id]);
        $this->postJson($url, $this->form($module) + $remove)->assertOk();
        if ($module === 'ppt') {
            $this->assertSame('old/agenda.pdf', DB::table('ppt_agendas')->value('agenda_pdf'));
        } else {
            $this->assertSame('old/ec.pdf', DB::table('ec_compliances')->value('ec_certificate_file'));
            $this->assertSame('Original EC.pdf', DB::table('ec_compliances')->value('ec_certificate_name'));
        }
    }

    public function test_remove_requires_a_live_grant_and_own_unreviewed_lease_upload(): void
    {
        $this->seedLeaseFolders([7 => 13, 8 => 14, 9 => 15]);
        DB::statement('ALTER TABLE lease_documents ADD COLUMN document_field_id integer');
        foreach ([[11, 2, 1, 'uploaded'], [12, 3, 1, 'uploaded'], [13, 2, 1, 'approved'], [14, 2, 2, 'uploaded'], [15, 2, 1, 'uploaded']] as [$id, $user, $app, $status]) {
            DB::table('lease_documents')->insert([
                'id' => $id, 'lease_application_id' => $app, 'folder_id' => 13, 'document_field_id' => $id,
                'status' => $status, 'uploaded_by' => $user, 'uploaded_at' => now()->subDay(),
                'file_path' => ($id === 15 ? 'uploads/lease/' : 'uploads/corrections/lease/1/').$id.'.pdf',
            ]);
        }
        $this->grant();
        $url = self::ROOT.'lease/1/edit';
        $form = $this->form('lease') + ['action' => 'remove', 'fields' => []];
        $docs = new CorrectionDocuments('lease', LeaseApplication::findOrFail(1));
        $this->assertSame(['doc_11'], $docs->removable);
        foreach ([12, 13, 14, 15] as $id) {
            $this->postJson($url, $form + ['slot' => 'doc_'.$id])->assertForbidden();
        }
        $this->actingAs($this->other)->postJson($url, $form + ['slot' => 'doc_11'])->assertForbidden();
        $this->travel(61)->minutes();
        $this->actingAs($this->staff)->postJson($url, $form + ['slot' => 'doc_11'])->assertForbidden();
        $this->assertSame(5, DB::table('lease_documents')->whereNotNull('file_path')->count());
    }

    private function seedLeaseFolders(array $ids): void
    {
        DB::table('modules')->insert([['id' => 2, 'code' => 'lease'], ['id' => 3, 'code' => 'mining']]);
        foreach ($ids as $group => $id) {
            DB::table('folders')->insert(['id' => $id, 'module_id' => 2, 'name' => LeaseChecklist::LABELS[$group], 'status' => 1, 'sort_order' => 10 - $group]);
        }
        DB::table('folders')->insert(['id' => 62, 'module_id' => 3, 'name' => 'Documents', 'status' => 1]);
        DB::table('folders')->insert(['id' => 63, 'module_id' => 2, 'name' => 'Plan', 'status' => 0]);
    }

    #[TestWith([7, 8, 9])]
    #[TestWith([13, 14, 15])]
    #[TestWith([105, 83, 99])]
    public function test_lease_add_document_uses_active_module_folders_and_reads_legacy_groups(int $documents, int $application, int $plan): void
    {
        $root = sys_get_temp_dir().'/gtms-corrections-'.Str::uuid();
        app()->usePublicPath($root);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
        $ids = [7 => $documents, 8 => $application, 9 => $plan];
        $this->seedLeaseFolders($ids);
        if ($documents !== 7) {
            DB::table('folders')->insert(['id' => 7, 'module_id' => 3, 'name' => 'Field Log', 'status' => 1]);
        }
        $this->grant();
        $url = self::ROOT.'lease/1/edit';
        $this->actingAs($this->staff);
        $model = LeaseApplication::findOrFail(1);
        $form = new CorrectionFields('lease', $model);
        $this->assertEquals($ids, $form->documents->leaseFolderIds);
        $upload = fn ($folder) => $this->post($url, $this->form('lease') + [
            'action' => 'submit', 'fields_json' => '{}',
            'new_document' => ['title' => 'Custom '.$folder, 'folder' => (string) $folder],
            'uploads' => ['new' => UploadedFile::fake()->createWithContent('custom.pdf', "%PDF-1.4\n%%EOF")],
        ], ['Accept' => 'application/json']);
        foreach ([62, 63, 999] as $invalid) {
            $upload($invalid)->assertUnprocessable()->assertJsonValidationErrors('folder');
        }
        if ($documents !== 7) {
            $upload(7)->assertUnprocessable();
        }
        $this->assertSame(0, DB::table('lease_documents')->count());
        foreach ($ids as $group => $folder) {
            $upload($form->documents->leaseFolderIds[$group])->assertOk();
            $saved = $model->documents()->where('document_name', 'Custom '.$folder)->firstOrFail();
            $this->assertSame($folder, $saved->folder_id);
            $this->assertSame($group, $saved->checklist_group);
            $this->assertSame($group, LeaseChecklist::group($group));
            $this->assertFileExists(public_path($saved->file_path));
        }
        $this->assertSame(3, DB::table('lease_documents')->count());
        $this->postJson($url, $this->form('lease') + ['action' => 'remove', 'fields' => [], 'slot' => 'doc_'.$saved->id])->assertOk();
        $this->assertSame(2, $model->documents()->count());
        $this->assertNotNull(DB::table('lease_documents')->where('id', $saved->id)->value('deleted_at'));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_native_lease_checklist_saves_only_owned_documents_and_preserves_originals(bool $versioned): void
    {
        if (! $versioned) {
            DB::statement('ALTER TABLE lease_documents DROP COLUMN is_current');
        }
        $root = sys_get_temp_dir().'/gtms-corrections-'.Str::uuid();
        app()->usePublicPath($root);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
        $this->seedLeaseFolders([7 => 13, 8 => 14, 9 => 15]);
        DB::statement('ALTER TABLE lease_documents ADD COLUMN document_field_id integer');
        DB::table('lease_documents')->insert(['id' => 10, 'lease_application_id' => 1, 'folder_id' => 7, 'document_field_id' => 1, 'document_name' => 'Land', 'file_path' => 'uploads/original.pdf', 'status' => 'approved']);
        DB::table('lease_documents')->insert(['id' => 12, 'lease_application_id' => 2, 'folder_id' => 7, 'document_field_id' => 2, 'file_path' => 'uploads/other.pdf']);
        $this->grant();
        $url = self::ROOT.'lease/1/edit';
        $form = $this->form('lease') + ['action' => 'submit', 'fields_json' => '{}'];
        $pdf = fn () => UploadedFile::fake()->createWithContent('replacement.pdf', "%PDF-1.4\n%%EOF");
        foreach (['doc_12', 'lease_item_1', 'lease_item_888'] as $invalid) {
            $this->post($url, $form + ['uploads' => [$invalid => $pdf()]], ['Accept' => 'application/json'])->assertUnprocessable();
        }
        $this->post($url, $form + ['uploads' => ['doc_10' => $pdf(), 'lease_item_3' => $pdf()]], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('uploads/other.pdf', DB::table('lease_documents')->where('id', 12)->value('file_path'));
        $this->assertSame('uploads/original.pdf', DB::table('application_document_originals')->value('file_path'));
        $rows = DB::table('lease_documents')->where('lease_application_id', 1)->get()->keyBy('document_field_id');
        $this->assertCount(2, $rows);
        $this->assertSame(13, $rows[3]->folder_id);
        $this->assertSame(1, $rows[3]->is_mandatory);
        $this->assertSame('uploaded', $rows[1]->status);
        foreach ($rows as $row) {
            $this->assertFileExists(public_path($row->file_path));
        }
        $this->assertSame('approved', LeaseApplication::findOrFail(1)->status);
        $this->assertEquals(100, LeaseApplication::findOrFail(1)->paid_amount);

        // Simulate two rapid checklist selections. Do not submit unrelated draft fields.
        $this->postJson($url, $this->form('lease') + ['action' => 'draft', 'fields' => ['village' => 'Unsaved text']])->assertOk();
        $form = $this->form('lease') + ['action' => 'upload', 'fields_json' => '{}'];
        $this->post($url, $form + ['uploads' => ['doc_12' => $pdf()]], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post($url, array_replace($form, ['fields_json' => '{"village":"Unexpected"}', 'uploads' => ['lease_item_2' => $pdf()]]), ['Accept' => 'application/json'])->assertUnprocessable();
        foreach (['lease_item_2', 'doc_10'] as $slot) {
            $response = $this->post($url, $form + ['uploads' => [$slot => $pdf()]], ['Accept' => 'application/json'])->assertOk();
            $response->assertJsonStructure(['base', 'version', 'document' => ['slot', 'name', 'size', 'url']]);
            $this->assertStringStartsWith('doc_', $response->json('document.slot'));
            $this->assertSame('replacement.pdf', $response->json('document.name'));
            $form['base'] = $response->json('base');
            $form['version'] = $response->json('version');
            $this->assertSame($form['base'], $this->form('lease')['base']);
        }
        $this->getJson($url)->assertSee('Unsaved text');
        $this->assertNull(LeaseApplication::findOrFail(1)->village);
        $this->assertSame(3, DB::table('lease_documents')->where('lease_application_id', 1)->count());
        $this->assertSame(2, DB::table('application_document_originals')->count());
        $undo = fn ($id) => $this->postJson($url, $this->form('lease') + ['action' => 'remove', 'fields' => [], 'slot' => 'doc_'.$id]);
        $undo(10)->assertOk();
        $this->assertSame($rows[1]->file_path, DB::table('lease_documents')->where('id', 10)->value('file_path'));
        $undo(10)->assertOk();
        $original = DB::table('lease_documents')->where('id', 10)->first();
        $this->assertSame('uploads/original.pdf', $original->file_path);
        $this->assertSame('approved', $original->status);
        $undo(10)->assertForbidden();
        $undo($rows[3]->id)->assertOk();
        $empty = DB::table('lease_documents')->where('id', $rows[3]->id)->first();
        $this->assertSame('pending', $empty->status);
        $this->assertNull($empty->file_path);
        $this->assertSame(1, $empty->is_mandatory);
        $this->getJson($url)->assertSee('Unsaved text');
        $this->assertSame('approved', LeaseApplication::findOrFail(1)->status);
    }

    public function test_access_lookup_shows_the_linked_customer_and_only_eligible_user_details(): void
    {
        DB::statement('ALTER TABLE lease_applications ADD COLUMN customer_id integer');
        DB::statement('CREATE TABLE customers (id integer primary key, branch_id integer default 3, mimas_no text, customer_name text, company_name text, email text, deleted_at text)');
        DB::table('customers')->insert(['id' => 9, 'customer_name' => 'Test Customer', 'email' => 'customer@example.test']);
        DB::table('lease_applications')->update(['customer_id' => 9]);
        DB::table('users')->where('id', 2)->update(['user_code' => 'LUK_002', 'email' => 'test-staff@example.test']);
        DB::table('users')->where('id', 3)->update(['email' => 'another-branch@example.test', 'branch_id' => 7]);
        $url = self::ROOT.'lease/1/access';
        $response = $this->actingAs($this->admin)->getJson($url)->assertOk();
        $html = $response->json('html');
        foreach (['CUST-0009', 'Test Customer', 'customer@example.test', 'role="combobox"', 'LUK_002', 'test-staff@example.test', 'Selected user', 'name="duration" value="1 hour"'] as $visible) {
            $this->assertStringContainsString($visible, $html);
        }
        $this->assertStringNotContainsString('another-branch@example.test', $html);
        $this->assertStringNotContainsString('<select', $html);
        DB::table('customers')->update(['mimas_no' => 'TN-MMS-0009']);
        $this->getJson($url)->assertSee('TN-MMS-0009');
        $this->postJson($url, ['action' => 'grant', 'duration' => '45 min', 'user_id' => 9])->assertNotFound();
        $this->postJson($url, ['action' => 'grant', 'duration' => '45 min', 'user_id' => 3])->assertForbidden();
        $this->assertSame(0, DB::table('application_edit_grants')->count());
        $this->postJson($url, ['action' => 'grant', 'duration' => '45 min', 'user_id' => 2])->assertOk()->assertSee('test-staff@example.test');
        $this->assertSame(2, DB::table('application_edit_grants')->value('user_id'));
    }

    public function test_typed_durations_and_extensions_accept_minutes_or_hours_and_reject_bad_input(): void
    {
        $url = self::ROOT.'lease/1/access';
        $this->actingAs($this->admin);
        foreach (['0', '-12', '1 hour 70 min', 'soon', '1.5', '', []] as $invalid) {
            $this->postJson($url, ['action' => 'grant', 'user_id' => 2, 'duration' => $invalid])->assertUnprocessable();
        }
        $this->assertSame(0, DB::table('application_edit_grants')->count());
        $grant = $this->grant('lease', ['duration' => '1h 30m']);
        $minutes = 90;
        $this->assertSame(now()->addMinutes($minutes)->toDateTimeString(), $grant->expires_at);
        foreach (['1 hour' => 60, '30m' => 30, '2 hours' => 120, '45 min' => 45, 90 => 90] as $input => $amount) {
            $this->postJson($url, ['action' => 'extend', 'grant_id' => $grant->id, 'duration' => $input])->assertOk();
            $minutes += $amount;
            $this->assertSame(now()->addMinutes($minutes)->toDateTimeString(), DB::table('application_edit_grants')->value('expires_at'));
        }
    }

    public function test_grant_cannot_reopen_the_full_mining_wizard(): void
    {
        $this->staff->givePermissionTo(Permission::create(['name' => 'mining.create']));
        $this->grant('mining');
        $this->form('mining');
        foreach (['/newapplication', '/newapplication/autosave'] as $path) {
            $this->postJson($path, ['mining_app_id' => 1])->assertForbidden()->assertSee('Use Edit');
        }
    }

    public function test_ppt_revision_resume_stays_available_until_completion(): void
    {
        $ppt = PptApplication::findOrFail(1);
        $ppt->status = 'agenda_scheduled';
        $ppt->revision_resume_step = 4;
        $this->assertFalse(Access::eligible('ppt', $ppt));
        $ppt->status = 'approved';
        $this->assertTrue(Access::eligible('ppt', $ppt));
    }

    public function test_phone_correction_validates_against_the_existing_secondary_number(): void
    {
        DB::statement('ALTER TABLE lease_applications ADD COLUMN contact_mobile text');
        DB::statement('ALTER TABLE lease_applications ADD COLUMN secondary_contact_mobile text');
        DB::table('lease_applications')->update(['secondary_contact_mobile' => '9876543210']);
        $this->grant();
        $form = $this->form('lease') + ['action' => 'submit'];
        foreach (['123', '9876543210'] as $invalid) {
            $this->postJson(self::ROOT.'lease/1/edit', $form + ['fields' => ['contact_mobile' => $invalid]])->assertUnprocessable();
        }
        $this->postJson(self::ROOT.'lease/1/edit', $form + ['fields' => ['contact_mobile' => '9876543211']])->assertOk();
    }

    public function test_only_one_of_six_leases_and_its_own_surveys_can_change(): void
    {
        foreach (range(2, 6) as $id) {
            DB::table('lease_applications')->insert(['id' => $id, 'status' => 'submitted', 'branch_id' => 3, 'created_by' => 2]);
        }
        DB::table('lease_survey_numbers')->insert([['id' => 3, 'lease_application_id' => 1, 'survey_no' => '123'], ['id' => 4, 'lease_application_id' => 2, 'survey_no' => '555']]);
        DB::table('lease_application_land_parcels')->insert(['id' => 6, 'lease_application_id' => 1, 'survey_number' => '200']);
        $this->grant();
        $form = $this->form('lease');
        foreach (range(2, 6) as $id) {
            $this->getJson(self::ROOT."lease/$id/edit")->assertForbidden();
        }
        $this->getJson(self::ROOT.'mining/1/edit')->assertForbidden();
        $this->postJson(self::ROOT.'lease/1/edit', $form + ['action' => 'submit', 'fields' => ['survey_4' => 'Changed']])->assertUnprocessable();
        $this->postJson(self::ROOT.'lease/1/edit', $form + ['action' => 'submit', 'fields' => ['survey_3' => '123A', 'parcel_6' => '200B']])->assertOk();
        $this->assertSame(['123A', '555'], DB::table('lease_survey_numbers')->orderBy('id')->pluck('survey_no')->all());
        $this->assertSame('200B', DB::table('lease_application_land_parcels')->value('survey_number'));
    }

    public function test_grant_extend_revoke_and_new_grant_reject_stale_forms(): void
    {
        $url = self::ROOT.'lease/1/access';
        $this->actingAs($this->staff)->getJson($url)->assertForbidden();
        $this->other->assignRole(Role::create(['name' => 'Admin']));
        $this->actingAs($this->other)->postJson($url, ['action' => 'grant', 'user_id' => 2, 'duration' => '60'])->assertForbidden();
        $grant = $this->grant('lease', ['duration' => 'custom', 'until' => now()->addMinutes(20)->format('Y-m-d\TH:i')]);
        $this->postJson($url, ['action' => 'grant', 'user_id' => 2, 'duration' => '60'])->assertConflict();
        $old = $this->form('lease');
        $this->actingAs($this->admin)->postJson($url, ['action' => 'extend', 'grant_id' => $grant->id, 'duration' => '30'])->assertOk();
        $this->travel(25)->minutes();
        $this->form('lease');
        $this->getJson(self::ROOT.'lease/1/timing')->assertOk()
            ->assertJsonPath('until', now()->addMinutes(25)->startOfMinute()->timestamp);
        $this->actingAs($this->admin)->postJson($url, ['action' => 'revoke', 'grant_id' => $grant->id])->assertOk();
        $this->actingAs($this->staff)->getJson(self::ROOT.'lease/1/edit')->assertForbidden();
        $this->getJson(self::ROOT.'lease/1/timing')->assertForbidden();
        $this->grant();
        $this->actingAs($this->staff)->postJson(self::ROOT.'lease/1/edit', $old + ['action' => 'submit', 'fields' => ['village' => 'Old']])->assertConflict();
    }

    public function test_disabled_user_wrong_branch_missing_permission_drafts_stage_change_and_trash(): void
    {
        $url = self::ROOT.'lease/1/access';
        $body = ['action' => 'grant', 'user_id' => 2, 'duration' => '60'];
        $this->actingAs($this->admin);
        foreach ([['status' => 0], ['status' => 1, 'branch_id' => 7]] as $attrs) {
            DB::table('users')->where('id', 2)->update($attrs);
            $this->postJson($url, $body)->assertForbidden();
        }
        DB::table('users')->where('id', 2)->update(['branch_id' => 3]);
        $this->staff->revokePermissionTo('application.view');
        $this->postJson($url, $body)->assertForbidden();
        $this->staff->givePermissionTo('application.view');
        DB::table('lease_applications')->update(['status' => 'draft']);
        $this->postJson($url, $body)->assertConflict();
        DB::table('lease_applications')->update(['status' => 'submitted']);
        $this->grant();
        $app = LeaseApplication::findOrFail(1);
        $app->update(['status' => 'approved']);
        $app->update(['status' => 'submitted']);
        $this->actingAs($this->staff)->getJson(self::ROOT.'lease/1/edit')->assertForbidden();
        $this->grant();
        $app->delete();
        $app->restoreQuietly();
        $this->actingAs($this->staff)->getJson(self::ROOT.'lease/1/edit')->assertForbidden();
    }
}
