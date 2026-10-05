export interface TourStep {
  selector: string;
  path?: string;
  title: string;
  text: string;
}

/**
 * Сценарий туториала: от главной — к созданию мира, чата и тонкой настройке.
 * chatId передаётся, если у пользователя уже есть чат: тогда шаги про общение
 * ведут прямо в него; иначе показывается шаг-подсказка про создание чата.
 */
export function buildTourSteps(chatId: number | null): TourStep[] {
  const chatPath = chatId ? `/chat/${chatId}` : null;

  const chatSteps: TourStep[] = chatPath
    ? [
        {
          path: chatPath,
          selector: '[data-tour="composer"]',
          title: 'Общение',
          text: 'Пишите действие или реплику — персонаж ответит в роли. Ответ можно остановить кнопкой.',
        },
        {
          path: chatPath,
          selector: '[data-tour="message-actions"]',
          title: 'Улучшить ответ',
          text: 'Под сообщением: лайк, перегенерация, свайпы вариантов и редактирование — так ответ становится точнее.',
        },
        {
          path: chatPath,
          selector: '[data-tour="memory"]',
          title: 'Память',
          text: 'Кнопка «Память»: пины и хроника. Добавляйте факты, чтобы ИИ не забывал важное.',
        },
      ]
    : [
        {
          path: '/worlds',
          selector: '[data-tour="new-chat"]',
          title: 'Начните диалог',
          text: 'Создайте чат в любом мире — и вернитесь к туториалу (Настройки → Туториал), чтобы увидеть шаги про общение, варианты ответа и память.',
        },
      ];

  return [
    {
      selector: '[data-tour="new-chat"]',
      title: 'Новый чат',
      text: 'Здесь создаётся чат: выберите мир — персонаж сразу вступит в роль.',
    },
    {
      path: '/worlds',
      selector: '[data-tour="create-world"]',
      title: 'Создание мира',
      text: 'Мир — это вселенная с персонажами и лором. Начните с кнопки «Создать мир».',
    },
    {
      path: '/worlds/new',
      selector: '[data-tour="wizard-basics"]',
      title: 'Шаг 1 — база',
      text: 'Название, жанр и тон: по ним собирается системный промпт мира.',
    },
    {
      path: '/worlds/new',
      selector: '[data-tour="wizard-lore"]',
      title: 'Шаг 2 — лор и правила',
      text: 'Правила и лор задают, что в мире возможно, а что запрещено.',
    },
    {
      path: '/worlds/new',
      selector: '[data-tour="wizard-persona"]',
      title: 'Шаг 3 — персона и локации',
      text: 'Опишите персонажа (характер, стиль речи) и места, где происходят события.',
    },
    {
      path: '/worlds/new',
      selector: '[data-tour="wizard-submit"]',
      title: 'Создать мир',
      text: 'Кнопка создаёт мир и сразу открывает первый чат — можно играть.',
    },
    {
      selector: '[data-tour="chats"]',
      title: 'Ваши чаты',
      text: 'Закрепляйте важные диалоги булавкой — они поднимутся наверх. Список обновляется сам после ответов ИИ.',
    },
    ...chatSteps,
    {
      path: '/settings',
      selector: '[data-tour="palette"]',
      title: 'Палитры',
      text: 'Семь цветовых схем, включая чёрно-белую: акцент и фон меняются мгновенно.',
    },
    {
      path: '/settings',
      selector: '[data-tour="personas"]',
      title: 'Ваши персоны',
      text: 'Кем вы являетесь в чатах. Персона по умолчанию подставляется в новые чаты.',
    },
    {
      path: '/settings',
      selector: '[data-tour="tour"]',
      title: 'Туториал',
      text: 'Запустить экскурсию снова можно здесь в любой момент.',
    },
  ];
}
