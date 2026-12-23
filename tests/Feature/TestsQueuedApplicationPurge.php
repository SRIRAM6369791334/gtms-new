<?php

namespace Tests\Feature;

use App\Jobs\RemoveApplicationFiles;
use App\Services\ApplicationPurge;
use App\Services\ApplicationTrash;
use App\Services\PurgeStorage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

trait TestsQueuedApplicationPurge
{
    private function purgeFixtures(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'gtms-purge-'.Str::uuid();
        $this->app->usePublicPath($root.DIRECTORY_SEPARATOR.'public');
        $this->app->useStoragePath($root.DIRECTORY_SEPARATOR.'storage');
        File::ensureDirectoryExists(public_path('uploads'));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
        config(['queue.default' => 'database', 'queue.purge_upload_mount' => false]);
        $tables = ['application_handlers', 'application_payments', 'application_gst', 'payment_receipts',
            'issued_invoices', 'project_flows', 'mineral_stockpiles', 'quotations', 'quotation_items',
            'lease_documents', 'lease_application_land_parcels', 'lease_application_minerals', 'lease_survey_numbers', 'mimas_credentials',
            'mining_documents', 'mining_application_minerals', 'mining_boundary_points', 'mining_production_schedules',
            'environment_documents', 'environmental_documents', 'ppt_documents', 'ppt_application_land_parcels', 'ppt_agendas',
            'ec_certificate_documents', 'ec_compliance_documents', 'dgps_documents', 'dgps_points', 'drone_documents',
            'drone_survey_extractions', 'drone_survey_flights', 'nabet_documents', 'nabet_activity_logs',
            'nabet_assessment_records', 'nabet_nc_records', 'nabet_employees', 'nabet_payment_records',
            'nabet_invoices', 'nabet_invoice_items', 'nabet_invoice_documents'];
        foreach ($tables as $table) {
            DB::statement("CREATE TABLE $table (id integer primary key,module text,agenda_pdf text,mom_pdf text,application_type text,application_id integer,flowable_type text,flowable_id integer,drone_survey_id integer,file_path text,source text,snapshot text,receipt_id integer,lease_application_id integer,mining_application_id integer,environment_project_id integer,ppt_application_id integer,ec_certificate_id integer,ec_compliance_id integer,dgps_survey_id integer,nabet_application_id integer,seal_image_path text)");
        }
    }

