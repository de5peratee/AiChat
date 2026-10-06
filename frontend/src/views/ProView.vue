<script setup lang="ts">
import { Check, Crown, Gauge, Infinity as InfinityIcon, Minus, Palette, Sparkles, Star, Users, Zap } from 'lucide-vue-next';
import { computed } from 'vue';
import AppShell from '@/components/AppShell.vue';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';

const auth = useAuthStore();
const ui = useUiStore();

/** Классические четырёхлучевые звёзды-искры: позиция, размер, мерцание и плавный дрейф. */
const stars = Array.from({ length: 34 }, (_, index) => ({
  id: index,
  left: (index * 37 + 11) % 100,
  top: (index * 53 + 7) % 100,
  size: 4 + ((index * 7) % 9),
  delay: (index % 8) * 0.5,
  twinkle: 2.8 + (index % 6) * 0.7,
  float: 9 + (index % 5) * 2.4,
  driftX: ((index % 3) - 1) * 14,
  driftY: -12 - (index % 4) * 6,
}));

const features = computed(() => [
  {
    icon: Zap,
    title: auth.isPro ? 'Без лимитов' : `${auth.entitlements?.daily_messages ?? 10} сообщений в день`,
    text: auth.isPro ? 'Общайтесь сколько угодно — лимит на сообщения не действует.' : 'На Pro дневной лимит Free снимается полностью.',
  },
  {
    icon: Users,
    title: auth.isPro ? 'Миры без ограничений' : `До ${auth.entitlements?.worlds ?? 3} миров`,
    text: 'На Pro можно создавать и хранить неограниченное число вселенных.',
  },
  {
    icon: Gauge,
    title: 'Расширенная память',
    text: `Окно контекста ${auth.entitlements?.recent_context ?? 8} → 15 сообщений и 30 пинов вместо 10.`,
  },
  {
    icon: Palette,
    title: 'Все провайдеры и промпты',
    text: 'Выбирайте любую модель и собирайте собственные системные промпты.',
  },
]);

const comparison = computed(() => [
  { label: 'Сообщений в день', free: `${auth.entitlements?.daily_messages ?? 10}`, pro: 'без ограничений' },
  { label: 'Миров', free: `${auth.entitlements?.worlds ?? 3}`, pro: 'без ограничений' },
  { label: 'Окно контекста', free: `${auth.entitlements?.recent_context ?? 8} сообщений`, pro: '15 сообщений' },
  { label: 'Пины на чат', free: `${auth.entitlements?.pins ?? 10}`, pro: '30' },
  { label: 'Провайдеры', free: 'базовый', pro: 'все доступные' },
  { label: 'Кастомные промпты', free: '—', pro: 'доступны' },
  { label: 'Голосовой ввод', free: 'доступен', pro: 'доступен' },
]);

function upgrade(): void {
  ui.toast('Оплата появится в следующем релизе — Pro уже можно включить вручную в админке.', 'info');
}
</script>

