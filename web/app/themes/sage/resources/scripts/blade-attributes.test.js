/**
 * Test dei `>` negli attributi HTML delle view Blade (node --test, `npm run test:js`).
 *
 * Il contenuto della pagina passa da wptexturize (the_content, priorità 10)
 * dopo il render dei blocchi (do_blocks, priorità 9): wptexturize divide
 * l'HTML in tag e testo cercando i `>`, quindi un `>` dentro un attributo
 * (es. la variante Tailwind `[&>*+*]:mt-4`) chiude il tag a metà e il resto
 * dell'attributo viene trattato come testo (virgolette in `&#8243;`).
 *
 * Due controlli.
 *
 * 1. Gli attributi scritti come HTML. Vengono ignorati:
 *  - il codice PHP/Blade: `{{ }}`, `{!! !!}`, `@php … @endphp`, gli argomenti
 *    delle direttive (`@if (...)`, `@class([...])`), che contengono `->`, `=>`
 *    e confronti; nei valori degli attributi conta solo il testo letterale
 *    attorno a `{{ }}`;
 *  - i commenti `{{-- --}}` e `<!-- -->`;
 *  - gli attributi dinamici dei componenti (`<x-ui.title :tag="$a > $b">`):
 *    sono espressioni PHP passate come props, non attributi stampati. Lo stesso
 *    `:attr` su un elemento HTML (es. Alpine) e il `::attr` di un componente
 *    (escape di Alpine, stampato come `:attr`) sono invece stampati come sono,
 *    quindi vengono controllati;
 *  - il contenuto di `<script>` e `<style>`.
 *
 * 2. Le stringhe PHP che finiscono negli attributi: `@class(['[&>p]:mb-0'])`,
 *    `{{ $a ? '[&>*]:mt-4' : '' }}`, `$attributes->class([...])` e `->merge`,
 *    una prop con una stringa letterale. Il controllo 1 non le vede, perché
 *    ignora il codice; questo cerca nel sorgente (senza commenti, `<script>` e
 *    `<style>`) le varianti arbitrarie di Tailwind con un `>`, cioè un `[…]`
 *    senza spazi né apici. `->` e `=>` non contano: sono PHP (`$a[$b->c]`).
 */

import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, test } from 'node:test';

import { maskBlade, maskComments } from './blade-source.js';

const themeDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const viewsDir = path.join(themeDir, 'resources/views');

/**
 * Attributi con un `>` nel valore, con la riga.
 *
 * @param {string} source La view Blade.
 * @returns {{ line: number, tag: string, attribute: string, value: string }[]}
 */
export function attributesWithGt(source) {
  const masked = maskBlade(source);
  const lineAt = (index) => source.slice(0, index).split('\n').length;
  const found = [];
  const tagStart = /<([a-zA-Z][\w:.-]*)/g;
  let match;

  while ((match = tagStart.exec(masked))) {
    const tag = match[1];
    const component = tag.startsWith('x-');
    let i = tagStart.lastIndex;

    for (;;) {
      while (/\s/.test(masked[i] ?? '')) {
        i++;
      }

      if (i >= masked.length || masked[i] === '>' || masked.startsWith('/>', i)) {
        break;
      }

      const name = /^[^\s=>/"']+/.exec(masked.slice(i))?.[0];

      if (!name) {
        i++;
        continue;
      }

      i += name.length;

      while (/\s/.test(masked[i] ?? '')) {
        i++;
      }

      if (masked[i] !== '=') {
        continue;
      }

      i++;

      while (/\s/.test(masked[i] ?? '')) {
        i++;
      }

      const quote = masked[i] === '"' || masked[i] === "'" ? masked[i] : null;
      const start = quote ? i + 1 : i;
      let end = start;

      while (end < masked.length && (quote ? masked[end] !== quote : !/[\s>]/.test(masked[end]))) {
        end++;
      }

      const value = masked.slice(start, end);
      const dynamic = component && name.startsWith(':') && !name.startsWith('::');

      if (!dynamic && value.includes('>')) {
        found.push({
          line: lineAt(start + value.indexOf('>')),
          tag,
          attribute: name,
          value: source.slice(start, end).trim(),
        });
      }

      i = quote ? end + 1 : end;
    }

    tagStart.lastIndex = i;
  }

  return found;
}

/**
 * Varianti arbitrarie di Tailwind con un `>` (`[&>p]:mb-0`), anche dentro il
 * codice PHP che le stampa, con la riga.
 *
 * @param {string} source La view Blade.
 * @returns {{ line: number, variant: string }[]}
 */
export function arbitraryVariantsWithGt(source) {
  const lineAt = (index) => source.slice(0, index).split('\n').length;

  return [...maskComments(source).matchAll(/\[[^\]\s'"]*(?<![-=])>[^\]\s'"]*\][^\s'"]*/g)].map(
    (match) => ({ line: lineAt(match.index), variant: match[0] }),
  );
}

/** Tutte le view Blade sotto resources/views. */
const bladeFiles = (dir) =>
  fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const file = path.join(dir, entry.name);

    if (entry.isDirectory()) {
      return bladeFiles(file);
    }

    return entry.name.endsWith('.blade.php') ? [file] : [];
  });

