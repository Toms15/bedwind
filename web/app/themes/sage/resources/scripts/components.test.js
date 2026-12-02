/**
 * Test dei componenti Blade (node --test, `npm run test:js`).
 *
 * Ogni resources/views/components/<ruolo>/<nome>.blade.php deve avere un
 * esempio nella styleguide (<x-<ruolo>.<nome> in styleguide.blade.php) e una
 * riga nella tabella dei componenti di CONVENTIONS.md; ogni riga della tabella
 * deve corrispondere a un componente che esiste.
 * Un .blade.php fuori da components/<ruolo>/ (nella radice o più in basso) fa
 * fallire il test.
 */

import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, test } from 'node:test';

import { maskBlade } from './blade-source.js';

const themeDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const componentsDir = path.join(themeDir, 'resources/views/components');

/**
 * Tag dei componenti (`x-ui.button`) dai file in components/<ruolo>/.
 *
 * @param {string} dir
 * @returns {string[]}
 */
export function componentTags(dir = componentsDir) {
  return fs
    .readdirSync(dir, { withFileTypes: true })
    .filter((entry) => entry.isDirectory())
    .flatMap((role) =>
      fs
        .readdirSync(path.join(dir, role.name), { withFileTypes: true })
        .filter((file) => file.isFile() && file.name.endsWith('.blade.php'))
        .map((file) => `x-${role.name}.${file.name.replace(/\.blade\.php$/, '')}`),
    )
    .sort();
}

/**
 * File `.blade.php` sotto components/ che non stanno esattamente in
 * components/<ruolo>/ (nella radice o in una sottocartella annidata), relativi a `dir`.
 *
 * @param {string} dir
 * @returns {string[]}
 */
export function misplacedComponents(dir = componentsDir) {
  return fs
    .readdirSync(dir, { recursive: true })
    .map((file) => file.split(path.sep).join('/'))
    .filter((file) => file.endsWith('.blade.php') && file.split('/').length !== 2)
    .sort();
}

const escape = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/**
 * Indica se la view usa il componente (`<x-ui.image ` o `<x-ui.image>`, non
 * `<x-ui.image-grid`) nel markup: un esempio in un commento o in codice PHP
 * (`@php`, `{{ }}`, stringhe) non è un esempio.
 *
 * @param {string} view
 * @param {string} tag
 */
export const usesComponent = (view, tag) =>
  new RegExp(`<${escape(tag)}(?=[\\s/>])`).test(maskBlade(view));

/**
 * Componenti nella tabella di CONVENTIONS.md: la prima cella `<x-…>` di ogni
 * riga della sezione `## Componenti` (fino al titolo `##` successivo).
 *
 * @param {string} markdown
 * @returns {string[]}
 */
export const documentedTags = (markdown) => {
  const section = /^## Componenti\s*$([\s\S]*?)(?=^## |(?![\s\S]))/m.exec(markdown)?.[1] ?? '';

  return [...section.matchAll(/^\|\s*`<(x-[a-z0-9.-]+)>`\s*\|/gm)].map((match) => match[1]);
};

/**
 * Problemi dei componenti, come messaggi pronti per l'errore del test. Vuoto se tutto torna.
 *
 * @param {{ tags: string[], styleguide: string, conventions: string }} input
 * @returns {string[]}
 */
export function componentProblems({ tags, styleguide, conventions }) {
  const documented = documentedTags(conventions);
  const problems = [];

  for (const tag of tags) {
    if (!usesComponent(styleguide, tag)) {
      problems.push(
        `<${tag}>: nessun esempio in resources/views/styleguide.blade.php. Aggiungilo con le varianti principali.`,
      );
    }

    if (!documented.includes(tag)) {
      problems.push(
        `<${tag}>: nessuna riga nella tabella dei componenti di CONVENTIONS.md (sezione Componenti).`,
      );
    }
  }

  for (const tag of documented) {
    if (!tags.includes(tag)) {
      problems.push(
        `<${tag}>: in CONVENTIONS.md ma non esiste in resources/views/components/. Togli la riga o correggi il nome.`,
      );
    }
  }

  return problems;
}