    private function documents(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $path = "uploads/doc-$i.pdf";
            file_put_contents(public_path($path), "fixture $i");
            DB::table('drone_documents')->insert(['drone_survey_id' => 1, 'file_path' => $path]);
        }
    }

    private function progress(): object
    {
        return DB::table('application_purges')->sole();
    }

    public static function allModules(): array
    {
        return [
            ['lease', 'approved', 8], ['mining', 'scrutiny', 7], ['environment', 'completed', 6],
            ['ppt', 'validated', 1], ['dgps', 'in_progress', 2], ['drone', 'deliverables_ready', 1],
            ['ec_certificate', 'active', 2], ['ec_compliance', 'uploaded_to_parivesh', 1], ['nabet', 'accredited', 1],
        ];
    }

    #[DataProvider('allModules')]
    public function test_any_trashed_status_can_be_purged(string $module, string $status, int $count): void
    {
        $this->purgeFixtures();
        Queue::fake();
        [$model] = ApplicationTrash::TYPES[$module];
        $field = in_array($module, ['dgps', 'drone']) ? 'survey_status' : 'status';
        DB::table((new $model)->getTable())->update([$field => $status]);
        $this->change($module, 'trash', $count);
        $this->change($module, 'purge', $count);
        $this->assertSame($count, DB::table('application_trash_events')->where('purge_id', $this->progress()->id)->count());
        $this->assertNull($model::withTrashed()->find(1));
        Queue::assertNothingPushed();
    }

    public function test_approved_purge_form_and_progress_require_super_admin(): void
    {
        $this->purgeFixtures();
        Queue::fake();
        DB::statement('CREATE TABLE permissions (id integer primary key,name text,guard_name text)');
        DB::statement('CREATE TABLE notifications (id integer primary key,notifiable_id integer,notifiable_type text,read_at text,created_at text)');
        DB::statement('ALTER TABLE master_projects ADD COLUMN deleted_at text');
        DB::statement('ALTER TABLE master_projects ADD COLUMN pipeline_status text');
        DB::table('drone_surveys')->update(['survey_status' => 'approved']);
        $this->documents(1);
        $this->change('drone', 'trash', 1);
        $url = '/deleted-applications/drone/1/purge';
        $this->get('/deleted-applications')->assertOk()->assertSee('Permanent delete');
        $this->get('/deleted-applications?module=drone')->assertOk()->assertSee('Permanent delete');
        $preview = $this->get($url)->assertOk()->assertSee('1 distinct file');
        $fields = ['reason' => 'fixture', 'confirm' => 1, 'token' => $preview->viewData('token')];
        $this->delete($url, $fields)->assertSessionHasErrors('reference');
        $this->assertFileExists(public_path('uploads/doc-1.pdf'));
        $this->delete($url, $fields + ['reference' => '1'])->assertRedirect();
        $this->get('/deleted-applications?history=1')->assertOk()->assertSee('Queued');
        $id = $this->progress()->id;
        $endpoint = '/deleted-applications/progress?ids[]='.$id;
        $this->getJson($endpoint)->assertOk()->assertSee('1 pending');
        (new RemoveApplicationFiles($id))->handle(new PurgeStorage, new ApplicationPurge);
        $this->getJson($endpoint)->assertOk()->assertSee('Complete')->assertSee('1 removed');
        foreach (['Admin', 'Officer'] as $role) {
            $this->loginAsRole($role);
            $this->getJson($endpoint)->assertForbidden();
            $this->get($url)->assertForbidden();
            $this->delete($url, $fields + ['reference' => '1'])->assertForbidden();
        }
    }

    public function test_linked_active_record_blocks_purge_even_for_completed_parent(): void
    {
        $this->purgeFixtures();
        DB::table('dgps_surveys')->update(['survey_status' => 'completed']);
        $this->change('dgps', 'trash', 2);
        DB::table('drone_surveys')->insert(['id' => 2, 'dgps_survey_id' => 1, 'survey_status' => 'draft']);
        $plan = $this->trash->plan('dgps', 1, 'purge');
        $this->assertNotEmpty($plan['blocks']);
        $this->assertSame(2, DB::table('drone_surveys')->count());
    }

    public function test_real_database_queue_processes_120_documents_in_twelve_jobs(): void
    {
        $this->purgeFixtures();
        $this->freezeTime();
        (require database_path('migrations/0001_01_01_000002_create_jobs_table.php'))->up();
        config(['queue.connections.database.connection' => 'trash_test']);
        $this->documents(120);
        $this->change('drone', 'trash', 1);
        $this->assertFileExists(public_path('uploads/doc-1.pdf'));
        $this->change('drone', 'purge', 1);
        $this->assertFileDoesNotExist(public_path('uploads/doc-1.pdf'));
        $this->assertSame(120, DB::table('application_file_removals')->count());
        $this->assertCount(120, File::files(storage_path('app/private/application-purges')));
        $this->assertSame(0, $this->progress()->removed);
        file_put_contents(public_path('uploads/doc-1.pdf'), 'replacement');
        $queue = Queue::connection('database');
        for ($i = 1; $i <= 12; $i++) {
            $job = $queue->pop(RemoveApplicationFiles::QUEUE);
            $this->assertNotNull($job);
            $job->fire();
            $this->assertSame(10 * $i, $this->progress()->removed);
            $this->assertNull($queue->pop(RemoveApplicationFiles::QUEUE));
            $this->travel(2)->seconds();
        }
        $this->assertSame('replacement', file_get_contents(public_path('uploads/doc-1.pdf')));
        $this->assertSame(0, DB::table('application_file_removals')->count());
        $this->assertCount(0, File::files(storage_path('app/private/application-purges')));
        $this->assertNull($this->progress()->next_run_at);
        $this->assertSame(0, $queue->size(RemoveApplicationFiles::QUEUE));
    }

    public function test_interrupted_staging_is_recovered(): void
    {
        $this->purgeFixtures();
        $this->documents(1);
        $storage = new PurgeStorage;
        $path = 'uploads/doc-1.pdf';
        $storage->stage([$path => $storage->identity($path)], (string) Str::uuid());
        $this->assertFileDoesNotExist(public_path($path));
        $this->travel(6)->minutes();
        (new PurgeStorage)->recoverInterrupted();
        $this->assertSame('fixture 1', file_get_contents(public_path($path)));
    }

    public function test_rollback_restores_public_path_and_does_not_enqueue(): void
    {
        $this->purgeFixtures();
        Queue::fake();
        $this->documents(2);
        $this->change('drone', 'trash', 1);
        DB::statement("CREATE TRIGGER fail_stage BEFORE INSERT ON application_file_removals BEGIN SELECT RAISE(ABORT,'manifest failed'); END");
        try {
            $this->change('drone', 'purge', 1);
            $this->fail('Expected failure');
        } catch (QueryException $e) {
            $this->assertStringContainsString('manifest failed', $e->getMessage());
        }
        $this->assertFileExists(public_path('uploads/doc-1.pdf'));
        $this->assertSame(2, DB::table('drone_documents')->count());
        $this->assertSame(0, DB::table('application_purges')->count());
        Queue::assertNothingPushed();
    }

    public function test_shared_files_block_and_changed_or_relinked_files_are_never_unlinked(): void
    {
        $this->purgeFixtures();
        Queue::fake();
        $this->documents(3);
        $this->change('drone', 'trash', 1);
        DB::table('lease_documents')->insert(['lease_application_id' => 1, 'file_path' => 'uploads/doc-1.pdf']);
        $this->assertNotEmpty($this->trash->plan('drone', 1, 'purge')['blocks']);
        DB::table('lease_documents')->delete();
        unlink(public_path('uploads/doc-3.pdf'));
        $this->change('drone', 'purge', 1);
        $this->assertSame(1, $this->progress()->missing);
        DB::table('lease_documents')->insert(['lease_application_id' => 1, 'file_path' => 'uploads/doc-1.pdf']);
        $entry = DB::table('application_file_removals')->where('path', 'uploads/doc-2.pdf')->first();
        file_put_contents(storage_path('app/private/application-purges/'.$entry->staged_name), 'different file');
        $job = new RemoveApplicationFiles($this->progress()->id);
        $job->handle(new PurgeStorage, new ApplicationPurge);
        $job->handle(new PurgeStorage, new ApplicationPurge);
        $this->assertSame(2, $this->progress()->failed);
        $this->assertSame(0, $this->progress()->removed);
        $this->assertCount(2, File::files(storage_path('app/private/application-purges')));
    }

    public function test_recovery_and_three_delayed_retries(): void
    {
        $this->purgeFixtures();
        Queue::fake();
        $this->documents(1);
        $this->change('drone', 'trash', 1);
        $this->change('drone', 'purge', 1);
        $this->travel(6)->minutes();
        RemoveApplicationFiles::recover();
        Queue::assertPushedOn('application-deletions', RemoveApplicationFiles::class);
        Queue::assertPushed(RemoveApplicationFiles::class, 2);
        $job = new RemoveApplicationFiles($this->progress()->id);
        $storage = new class extends PurgeStorage
        {
            public function unlinkStaged(object $item): bool
            {
                throw new \RuntimeException('Simulated storage outage');
            }
        };
        foreach ([10, 30, 90] as $seconds) {
            $job->handle($storage, new ApplicationPurge);
            $this->assertSame(0, $this->progress()->failed);
            $this->travel($seconds + 1)->seconds();
        }
        $job->handle(new PurgeStorage,new ApplicationPurge);
        $this->assertSame(1,$this->progress()->removed);
    }
}
