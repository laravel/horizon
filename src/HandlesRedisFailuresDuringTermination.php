<?php

namespace Laravel\Horizon;

use Closure;
use Illuminate\Support\Str;
use Predis\Connection\ConnectionException;
use Predis\Connection\Resource\Exception\StreamInitException;
use RedisClusterException;
use RedisException;

trait HandlesRedisFailuresDuringTermination
{
    /**
     * Allow shutdown to proceed if the Redis connection is unavailable.
     *
     * @param  \Closure  $callback
     * @param  mixed  $fallback
     * @return mixed
     */
    protected function withRedisFallback(Closure $callback, $fallback = null)
    {
        try {
            return $callback();
        } catch (ConnectionException|StreamInitException $e) {
            return value($fallback);
        } catch (RedisException|RedisClusterException $e) {
            // PhpRedis uses the same exception type for command and connection errors.
            if (! Str::contains($e->getMessage(), [
                'getaddrinfo', 'connection refused', 'connection timed out', 'connection reset',
                'connection closed', 'connection lost', 'went away', 'read error on connection',
                'broken pipe', 'no route to host', 'network is unreachable', 'socket',
                "can't communicate with any node", "couldn't map cluster keyspace",
            ], ignoreCase: true)) {
                throw $e;
            }

            return value($fallback);
        }
    }
}
