<?php

namespace Laravel\Horizon\Tests\Feature;

use ErrorException;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\MasterSupervisor;
use Laravel\Horizon\SupervisorOptions;
use Laravel\Horizon\Tests\IntegrationTest;
use LogicException;
use Mockery;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use RedisException;
use RuntimeException;

class TerminationWithoutRedisTest extends IntegrationTest
{
    public function test_master_exits_when_redis_cannot_be_resolved_during_termination()
    {
        $this->bindUnreachableRepositories($this->nameResolutionFailure());

        $master = new Fakes\MasterSupervisorWithFakeExit;
        $master->working = true;

        $master->terminate();

        $this->assertTrue($master->exited);
    }

    #[RequiresPhpExtension('redis')]
    public function test_master_exits_when_phpredis_connection_is_refused_during_termination()
    {
        $this->bindUnreachableRepositories(new RedisException('Connection refused'));

        $master = new Fakes\MasterSupervisorWithFakeExit;
        $master->working = true;

        $master->terminate();

        $this->assertTrue($master->exited);
    }

    public function test_master_falls_back_to_the_local_supervisor_timeout_when_redis_is_unavailable()
    {
        $this->bindUnreachableRepositories($this->nameResolutionFailure());

        $stuck = new class
        {
            public $name = 'stuck';

            public $options;

            public function terminate()
            {
                //
            }

            public function isRunning()
            {
                return true;
            }
        };
        $stuck->options = new SupervisorOptions('name', 'redis', timeout: 1);

        $master = new Fakes\MasterSupervisorWithFakeExit;
        $master->working = true;
        $master->supervisors = collect([$stuck]);

        $startedAt = microtime(true);
        $master->terminate();

        $this->assertTrue($master->exited);
        $this->assertGreaterThanOrEqual(1, microtime(true) - $startedAt);
        $this->assertLessThan(5, microtime(true) - $startedAt);
    }

    public function test_master_exits_when_redis_is_lost_while_clearing_the_fast_termination_flag()
    {
        config(['horizon.fast_termination' => true]);

        $cache = Mockery::mock(CacheFactory::class);
        $cache->shouldReceive('forget')->with('horizon:terminate:wait')->andThrow($this->nameResolutionFailure());
        $this->app->instance(CacheFactory::class, $cache);

        $master = new Fakes\MasterSupervisorWithFakeExit;
        $master->working = true;
        $master->persist();

        $master->terminate();

        $this->assertTrue($master->exited);
    }

    public function test_master_does_not_hide_errors_unrelated_to_redis_during_termination()
    {
        $repository = Mockery::mock(SupervisorRepository::class);
        $repository->shouldReceive('longestActiveTimeout')->andThrow(new LogicException('not a connection problem'));
        $this->app->instance(SupervisorRepository::class, $repository);

        $master = new Fakes\MasterSupervisorWithFakeExit;
        $master->working = true;

        try {
            $master->terminate();
            $this->fail('The unrelated exception was swallowed.');
        } catch (LogicException $e) {
            $this->assertSame('not a connection problem', $e->getMessage());
            $this->assertFalse($master->exited);
        }
    }

    public function test_supervisor_exits_when_redis_cannot_be_resolved_during_termination()
    {
        $this->bindUnreachableRepositories($this->nameResolutionFailure());

        $supervisor = new Fakes\SupervisorWithFakeExit($this->supervisorOptions());
        $supervisor->working = true;

        $supervisor->terminate();

        $this->assertTrue($supervisor->exited);
    }

    public function test_supervisor_waits_for_workers_when_the_fast_termination_flag_cannot_be_read()
    {
        config(['horizon.fast_termination' => true]);

        $cache = Mockery::mock(CacheFactory::class);
        $cache->shouldReceive('get')->with('horizon:terminate:wait')->andThrow($this->nameResolutionFailure());
        $this->app->instance(CacheFactory::class, $cache);

        $supervisor = new Fakes\SupervisorWithFakeExit($this->supervisorOptions());

        $method = new \ReflectionMethod($supervisor, 'shouldWait');
        $method->setAccessible(true);

        // Without being able to read the flag we stay conservative and wait for workers.
        $this->assertTrue($method->invoke($supervisor));
    }

    /**
     * Make every repository call used while terminating fail like a lost connection.
     */
    protected function bindUnreachableRepositories(RuntimeException|RedisException $failure): void
    {
        $supervisors = Mockery::mock(SupervisorRepository::class);
        $supervisors->shouldReceive('longestActiveTimeout')->andThrow($failure);
        $supervisors->shouldReceive('forget')->andThrow($failure);
        $this->app->instance(SupervisorRepository::class, $supervisors);

        $masters = Mockery::mock(MasterSupervisorRepository::class);
        $masters->shouldReceive('forget')->andThrow($failure);
        $this->app->instance(MasterSupervisorRepository::class, $masters);
    }

    /**
     * The exception chain seen in production when Docker DNS stopped resolving Redis.
     */
    protected function nameResolutionFailure(): RuntimeException
    {
        return new RuntimeException(
            'Connection failed',
            0,
            new ErrorException('Redis::connect(): php_network_getaddresses: getaddrinfo for redis failed: Temporary failure in name resolution')
        );
    }

    protected function supervisorOptions(): SupervisorOptions
    {
        return new SupervisorOptions(MasterSupervisor::name().':name', 'redis');
    }
}
