import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from '@/App.vue';
import router from '@/router';
import { onUnauthorized } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import '@/styles/main.css';

const app = createApp(App);
const pinia = createPinia();
app.use(pinia);
app.use(router);

const ui = useUiStore(pinia);
ui.applyTheme();
ui.applyPalette();

onUnauthorized(() => {
  const auth = useAuthStore(pinia);
  auth.clear();
  if (router.currentRoute.value.meta.requiresAuth) {
    void router.push({ name: 'login' });
  }
});

app.mount('#app');
