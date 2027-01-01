<script type="text/ecmascript-6">
    export default {
        props: {
            job: { type: Object, required: true },
            maxTags: { type: Number, default: 3 },
        },

        computed: {
            tags() {
                return this.job.payload.tags || [];
            },
        },
    }
</script>

<template>
    <div class="job-meta">
        <span class="badge" title="Queue">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M2 3.75A.75.75 0 012.75 3h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 3.75zm0 4.167a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75zm0 4.166a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75zm0 4.167a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
            </svg>
            <span class="visually-hidden">Queue:</span>
            {{ job.queue }}
        </span>

        <span class="badge badge-outline" title="Tag" v-for="tag in tags.slice(0, maxTags)" :key="tag">{{ tag }}</span>

        <small class="text-muted" :title="tags.slice(maxTags).join(', ')" v-if="tags.length > maxTags">
            +{{ tags.length - maxTags }} more
        </small>

        <slot></slot>
    </div>
</template>
