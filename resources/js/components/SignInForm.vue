<script setup>
import { ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';

/** Shown inside a dialog that needs an account. The dialog carries on when it hears "signed-in". */
const emit = defineEmits(['signed-in']);

const email = ref('');
const password = ref('');
const busy = ref(false);
const error = ref('');

async function signIn() {
    busy.value = true;
    error.value = '';
    try {
        auth.setToken(await api.login({ email: email.value, password: password.value }));
        emit('signed-in');
    } catch (e) {
        error.value = e.message;
    } finally {
        busy.value = false;
    }
}

/** The account created by the database seeder. */
function useDemo() {
    email.value = 'demo@example.com';
    password.value = 'password';
    signIn();
}
</script>

<template>
    <form class="space-y-3" @submit.prevent="signIn">
        <p v-if="error" class="border-s-4 border-danger bg-paper px-3 py-2 text-danger" role="alert">{{ error }}</p>
        <p class="text-soft">{{ t('plans.signInHint') }}</p>
        <label class="block"><span class="font-semibold">{{ t('plans.email') }}</span><input v-model="email" data-first type="email" required autocomplete="username" class="input" /></label>
        <label class="block"><span class="font-semibold">{{ t('plans.password') }}</span><input v-model="password" type="password" required autocomplete="current-password" class="input" /></label>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn" :disabled="busy">{{ t('plans.signIn') }}</button>
            <button type="button" class="btn-secondary" :disabled="busy" @click="useDemo">{{ t('plans.demo') }}</button>
        </div>
    </form>
</template>
