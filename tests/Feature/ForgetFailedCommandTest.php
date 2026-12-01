<?php

namespace Laravel\Horizon\Tests\Feature;

use Exception;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\JobPayload;
use Laravel\Horizon\Tests\IntegrationTest;

class ForgetFailedCommandTest extends IntegrationTest
{
    protected function setUp(): void
    {
        parent::setUp();

        $path = database_path('database.sqlite');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        if (! file_exists($path)) {
            touch($path);
        }

        DB::purge('sqlite');

        Schema::connection('sqlite')->dropIfExists('failed_jobs');

        Schema::connection('sqlite')->create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function test_forget_all_deletes_failed_jobs_whose_payload_has_expired()
    {
        $repository = $this->app->make(JobRepository::class);

        foreach ([1, 2] as $id) {
            $this->storeFailedJob($repository, $id);
            Redis::connection('horizon')->del($id);
        }

        $this->assertSame(2, $repository->totalFailed());
        $this->assertCount(0, $repository->getFailed());
        $this->assertSame(2, $repository->countRecentlyFailed());
        $this->assertSame(2, $this->app['queue.failer']->count());

        $this->artisan('horizon:forget', ['--all' => true])
            ->expectsOutputToContain('2 failed jobs deleted successfully!')
            ->assertSuccessful();

        $this->assertSame(0, $repository->totalFailed());
        $this->assertSame(0, $repository->countRecentlyFailed());
        $this->assertSame(0, $this->app['queue.failer']->count());
    }

    public function test_forget_all_deletes_every_expired_failed_job_index_page()
    {
        $repository = $this->app->make(JobRepository::class);

        foreach (range(1, 51) as $id) {
            $this->storeFailedJob($repository, $id);
            Redis::connection('horizon')->del($id);
        }

        $this->assertSame(51, $repository->totalFailed());
        $this->assertCount(0, $repository->getFailed());

        $this->artisan('horizon:forget', ['--all' => true])
            ->expectsOutputToContain('51 failed jobs deleted successfully!')
            ->assertSuccessful();

        $this->assertSame(0, $repository->totalFailed());
        $this->assertSame(0, $repository->countRecentlyFailed());
        $this->assertSame(0, $this->app['queue.failer']->count());
    }

    /**
     * Store a failed job in Horizon and in the failed-job provider.
     *
     * @param  \Laravel\Horizon\Contracts\JobRepository  $repository
     * @param  int  $id
     * @return void
     */
    protected function storeFailedJob(JobRepository $repository, $id)
    {
        $payload = json_encode([
            'id' => $id,
            'uuid' => (string) $id,
            'displayName' => 'foo',
        ]);

        $repository->failed(new Exception('Failed Job'), 'redis', 'default', new JobPayload($payload));

        $this->app['queue.failer']->log('redis', 'default', $payload, new Exception('Failed Job'));
    }
}
