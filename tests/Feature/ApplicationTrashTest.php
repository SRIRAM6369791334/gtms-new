<?php

namespace Tests\Feature;

use App\Models\MiningApplication;
use App\Models\PaymentReceipt;
use App\Models\User;
use App\Services\AutoInvoice;
use App\Services\InvoiceNumbering;
use App\Services\ApplicationTrash;
use App\Services\MiningReplacement;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApplicationTrashTest extends TestCase
{
    use TestsQueuedApplicationPurge;

    private ApplicationTrash $trash;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'trash_test', 'database.connections.trash_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'session.driver' => 'array', 'cache.default' => 'array']);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2026_12_23_120000_create_application_trash_events.php'))->up();
        (require database_path('migrations/2026_12_23_180000_queue_application_document_removals.php'))->up();
        (require database_path('migrations/2026_12_23_210000_create_application_edit_grants.php'))->up();
        DB::statement('CREATE TABLE master_projects (id integer primary key, lease_application_id integer,mining_application_id integer,environment_project_id integer,ppt_application_id integer,dgps_survey_id integer,drone_survey_id integer)');
        DB::statement('CREATE TABLE pipeline_movements (id integer primary key,master_project_id integer,action_type text,from_department text,to_department text)');
        $this->trash = new ApplicationTrash;
        foreach (ApplicationTrash::TYPES as $key => [$class,$label,$field]) {
            $table = (new $class)->getTable();
            DB::statement("CREATE TABLE $table (id integer primary key, $field text, status text, survey_status text, lease_application_id integer, parent_plan_id integer, mining_application_id integer, environment_project_id integer, ec_certificate_id integer, dgps_survey_id integer, deleted_at text, updated_at text, created_at text, go_file text, approval_file text, kml_file_path text, public_hearing_minutes_file text, certificate_file text, ec_certificate_file text, gtm_report_file text, autocad_dwg_file text, deliverable_files_path text, gtms_report_file text)");
            $links = match ($key) {
                'mining' => ['lease_application_id' => 1],
                'environment' => ['mining_application_id' => 1],
                'ppt','ec_certificate','dgps' => ['environment_project_id' => 1],
                'ec_compliance' => ['ec_certificate_id' => 1],
                'drone' => ['dgps_survey_id' => 1],
                default => [],
            };
            DB::table($table)->insert($links + ['id' => 1, $field => 'A1', 'status' => 'draft', 'survey_status' => 'draft']);
        }
        (require database_path('migrations/2026_12_23_220000_expand_application_corrections.php'))->up();
        $this->loginAsRole('Super Admin');
    }

    private function loginAsRole(string $role): void
    {
        $user = new User(['id' => 2, 'status' => 1]);
        $user->setRelation('roles', collect([new Role(['name' => $role])]));
        $this->actingAs($user);
    }

    private function change($key, $action, $count): void
    {
        $plan = $this->trash->plan($key, 1, $action);
        $this->assertCount($count, $plan['rows']);
        $this->assertSame([], $plan['blocks']);
        $this->trash->apply($key, 1, $action, ['token' => $plan['token'], 'reason' => 'fixture']);
    }

    public function test_chains_and_restore(): void
    {
        foreach (['lease' => 8, 'mining' => 7, 'environment' => 6, 'ppt' => 1, 'ec_certificate' => 2, 'ec_compliance' => 1, 'dgps' => 2, 'drone' => 1, 'nabet' => 1] as $key => $count) {
            $this->change($key, 'trash', $count);
            $this->assertSame($count, $this->trash->events()->where('in_trash', true)->count());
            $this->change($key, 'restore', $count);
        }
        $this->change('drone', 'trash', 1);
        $this->change('mining', 'trash', 6);
        $this->change('environment', 'restore', 6);
        $this->assertNotNull(DB::table('drone_surveys')->value('deleted_at'));
        $this->assertNull(DB::table('lease_applications')->value('deleted_at'));
    }

    public function test_explicit_master_transfer_without_direct_link(): void
    {
        DB::table('environment_projects')->update(['mining_application_id' => null]);
        DB::table('master_projects')->insert(['id' => 1, 'mining_application_id' => 1, 'environment_project_id' => 1]);
        DB::table('pipeline_movements')->insert(['master_project_id' => 1, 'from_department' => 'mining', 'to_department' => 'environment', 'action_type' => 'Forward_Transfer']);
        $this->change('mining', 'trash', 7);
        $this->change('mining', 'restore', 7);
    }

    private function webFixtures(): void
    {
        DB::statement('CREATE TABLE permissions (id integer primary key,name text,guard_name text)');
        DB::statement('CREATE TABLE notifications (id integer primary key,notifiable_id integer,notifiable_type text,read_at text,created_at text)');
        DB::statement('ALTER TABLE master_projects ADD COLUMN deleted_at text');
        DB::statement('ALTER TABLE master_projects ADD COLUMN pipeline_status text');
    }

    public function test_super_admin_web_flow(): void
    {
        $this->withoutExceptionHandling();
        $this->webFixtures();
        DB::table('environment_projects')->update(['status' => 'approved']);
        DB::table('dgps_surveys')->update(['survey_status' => 'in_progress']);
        $original = [];
        foreach (ApplicationTrash::TYPES as $key => [$class]) {
            $original[$key] = $class::findOrFail(1)->getAttributes();
        }
        $preview = $this->get('/deleted-applications/mining/1/trash')->assertOk()->assertSee('7 application');
        $this->delete('/deleted-applications/mining/1/trash', [
            'reason' => 'test', 'confirm' => 1, 'token' => $preview->viewData('token'),
        ])->assertRedirect();
        foreach (ApplicationTrash::TYPES as $key => [$class]) {
            $deleted = ! in_array($key, ['lease', 'nabet'], true);
            $this->assertSame($deleted, $class::find(1) === null, $key);
            $this->assertSame($deleted, $class::withTrashed()->findOrFail(1)->trashed(), $key);
        }
        $this->assertSame(7, $this->trash->events()->where('in_trash', true)->count());
        $this->get('/deleted-applications?module=mining')->assertOk()->assertSee('Restore group');
        $preview = $this->get('/deleted-applications/mining/1/restore')->assertOk();
        $this->post('/deleted-applications/mining/1/restore', [
            'reason' => 'test', 'confirm' => 1, 'token' => $preview->viewData('token'),
        ])->assertRedirect();
        foreach (ApplicationTrash::TYPES as $key => [$class]) {
            $restored = $class::findOrFail(1)->getAttributes();
            unset($original[$key]['updated_at'], $restored['updated_at']);
            $this->assertSame($original[$key], $restored, $key);
        }
        $this->assertSame(0, $this->trash->events()->where('in_trash', true)->count());
        $this->assertSame(7, $this->trash->events()->where('action', 'restore')->count());
        $this->get('/deleted-applications')->assertOk()->assertSee('No applications found.');
    }

    public function test_partial_failure_rolls_back_the_whole_chain(): void
    {
        DB::statement("CREATE TRIGGER fail_ec BEFORE UPDATE ON environment_projects BEGIN SELECT RAISE(ABORT,'fixture error'); END");
        try {
            $this->change('lease', 'trash', 8);
            $this->fail('Expected rollback');
        } catch (QueryException $e) {
            $this->assertStringContainsString('fixture error', $e->getMessage());
        }
        $this->assertNull(DB::table('lease_applications')->value('deleted_at'));
        $this->assertNull(DB::table('mining_applications')->value('deleted_at'));
        $this->assertSame(0, $this->trash->events()->count());
    }

    public function test_unrelated_lease_and_sibling_are_preserved(): void
    {
        DB::table('lease_applications')->insert(['id' => 2, 'application_no' => 'L2', 'status' => 'draft']);
        DB::table('mining_applications')->insert(['id' => 2, 'application_no' => 'M2', 'lease_application_id' => 2, 'status' => 'draft']);
        $this->change('lease', 'trash', 8);
        $this->assertNull(DB::table('mining_applications')->where('id', 2)->value('deleted_at'));
        $this->assertNull(DB::table('lease_applications')->where('id', 2)->value('deleted_at'));
    }

    public function test_denies_admin(): void
    {
        $this->loginAsRole('Admin');
        $this->get('/deleted-applications')->assertForbidden();
        $this->withSession(['_token' => 'test'])->delete('/deleted-applications/lease/1/trash', ['_token' => 'test'])->assertForbidden();
    }

    public function test_stale_preview_cannot_delete(): void
    {
        $preview = $this->trash->plan('lease', 1, 'trash');
        DB::table('mining_applications')->update(['status' => 'approved']);
        try {
            $this->trash->apply('lease', 1, 'trash', ['token' => $preview['token'], 'reason' => 'fixture']);
            $this->fail('Expected conflict');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame(0, $this->trash->events()->count());
        $this->change('lease', 'trash', 8);
        DB::table('mining_applications')->update(['deleted_at' => null]);
        $this->assertNotEmpty($this->trash->plan('lease', 1, 'purge')['blocks']);
    }

    public function test_purge_blocks_shared_receipt_and_preserves_audit(): void
    {
        foreach (['application_handlers', 'application_payments', 'application_gst', 'payment_receipts', 'issued_invoices', 'project_flows', 'drone_documents', 'drone_survey_extractions', 'drone_survey_flights'] as $table) {
            DB::statement("CREATE TABLE $table (id integer primary key,application_type text,application_id integer,flowable_type text,flowable_id integer,drone_survey_id integer,file_path text,source text,snapshot text,receipt_id integer)");
        }
        DB::table('payment_receipts')->insert(['id' => 1, 'application_type' => 'drone', 'application_id' => 1]);
        DB::table('issued_invoices')->insert(['source' => 'combined', 'snapshot' => '{"receipt_ids":[1,2]}']);
        $this->change('drone', 'trash', 1);
        $this->assertNotEmpty($this->trash->plan('drone', 1, 'purge')['blocks']);
        DB::table('issued_invoices')->delete();
        $this->change('drone', 'purge', 1);
        $this->assertSame(0, DB::table('drone_surveys')->count());
        $this->assertSame(0, DB::table('payment_receipts')->count());
        $this->assertSame(2, $this->trash->events()->count());
    }

    public function test_mining_number_skips_other_branches_and_trash_but_keeps_common_id(): void
    {
        DB::statement('ALTER TABLE lease_applications ADD COLUMN branch_id integer');
        DB::statement('ALTER TABLE mining_applications ADD COLUMN branch_id integer');
        DB::statement('ALTER TABLE mining_applications ADD COLUMN common_id text');
        DB::statement('CREATE UNIQUE INDEX mining_applications_application_no_unique ON mining_applications(application_no)');
        DB::table('lease_applications')->insert(['id' => 58, 'branch_id' => 2, 'application_no' => 'LA-2026-0002']);
        DB::table('mining_applications')->where('id', 1)->update(['application_no' => 'MP-2026-0002', 'branch_id' => 1]);
        DB::table('mining_applications')->insert(['application_no' => 'MP-2026-0003', 'branch_id' => 2, 'deleted_at' => now()]);
        DB::table('mining_applications')->insert(['application_no' => 'MP-2026-0005', 'branch_id' => 1]);

        $this->loginAsRole('Staff');
        auth()->user()->branch_id = 2;
        $this->assertFalse(MiningApplication::withTrashed()->where('application_no', 'MP-2026-0002')->exists());
        $new = app(MiningReplacement::class)->create([
            'lease_application_id' => 58, 'application_no' => 'MP-2026-0002',
            'common_id' => 'GTMS-2026-0002', 'status' => 'draft',
        ]);

        $this->assertSame('MP-2026-0004', $new->application_no);
        $this->assertSame('GTMS-2026-0002', $new->common_id);
        $this->assertSame(58, $new->lease_application_id);
        $this->assertNotNull(DB::table('mining_applications')->where('application_no', 'MP-2026-0003')->value('deleted_at'));
    }

    public function test_mining_number_retries_when_claimed_between_lookup_and_insert(): void
    {
        DB::statement('CREATE UNIQUE INDEX mining_applications_application_no_unique ON mining_applications(application_no)');
        $claimed = false;
        DB::connection()->beforeExecuting(function (string $sql) use (&$claimed) {
            if (!$claimed && str_starts_with($sql, 'insert into "mining_applications"')) {
                $claimed = true;
                DB::table('mining_applications')->insert(['application_no' => 'MP-2026-0002']);
            }
        });
        $new = app(MiningReplacement::class)->create(['application_no' => 'MP-2026-0002', 'status' => 'draft']);
        $this->assertTrue($claimed);
        $this->assertSame('MP-2026-0003', $new->application_no);
        $this->assertSame(1, DB::table('mining_applications')->where('application_no', 'MP-2026-0002')->count());
    }

    public function test_mining_number_keeps_free_number_and_crosses_batch_and_digit_boundaries(): void
    {
        $service = app(MiningReplacement::class);
        $free = $service->create(['application_no' => 'MP-2025-9999']);
        $this->assertSame('MP-2025-9999', $free->application_no);
        DB::table('mining_applications')->insert(array_map(
            fn ($n) => ['application_no' => 'MP-2025-'.$n], range(10000, 10063)
        ));
        $this->assertSame('MP-2025-10064', $service->create(['application_no' => 'MP-2025-9999'])->application_no);
    }

    public function test_mining_number_does_not_retry_an_unrelated_unique_constraint(): void
    {
        DB::statement('CREATE UNIQUE INDEX test_unique_status ON mining_applications(status)');
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        app(MiningReplacement::class)->create(['application_no' => 'MP-2026-0002', 'status' => 'draft']);
    }

    public function test_replacement_review_protects_the_new_plan_and_lease_and_blocks_stale_child_restore(): void
    {
        $this->webFixtures();
        $this->purgeFixtures();
        DB::statement('ALTER TABLE lease_applications ADD COLUMN master_project_id integer');
        DB::statement('ALTER TABLE master_projects ADD COLUMN current_stage text');
        DB::statement('ALTER TABLE master_projects ADD COLUMN current_stage_record_id integer');
        DB::statement('ALTER TABLE master_projects ADD COLUMN completed_at text');
        DB::table('lease_applications')->update(['master_project_id' => 1]);
        DB::table('environment_projects')->update(['mining_application_id' => null]);
        DB::table('master_projects')->insert(['id' => 1, 'lease_application_id' => 1, 'mining_application_id' => 1, 'environment_project_id' => 1, 'ppt_application_id' => 1, 'current_stage' => 'ppt']);
        DB::table('pipeline_movements')->insert(['master_project_id' => 1, 'from_department' => 'mining', 'to_department' => 'environment', 'action_type' => 'Forward_Transfer']);
        $this->change('mining', 'trash', 7);
        $stale = $this->trash->plan('ppt', 1, 'restore');
        $service = app(MiningReplacement::class);
        $new = $service->create(['lease_application_id'=>1, 'application_no'=>'MP-NEW', 'status'=>'draft']);
        $review = $service->review($new);
        $this->assertSame('A1', $review['old']);
        $this->assertSame($new->id, DB::table('master_projects')->value('mining_application_id'));
        $this->assertNull(DB::table('master_projects')->value('environment_project_id'));
        $this->assertNull(DB::table('master_projects')->value('ppt_application_id'));
        $this->get('/deleted-applications?module=ppt')->assertOk()->assertSee('MP-NEW')->assertDontSee('Restore group');
        $this->get('/deleted-applications/mining/1/restore')->assertOk()->assertSee('cannot be restored');
        $this->post('/deleted-applications/ppt/1/restore', ['reason'=>'stale', 'confirm'=>1,'token'=>$stale['token']])->assertStatus(409);
        foreach (['lease','mining','environment','ppt','mining'] as $i=>$type) {
            $link = ['application_type'=>$type, 'application_id'=>$i===4 ? $new->id : 1];
            foreach (['application_payments','payment_receipts','application_gst'] as $table) {
                DB::table($table)->insert(['id'=>$i+1]+$link);
            }
            foreach (['proforma','tax','taxbill'] as $invoice) {
                DB::table('issued_invoices')->insert(['source'=>'receipt', 'receipt_id'=>$i+1]);
            }
        }
        $preview = $this->get($review['url'])->assertOk()->assertSee('Keep in Trash')->assertSee('MP-NEW')->assertSee('7 applications affected');
        $this->assertStringContainsString('resume='.$new->id, $preview->viewData('backUrl'));
        $this->assertSame(7, $this->trash->events()->where('in_trash', true)->count());
        $this->assertCount(9,$preview->viewData('impact')['records']['issued_invoices']);
        $this->delete('/deleted-applications/mining/1/purge', ['reason'=>'replace','confirm'=>1,'reference'=>'1','token'=>$preview->viewData('token')])->assertRedirect();
        foreach (['application_payments','payment_receipts','application_gst'] as $table) {
            $this->assertSame([1,5],DB::table($table)->orderBy('id')->pluck('id')->all());
        }
        $this->assertSame([1,5], DB::table('issued_invoices')->distinct()->orderBy('receipt_id')->pluck('receipt_id')->all());
        $this->assertSame($new->id, DB::table('mining_applications')->sole()->id);
        $this->assertNull(DB::table('lease_applications')->sole()->deleted_at);
        $this->assertSame(0, DB::table('environment_projects')->count());
        $this->assertSame(0, DB::table('ppt_applications')->count());
    }

    public function test_other_lease_and_revisions_do_not_replace_a_trashed_mining_plan(): void
    {
        $this->change('mining','trash',7);
        DB::table('lease_applications')->insert(['id'=>2,'application_no'=>'L2']);
        $service = app(MiningReplacement::class);
        $new = $service->create(['lease_application_id'=>2, 'application_no'=>'MP-OTHER', 'status'=>'draft']);
        $this->assertNull($service->review($new));
        $revision = $service->create(['parent_plan_id'=>2,'lease_application_id'=>2,'application_no'=>'MP-REV','status'=>'draft']);
        $this->assertNull($service->review($revision));
        $this->get('/deleted-applications/mining/1/purge?replacement='.$new->id)->assertNotFound();
        $this->change('mining','restore',7);
    }

    public function test_non_super_admin_cannot_review_or_purge_a_replaced_plan(): void
    {
        $this->change('mining','trash',7);
        $this->loginAsRole('Admin');
        $service = app(MiningReplacement::class);
        $new = $service->create(['lease_application_id'=>1,'application_no'=>'MP-NEW','status'=>'draft']);
        $this->assertNull($service->review($new));
        $this->get('/deleted-applications/mining/1/purge?replacement='.$new->id)->assertForbidden();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->create(['lease_application_id'=>1, 'application_no'=>'MP-DUPLICATE', 'status'=>'draft']);
    }

    public function test_payment_step_receipts_and_invoices_survive_trash_and_restore_without_duplicates(): void
    {
        $this->purgeFixtures();
        DB::statement('CREATE TABLE bank_accounts (id integer primary key, is_default integer)');
        $fields = [
            'mining_applications' => 'customer_id integer,product_value numeric,paid_amount numeric,pending_amount numeric,payment_status text',
            'application_gst' => 'sgst_rate numeric,cgst_rate numeric',
            'payment_receipts' => 'receipt_number text,customer_id integer,amount_paid numeric,gst_amount numeric default 0,balance_due numeric,previous_paid numeric,payment_mode text,bank_account_id integer,transaction_date text,notes text,branch_id integer,created_by integer,deleted_at text,created_at text,updated_at text',
            'issued_invoices' => 'invoice_type text,fy text,seq integer,invoice_no text,customer_id integer,invoice_date text,created_by integer,created_at text,updated_at text,signature text',
        ];
        foreach ($fields as $table => $columns) {
            foreach (explode(',', $columns) as $column) {
                DB::statement("ALTER TABLE $table ADD COLUMN $column");
            }
        }
        $plan = MiningApplication::findOrFail(1);
        $plan->update(['customer_id'=>9,'product_value'=>100,'paid_amount'=>40,'pending_amount'=>60,'payment_status'=>'partial']);
        $this->assertSame(0, PaymentReceipt::count());
        $plan->update(['status'=>'submitted']);
        $this->assertSame(1, PaymentReceipt::count());
        $this->assertEqualsCanonicalizing(InvoiceNumbering::TYPES, DB::table('issued_invoices')->pluck('invoice_type')->all());
        $plan->update(['paid_amount'=>100,'pending_amount'=>0,'payment_status'=>'paid']);
        $this->assertSame(2, PaymentReceipt::count());
        $this->assertEquals(100, PaymentReceipt::sum('amount_paid'));
        $numbers = DB::table('issued_invoices')->orderBy('id')->pluck('invoice_no')->all();
        $this->assertCount(6,$numbers);
        DB::table('payment_receipts')->insert(['application_type'=>'general','amount_paid'=>80]);
        DB::table('payment_receipts')->insert(['application_type'=>'ec','application_id'=>1,'amount_paid'=>25]);
        DB::table('payment_receipts')->insert(['application_type'=>'ec_certificate','application_id'=>1,'amount_paid'=>25]);
        $this->change('mining','trash',7);
        $this->assertEquals(80,PaymentReceipt::sum('amount_paid'));
        $this->assertSame(5, DB::table('payment_receipts')->count());
        $this->change('mining','restore',7);
        AutoInvoice::catchUp($plan);
        $this->assertEquals(230,PaymentReceipt::sum('amount_paid'));
        $this->assertSame($numbers,DB::table('issued_invoices')->orderBy('id')->pluck('invoice_no')->all());
        $this->change('mining','trash',7);
        $this->change('mining','purge',7);
        $this->assertSame(0,DB::table('issued_invoices')->count());
        $this->assertSame('general',DB::table('payment_receipts')->sole()->application_type);
    }

    public function test_tracking_invoice_uses_exact_application_keys_and_blocks_shared_records(): void
    {
        $this->purgeFixtures();
        $this->change('mining','trash',7);
        $table = DB::table('issued_invoices');
        foreach ([['lease_1'], ['mining_1','env_1'], ['lease_1','ppt_1']] as $keys) {
            $table->insert(['source'=>'tracking', 'snapshot'=>json_encode(['application_keys'=>$keys])]);
        }
        $plan = $this->trash->plan('mining',1,'purge');
        $this->assertStringContainsString('shared',implode(' ', $plan['blocks']));
        $this->assertSame([2],$plan['impact']['records']['issued_invoices']);
        DB::table('issued_invoices')->where('id',3)->delete();
        $this->change('mining','purge',7);
        $this->assertSame(1,$table->sole()->id);
    }
}
