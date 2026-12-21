<?php

namespace Laravel\Horizon;

use ErrorException;
use RedisException;
use Throwable;

trait ToleratesRedisFailuresDuringTermination
{
    /**
     * Run the given callback, falling back when Redis cannot be reached.
     *
     * Terminating must not depend on Redis being reachable. If the connection is
     * lost while shutting down (for example when Docker stops the Redis container
     * before Horizon, or DNS stops resolving) the process would otherwise retry
     * the same failing call forever and never exit. Errors that are not related
     * to the connection are still thrown so real bugs are not hidden.
     *
     * @param  \Closure  $callback
     * @param  mixed  $fallback
     * @return mixed
     *
     * @throws \Throwable
     */
    protected function whenRedisUnavailable($callback, $fallback = null)
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            if (! $this->isRedisConnectionFailure($e)) {
                throw $e;
            }

            return value($fallback);
        }
    }

    /**
     * Determine if the given exception was caused by losing the Redis connection.
     *
     * @param  \Throwable  $e
     * @return bool
     */
    protected function isRedisConnectionFailure(Throwable $e)
    {
        for ($exception = $e; $exception !== null; $exception = $exception->getPrevious()) {
            if ($exception instanceof \Predis\Connection\ConnectionException ||
                $exception instanceof \Predis\Connection\Resource\Exception\StreamInitException) {
                return true;
            }

            if (($exception instanceof RedisException || $exception instanceof ErrorException) &&
                $this->looksLikeConnectionFailure($exception->getMessage())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the given message describes a lost or unreachable connection.
     *
     * @param  string  $message
     * @return bool
     */
    protected function looksLikeConnectionFailure($message)
    {
        return (bool) preg_match(
            '/went away|connection (refused|reset|closed|lost|timed out)|timed out|broken pipe|read error|'.
            'php_network_getaddresses|name resolution|network is unreachable|no route to host|'.
            'failed to connect|could not connect/i',
            $message
        );
    }
}
