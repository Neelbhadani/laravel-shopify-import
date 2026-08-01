<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
</script>

<template>
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <Link class="navbar-brand" href="/dashboard">Shopify CSV Importer</Link>
            <div>
                <Link href="/upload" class="btn btn-sm btn-outline-light me-2">New Upload</Link>
                <Link href="/dashboard" class="btn btn-sm btn-outline-light">Dashboard</Link>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <div v-if="flashSuccess" class="alert alert-success">{{ flashSuccess }}</div>
        <slot />
    </div>
</template>
