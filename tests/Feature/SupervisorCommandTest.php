<?php

namespace Laravel\Horizon\Tests\Feature;

use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\MasterSupervisor;
use Laravel\Horizon\Supervisor;
use Laravel\Horizon\SupervisorFactory;
use Laravel\Horizon\SupervisorOptions;
use Laravel\Horizon\Tests\Feature\Fixtures\FakeSupervisorFactory;
use Laravel\Horizon\Tests\IntegrationTest;

class SupervisorCommandTest extends IntegrationTest
{
    public function test_supervisor_command_can_start_supervisor_monitoring()
    {
        $this->app->instance(SupervisorFactory::class, $factory = new FakeSupervisorFactory);
        $this->artisan('horizon:supervisor', ['name' => 'foo', 'connection' => 'redis']);

        $this->assertTrue($factory->supervisor->monitoring);
        $this->assertTrue($factory->supervisor->working);
    }

    public function test_supervisor_command_can_start_paused_supervisors()
    {
        $this->app->instance(SupervisorFactory::class, $factory = new FakeSupervisorFactory);
        $this->artisan('horizon:supervisor', ['name' => 'foo', 'connection' => 'redis', '--paused' => true]);

        $this->assertFalse($factory->supervisor->working);
    }

    public function test_supervisor_command_can_set_process_niceness()
    {
        $this->app->instance(SupervisorFactory::class, $factory = new FakeSupervisorFactory);
        $this->artisan('horizon:supervisor', ['name' => 'foo', 'connection' => 'redis', '--nice' => 10]);

        $this->assertSame(10, $this->myNiceness());
    }

    private function myNiceness()
    {
        $pid = getmypid();

        return (int) trim(shell_exec("ps -p {$pid} -o nice="));
    }

    public function test_supervisor_status_command_does_not_match_partial_names()
    {
        $repository = $this->app->make(SupervisorRepository::class);

        $bulk = new Supervisor(new SupervisorOptions(MasterSupervisor::name().':bulk-mail', 'redis'));
        $bulk->working = false;
        $repository->update($bulk);

        $this->artisan('horizon:supervisor-status', ['name' => 'mail'])->assertExitCode(1);

        $repository->update(new Supervisor(new SupervisorOptions(MasterSupervisor::name().':mail', 'redis')));

        $this->artisan('horizon:supervisor-status', ['name' => 'mail'])->expectsOutputToContain('mail is running');
        $this->artisan('horizon:supervisor-status', ['name' => 'bulk-mail'])->expectsOutputToContain('bulk-mail is paused');
        $this->artisan('horizon:supervisor-status', ['name' => MasterSupervisor::name().':mail'])->expectsOutputToContain('mail is running');
    }

    public function test_pause_and_continue_supervisor_commands_do_not_match_partial_names()
    {
        $this->app->make(SupervisorRepository::class)->update(
            new Supervisor(new SupervisorOptions(MasterSupervisor::name().':bulk-mail', 'redis'))
        );

        pcntl_async_signals(true);
        $signals = [];

        foreach ([SIGUSR2, SIGCONT] as $signal) {
            pcntl_signal($signal, function ($signal) use (&$signals) {
                $signals[] = $signal;
            });
        }

        try {
            $this->artisan('horizon:pause-supervisor', ['name' => 'mail'])->assertExitCode(1);
            $this->artisan('horizon:continue-supervisor', ['name' => 'mail'])->assertExitCode(1);
            $this->assertSame([], $signals);

            $this->artisan('horizon:pause-supervisor', ['name' => 'bulk-mail'])->assertExitCode(0);
            $this->artisan('horizon:continue-supervisor', ['name' => 'bulk-mail'])->assertExitCode(0);
            $this->assertSame([SIGUSR2, SIGCONT], $signals);
        } finally {
            pcntl_signal(SIGUSR2, SIG_DFL);
            pcntl_signal(SIGCONT, SIG_DFL);
        }
    }
}
