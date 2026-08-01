<script setup>
import AppLayout from '../Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, computed } from 'vue';

const props = defineProps({
    upload: Object,
    productImports: Object,
});

const badgeClass = (status) => ({
    pending: 'bg-secondary',
    processing: 'bg-info',
    success: 'bg-success',
    updated: 'bg-primary',
    failed: 'bg-danger',
}[status] ?? 'bg-secondary');

const isActive = computed(() => ['pending', 'processing'].includes(props.upload.status));

let pollTimer = null;

onMounted(() => {
    pollTimer = setInterval(() => {
        if (isActive.value) {
            router.reload({ only: ['upload', 'productImports'], preserveScroll: true });
        }
    }, 3000);
});

onUnmounted(() => clearInterval(pollTimer));
</script>

<template>
    <AppLayout>
        <Link href="/dashboard" class="btn btn-sm btn-link ps-0">&larr; Back to Dashboard</Link>

        <h4 class="mb-1">{{ upload.original_filename }}</h4>
        <p class="text-muted">
            Status: <strong>{{ upload.status.replaceAll('_', ' ') }}</strong> &middot;
            {{ upload.success_count }} succeeded, {{ upload.failed_count }} failed out of
            {{ upload.total_rows }} rows
        </p>

        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Row</th>
                        <th>Handle</th>
                        <th>Title</th>
                        <th>SKU</th>
                        <th>Status</th>
                        <th>Shopify Product ID</th>
                        <th>Error</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in productImports.data" :key="item.id">
                        <td>{{ item.row_number }}</td>
                        <td>{{ item.handle }}</td>
                        <td>{{ item.title }}</td>
                        <td>{{ item.sku }}</td>
                        <td>
                            <span class="badge" :class="badgeClass(item.status)">{{ item.status }}</span>
                        </td>
                        <td>{{ item.shopify_product_id ?? '—' }}</td>
                        <td class="text-danger small">{{ item.error_message }}</td>
                    </tr>
                    <tr v-if="productImports.data.length === 0">
                        <td colspan="7" class="text-center text-muted py-4">No rows processed yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="productImports.links?.length > 3" class="mt-3">
            <ul class="pagination">
                <li
                    v-for="(link, i) in productImports.links"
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
