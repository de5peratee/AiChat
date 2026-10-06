import MarkdownIt from 'markdown-it';
import markdownItKatex from '@vscode/markdown-it-katex';
import DOMPurify from 'dompurify';

// Синглтоны уровня модуля: markdown-it и DOMPurify-hook создаются один раз на приложение,
// а не на каждый экземпляр компонента (иначе число глобальных hook'ов растёт O(n)).
const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
  typographer: true,
}).use(markdownItKatex, {
  throwOnError: false,
  enableBareBlocks: true,
  enableFencedBlocks: true,
});

// Внешние ссылки — в новой вкладке. Делаем это на уровне рендерера (надёжнее, чем DOM-хук),
// а атрибуты разрешаем DOMPurify через ADD_ATTR.
const defaultLinkOpen = md.renderer.rules.link_open ?? ((tokens, idx, options, _env, self) => self.renderToken(tokens, idx, options));
md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
  tokens[idx].attrSet('target', '_blank');
  tokens[idx].attrSet('rel', 'noopener noreferrer');
  return defaultLinkOpen(tokens, idx, options, env, self);
};

/**
 * Модели пишут формулы в разных делиммитерах: KaTeX-плагин понимает только `$…$`/`$$…$$`.
 * Нормализуем LaTeX-варианты `\(…\)`/`\[…\]` (не трогая `\\[6pt]`-разрывы строк).
 */
function normalizeMath(content: string): string {
  return content
    .replace(/(?<!\\)\\\[([\s\S]*?)(?<!\\)\\\]/g, (_match, body: string) => `\n$$\n${body.trim()}\n$$\n`)
    .replace(/(?<!\\)\\\(([\s\S]*?)(?<!\\)\\\)/g, (_match, body: string) => `$${body.trim()}$`);
}

/**
 * Рендер ответа ассистента: markdown + формулы (KaTeX).
 * HTML экранируется markdown-it (html:false), результат дополнительно санитизируется DOMPurify.
 * MathML-теги KaTeX сохраняются дефолтным профилем DOMPurify.
 */
export function renderMarkdown(content: string): string {
  return DOMPurify.sanitize(md.render(normalizeMath(content)), { ADD_ATTR: ['target', 'rel'] });
}
