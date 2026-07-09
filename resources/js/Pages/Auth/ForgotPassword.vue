<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    status: String,
});

const loading = ref(false);

const form = useForm({
    email: '',
});

const submit = () => {
    loading.value = true;
    form.post(route('password.email'), {
        onFinish: () => {
            loading.value = false;
        },
    });
};
</script>

<template>
    <Head title="Forgot Password" />

    <div class="fullscreen flex flex-center">
        <q-card class="password-card q-pa-lg">
            <q-card-section class="text-center">
                <div class="text-h4 text-weight-bold text-primary q-mb-md">Forgot Password</div>

                <p class="text-grey-8 q-mb-lg">
                    Enter your email address and we'll send you a password reset link to choose a new password.
                </p>
                
                <div v-if="status" class="q-mb-md text-positive">
                    {{ status }}
                </div>
            </q-card-section>

            <q-card-section>
                <q-form @submit.prevent="submit" class="q-gutter-md">
                    <q-input 
                        v-model="form.email" 
                        type="email" 
                        label="Email Address" 
                        outlined
                        :error="!!form.errors.email"
                        :error-message="form.errors.email"
                        class="q-mb-md"
                        bg-color="white"
                        autofocus
                    >
                        <template v-slot:prepend>
                            <q-icon name="email" />
                        </template>
                    </q-input>

                    <q-btn 
                        type="submit" 
                        color="primary" 
                        class="full-width q-py-sm text-weight-bold" 
                        :loading="loading"
                    >
                        Email Password Reset Link
                        <template v-slot:loading>
                            <q-spinner-dots />
                        </template>
                    </q-btn>
                    
                    <div class="text-center q-mt-md">
                        <Link 
                            :href="route('login')" 
                            class="text-primary text-weight-medium no-underline hover-underline"
                        >
                            Back to Login
                        </Link>
                    </div>
                </q-form>
            </q-card-section>
        </q-card>
    </div>
</template>

<style scoped>
.password-card {
    width: 100%;
    max-width: 450px;
    border-radius: 12px;
}

.hover-underline:hover {
    text-decoration: underline;
}

/* Add any additional styling as needed */
</style>
