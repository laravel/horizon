<template>
    <tr>
        <td class="table-main">
            <router-link :title="job.name" :to="{ name: 'job-preview', params: { jobId: job.id, type: $parent.type }}">
                {{ jobBaseName(job.name) }}
            </router-link>

            <small class="ms-1 badge badge-secondary" :title="`Delayed for ${delayed}`"
                   v-if="delayed && (job.status == 'reserved' || job.status == 'pending')">
                Delayed
            </small>

            <job-meta :job="job"></job-meta>
        </td>

        <td data-label="Queued" class="table-fit text-muted">
            <time-ago :timestamp="job.payload.pushedAt"></time-ago>
        </td>

        <td data-label="Completed" v-if="$parent.type == 'jobs'" class="table-fit text-muted">
            <time-ago :timestamp="job.completed_at"></time-ago>
        </td>

        <td data-label="Runtime" v-if="$parent.type == 'jobs'" class="table-fit text-muted">
            <span>{{ job.completed_at ? (job.completed_at - job.reserved_at).toFixed(2)+'s' : '-' }}</span>
        </td>

        <td data-label="Failed" v-if="$parent.type == 'failed'" class="table-fit text-muted">
            <time-ago :timestamp="job.failed_at"></time-ago>
        </td>
    </tr>
</template>

<script type="text/ecmascript-6">
    import phpunserialize from 'phpunserialize'
    import moment from 'moment-timezone';
    import JobMeta from '@/components/JobMeta.vue';

    export default {
        components: {
            JobMeta,
        },

        props: {
            job: {
                type: Object,
                required: true
            }
        },

        computed: {
            unserialized() {
                try {
                    return phpunserialize(this.job.payload.data.command);
                }catch(err){
                    //
                }
            },

            delayed() {
                if (this.unserialized && this.unserialized.delay) {
                    return moment.tz(this.unserialized.delay.date, this.unserialized.delay.timezone)
                        .fromNow(true);
                } else if (this.job.delay > 0) {
                    return moment.duration(this.job.delay, 'seconds').humanize();
                }

                return null;
            },
        },
    }
</script>
