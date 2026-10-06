import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/worlds' },
    { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { guestOnly: true } },
    { path: '/register', name: 'register', component: () => import('@/views/RegisterView.vue'), meta: { guestOnly: true } },
    { path: '/worlds', name: 'worlds', component: () => import('@/views/WorldsView.vue'), meta: { requiresAuth: true } },
    { path: '/worlds/new', name: 'world-wizard', component: () => import('@/views/WorldWizardView.vue'), meta: { requiresAuth: true } },
    { path: '/worlds/:id(\\d+)', name: 'world-detail', component: () => import('@/views/WorldDetailView.vue'), meta: { requiresAuth: true } },
    { path: '/worlds/:id(\\d+)/edit', name: 'world-edit', component: () => import('@/views/WorldEditView.vue'), meta: { requiresAuth: true } },
    { path: '/chat/:id(\\d+)', name: 'chat', component: () => import('@/views/ChatView.vue'), meta: { requiresAuth: true } },
    { path: '/profile', name: 'profile', component: () => import('@/views/ProfileView.vue'), meta: { requiresAuth: true } },
    { path: '/u/:id(\\d+)', name: 'user-profile', component: () => import('@/views/UserProfileView.vue'), meta: { requiresAuth: true } },
    { path: '/settings', name: 'settings', component: () => import('@/views/SettingsView.vue'), meta: { requiresAuth: true } },
    { path: '/pro', name: 'pro', component: () => import('@/views/ProView.vue'), meta: { requiresAuth: true } },
    { path: '/prompts', name: 'prompts', component: () => import('@/views/PromptsView.vue'), meta: { requiresAuth: true } },
    { path: '/s/:token', name: 'shared-world', component: () => import('@/views/SharedWorldView.vue') },
    { path: '/shared/chats/:token', name: 'shared-chat', component: () => import('@/views/SharedChatView.vue') },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
  ],
  scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach((to) => {
  const auth = useAuthStore();
  if (to.meta.requiresAuth && !auth.isAuthed) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }
  if (to.meta.guestOnly && auth.isAuthed) {
    return { name: 'worlds' };
  }
  return true;
});

export default router;