describe('componenti Blade', () => {
  test('ogni componente ha un esempio nella styleguide e una riga in CONVENTIONS.md', () => {
    const problems = componentProblems({
      tags: componentTags(),
      styleguide: fs.readFileSync(
        path.join(themeDir, 'resources/views/styleguide.blade.php'),
        'utf8',
      ),
      conventions: fs.readFileSync(path.join(themeDir, 'CONVENTIONS.md'), 'utf8'),
    });

    assert.deepEqual(problems, [], `Componenti non conformi:\n- ${problems.join('\n- ')}`);
  });

  test('trova i componenti delle cartelle per ruolo', () => {
    const tags = componentTags();

    assert.ok(tags.includes('x-ui.button'));
    assert.ok(tags.includes('x-block.section'));
    assert.ok(tags.every((tag) => /^x-[a-z0-9-]+\.[a-z0-9-]+$/.test(tag)));
  });

  test('nessun componente fuori da components/<ruolo>/', () => {
    const misplaced = misplacedComponents();

    assert.deepEqual(
      misplaced,
      [],
      `Componenti fuori da una cartella per ruolo: spostali in resources/views/components/<ruolo>/ (ui, content, acf, block; CONVENTIONS.md, sezione Componenti):\n- ${misplaced.join('\n- ')}`,
    );
  });

  test('trova i componenti nella radice e nelle sottocartelle annidate', () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'components-'));

    try {
      fs.mkdirSync(path.join(dir, 'ui/sub'), { recursive: true });
      fs.writeFileSync(path.join(dir, 'radice.blade.php'), '');
      fs.writeFileSync(path.join(dir, 'ui/button.blade.php'), '');
      fs.writeFileSync(path.join(dir, 'ui/sub/annidato.blade.php'), '');
      fs.writeFileSync(path.join(dir, 'ui/note.md'), '');

      assert.deepEqual(misplacedComponents(dir), ['radice.blade.php', 'ui/sub/annidato.blade.php']);
      assert.deepEqual(componentTags(dir), ['x-ui.button']);
    } finally {
      fs.rmSync(dir, { recursive: true, force: true });
    }
  });

  describe('rileva i problemi', () => {
    const conventions = [
      '## Componenti',
      '',
      '| Componente | Uso |',
      '| --- | --- |',
      '| `<x-ui.button>` | Link |',
      '| `<x-ui.image>` | Immagine |',
    ].join('\n');
    const styleguide = '<x-ui.button link="#">A</x-ui.button>\n<x-ui.image :id="1" />';

    test('nessun problema se esempio e riga ci sono', () => {
      assert.deepEqual(
        componentProblems({ tags: ['x-ui.button', 'x-ui.image'], styleguide, conventions }),
        [],
      );
    });

    test('esempio mancante, anche se commentato o con un prefisso uguale', () => {
      const problems = componentProblems({
        tags: ['x-ui.button', 'x-ui.image'],
        styleguide:
          '<x-ui.button>A</x-ui.button>\n{{-- <x-ui.image :id="1" /> --}}\n<x-ui.image-grid />',
        conventions,
      });

      assert.deepEqual(problems, [
        '<x-ui.image>: nessun esempio in resources/views/styleguide.blade.php. Aggiungilo con le varianti principali.',
      ]);
    });

    test('un esempio in un commento HTML o in codice PHP non conta', () => {
      const problems = componentProblems({
        tags: ['x-ui.button', 'x-ui.image'],
        styleguide: [
          '<x-ui.image :id="1" />',
          '<!-- <x-ui.button>A</x-ui.button> -->',
          "@php $x = '<x-ui.button />'; @endphp",
          "{{ '<x-ui.button />' }}",
        ].join('\n'),
        conventions,
      });

      assert.deepEqual(problems, [
        '<x-ui.button>: nessun esempio in resources/views/styleguide.blade.php. Aggiungilo con le varianti principali.',
      ]);
    });

    test('solo le righe della sezione Componenti contano come documentazione', () => {
      const markdown = [
        '## Blocchi',
        '| `<x-ui.alert>` | Citato altrove |',
        conventions,
        '### Icone',
        '| `<x-ui.icon>` | Icona |',
        '## Styleguide',
        '| `<x-ui.title>` | Citato altrove |',
      ].join('\n');

      assert.deepEqual(documentedTags(markdown), ['x-ui.button', 'x-ui.image', 'x-ui.icon']);
    });

    test('riga mancante e riga di un componente che non esiste', () => {
      const problems = componentProblems({
        tags: ['x-ui.button', 'x-block.section'],
        styleguide: `${styleguide}\n<x-block.section :section="$s">x</x-block.section>`,
        conventions,
      });

      assert.equal(problems.length, 2);
      assert.match(problems[0], /^<x-block\.section>: nessuna riga nella tabella/);
      assert.match(problems[1], /^<x-ui\.image>: in CONVENTIONS\.md ma non esiste/);
    });
  });
});