describe('`>` negli attributi Blade', () => {
  test('nessuna view ha un `>` nel valore di un attributo', () => {
    const files = bladeFiles(viewsDir);
    const problems = files.flatMap((file) =>
      attributesWithGt(fs.readFileSync(file, 'utf8')).map(
        ({ line, tag, attribute, value }) =>
          `${path.relative(themeDir, file)}:${line} <${tag} ${attribute}="${value}">`,
      ),
    );

    assert.ok(files.length > 0, 'Nessuna view trovata in resources/views.');
    assert.deepEqual(
      problems,
      [],
      `\`>\` nel valore di un attributo: wptexturize (dopo do_blocks) lo prende per la fine del tag e rompe l'attributo. Usa utility senza \`>\` (space-y-4, *:) o lo style.css del blocco (CONVENTIONS.md, checklist per un nuovo blocco):\n- ${problems.join('\n- ')}`,
    );
  });

  test('nessuna view stampa una variante arbitraria con `>` da una stringa PHP', () => {
    const problems = bladeFiles(viewsDir).flatMap((file) =>
      arbitraryVariantsWithGt(fs.readFileSync(file, 'utf8')).map(
        ({ line, variant }) => `${path.relative(themeDir, file)}:${line} ${variant}`,
      ),
    );

    assert.deepEqual(
      problems,
      [],
      `Variante arbitraria con \`>\` (anche in @class, {{ }}, $attributes->class/merge o in una prop): finisce in un attributo, dove wptexturize (dopo do_blocks) la prende per la fine del tag. Usa utility senza \`>\` (space-y-4, *:) o lo style.css del blocco (CONVENTIONS.md, checklist per un nuovo blocco):\n- ${problems.join('\n- ')}`,
    );
  });

  describe('rileva i `>` e ignora il codice', () => {
    test('variante Tailwind con `>`, con file e riga', () => {
      const source = '<div>\n  <ul class="flex [&>*+*]:mt-4">\n</ul></div>';

      assert.deepEqual(attributesWithGt(source), [
        { line: 2, tag: 'ul', attribute: 'class', value: 'flex [&>*+*]:mt-4' },
      ]);
    });

    test('attributi statici dei componenti e `:attr` di un elemento HTML', () => {
      const source = [
        '<x-block.section :section="$section" class="[&>p]:mb-0">',
        "<div :class=\"open > 0 ? 'a' : 'b'\"></div>",
        "<a href='/?a=1' data-x='a>b'>x</a>",
        '</x-block.section>',
      ].join('\n');

      assert.deepEqual(
        attributesWithGt(source).map(({ line, attribute }) => [line, attribute]),
        [
          [1, 'class'],
          [2, ':class'],
          [3, 'data-x'],
        ],
      );
    });

    test("`::attr` di Alpine su un componente è stampato com'è, quindi conta", () => {
      const source = "<x-ui.button ::class=\"open > 0 ? 'a' : 'b'\">A</x-ui.button>";

      assert.deepEqual(
        attributesWithGt(source).map(({ line, attribute }) => [line, attribute]),
        [[1, '::class']],
      );
    });

    test('nessun falso positivo dal codice Blade/PHP e dai commenti', () => {
      const source = [
        '{{-- <div class="[&>*]:mt-4"> --}}',
        '<!-- <div class="[&>*]:mt-4"> -->',
        '@php',
        "  $a = ['b' => $c->d > 1];",
        '@endphp',
        "@php($x = ['a' => 1])",
        '@if ($a > $b && $c->d)',
        "  <x-ui.title :tag=\"$a > $b ? 'h2' : 'h3'\" :block=\"['title' => __('Ciao')]\">Titolo</x-ui.title>",
        '@endif',
        "<div class=\"{{ $a > 1 ? 'p-4' : '' }} mb-4\" @class(['p-4' => $a > 1]) data-x=\"{!! $b->c !!}\">",
        '  <p class="mb-4">{{ $a > $b }} > testo</p>',
        '</div>',
        '<script type="application/ld+json">{"a": "<b class=\\"x>y\\">"}</script>',
        '<input value=a>',
      ].join('\n');

      assert.deepEqual(attributesWithGt(source), []);
    });
  });

  describe('varianti arbitrarie con `>` nelle stringhe PHP stampate', () => {
    test('@class, ternario in {{ }}, $attributes->class/merge e prop con stringa letterale', () => {
      const source = [
        "<div @class(['[&>p]:mb-0', 'p-4' => $a > 1])>",
        "<div class=\"{{ $a ? '[&>*]:mt-4' : '' }}\">",
        "<div {{ $attributes->class(['[&>*]:mt-4']) }}>",
        "<div {{ $attributes->merge(['class' => 'flex [&>li]:p-2']) }}>",
        '<x-ui.button :class="\'[&>p]:mb-0\'">A</x-ui.button>',
      ].join('\n');

      assert.deepEqual(arbitraryVariantsWithGt(source), [
        { line: 1, variant: '[&>p]:mb-0' },
        { line: 2, variant: '[&>*]:mt-4' },
        { line: 3, variant: '[&>*]:mt-4' },
        { line: 4, variant: '[&>li]:p-2' },
        { line: 5, variant: '[&>p]:mb-0' },
      ]);
    });

    test('nessun falso positivo da commenti, script, style e codice PHP', () => {
      const source = [
        "{{-- <div @class(['[&>p]:mb-0'])> --}}",
        '<!-- <div class="[&>*]:mt-4"> -->',
        '<style>.a > [data-x] { color: red; }</style>',
        '<script>if (a[0]>b) {}</script>',
        "@php $a = ['b' => $c->d > 1]; @endphp",
        "@foreach ($items as $k => $v) {{ $v['a'] > $x[1] }} {{ $a[$b->c] }} {{ $m[$k=>1] }} @endforeach",
        "<div @class(['p-4' => $a[0] > 1])>",
      ].join('\n');

      assert.deepEqual(arbitraryVariantsWithGt(source), []);
    });
  });
});
