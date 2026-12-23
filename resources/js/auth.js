import { reactive } from 'vue';

// Only saved plans need an account. The Sanctum token is kept in localStorage so a page refresh keeps the user signed in.
const KEY = 'cutting_token';

export const auth = reactive({
    token: localStorage.getItem(KEY),

    setToken(token) {
        this.token = token;
        token ? localStorage.setItem(KEY, token) : localStorage.removeItem(KEY);
    },
});
