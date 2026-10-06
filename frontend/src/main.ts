import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from '@/App.vue';
import router from '@/router';
import { onUnauthorized } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import 'katex/dist/katex.min.css';
import '@/styles/main.css';

const app = createApp(App);
const pinia = createPinia();
app.use(pinia);
app.use(router);

const ui = useUiStore(pinia);
ui.applyTheme();
ui.applyPalette();

// Актуальный профиль при загрузке: правки из админки подхватываются после обновления страницы
const auth = useAuthStore(pinia);
if (auth.isAuthed) {
  void auth.fetchMe().catch(() => undefined);
}

onUnauthorized(() => {
  const auth = useAuthStore(pinia);
  auth.clear();
  if (router.currentRoute.value.meta.requiresAuth) {
    void router.push({ name: 'login' });
  }
});

app.mount('#app');
