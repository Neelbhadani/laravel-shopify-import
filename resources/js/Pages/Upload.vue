<script setup>
import AppLayout from '../Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    csv_file: null,
});

const clientError = ref('');
const fileInput = ref(null);
const MAX_SIZE_BYTES = 10 * 1024 * 1024; // 10MB

function onFileChange(event) {
    clientError.value = '';
    const file = event.target.files[0];
    form.csv_file = file ?? null;
}

function submit() {
    clientError.value = '';
    const file = form.csv_file;

    if (!file) {
        clientError.value = 'Please select a CSV file.';
        return;
    }

    const isCsvExtension = file.name.toLowerCase().endsWith('.csv');
    const isCsvMime = ['text/csv', 'application/vnd.ms-excel', ''].includes(file.type);

    if (!isCsvExtension || !isCsvMime) {
        clientError.value = 'Only .csv files are allowed.';
        return;
    }

    if (file.size > MAX_SIZE_BYTES) {
        clientError.value = 'File is too large. Maximum size is 10MB.';
        return;
    }

    form.post('/upload', {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}
</script>

<template>
    <AppLayout>
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="card-title mb-3">Upload Product CSV</h4>
                        <p class="text-muted small">
                            Accepted format: .csv, max 10MB. Columns should match the Shopify product
                            export format (Handle, Title, Body HTML, Vendor, Product Type, Tags,
                            Variant SKU, Variant Price, etc.).
                        </p>

                        <form @submit.prevent="submit">
                            <div class="mb-3">
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept=".csv,text/csv"
                                    class="form-control"
                                    @change="onFileChange"
                                />
                                <div v-if="clientError" class="form-text text-danger">{{ clientError }}</div>
                                <div v-if="form.errors.csv_file" class="form-text text-danger">
                                    {{ form.errors.csv_file }}
                                </div>
                            </div>

                            <div v-if="form.progress" class="progress mb-3" style="height: 6px">
                                <div
                                    class="progress-bar"
                                    :style="{ width: form.progress.percentage + '%' }"
                                ></div>
                            </div>

                            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                                {{ form.processing ? 'Uploading...' : 'Upload & Queue Import' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
