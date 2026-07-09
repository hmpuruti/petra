<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const isPwd = ref(true);
const loading = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

// Add this method to handle successful login
const handleSuccessfulLogin = () => {
  // Force a hard redirect to the dashboard
  window.location.href = route('admin.dashboard')
}

const submit = () => {
    loading.value = true;
    form.transform(data => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onSuccess: handleSuccessfulLogin,
        onFinish: () => {
            form.reset('password');
            loading.value = false;
        },
    });
};
</script>

<template>
    <Head title="Log in" />

    <div class="fullscreen flex flex-center">
        <q-card class="login-card q-pa-lg">
            <q-card-section class="text-center">
                <div class="text-h4 text-weight-bold text-primary q-mb-md">Welcome Back</div>
                <p class="text-grey-8 q-mb-lg">Sign in to continue to your account</p>
                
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
                    >
                        <template v-slot:prepend>
                            <q-icon name="email" />
                        </template>
                    </q-input>

                    <q-input 
                        v-model="form.password" 
                        :type="isPwd ? 'password' : 'text'" 
                        label="Password" 
                        outlined
                        :error="!!form.errors.password"
                        :error-message="form.errors.password"
                        class="q-mb-md"
                        bg-color="white"
                    >
                        <template v-slot:prepend>
                            <q-icon name="lock" />
                        </template>
                        <template v-slot:append>
                            <q-icon
                                :name="isPwd ? 'visibility_off' : 'visibility'"
                                class="cursor-pointer"
                                @click="isPwd = !isPwd"
                            />
                        </template>
                    </q-input>

                    <div class="row items-center justify-between q-mb-md">
                        <q-checkbox v-model="form.remember" label="Remember me" color="primary" />
                        <Link 
                            v-if="canResetPassword" 
                            :href="route('password.request')" 
                            class="text-primary text-weight-medium no-underline hover-underline"
                        >
                            Forgot your password?
                        </Link>
                    </div>

                    <q-btn 
                        type="submit" 
                        color="primary" 
                        class="full-width q-py-sm text-weight-bold" 
                        :loading="loading" 
                        size="lg"
                    >
                        Sign In
                        <template v-slot:loading>
                            <q-spinner-dots />
                        </template>
                    </q-btn>
                </q-form>
            </q-card-section>
        </q-card>
    </div>
</template>

<style scoped>
.login-card {
    width: 100%;
    max-width: 450px;
    border-radius: 12px;
}

.hover-underline:hover {
    text-decoration: underline;
}
</style>
