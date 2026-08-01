<script setup>
import AppLayout from '../Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, computed } from 'vue';

const props = defineProps({
    uploads: Object,
});

const badgeClass = (status) => ({
    pending: 'bg-secondary',
    processing: 'bg-info',
    completed: 'bg-success',
    completed_with_errors: 'bg-warning',
    failed: 'bg-danger',
}[status] ?? 'bg-secondary');

const hasActiveUploads = computed(() =>
    props.uploads.data.some((u) => ['pending', 'processing'].includes(u.status))
);

let pollTimer = null;

function startPolling() {
    if (pollTimer) return;
    pollTimer = setInterval(() => {
        if (hasActiveUploads.value) {
            router.reload({ only: ['uploads'], preserveScroll: true });
        }
    }, 3000);
}

onMounted(startPolling);
onUnmounted(() => clearInterval(pollTimer));
</script>

<template>
    <AppLayout>
        <h4 class="mb-3">Import Dashboard</h4>

        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>File</th>
                        <th>Status</th>
                        <th>Rows</th>
                        <th>Success</th>
                        <th>Failed</th>
                        <th>Uploaded</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="upload in uploads.data" :key="upload.id">
                        <td>{{ upload.original_filename }}</td>
                        <td>
                            <span class="badge" :class="badgeClass(upload.status)">
                                {{ upload.status.replaceAll('_', ' ') }}
                            </span>
                        </td>
                        <td>{{ upload.processed_rows }} / {{ upload.total_rows }}</td>
                        <td>{{ upload.success_count }}</td>
                        <td>{{ upload.failed_count }}</td>
                        <td>{{ new Date(upload.created_at).toLocaleString() }}</td>
                        <td>
                            <Link :href="`/uploads/${upload.id}`" class="btn btn-sm btn-outline-primary">
                                Details
                            </Link>
                            <Link :href="`/uploads/${upload.id}/logs`" class="btn btn-sm btn-outline-secondary">
                                Logs
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="uploads.data.length === 0">
                        <td colspan="7" class="text-center text-muted py-4">No uploads yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="uploads.links?.length > 3" class="mt-3">
            <ul class="pagination">
                <li
                    v-for="(link, i) in uploads.links"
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
