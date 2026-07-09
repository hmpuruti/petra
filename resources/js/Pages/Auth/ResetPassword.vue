<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    email: String,
    token: String,
});

const isPwdVisible = ref(false);
const isConfirmPwdVisible = ref(false);
const loading = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    loading.value = true;
    form.post(route('password.update'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
            loading.value = false;
        },
    });
};
</script>

<template>
    <Head title="Reset Password" />

    <div class="fullscreen flex flex-center">
        <q-card class="password-card q-pa-lg">
            <q-card-section class="text-center">
                <div class="text-h4 text-weight-bold text-primary q-mb-md">Reset Password</div>
                <p class="text-grey-8 q-mb-lg">
                    Create a new password for your account
                </p>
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
                        readonly
                    >
                        <template v-slot:prepend>
                            <q-icon name="email" />
                        </template>
                    </q-input>

                    <q-input 
                        v-model="form.password" 
                        :type="isPwdVisible ? 'text' : 'password'" 
                        label="New Password" 
                        outlined
                        :error="!!form.errors.password"
                        :error-message="form.errors.password"
                        class="q-mb-md"
                        bg-color="white"
                        autofocus
                    >
                        <template v-slot:prepend>
                            <q-icon name="lock" />
                        </template>
                        <template v-slot:append>
                            <q-icon
                                :name="isPwdVisible ? 'visibility' : 'visibility_off'"
                                class="cursor-pointer"
                                @click="isPwdVisible = !isPwdVisible"
                            />
                        </template>
                    </q-input>

                    <q-input 
                        v-model="form.password_confirmation" 
                        :type="isConfirmPwdVisible ? 'text' : 'password'" 
                        label="Confirm Password" 
                        outlined
                        :error="!!form.errors.password_confirmation"
                        :error-message="form.errors.password_confirmation"
                        class="q-mb-md"
                        bg-color="white"
                    >
                        <template v-slot:prepend>
                            <q-icon name="lock" />
                        </template>
                        <template v-slot:append>
                            <q-icon
                                :name="isConfirmPwdVisible ? 'visibility' : 'visibility_off'"
                                class="cursor-pointer"
                                @click="isConfirmPwdVisible = !isConfirmPwdVisible"
                            />
                        </template>
                    </q-input>

                    <q-btn 
                        type="submit" 
                        color="primary" 
                        class="full-width q-py-sm text-weight-bold" 
                        :loading="loading"
                    >
                        Reset Password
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
</style>
