<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    client: {
        type: Object,
        required: true,
    },
    scopes: {
        type: Array,
        default: () => [],
    },
    authToken: {
        type: String,
        required: true,
    },
});

const form = useForm({
    auth_token: props.authToken,
});

const approve = () => {
    form.post(route('passport.authorizations.approve'));
};

const deny = () => {
    form.delete(route('passport.authorizations.deny'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Authorize" />

        <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
            <span class="font-semibold">{{ client.name }}</span> is requesting
            permission to access your account.
        </div>

        <div
            v-if="scopes.length > 0"
            class="mb-4 text-sm text-gray-600 dark:text-gray-400"
        >
            This application will be able to:

            <ul class="mt-2 list-inside list-disc">
                <li v-for="scope in scopes" :key="scope.id">
                    {{ scope.description }}
                </li>
            </ul>
        </div>

        <div class="mt-4 flex justify-end">
            <SecondaryButton
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
                @click="deny"
            >
                Deny
            </SecondaryButton>

            <PrimaryButton
                class="ms-4"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
                @click="approve"
            >
                Approve
            </PrimaryButton>
        </div>
    </GuestLayout>
</template>
