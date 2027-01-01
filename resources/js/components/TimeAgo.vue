<script type="text/ecmascript-6">
    import { ref } from 'vue';

    // Every instance shares one clock, so the times keep counting between polls...
    const now = ref(Date.now());

    setInterval(() => now.value = Date.now(), 1000);

    export default {
        props: ['timestamp'],

        computed: {
            label() {
                const seconds = Math.max(0, Math.floor(now.value / 1000 - this.timestamp));

                if (seconds < 60) return `${seconds}s ago`;
                if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
                if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;

                return `${Math.floor(seconds / 86400)}d ago`;
            },
        },
    }
</script>

<template>
    <time v-if="timestamp" :title="readableTimestamp(timestamp)">{{ label }}</time>
    <span v-else>-</span>
</template>