<template>
  <AppShell>
    <template #header>
      <h1 class="truncate text-sm font-semibold">Sopire Pro</h1>
    </template>

    <div class="h-full overflow-y-auto">
      <div class="mx-auto max-w-5xl px-4 py-6">
        <section class="pro-hero relative overflow-hidden rounded-3xl border border-accent/30">
          <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <span
              v-for="star in stars"
              :key="star.id"
              class="pro-star absolute"
              :style="{
                left: `${star.left}%`,
                top: `${star.top}%`,
                width: `${star.size}px`,
                height: `${star.size}px`,
                animationDelay: `${star.delay}s, ${star.delay}s`,
                animationDuration: `${star.twinkle}s, ${star.float}s`,
                '--drift-x': `${star.driftX}px`,
                '--drift-y': `${star.driftY}px`,
              }"
            />
          </div>

          <div class="relative px-6 py-12 text-center sm:px-10 sm:py-16">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-accent/10 px-3 py-1 text-xs font-medium text-accent ring-1 ring-accent/30">
              <Crown class="h-3.5 w-3.5" /> {{ auth.isPro ? 'У вас активен Pro' : 'Откройте все возможности' }}
            </span>
            <h1 class="mt-5 text-4xl font-bold tracking-tight text-ink sm:text-6xl">
              Sopire <span class="pro-shine">Pro</span>
            </h1>
            <p class="mx-auto mt-4 max-w-xl text-balance text-sm text-muted sm:text-base">
              Больше миров, безграничные диалоги и полный контроль над памятью и моделями.
              Всё, чтобы истории не заканчивались.
            </p>
            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
              <button v-if="!auth.isPro" class="btn-primary px-5 py-2.5 text-sm" @click="upgrade">
                <Sparkles class="h-4 w-4" /> Улучшить до Pro
              </button>
              <span v-else class="inline-flex items-center gap-2 rounded-xl bg-accent/10 px-4 py-2 text-sm font-medium text-accent ring-1 ring-accent/30">
                <Check class="h-4 w-4" /> Pro активен
              </span>
              <RouterLink to="/worlds" class="btn-ghost px-5 py-2.5 text-sm">Вернуться к мирам</RouterLink>
            </div>
          </div>
        </section>

        <section class="mt-8 grid gap-4 lg:grid-cols-2">
          <article class="card flex flex-col p-5">
            <h2 class="flex items-center gap-2 text-lg font-semibold"><Star class="h-4 w-4 text-muted" /> Free</h2>
            <p class="mt-1 text-sm text-muted">Познакомиться с мирами и начать первую историю.</p>
            <p class="mt-4 text-2xl font-bold">{{ auth.entitlements?.daily_messages ?? 10 }} <span class="text-sm font-normal text-muted">сообщений в день</span></p>
            <ul class="mt-4 space-y-2 text-sm">
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-muted" /> {{ auth.entitlements?.worlds ?? 3 }} мира</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-muted" /> {{ auth.entitlements?.recent_context ?? 8 }} сообщений контекста</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-muted" /> Голосовой ввод</li>
              <li class="flex items-center gap-2 text-muted"><Minus class="h-4 w-4" /> Базовый провайдер</li>
              <li class="flex items-center gap-2 text-muted"><Minus class="h-4 w-4" /> Кастомные промпты</li>
            </ul>
            <div v-if="!auth.isPro" class="mt-5 rounded-xl bg-edge/30 px-3 py-2 text-center text-xs text-muted">Ваш текущий тариф</div>
          </article>

          <article class="pro-card relative flex flex-col overflow-hidden rounded-2xl border-2 border-accent p-5">
            <span class="absolute right-4 top-4 inline-flex items-center gap-1 rounded-full bg-accent px-2.5 py-1 text-xs font-semibold text-accent-ink">
              <Star class="h-3 w-3 fill-current" /> Рекомендуем
            </span>
            <h2 class="flex items-center gap-2 text-lg font-semibold"><Crown class="h-4 w-4 text-accent" /> Pro</h2>
            <p class="mt-1 text-sm text-muted">Для тех, кто живет в своих мирах каждый день.</p>
            <p class="mt-4 flex items-center gap-2 text-2xl font-bold"><InfinityIcon class="h-6 w-6 text-accent" /> <span class="text-sm font-normal text-muted">сообщений и миров</span></p>
            <ul class="mt-4 space-y-2 text-sm">
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-accent" /> Неограниченные диалоги</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-accent" /> Неограниченные миры</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-accent" /> 15 сообщений контекста, 30 пинов</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-accent" /> Все провайдеры</li>
              <li class="flex items-center gap-2"><Check class="h-4 w-4 text-accent" /> Конструктор промптов</li>
            </ul>
            <button v-if="!auth.isPro" class="btn-primary mt-5" @click="upgrade"><Sparkles class="h-4 w-4" /> Улучшить до Pro</button>
            <div v-else class="mt-5 rounded-xl bg-accent/10 px-3 py-2 text-center text-xs font-medium text-accent">Ваш текущий тариф</div>
          </article>
        </section>

        <section class="mt-8">
          <h2 class="text-lg font-semibold">Что даёт Pro</h2>
          <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div v-for="feature in features" :key="feature.title" class="card flex gap-3 p-4">
              <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-accent/10 text-accent">
                <component :is="feature.icon" class="h-4 w-4" />
              </span>
              <div>
                <p class="font-medium">{{ feature.title }}</p>
                <p class="mt-0.5 text-sm text-muted">{{ feature.text }}</p>
              </div>
            </div>
          </div>
        </section>

        <section class="mt-8 overflow-hidden rounded-2xl border border-edge">
          <table class="w-full text-sm">
            <thead class="bg-edge/30 text-left text-xs uppercase tracking-wide text-muted">
              <tr>
                <th class="px-4 py-2.5">Возможность</th>
                <th class="px-4 py-2.5">Free</th>
                <th class="px-4 py-2.5 text-accent">Pro</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in comparison" :key="row.label" class="border-t border-edge/60">
                <td class="px-4 py-2.5">{{ row.label }}</td>
                <td class="px-4 py-2.5" :class="!auth.isPro ? 'font-semibold text-ink' : 'text-muted'">{{ row.free }}</td>
                <td class="px-4 py-2.5" :class="auth.isPro ? 'font-semibold text-accent' : 'text-muted'">{{ row.pro }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <p class="mt-6 text-center text-xs text-muted">
          Оплата и подписка появятся в следующем релизе. Уже сейчас Pro можно включить в админ-панели.
        </p>
      </div>
    </div>
  </AppShell>
</template>

<style scoped>
/* Фон героя собирается из токенов темы и палитры (light/dark + accent). */
.pro-hero {
  background:
    radial-gradient(120% 120% at 12% 8%, rgb(var(--accent) / 0.28), transparent 55%),
    radial-gradient(120% 120% at 88% 18%, rgb(var(--accent-2) / 0.24), transparent 55%),
    radial-gradient(90% 90% at 50% 125%, rgb(var(--glow-1) / 0.45), transparent 60%),
    linear-gradient(160deg, rgb(var(--surface)), rgb(var(--canvas)));
}

/* Классическая четырёхлучевая звезда-искра. translate/scale/opacity анимируются
   независимыми свойствами — мерцание и дрейф не конфликтуют и идут плавно. */
.pro-star {
  background: rgb(var(--accent));
  clip-path: polygon(50% 0%, 61% 39%, 100% 50%, 61% 61%, 50% 100%, 39% 61%, 0% 50%, 39% 39%);
  filter: drop-shadow(0 0 5px rgb(var(--accent) / 0.6));
  opacity: 0.35;
  will-change: transform, opacity;
  animation-name: pro-twinkle, pro-float;
  animation-iteration-count: infinite, infinite;
  animation-timing-function: ease-in-out, ease-in-out;
  animation-direction: alternate, alternate;
}

@keyframes pro-twinkle {
  0% {
    opacity: 0.15;
    scale: 0.7;
  }
  50% {
    opacity: 1;
    scale: 1.2;
  }
  100% {
    opacity: 0.35;
    scale: 0.9;
  }
}

@keyframes pro-float {
  0% {
    translate: 0 0;
  }
  100% {
    translate: var(--drift-x, 0px) var(--drift-y, -14px);
  }
}

.pro-shine {
  background: linear-gradient(90deg, rgb(var(--accent)), rgb(var(--accent-2)), rgb(var(--accent)));
  background-size: 200% auto;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  animation: pro-shine 3s linear infinite;
}

@keyframes pro-shine {
  to {
    background-position: 200% center;
  }
}

.pro-card {
  box-shadow: 0 20px 60px -25px rgb(var(--accent) / 0.55);
}
</style>
