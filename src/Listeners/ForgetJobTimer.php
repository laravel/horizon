<?php

namespace Laravel\Horizon\Listeners;

use Illuminate\Queue\Jobs\RedisJob;
use Laravel\Horizon\Events\JobReleased;
use Laravel\Horizon\Stopwatch;

class ForgetJobTimer
{
    /**
     * The stopwatch instance.
     *
     * @var \Laravel\Horizon\Stopwatch
     */
    public $watch;

    /**
     * Create a new listener instance.
     *
     * @param  \Laravel\Horizon\Stopwatch  $watch
     * @return void
     */
    public function __construct(Stopwatch $watch)
    {
        $this->watch = $watch;
    }

    /**
     * Handle the event.
     *
     * @param  \Illuminate\Queue\Events\JobExceptionOccurred|\Illuminate\Queue\Events\JobFailed|\Laravel\Horizon\Events\JobReleased  $event
     * @return void
     */
    public function handle($event)
    {
        if ($event instanceof JobReleased) {
            $this->watch->forget($event->payload->id());

            return;
        }

        // Match the key used by StartTimingJob for raw Redis payloads.
        $job = $event->job;
        $uuid = $job instanceof RedisJob ? $job->uuid() : null;

        $this->watch->forget($uuid ?? $job->getJobId());
    }
}
