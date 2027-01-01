<script type="text/ecmascript-6">
    export default {
        props: ['batch'],
    }
</script>

<template>
    <small class="badge badge-warning" v-if="batch.cancelledAt">Cancelled</small>
    <small class="badge badge-success" v-else-if="batch.pendingJobs == 0">Finished</small>
    <small class="badge badge-danger" v-else-if="batch.failedJobs > 0">Failures</small>
    <small class="badge badge-secondary" v-else>Pending</small>
</template>
