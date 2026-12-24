<?php

namespace Laravel\Horizon\Tests\Unit;

use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Queue\Jobs\RedisJob;
use Laravel\Horizon\Events\JobDeleted;
use Laravel\Horizon\Listeners\UpdateJobMetrics;
use Laravel\Horizon\LuaScripts;
use Laravel\Horizon\Repositories\RedisMetricsRepository;
use Laravel\Horizon\Stopwatch;
use Laravel\Horizon\Tests\UnitTest;
use Mockery;

class UpdateJobMetricsTest extends UnitTest
{
    public function test_default_repository_records_both_metrics_in_one_command()
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('eval')->once()->with(
            LuaScripts::updateMetrics(), 4, 'queue:default', 'measured_queues', 'job:Example', 'measured_jobs', '1.5'
        );
        $redis = Mockery::mock(RedisFactory::class);
        $redis->shouldReceive('connection')->once()->with('horizon')->andReturn($connection);

        $this->recordMetrics(new RedisMetricsRepository($redis));
    }

    public function test_custom_repository_still_receives_individual_increments()
    {
        $metrics = Mockery::mock(RedisMetricsRepository::class);
        $metrics->shouldReceive('incrementQueue')->once()->with('default', 1.5);
        $metrics->shouldReceive('incrementJob')->once()->with('Example', 1.5);

        $this->recordMetrics($metrics);
    }

    private function recordMetrics($metrics)
    {
        $watch = Mockery::mock(Stopwatch::class);
        $watch->shouldReceive('check')->once()->with('abc')->andReturn(1.5);
        $watch->shouldReceive('forget')->once()->with('abc');

        $job = Mockery::mock(RedisJob::class);
        $job->shouldReceive('hasFailed')->andReturn(false);
        $job->shouldReceive('getQueue')->andReturn('default');

        (new UpdateJobMetrics($metrics, $watch))->handle(
            new JobDeleted($job, '{"id":"abc","displayName":"Example"}')
        );

        $this->addToAssertionCount(Mockery::getContainer()->mockery_getExpectationCount());
    }
}
