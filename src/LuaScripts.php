<?php

namespace Laravel\Horizon;

class LuaScripts
{
    /**
     * Update one or more metrics for the same completed job.
     *
     * KEYS - Pairs of metric hash and measured set keys
     * ARGV[1] - The runtime in milliseconds of the current job
     *
     * @return string
     */
    public static function updateMetrics()
    {
        return <<<'LUA'
            local elapsed = tonumber(ARGV[1])

            for i = 1, #KEYS, 2 do
                local key = KEYS[i]
                local hash = redis.call('hmget', key, 'throughput', 'runtime')
                local count = hash[1] or 0
                local runtime = elapsed

                if hash[2] then
                    runtime = ((count * tonumber(hash[2])) + elapsed) / (count + 1)
                end

                redis.call('sadd', KEYS[i + 1], key)
                redis.call('hmset', key, 'throughput', count + 1, 'runtime', runtime)
            end
LUA;
    }

    /**
     * Get the Lua script for purging recent and pending jobs off of the queue.
     *
     * KEYS[1] - The name of the recent jobs sorted set
     * KEYS[2] - The name of the pending jobs sorted set
     * ARGV[1] - The prefix of the Horizon keys
     * ARGV[2] - The name of the queue to purge
     *
     * @return string
     */
    public static function purge()
    {
        return <<<'LUA'
            local count = 0
            local cursor = ARGV[3]

            -- Iterate over the recent jobs sorted set
            local scanner = redis.call('zscan', KEYS[1], cursor)
            cursor = scanner[1]

            for i = 1, #scanner[2], 2 do
                local jobid = scanner[2][i]
                local hashkey = ARGV[1] .. jobid
                local job = redis.call('hmget', hashkey, 'status', 'queue')

                -- Delete the pending / reserved jobs in the given queue
                if((job[1] == 'reserved' or job[1] == 'pending') and job[2] == ARGV[2]) then
                    redis.call('zrem', KEYS[1], jobid)
                    redis.call('zrem', KEYS[2], jobid)
                    redis.call('del', hashkey)
                    count = count + 1
                end
            end

            return {count, cursor}
LUA;
    }
}
