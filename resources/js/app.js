import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router, { setAuthReady } from './router';
import i18n from './i18n';
import { setUnauthorizedHandler } from './api/http';
import { useAuth } from './stores/auth';
import { useSettings } from './stores/settings';
import { useToast } from './stores/toast';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia).use(i18n);

const auth = useAuth();
setAuthReady(auth.init());
useSettings().load();

// Expired or revoked token: drop the session and send the user to login.
setUnauthorizedHandler(() => {
    auth.clearSession();
    useToast().info(i18n.global.t('auth.sessionExpired'));
    const current = router.currentRoute.value;
    if (current.matched.some((r) => r.meta.requiresAuth)) {
        router.push({ name: 'login', query: { redirect: current.fullPath } });
    }
});

app.use(router).mount('#app');
