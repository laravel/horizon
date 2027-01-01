<script type="text/ecmascript-6">
    export default {
        props: {
            batch: { type: Object, required: true },
            legend: { type: Boolean, default: false },
        },

        computed: {
            segments() {
                // Failed jobs stay pending until a retry succeeds, and the batch never lowers its failure count...
                const failed = Math.min(this.batch.failedJobs, this.batch.pendingJobs);

                return [
                    { label: 'completed', count: this.batch.totalJobs - this.batch.pendingJobs },
                    { label: 'failed', count: failed },
                    { label: 'pending', count: this.batch.pendingJobs - failed },
                ];
            },

            summary() {
                return this.segments.map(segment => `${segment.count} ${segment.label}`).join(', ');
            },
        },
    }
</script>

<template>
    <div class="batch-progress">
        <div class="batch-progress-bar" role="img" :aria-label="summary" :title="summary">
            <div v-for="segment in segments" :key="segment.label" :class="segment.label" :style="{ flexGrow: segment.count }"></div>
        </div>

        <ul v-if="legend">
            <li v-for="segment in segments" :key="segment.label" :class="segment.label">
                <strong>{{ segment.count }}</strong> {{ segment.label }}
            </li>
        </ul>

        <span v-else>{{ batch.progress }}%</span>
    </div>
</template>
