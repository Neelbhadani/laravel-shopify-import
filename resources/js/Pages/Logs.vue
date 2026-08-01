<script setup>
import AppLayout from '../Layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    upload: Object,
    logs: Object,
});

const badgeClass = (level) => ({
    error: 'bg-danger',
    warning: 'bg-warning',
    info: 'bg-secondary',
}[level] ?? 'bg-secondary');
</script>

<template>
    <AppLayout>
        <Link :href="`/uploads/${upload.id}`" class="btn btn-sm btn-link ps-0">
            &larr; Back to Import Detail
        </Link>

        <h4 class="mb-3">Logs for {{ upload.original_filename }}</h4>

        <div class="list-group shadow-sm">
            <div v-for="log in logs.data" :key="log.id" class="list-group-item">
                <span class="badge mb-1" :class="badgeClass(log.level)">{{ log.level.toUpperCase() }}</span>
                <div>{{ log.message }}</div>
                <small class="text-muted">{{ new Date(log.created_at).toLocaleString() }}</small>
            </div>
            <div v-if="logs.data.length === 0" class="list-group-item text-center text-muted py-4">
                No log entries for this upload.
            </div>
        </div>

        <nav v-if="logs.links?.length > 3" class="mt-3">
            <ul class="pagination">
                <li
                    v-for="(link, i) in logs.links"
                    :key="i"
                    class="page-item"
                    :class="{ active: link.active, disabled: !link.url }"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="page-link"
                        v-html="link.label"
                        preserve-scroll
                    />
                    <span v-else class="page-link" v-html="link.label"></span>
                </li>
            </ul>
        </nav>
    </AppLayout>
</template>
