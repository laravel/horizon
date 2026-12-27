<?php

namespace Laravel\Horizon\Tests\Feature;

use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Support\Facades\Queue;
use Laravel\Horizon\Stopwatch;
use Laravel\Horizon\Tests\IntegrationTest;
use RuntimeException;

class JobTimerCleanupTest extends IntegrationTest
{
    public function test_releasing_forgets_only_the_current_timer_and_allows_a_new_attempt()
    {
        $watch = app(Stopwatch::class);
        $first = Queue::push(new Jobs\BasicJob);
        $second = Queue::push(new Jobs\BasicJob);
        $job = Queue::pop();
        $other = Queue::pop();

        $this->assertSame([$first, $second], array_keys($watch->timers));
        $job->release(0);
        $this->assertSame([$second], array_keys($watch->timers));
        $next = Queue::pop();
        $this->assertSame(2, $next->attempts());
        $this->assertSame([$second, $first], array_keys($watch->timers));
        $next->delete();
        $other->delete();
        $this->assertSame([], $watch->timers);
    }

    public function test_raw_redis_payloads_use_the_same_timer_key_on_failure_and_reservation()
    {
        $watch = app(Stopwatch::class);
        Queue::push(new Jobs\BasicJob);
        $original = Queue::pop();
        $payload = json_decode($original->getRawBody(), true);
        $original->delete();

        $payload['uuid'] = 'raw-job-uuid';
        $payload['id'] = 'other-redis-id';
        Queue::pushRaw(json_encode($payload));
        $job = Queue::pop();

        $this->assertSame('other-redis-id', $job->getJobId());
        $this->assertArrayHasKey($payload['uuid'], $watch->timers);
        $job->fail(new RuntimeException('failed'));

        $this->assertSame([], $watch->timers);
    }

    public function test_failure_forgets_the_payload_uuid()
    {
        $watch = app(Stopwatch::class);
        $id = Queue::push(new Jobs\BasicJob);
        $job = Queue::pop();
        $this->assertArrayHasKey($id, $watch->timers);
        $job->fail(new RuntimeException('failed'));

        $this->assertSame([], $watch->timers);
    }

    public function test_exception_forgets_the_payload_uuid_before_release()
    {
        $watch = app(Stopwatch::class);
        $id = Queue::push(new Jobs\BasicJob);
        $job = Queue::pop();
        $this->assertArrayHasKey($id, $watch->timers);
        event(new JobExceptionOccurred('redis', $job, new RuntimeException('retry')));

        $this->assertSame([], $watch->timers);
        $job->release(60);
    }
}
