import type { Component } from 'vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

/**
 * Render a component to an HTML string and parse it into a queryable document.
 *
 * Uses Vue's own server renderer, so component tests need no extra dependencies.
 */
export async function render(
    component: Component,
    props: Record<string, unknown> = {},
): Promise<{ html: string; text: string }> {
    const app = createSSRApp({ render: () => h(component, props) });
    const html = await renderToString(app);

    const text = html
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    return { html, text };
}
