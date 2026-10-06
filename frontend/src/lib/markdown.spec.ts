// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest';
import { renderMarkdown } from '@/lib/markdown';

describe('renderMarkdown', () => {
  it('рендерит inline-формулы через KaTeX', () => {
    const html = renderMarkdown('Энергия $E=mc^2$ растёт');
    expect(html).toContain('katex');
  });

  it('рендерит блочные формулы', () => {
    const html = renderMarkdown('$$\n\\int_0^1 x^2 dx\n$$');
    expect(html).toContain('katex-display');
  });

  it('рендерит LaTeX-делимитеры \\[ … \\] и \\( … \\)', () => {
    expect(renderMarkdown('\\[ F(\\omega)=\\int f(t)e^{-i\\omega t}dt \\]')).toContain('katex-display');
    expect(renderMarkdown('Формула \\(E=mc^2\\) тут')).toContain('katex');
  });

  it('рендерит bare \\begin{align} и ```math', () => {
    expect(renderMarkdown('\\begin{align} a &= b \\\\ c &= d \\end{align}')).toContain('katex');
    expect(renderMarkdown('```math\nE=mc^2\n```')).toContain('katex');
  });

  it('не принимает разрыв строки \\\\[6pt] за начало формулы', () => {
    const html = renderMarkdown('строка \\\\[6pt] продолжение');
    expect(html).not.toContain('katex');
  });

  it('экранирует HTML и не пропускает скрипты', () => {
    const html = renderMarkdown('<script>alert(1)</script> **жирный**');
    expect(html).not.toContain('<script>');
    expect(html).toContain('<strong>');
  });

  it('внешние ссылки открываются в новой вкладке', () => {
    const html = renderMarkdown('[ссылка](https://example.com)');
    expect(html).toContain('target="_blank"');
    expect(html).toContain('rel="noopener noreferrer"');
  });
});
