# Migliorie al boilerplate Bedrock + Sage

> Analisi del 2026-11-18, fatta da tre subagenti: Bedrock/config, PHP del tema, frontend del tema.
> Ogni voce ha un ID `Mxx`. Lo stesso ID è usato nei todo di Solo (progetto `sage`) e nella scratchpad "Diario lavori".
> I riferimenti `BED-/PHP-/FE-` sono gli ID originali dei singoli report, utili per la tracciabilità.
> Percorsi del tema relativi a `web/app/themes/sage/`.

**Legenda.** Stato: ⬜ da fare · 🔄 in corso · ✅ fatto (con commit). Priorità: 🔴 Alta · 🟠 Media · 🟢 Bassa. Effort: S (< 1h) · M (mezza giornata) · L (1+ giorni).

## Riepilogo

| ID | Stato | Titolo | Area | Prio | Effort | Dipende da |
|---|---|---|---|---|---|---|
| M01 | ✅ | Blocco `only-text`: view mancante, campi e categoria | Blocchi | 🔴 | S | – |
| M02 | ✅ | Rimuovere codice di test da layout, header, editor.css | Frontend | 🔴 | S | – |
| M03 | ✅ | Componente `x-button` (variabile undefined, a11y, rel) | Frontend | 🔴 | S | – |
| M04 | ✅ | Ripristinare focus visibile e sottolineatura link | A11y | 🔴 | S | – |
| M05 | ✅ | Design token in `@theme` condivisi app/editor | Frontend | 🔴 | M | – |
| M06 | ✅ | Upload SVG sicuro | Sicurezza | 🔴 | M | – |
| M07 | ✅ | Hook `add_attachment` non sicuro | Sicurezza | 🔴 | S | – |
| M08 | ✅ | `development.php`: ripristinare `WP_DEBUG` | Config | 🔴 | S | – |
| M09 | ✅ | `npm update`: chiudere le vulnerabilità | Dipendenze | 🔴 | S | – |
| M10 | ✅ | ACF Pro gestito via Composer | Dipendenze | 🔴 | S | – |
| M11 | ✅ | `.idea` fuori da git e `.gitignore` completo | Repo | 🟠 | S | – |
| M12 | ✅ | `debug.log` fuori dalla webroot, `WP_DEBUG` esplicito in prod | Sicurezza | 🟠 | S | M08 |
| M13 | ✅ | Aggiornare le dipendenze Composer e WP 7.x | Dipendenze | 🟠 | M | M10 |
| M14 | ✅ | Upgrade major di Vite / `@roots/vite-plugin` | Dipendenze | 🟠 | M | M09 |
| M15 | ✅ | Traduzioni core via Composer, rimozione di twentytwentyfive | Dipendenze | 🟢 | M | M13 |
| M16 | ✅ | Metadati e branding (composer, style.css, LICENSE, vincoli PHP) | Repo | 🟢 | S | – |
| M17 | ✅ | `excerpt_more` duplicato e helper deboli | PHP | 🟠 | S | – |
| M18 | ✅ | Rewrite degli archivi (mensili, paginazione, flush) | PHP | 🟠 | M | – |
| M19 | ✅ | CPT `faq`: configurazione coerente | PHP | 🟠 | S | – |
| M20 | ✅ | `wp-embed` deregistrato male | PHP | 🟠 | S | – |
| M21 | ✅ | Filtro `allowed_block_types_all` | Blocchi | 🟠 | S | – |
| M22 | ✅ | `BlockRenderer::render` (ex `render_acf_block`): pulizia e tipizzazione | Blocchi | 🟢 | S | M01 |
| M23 | ✅ | Query dei post: N+1, dimensione immagini, date | Performance | 🟠 | S | – |
| M24 | ✅ | Componenti `x-alert`, `x-share`, `x-title`, placeholder ACF | Frontend | 🟠 | M | M05 |
| M25 | ✅ | Breadcrumb: Composer + componente + JSON-LD | SEO/A11y | 🟠 | M | M28 |
| M26 | ✅ | i18n completo (sorgente italiana, en_US, `resources/lang`) | i18n | 🟠 | S | – |
| M27 | ✅ | Landmark del layout, skip link, custom logo | A11y | 🟢 | S | M04 |
| M28 | ✅ | Architettura: Service Provider e classi PSR-4 | Architettura | 🟠 | L | – |
| M29 | ✅ | Registrazione dei blocchi via manifest, asset JS/CSS per blocco | Blocchi | 🟢 | M | M28, M22 |
| M30 | ✅ | Separare i field group ACF comuni da quelli specifici | Blocchi | 🟢 | M | M01 |
| M31 | ✅ | Struttura cartelle dei componenti e styleguide di sviluppo | Frontend | 🟢 | M | M24 |
| M32 | ✅ | `base` di Vite indipendente dal nome del tema | DX | 🟠 | S | – |
| M33 | ✅ | Strategia per font e immagini responsive | Performance | 🟠 | M | M05 |
| M34 | ✅ | `editor.js`: meno fragile, meno costoso | Editor | 🟢 | S | – |
| M35 | ✅ | PHPStan/Larastan + Pest + script Composer | Qualità | 🟠 | M | – |
| M36 | ✅ | Lint e format frontend + `.nvmrc` | Qualità | 🟠 | M | – |
| M37 | ✅ | CI su GitHub Actions + Dependabot | DX | 🟠 | M | M10, M35, M36 |
| M38 | ✅ | Ambiente locale riproducibile, deploy, `solo.yml` | DX | 🟠 | M | – |
| M39 | ✅ | README e documentazione delle convenzioni | Docs | 🟠 | S | M10, M38 |
| M40 | ✅ | Permalink di default nel setup (404 e rewrite non funzionano) | Config | 🟠 | S | – |
| M41 | ✅ | URL inesistenti a più segmenti rispondono 200 in locale (Valet/Herd PHP_SELF) | Ambiente | 🟢 | S | – |
| M42 | ✅ | `composer update` del tema (27 advisory → 0, Acorn 5.1, platform PHP 8.2) | Dipendenze | 🔴 | S | M35 |
| M43 | ✅ | Commenti e docblock in italiano (tema, config, CI; esclusi i file upstream) | Coerenza | 🟠 | M | – |
| M44 | ✅ | README e CONVENTIONS in italiano, descrizione e topics del repo GitHub | Docs | 🟠 | S | M43 |
| M45 | ✅ | File `config/environments/production.php` | Config | 🟠 | S | – |
| M46 | ✅ | Set di icone Phosphor Icons (componente Blade, solo icone usate) | Frontend | 🟠 | M | M31 |
| M47 | ✅ | Wizard per nuovi blocchi ACF (`npm run make:block`) | DX | 🟠 | M | M29, M30, M46 |
| M48 | ✅ | Setup guidato del progetto (`php bin/setup.php`) | DX | 🟠 | M | M47 |
| M49 | ✅ | Campo gallery nel wizard e `<x-ui.image>` tollerante (ID, array ACF, WP_Post) | Blocchi | 🟠 | S | M47 |
| M50 | ✅ | Styleguide: utility in un layer dedicato (varianti responsive sovrascritte da app.css) | Frontend | 🔴 | S | — |
| M51 | ✅ | Aggiornare symfony/routing e http-kernel del tema (advisory 2026-11-25, CI rossa) | Sicurezza | 🔴 | S | — |
| M52 | ✅ | `BlockFields::read()`: lettura dei campi del blocco in un modulo PHP, il wizard emette solo lo schema | Blocchi | 🟠 | M | M47, M49 |
| M53 | ✅ | Upload SVG: test di caratterizzazione e predicati unici per nome e contenuto | Sicurezza | 🟠 | M | M06 |
| M54 | ✅ | Sezione di blocco: `BlockSection` e `<x-block.section>`, test di coerenza ACF ↔ classi | Blocchi | 🟠 | M | M52 |
| M55 | ✅ | `contents` di `data()` solo con la convenzione dei titoli | Blocchi | 🟢 | M | M54 |
| M56 | ✅ | Blocchi di default del boilerplate (Hero, Testo e immagine, Card, Galleria, CTA, FAQ, Separatore, Carosello con Swiper) | Blocchi | 🟠 | L | M47, M52, M54, M55 |
| M57 | ✅ | Passi del setup con tipo esplicito (`Step` con `kind` e `wp`, niente decisioni sul titolo) | DX | 🟢 | S | M48 |
| M58 | ✅ | Test di parità delle costanti Phosphor JS ↔ PHP (`WEIGHTS`, `DEFAULT_WEIGHT`, `NAME_PATTERN`) | Qualità | 🟢 | S | – |
| M59 | ✅ | Controlli automatici dal retro di M52–M58: `>` negli attributi Blade, `RESERVED_NAMES` ↔ variabili generate, esempio in styleguide per ogni componente | Qualità | 🟠 | S | M52, M54, M56 |
| M60 | ✅ | Brief riutilizzabili per i subagenti (implementazione e review) in `docs/agents/` | DX | 🟢 | S | – |
| M61 | ✅ | Opzioni del tema (ACF) con logo positivo e negativo; header e footer li usano, footer a griglia | Tema | 🟠 | M | – |
| M62 | ✅ | Personalizzazione header per pagina: logo della pagina e menu della pagina (ACF) | Tema | 🟠 | M | M61 |
| M63 | ✅ | Posizioni menu Navigazione mobile e Link utili (solo registrazione) | Tema | 🟢 | S | – |
| M64 | ✅ | Quattro Sidebar del footer, una per colonna; titoli dei widget in `<p class="widget-title">` | Tema | 🟢 | S | M61 |

**Ordine consigliato.** Fase 0 (M01–M10), poi Fase 1 (M11–M16), Fase 2 (M17–M27), Fase 3 (M28–M34), Fase 4 (M35–M39).

---

## Fase 0: bug bloccanti e sicurezza

### M01 – Blocco `only-text`: view mancante, campi e categoria 🔴 S
*Fonti: FE-01, PHP-01, PHP-09, FE-07, PHP-08*
- **Problema**
  - `resources/views/blocks/only-text/only-text.blade.php:36` fa `@include('modules.contents.only-text')`, ma `resources/views/modules/` non esiste. Sul frontend il blocco genera `View [modules.contents.only-text] not found`. Nell'editor l'errore non si vede, perché lì viene mostrato solo il placeholder.
  - Le righe 8–31 della view duplicano a mano la logica di `get_block_data()` (`app/helpers.php:180`).
  - Il field group dei blocchi ha un singolo campo Link `button`, mentre l'helper legge `buttons`. Il riferimento giusto è `buttons` (decisione del 2026-11-19): va aggiornato il field group. Il campo `list_style` non viene mai letto: va rimosso perché non più utilizzato.
  - `block.json:7` dichiara la categoria `"contents"`, che non è registrata. Quelle esistenti sono `carousels`, `dynamic-content`, `static-content`, `commons`, `heroes`, `dividers`. Manca anche `"textdomain"`.
- **Soluzione**
  - La view del blocco resta snella: usa `get_block_data($block)` e fa `@include("modules.<slug>")`. Il markup sta in `resources/views/modules/<slug>.blade.php` (decisione del 2026-11-19).
  - Nel field group `group_69c1778d2ba98` sostituire il campo Link `button` con un Repeater `buttons` che contiene un sotto-campo Link `button`. La view renderizza tutti i bottoni con `<x-button>`. Etichette in italiano. Rimuovere `list_style`.
  - Applicare la convenzione dei blocchi: `<section id class="w-full overflow-x-clip {padding} {margin}">` con dentro `<div class="container mx-auto px-6 3xl:px-0">`. L'id è sempre presente: anchor, altrimenti l'id del blocco ACF. Definire il breakpoint `3xl` in `@theme`.
  - Impostare `"category": "static-content"` e `"textdomain": "sage"`.

### M02 – Rimuovere codice di test 🔴 S
*Fonti: FE-05, PHP-02, FE-08*
- **Problema**
  - `layouts/app.blade.php:26-34` contiene un `<x-button :link="'Link here'">` dentro `<main>`, quindi compare su ogni pagina.
  - `sections/header.blade.php:6` contiene `<p class="text-3xl text-red-500">Test</p>`.
  - `resources/css/editor.css:3-28` ha stili per un campo `prova_colore` che non esiste.
- **Soluzione:** eliminare tutto. Per avere un catalogo dei componenti, vedi M31.

### M03 – Componente `x-button` 🔴 S
*Fonti: FE-02, PHP-03*
- **Problema** in `components/button.blade.php:34-37`:
  - `$label ?: $message` usa `$message`, che non è dichiarata tra le `@props`. Con `label` vuoto si ottiene "Undefined variable".
  - `aria-label` sovrascrive il testo visibile, violando WCAG 2.5.3.
  - Con `target="_blank"` manca `rel="noopener noreferrer"`.
  - Le varianti sono ancora i segnaposto `'...'`.
  - `$attributes` non viene unito, quindi le classi passate dall'esterno si perdono.
  - Il `<button>` non ha `type`.
- **Soluzione**
  ```blade
  <a href="{{ $link }}" @if($target==='_blank') target="_blank" rel="noopener noreferrer" @endif
     {{ $attributes->class(['inline-flex items-center justify-center', $variantClass]) }}
     @if($label) aria-label="{{ $label }}" @endif>{{ $slot }}</a>
  ```
  Definire varianti reali (primary, secondary, ghost) e aggiungere `type="button"` al `<button>`.

### M04 – Focus visibile e sottolineatura dei link 🔴 S
*Fonte: FE-03*
- **Problema:** `resources/css/app.css:14-16` applica `* { @apply !no-underline focus-visible:!ring-0 focus-visible:!shadow-none focus-visible:outline-0 }`. Il focus sparisce ovunque, compreso lo skip link (WCAG 2.4.7), e i link nel testo perdono la sottolineatura (WCAG 1.4.1).
- **Soluzione**
  ```css
  @layer base { :focus-visible { @apply outline-2 outline-offset-2 outline-current; } }
  ```
  Togliere la sottolineatura solo sui componenti che ne hanno bisogno.

### M05 – Design token in `@theme` condivisi 🔴 M
*Fonti: FE-04, FE-16, FE-08*
- **Problema**
  - Diverse classi usano token che non esistono: `font-body`, `text-small`, `text-primary-500`, `bg-black-950/30`, `text-black-700`. Si trovano in `share`, `carousel-navigation`, `acf-block-*` e `app/breadcrumbs.php`, mentre `@theme` in `app.css:5-9` è vuoto. Tailwind v4 quindi non genera quelle classi.
  - `theme.json` contiene 247 colori della palette Tailwind e solo i font di sistema.
  - `editor.css` non importa i token, quindi l'editor e il frontend divergono.
- **Soluzione:** creare `resources/css/theme.css` con i token, e importarlo sia da `app.css` sia da `editor.css`.
  ```css
  @theme {
    --color-*: initial;
    --color-white: #fff; --color-black: #000;
    --color-primary-500: oklch(...); --color-black-700: …; --color-black-950: …;
    --font-body: "Inter", ui-sans-serif, system-ui, sans-serif;
    --text-small: 0.875rem;
  }
  ```
  Aggiungere anche `layout.wideSize` e `spacingSizes` a `theme.json`.

### M06 – Upload SVG sicuro 🔴 M
*Fonte: PHP-11*
- **Problema:** `app/helpers.php:16-20` aggiunge `$mimes['svg']` per chiunque abbia `upload_files`. Un SVG con `<script>` diventa uno stored XSS. Le righe che abilitano `webp` e `ico` sono ridondanti, perché il core li consente già.
- **Soluzione:** abilitare gli SVG solo per `manage_options` e sanitizzarli in `wp_handle_upload_prefilter` con `enshrined/svg-sanitize`, oppure usare il plugin Safe SVG via Composer.

### M07 – Hook `add_attachment` non sicuro 🔴 S
*Fonte: PHP-12*
- **Problema:** `app/helpers.php:25-40` usa `$_REQUEST['name']` senza sanitizzazione e senza fallback.
  - Negli upload via REST, Gutenberg o WP-CLI la chiave non c'è. Ne risultano un warning e un `preg_replace(null)`, e titolo e alt vengono svuotati.
  - Il valore finisce in `_wp_attachment_image_alt` senza sanitizzazione.
  - L'hook si applica anche a PDF e video.
- **Soluzione**
  ```php
  add_action('add_attachment', function (int $id): void {
      if (! wp_attachment_is_image($id)) return;
      $name = sanitize_text_field(str_replace(['-', '_'], ' ',
          pathinfo(get_attached_file($id), PATHINFO_FILENAME)));
      wp_update_post(['ID' => $id, 'post_title' => $name]);
      update_post_meta($id, '_wp_attachment_image_alt', $name);
  });
  ```

### M08 – `development.php`: ripristinare `WP_DEBUG` 🔴 S
*Fonte: BED-02*
- **Problema:** la modifica non committata a `config/environments/development.php:12-14` imposta `WP_DEBUG` e `WP_DEBUG_DISPLAY` a `false`. Restano però `WP_DEBUG_LOG=true` e `display_errors=1`. La combinazione è incoerente, e in un boilerplate diventerebbe il default di ogni nuovo progetto.
- **Soluzione**
  ```php
  Config::define('WP_DEBUG', env('WP_DEBUG') ?? true);
  Config::define('WP_DEBUG_DISPLAY', env('WP_DEBUG_DISPLAY') ?? true);
  ```
  Le preferenze personali vanno in `.env.local`.

### M09 – `npm update`: vulnerabilità 🔴 S
*Fonte: FE-20 (patch)*
- **Problema:** `npm audit` riporta 13 vulnerabilità: 1 critica, 9 alte, 2 moderate e 1 bassa. Riguardano vite 6.3.5 (accesso ai file tramite il dev server), `launch-editor` e `webpack`.
- **Soluzione:** eseguire `npm update`, che porta i pacchetti alle versioni "wanted": vite 6.4.6, tailwind 4.3.5, `@roots/vite-plugin` 1.3.1. Poi rigenerare la build: in `public/build/manifest.json` ci sono ancora voci di file rimossi come `acf-color-picker` e `hero-page`.

### M10 – ACF Pro via Composer 🔴 S
*Fonte: BED-01*
- **Problema:** ACF Pro 6.5 è presente solo su disco ed è ignorato da git. `auth.json` contiene già le credenziali per `connect.advancedcustomfields.com`, ma il repository non è dichiarato in `composer.json`. Su un clone pulito, i blocchi vanno in fatal error alle chiamate a `get_field()`.
- **Soluzione**
  ```json
  "repositories": [
    {"type":"composer","url":"https://wpackagist.org","only":["wpackagist-plugin/*","wpackagist-theme/*"]},
    {"type":"composer","url":"https://connect.advancedcustomfields.com"}
  ],
  "require": { "wpengine/advanced-custom-fields-pro": "^6.5" }
  ```
  In CI usare `COMPOSER_AUTH`. Documentare la creazione di `auth.json` nel README.

---

## Fase 1: igiene della repo e dipendenze

### M11 – `.idea` e `.gitignore` 🟠 S
*Fonti: BED-03, BED-14*
- **Problema**
  - 6 file di `.idea/` sono tracciati, tra cui `new.test.iml`, che porta il nome di un altro progetto. La regola `.idea` nel gitignore non ha effetto sui file già tracciati.
  - `.gitignore:30` è ridondante.
  - Mancano `web/app/upgrade-temp-backup/`, `.DS_Store` e `/logs`.
- **Soluzione:** `git rm -r --cached .idea`, poi un'unica regola `/.idea/` e queste aggiunte:
  ```
  web/app/upgrade/
  web/app/upgrade-temp-backup/
  .DS_Store
  /logs/*
  !/logs/.gitkeep
  ```

### M12 – `debug.log` fuori dalla webroot 🟠 S
*Fonti: BED-04, BED-10*
- **Problema**
  - Il log va nel default `web/app/debug.log`, che sta sotto la docroot e quindi è scaricabile via HTTP su uno staging esposto.
  - `WP_DEBUG` non è definito esplicitamente in `application.php`.
- **Soluzione**
  - `Config::define('WP_DEBUG_LOG', env('WP_DEBUG_LOG') ?? $root_dir . '/logs/debug.log');`
  - Aggiungere `Config::define('WP_DEBUG', false);` in `application.php:140`.
  - Facoltativo: creare `production.php` con commenti guida.

### M13 – Aggiornare le dipendenze Composer 🟠 M
*Fonte: BED-06*
- **Problema:** il lock è fermo all'agosto 2025.
  - roots/wordpress è alla 6.8.2, contro la 7.1.4 disponibile. Indietro anche pint, phpdotenv, bedrock-autoloader e disallow-indexing.
  - I vincoli sono esatti (`6.8.2`, `roots/wp-config: 1.0.0`).
  - Con `AUTOMATIC_UPDATER_DISABLED`, il core riceve patch solo tramite Composer.
- **Soluzione**
  - `composer update` per le minor.
  - `"roots/wordpress": "~7.1.0"` dopo un test.
  - `"roots/wp-config": "^1.0"`.

### M14 – Upgrade major del frontend 🟠 M
*Fonte: FE-20 (major)*
- **Soluzione**
  - Aggiornare vite a 7/8, `@roots/vite-plugin` a 2.x e `laravel-vite-plugin` a 2/3, seguendo le release di Sage upstream.
  - Impostare `engines.node` a `>=20.19`.

### M15 – Traduzioni del core e twentytwentyfive 🟢 M
*Fonti: BED-07, BED-13*
- **Problema**
  - 75 file di traduzione del core 6.8 sono tracciati in `web/app/languages/` e non si aggiornano: `DISALLOW_FILE_MODS` è attivo in produzione.
  - twentytwentyfive viene installato senza essere usato.
- **Soluzione**
  - Usare `inpsyde/wp-translation-downloader` per `it_IT` e ignorare `web/app/languages/*`.
  - Rimuovere twentytwentyfive, oppure documentarlo come tema di fallback.

### M16 – Metadati e branding 🟢 S
*Fonti: BED-12, PHP-25, FE-22*
- **Problema**
  - `composer.json` alla radice si chiama `roots/bedrock`, quello del tema `roots/sage`.
  - `style.css` riporta "Sage Starter Theme / Roots" e `LICENSE.md` dice "Roots Software LLC".
  - Il vincolo PHP è `>=8.1` alla radice e `>=8.2` nel tema.
  - Il tema ha `minimum-stability: dev`.
- **Soluzione:** rinominare i pacchetti (`toms15/bedwind` per la root, `toms15/sage` per il tema), aggiornare authors e support, aggiungere il proprio copyright mantenendo la licenza MIT di Roots e allineare il vincolo a PHP `>=8.2`.
  - `style.css`: Theme Name "Sage Starter", Version 1.0.0.
  - `minimum-stability: stable` in root e tema.
  - Niente `config.platform` nella root: Pint in `require-dev` richiede PHP `^8.3`.
  - `screenshot.png` del tema da sostituire con un'immagine propria (a cura dell'utente).

---

## Fase 2: correttezza di PHP, componenti, a11y e i18n

### M17 – `excerpt_more` duplicato e helper 🟠 S
*Fonti: FE-24, PHP-04, PHP-21*
- **Problema**
  - `app/filters.php:14` e `app/helpers.php:119-123` registrano entrambi `excerpt_more` con priorità 10. Vince il secondo (`'...'`), quindi il link "Continued" non compare mai.
  - `random_string_for_id` usa `rand()`.
  - `get_next_heading_level` non valida l'input.
  - `wordpack_excerpt` reimplementa `wp_trim_words()`.
- **Soluzione**
  - Tenere un solo filtro, con un link e un `aria-label` come "Continue reading: {title}".
  - Sostituire `rand()` con `wp_unique_id('b-')`.
  - In `wordpack_excerpt`: `wp_trim_words(get_field('excerpt',$id) ?: strip_shortcodes(get_post_field('post_content',$id)), $n, '…')`.

### M18 – Rewrite degli archivi 🟠 M
*Fonte: PHP-05*
- **Problema** in `app/rewrites.php:3-17`:
  - La regex riscrive anche gli archivi mensili `/2024/05/` verso un URL per cui non esiste una regola, quindi danno 404.
  - Manca `preg_quote(home_url())`.
  - Manca una regola per `/page/N/`.
  - Il flush dei rewrite non è documentato.
- **Soluzione**
  ```php
  $base = preg_quote(home_url(), '~');
  preg_replace("~{$base}/(\d{4})/(?!\d)~", home_url('/news/archivio/$1/'), $html);
  add_rewrite_rule('^news/archivio/([0-9]{4})/page/([0-9]+)/?$', 'index.php?year=$matches[1]&paged=$matches[2]', 'top');
  add_action('after_switch_theme', 'flush_rewrite_rules');
  ```

### M19 – CPT `faq` 🟠 S
*Fonti: PHP-06, PHP-07*
- **Problema** in `app/CustomPostTypes/faqs.php`:
  - `'description' => __('', 'sage')` restituisce l'header del file `.mo`.
  - Le impostazioni si contraddicono: `public=true` ma `publicly_queryable=false`, eppure `show_in_nav_menus` e `rewrite` sono attivi.
  - Il prefisso `green_faqs` è un residuo di un altro progetto.
- **Soluzione**
  - `'description' => ''`.
  - Se le FAQ sono solo dati: `public => false`, `show_ui => true`, `show_in_rest => true`, `rewrite => false`, `show_in_nav_menus => false`.

### M20 – `wp-embed` deregistrato 🟠 S
*Fonte: PHP-10*
- **Problema:** `app/helpers.php:148` esegue `wp_deregister_script('wp-embed')` su `init`.
  - In WP 6.8 lo script viene già caricato solo quando la pagina contiene un embed, quindi rimuoverlo non fa risparmiare nulla.
  - Rompe il ridimensionamento automatico degli embed.
  - Agisce anche in admin, dove lo usa TinyMCE.
- **Soluzione:** eliminare la riga, oppure usare `remove_action('wp_head','wp_oembed_add_host_js')` solo sul frontend. La rimozione delle emoji è stata verificata ed è OK.

### M21 – Filtro `allowed_block_types_all` 🟠 S
*Fonte: PHP-18*
- **Problema:** `app/blocks.php:82-112` riparte da `[]`, scartando il valore in ingresso. I blocchi core sono permessi solo su `post` e widget, quindi il CPT `faq` resta senza paragrafo e senza `core/block`.
- **Soluzione:** usare `apply_filters('sage/core_blocks_post_types', ['post','faq'])` e partire dal valore ricevuto.

### M22 – `BlockRenderer::render` (ex `render_acf_block`) 🟢 S
*Fonte: PHP-17*
- **Problema** in `App\Blocks\BlockRenderer::render()` (`app/Blocks/BlockRenderer.php:19-39`, ex `render_acf_block` in `app/blocks.php`, spostato da M28):
  - Il ramo `slug === 'empty'` è morto.
  - `str_replace('acf/', '')` non è ancorato al prefisso.
  - Usa un path assoluto con `file_exists` invece del nome della view.
  - Mancano i tipi.
  - `"jsx": true` è dichiarato ma `$content`/InnerBlocks non viene mai stampato.
- **Soluzione**
  ```php
  public static function render(array $block, string $content = '', bool $is_preview = false, int|string $post_id = 0): void {
      $slug = \Illuminate\Support\Str::after($block['name'], 'acf/');
      $name = "blocks.{$slug}.{$slug}";
      if ($is_preview) { echo view('components.acf-block-placeholder', ['block' => $block, 'title' => get_field('title')]); return; }
      if (view()->exists($name)) echo view($name, ['block' => $block, 'data' => self::data($block), 'content' => $content]);
  }
  ```

### M23 – Query dei post 🟠 S
*Fonte: PHP-20*
- **Problema** in `app/Controllers/posts.php`:
  - N+1 sulle thumbnail, che vengono caricate in dimensione `full`.
  - `wp_date('M d, Y')` è fisso e ignora `date_format`.
  - Mancano `no_found_rows` e `ignore_sticky_posts`.
  - Il fallback punta a `placehold.co`, un servizio esterno.
- **Soluzione**
  - Chiamare `update_post_thumbnail_cache($q)`.
  - Usare `get_the_post_thumbnail_url($id,'large')` con un fallback locale (`asset('images/fallback.webp')`).
  - Usare `get_the_date('', $id)`.

### M24 – Componenti Blade 🟠 M
*Fonti: FE-09, FE-10, PHP-13, FE-11, FE-12*
- **`x-alert`**
  - Usare `{{ $message }}` invece di `{!! !!}`.
  - Aggiungere `role="alert|status"`.
  - Correggere il contrasto: è sotto 4.5:1 sulle varianti yellow e green.
- **`x-share`**
  - Codificare gli URL con `rawurlencode()`.
  - Aggiungere `rel="noopener noreferrer"`.
  - Mettere `aria-hidden` sugli SVG.
  - Sostituire `whatsapp://` con `https://wa.me/`.
  - Cambiare la label da "Twitter X" a "X".
  - Considerare `navigator.share` come miglioramento progressivo.
- **`x-title`**
  - Accettare solo i tag h1–h6, p e span.
  - Rimuovere la prop `class`, che sostituisce il merge nativo degli attributi.
  - Impostare il default a `h2`.
- **Placeholder ACF:** unificare le due view in `<x-acf.placeholder>` con `@props` e stringhe tradotte con `__()`.

### M25 – Breadcrumb 🟠 M
*Fonti: FE-13, PHP-22*
- **Problema:** `App\custom_breadcrumbs()` (`app/breadcrumbs.php`, ex funzione globale, messa nel namespace `App` da M28) non è mai chiamato.
  - Fa `echo` di HTML con classi Tailwind.
  - Mancano `<nav aria-label>`, `<ol>` e `aria-current`.
  - Ha rami per CPT di altri progetti (`event`, `team`, `project`).
  - `/news` è scritto a mano.
  - Non produce JSON-LD.
- **Soluzione:** un View Composer `Breadcrumbs` che restituisce `[['label','url']]` e un componente `x-breadcrumbs`.
  - Il componente usa `<nav><ol>`, il separatore `aria-hidden` e il JSON-LD `BreadcrumbList`.
  - L'URL delle news si ottiene con `get_permalink(get_option('page_for_posts'))`.
  - Le label dei CPT vengono da `get_post_type_object()->labels->name`.

### M26 – i18n completo 🟠 S
*Fonti: FE-21, PHP-23*
- **Problema**
  - Le stringhe sorgente mescolano italiano ("Modifica faq", "Categoria", "Archivio", "Solo testo") e inglese.
  - I titoli delle categorie dei blocchi e il placeholder non passano da `__()`.
  - `resources/lang/` non esiste.
  - `load_theme_textdomain` è chiamato in `helpers.php:129` e duplica quello che fa già Sage.
- **Soluzione**
  - ~~Tutte le stringhe sorgente in inglese~~ → decisione 2026-11-20: sorgente in italiano (anche ACF e block.json), dominio `sage`, traduzione `en_US`.
  - Creare `resources/lang/.gitkeep`.
  - Eseguire `npm run translate` per ottenere `it_IT.po`.

### M27 – Landmark del layout 🟢 S
*Fonte: FE-14*
- **Soluzione**
  - Skip link con `focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-4 focus:py-2`.
  - `<aside aria-label="{{ __('Sidebar','sage') }}">`.
  - `aria-label="{{ __('Main menu','sage') }}"` sul menu.
  - `the_custom_logo()` con fallback a `$siteName`.

---

## Fase 3: architettura

### M28 – Service Provider e classi PSR-4 🟠 L
*Fonti: PHP-14, PHP-15*
- **Problema**
  - `ThemeServiceProvider` è vuoto.
  - 9 file procedurali vengono caricati con `locate_template`.
  - Controllers e CustomPostTypes contengono funzioni globali senza prefisso (`getAllPosts`, `custom_breadcrumbs`) sotto il namespace PSR-4 `App\`.
  - Il loader di CPT, tassonomie e controller è copiato tre volte.
  - Il loader include `wp-admin/includes/file.php` a ogni richiesta del frontend, solo per usare `list_files()`.
- **Soluzione**
  - Classi `App\PostTypes\Faq` registrate dal provider, oppure `log1x/poet` con `config/poet.php`.
  - `App\Queries\Posts` oppure View Composer.
  - Un `App\Blocks\BlockRenderer`.
  - Nel frattempo, un solo loader con `glob(__DIR__.'/CustomPostTypes/*.php')`.

### M29 – Registrazione dei blocchi e asset per blocco 🟢 M
*Fonti: PHP-16, FE-06*
- **Problema**
  - `glob()` e il parsing dei `block.json` vengono rifatti a ogni `init`.
  - `resources/js/blocks/hero-page.js` non è tra gli input di Vite, il blocco corrispondente non esiste e il file contiene solo un `console.log`.
- **Soluzione**
  - Registrare i blocchi con `wp_register_block_types_from_metadata_collection()` e un manifest generato.
  - Adottare la convenzione `blocks/<slug>/{block.json, <slug>.blade.php, view.js?, style.css?}`.
  - Aggiungere i JS dei blocchi agli input di Vite tramite glob e accodarli solo quando il blocco è presente.
  - Rimuovere `hero-page.js`.

### M30 – Field group ACF 🟢 M
*Fonte: PHP-19*
- **Problema:** `acf-json/group_69c1778d2ba98.json` ha la location `block == all`. Ogni blocco futuro eredita quindi title, content, button e list_style.
- **Soluzione:** un gruppo comune solo per spaziature e colori, più gruppi o campi `clone` specifici per ogni blocco.

### M31 – Struttura dei componenti e styleguide 🟢 M
*Fonte: FE-23*
- **Soluzione**
  - Organizzare i componenti in `components/ui/` (button, title, alert, image), `components/acf/` e `components/content/` (share, breadcrumbs, carousel-navigation).
  - Creare una pagina o un template "Styleguide" visibile solo con `WP_ENV === 'development'`.

### M32 – `base` di Vite 🟠 S
*Fonte: FE-15*
- **Problema:** `vite.config.js:7` contiene `/app/themes/sage/public/build/`, che si rompe se il tema viene rinominato.
- **Soluzione (applicata):** lo slug del tema viene ricavato dal percorso di `vite.config.js` tramite `import.meta.url`, quindi `base` diventa `/app/themes/<slug>/public/build/`. Si può forzare con la variabile d'ambiente `VITE_THEME_SLUG`, solo da riga di comando o dall'ambiente: in `.env` non viene letta. Se il tema è un symlink, impostare `VITE_THEME_SLUG`.

### M33 – Font e immagini 🟠 M
*Fonte: FE-17*
- **Problema:** non ci sono `@font-face`, preload o un componente immagine responsive.
- **Soluzione**
  - `@font-face` con `font-display: swap` e font woff2 locali.
  - Preload del font principale con `Vite::asset()`.
  - Un componente `<x-image :id :size :sizes :eager>` basato su `wp_get_attachment_image` con `loading`, `fetchpriority` e `sizes`.

### M34 – `editor.js` 🟢 S
*Fonte: FE-18*
- **Problema**
  - Un `MutationObserver` con `subtree` su tutto il body chiama `bindCanvas()` a ogni mutazione.
  - I selettori dipendono dalle classi interne di ACF.
  - `core/edit-post` non funziona nel site editor.
  - I commenti sono in italiano.
- **Soluzione**
  - Limitare le chiamate tramite `requestAnimationFrame`.
  - Nascondere il pannello via CSS.
  - Usare `core/interface` come fallback.
  - Scrivere i commenti in inglese.

---

## Fase 4: qualità, CI e documentazione

### M35 – Analisi statica e test PHP 🟠 M
*Fonti: PHP-24, BED-08*
- **Soluzione**
  ```json
  "require-dev": { "larastan/larastan": "^3.0", "szepeviktor/phpstan-wordpress": "^2.0", "pestphp/pest": "^3.0", "brain/monkey": "^2.6" },
  "scripts": {
    "lint": "pint --test", "lint:fix": "pint",
    "analyse": "phpstan analyse",
    "test": ["@composer validate --strict", "@composer audit", "@lint", "@analyse", "pest"]
  }
  ```
  - `phpstan.neon` a livello 5–6 su `config/` e `app/`.
  - I primi test: `App\Blocks\BlockRenderer::padding()`/`::margin()` (ex `get_custom_padding`/`get_custom_margin`, oggi `private`: renderli `public` o testarli tramite `BlockRenderer::data()`) e `App\get_next_heading_level()`.
  - `declare(strict_types=1)` e tipi sulle funzioni.

### M36 – Lint del frontend 🟠 M
*Fonte: FE-19*
- **Soluzione**
  - ESLint, Stylelint, Prettier con `prettier-plugin-tailwindcss` e blade-formatter.
  - Script `lint` e `format`.
  - `.nvmrc` impostato a 22.
  - Allineare l'indentazione a `.editorconfig`: oggi `button` e `share` usano 4 spazi.

### M37 – CI e Dependabot 🟠 M
*Fonte: BED-08*
- **Soluzione**
  - `.github/workflows/ci.yml` con:
    - PHP 8.3 e 8.4;
    - `composer install` con `COMPOSER_AUTH` da secret, per ACF;
    - `composer test`;
    - `npm ci && npm run lint && npm run build` nel tema.
  - `.github/dependabot.yml` per composer, npm e github-actions.

### M38 – Ambiente locale, deploy e `solo.yml` 🟠 M
*Fonte: BED-09*
- **Problema**
  - Non c'è Docker, DDEV o Lando.
  - `solo.yml` ha `processes: {}`.
  - Il deploy nel README è un "upload files" senza `composer install --no-dev -o`.
- **Soluzione**
  - Definire i processi in `solo.yml`, ad esempio `npm run dev` nel tema, e committare il file.
  - Facoltativo: `.ddev/config.yaml` (wordpress, docroot `web`, PHP 8.3).
  - Documentare il deploy: `composer install --no-dev -o`, `npm ci && npm run build`, `.env` sul server.

### M39 – README e convenzioni 🟠 S
*Fonti: BED-05, BED-11, FE-22*
- **Problema**
  - Il README dice "PHP >= 8.0" e "Node >= 16", ma i requisiti reali sono più alti.
  - Cita `npm run dev:watch` (da verificare che esista).
  - `WP_HOME_DOMAIN` è documentato ma non viene usato e non compare in `.env.example`.
  - Mancano le istruzioni per ACF/`auth.json`, `wp dotenv salts`, `wp db create` e gli ambienti.
- **Soluzione:** aggiornare i requisiti e aggiungere le sezioni:
  - "Credenziali premium";
  - "Comandi qualità";
  - "Ambienti";
  - "Convenzioni": blocchi ACF, `App\Blocks\BlockRenderer::render()`/`::data()`, helper in `App\` (`\App\nome()` in Blade), CPT in `app/PostTypes/` registrati da `ThemeServiceProvider`, query in `app/Queries/`, rinomina del tema;
  - "Nuovo blocco: checklist".

---

### M40 – Permalink di default nel setup 🟠 S
*Fonte: review di M02 (2026-11-18)*
- **Problema:** `permalink_structure` è vuoto, cioè i permalink sono impostati su "semplici". In questa modalità WordPress non applica le regole di riscrittura (`class-wp.php:163-165`) e risponde con la home:
  - un URL inesistente risponde 200 invece di 404;
  - la regola `news/archivio/YYYY` di `app/rewrites.php:11-17` non funziona.

  Il template 404 del tema è a posto: `/?p=999999` risponde 404.
- **Soluzione**
  - Impostare la struttura dei permalink nel setup del progetto: `wp rewrite structure '/%postname%/' --hard` nel README, oppure su `after_switch_theme` solo se `permalink_structure` è vuoto, seguito da `flush_rewrite_rules()`.
  - Documentarlo in M39.
  - Poi verificare il 404 e le rewrite di M18.

### M41 – URL inesistenti a più segmenti rispondono 200 in locale 🟢 S
*Fonte: review di M18 (2026-11-20)*
- **Problema:** in locale, qualunque URL inesistente con tre o più segmenti (es. `/a/b/c/`) risponde 200 con la home invece di 404. Valet/Herd imposta `$_SERVER['PHP_SELF']` uguale all'URI richiesto (`BasicValetDriver.php:20`), e WordPress per questo annulla il 404 (`class-wp.php:287-290`). Non dipende dal tema e probabilmente non si presenta in produzione con nginx o Apache standard.
- **Diagnosi (2026-11-24):** Herd usa il driver Bedrock (`Valet\Drivers\Specific\BedrockValetDriver`, che eredita `beforeLoading()` da `BasicValetDriver`). In `WP::parse_request()` l'errore 404 viene tolto se `$requested_file === $self`, cioè se il percorso richiesto coincide con `PHP_SELF`. Il problema emerge solo quando nessuna regola di rewrite corrisponde: con `/%postname%/` e le regole di pagina verbose, gli URL a un segmento o a due segmenti passano per le regole di post o allegato e finiscono comunque in 404. Gli URL con tre o più segmenti (`/a/b/c/`, `/ciao-mondo/a/b/`) restano invece senza query e mostrano la home. In produzione `PHP_SELF` vale `/index.php` (`try_files … /index.php?$args` o il `.htaccess` di WP), quindi il 404 resta.
- **Soluzione adottata:** `LocalValetDriver.php` nella root. Estende `BedrockValetDriver` e, dopo `frontControllerPath()`, se `SCRIPT_NAME` è `/index.php` imposta `PHP_SELF = /index.php`. I file statici, `wp-admin`, `wp-login.php`, `wp-cron.php`, `xmlrpc.php` e la REST API non cambiano comportamento. Il file sta fuori da `web/`, quindi non è servito, è ignorato fuori da Herd/Valet e passa Pint della root. Herd lo rileva a ogni richiesta senza riavvio. Per rimuoverlo basta cancellare il file. Documentazione nel README, sezione "Driver del sito (`LocalValetDriver.php`)".

### M52 – Lettura dei campi del blocco in `App\Blocks\BlockFields` 🟠 M
*Fonte: architecture review del 2026-11-30, candidato 1 (grilling con l'utente)*
- **Problema**
  - La normalizzazione dei campi del blocco non sta in un modulo PHP: il wizard (`resources/scripts/make-block.js`, `readExpression`/`buildView`) la emette come testo in ogni view del blocco, compresa la closure `$to_link` e `$section_style`.
  - La regola del link esiste in tre versioni: generatore, `blocks/only-text/only-text.blade.php` (ciclo dei pulsanti) e `x-ui.button`.
  - Divergenza: la gallery accetta solo allegati immagine (`wp_attachment_is_image`), il campo image no.
  - Le scelte dei select sono duplicate tra view e acf-json: se cambiano in ACF, la view ricade in silenzio sul primo valore.
  - I test JS confrontano il PHP generato come stringa; il comportamento non è mai eseguito.
  - `RESERVED_NAMES` deve conoscere le variabili interne della view generata.
- **Decisioni (grilling)**
  - `App\Blocks\BlockFields::read(array $schema): array`, unico metodo pubblico; chiama `get_field()` al suo interno.
  - Schema dichiarativo: `['titolo' => 'text', 'cta' => 'link', 'stile' => 'select', 'voci' => ['repeater' => ['testo' => 'text', 'foto' => 'image']]]`. Tipi: text, textarea, wysiwyg, image, gallery, link, true_false, select, repeater. Le regole per tipo sono metodi privati.
  - Output piatto per nome di campo, con gli stessi tipi di oggi (`phpDocType`): text/textarea trim o `''`; wysiwyg stringa o `''`; image `int` (0 se non è un'immagine); gallery `list<int>` di sole immagini; link `{url, target, label}|null` (regola di `$to_link`); true_false `bool`; repeater righe non vuote con la regola attuale (resta se almeno un valore non booleano è truthy).
  - select: scelte e default letti da ACF con `get_field_object()`; valore non ammesso → `default_value`; campo non trovato → `''`.
  - Tipo sconosciuto nello schema → `InvalidArgumentException` con nome del campo e tipo.
  - `BlockRenderer::data()` restituisce anche `section_style` (stringa di stile inline) e `contents.buttons` già normalizzati come `list<{url, target, label}>` con la regola del link.
  - Il wizard emette nella view solo `data()` + lo schema; il template di modulo riceve i campi come variabili piatte, come oggi. `RESERVED_NAMES` perde `to_link`, `rows`, `row` e guadagna `fields`; `item` e `image_id` restano, perché sono le variabili dei cicli nel template di modulo generato (correzione emersa in review).
  - `only-text` perde il ciclo dei pulsanti e `$section_style`. `x-ui.button` resta invariato.
  - Test: Pest tabellari su `read()` per tipo (URL `javascript:`, ID di un PDF nel campo image, select fuori whitelist, riga di repeater vuota, tipo sconosciuto); i test JS del wizard verificano lo schema emesso.
  - Nessuna migrazione per i blocchi già generati nei clone: solo una nota nel README.
- **Glossario:** termini in `GLOSSARY.md` (Blocco, View del blocco, Template di modulo, Impostazioni blocco, Campo del blocco).

### M53 – Upload SVG: test e predicati unici 🟠 M
*Fonte: architecture review del 2026-11-30, candidato 4 (grilling con l'utente)*
- **Problema**
  - `app/svg.php` è il codice più critico per la sicurezza del tema (XSS persistente, gzip bomb) e non ha test.
  - La regola "il nome è SVG" (estensioni `svg`/`svgz`) è scritta tre volte (`filter_upload_mimes`, `sanitize_upload`, `reject_upload_bits`).
  - Ci sono due rilevatori di contenuto diversi: `sanitize_upload` usa `finfo`, che riconosce `image/svg+xml` solo se il file inizia con `<svg` o `<?xml` (con un commento o una riga vuota in testa diventa `text/plain`); `reject_upload_bits` cerca `<svg` in qualunque punto.
  - `is_svg_content` decomprime fino a 10 MB e considera SVG tutto quello che va oltre.
- **Decisioni (grilling)**
  - Prima i test di caratterizzazione sull'interface di oggi, poi un consolidamento piccolo. Nessuna classe "politica": c'è un solo chiamante per hook.
  - Test Pest con file temporanei veri, `enshrined/svg-sanitize` vero e `finfo` vero; Brain Monkey solo per WordPress (`user_can`, `wp_get_current_user`, `apply_filters`, `__`, `get_post_mime_type`, `get_attached_file`). La gzip bomb si genera nel test.
  - Casi: `sanitize_upload` (`<script>`, `onload`, `href` remoto ripuliti; `.svgz` rifiutato; SVG rinominato `.png` rifiutato, anche con un commento in testa; PNG vero rinominato `.svg` rifiutato; senza capability rifiutato; file vuoto rifiutato; file non SVG e `error` già presente intatti); `reject_upload_bits` (estensione svg/svgz, contenuto SVG con nome qualsiasi, gzip con SVG, gzip bomb, file non SVG); `filter_upload_mimes` (con e senza capability, `svgz` sempre rimosso); `dimensions`/`attachment_metadata` (width/height, viewBox, valori invalidi, allegati non SVG).
  - `App\Svg\is_svg_name(string $name): bool` per le estensioni `svg` e `svgz`, usato dai tre hook.
  - `App\Svg\is_svg_content(string $bits): bool`: SVG se la radice del documento è `<svg`, dopo BOM, spazi, `<?xml`, commenti e `<!DOCTYPE`. Non basta che il testo contenga `<svg`. Per un gzip si decomprimono solo i primi 64 KB; un gzip di cui non si decodifica nemmeno la testa conta come SVG (fail-closed).
  - `sanitize_upload` e `reject_upload_bits` usano lo stesso `is_svg_content`; in `sanitize_upload` `finfo` resta come segnale in più (SVG se lo dice uno dei due).
  - La capability resta letta dall'utente corrente con `wp_get_current_user()`.
- **Decisioni dopo la review**
  - Il fail-closed vale solo quando la testa da 64 KB è troncata: un documento completo con prologo non chiuso (es. un `.txt` che inizia con `<?php` senza `?>`) non è SVG.
  - BOM UTF-16 LE/BE: la testa viene convertita in UTF-8 prima della scansione, quindi i `.txt` UTF-16 legittimi restano accettati. UTF-32 non è gestito.
  - Gzip multi-member: i dati dopo il primo membro contano come testa troncata.
  - Riconosciuti anche la radice con prefisso di namespace (`<svg:svg>`), le PI nel subset interno del DOCTYPE e i literal dell'external ID con `>` o `[`.

### M54 – Sezione di blocco con un unico proprietario 🟠 M
*Fonte: architecture review del 2026-11-30, candidato 2 (grilling con l'utente)*
- **Problema**
  - Il markup della sezione di blocco (`<section id … @class([...]) style …>` più `div.container`) è duplicato tra il template di modulo di `only-text` e quello generato dal wizard (`make-block.js`, `buildModule`).
  - `BlockRenderer::data()` compone una stringa intermedia (`custom-py-xl`) e la cerca in due `match`: un valore aggiunto in ACF diventa `''` senza errori, e nessun test confronta le scelte ACF con le tabelle.
  - `data()` restituisce pezzi grezzi (`settings`, `spacings`, `section_style`) che ogni template di modulo ricompone.
- **Decisioni (grilling)**
  - Glossario: nuovo termine **Sezione di blocco**; corretta la definizione di **Impostazioni blocco** (solo spaziature e colori).
  - `App\Blocks\BlockSection` con un solo metodo pubblico: legge le Impostazioni blocco e restituisce `['id' => …, 'class' => …, 'style' => …]` pronti. Le tabelle delle classi e la lettura dei colori passano qui da `BlockRenderer`.
  - Tabelle indicizzate per direzione e taglia (`py` → `xl` → `py-9 lg:py-16 xl:py-20`): niente più stringa `custom-*`.
  - `data()` restituisce `section` e `contents`; `settings`, `spacings` e `section_style` vengono tolte (un template di modulo generato prima dà un errore evidente; nota nel README).
  - Componente `<x-block.section :section="$section">` in `components/block/section.blade.php`: applica id, classi e stile, unisce gli attributi extra (una `class` si somma, `data-*` passa), ignora `id` e `style` passati da fuori; avvolge il contenuto in `div.container.mx-auto.px-6.3xl:px-0`, disattivabile con `:container="false"`.
  - Test Pest di coerenza: legge `acf-json/group_69c1778d2ba98.json`; ogni direzione (diversa da `no`) per ogni taglia produce classi non vuote, e ogni voce delle tabelle corrisponde a una scelta ACF.
  - Wizard: il template di modulo generato usa `<x-block.section :section="$section">` (con `data-block="<slug>"` solo con `view.js`); la view passa `section` e `contents`; `RESERVED_NAMES` guadagna `section` e perde `settings`, `spacings`, `section_style`. Anche `only-text` passa al componente.

### M55 – `contents` di `data()` solo con la convenzione dei titoli 🟢 M
*Fonte: grilling di M54 (2026-11-30)*
- **Problema:** `BlockRenderer::data()` legge `title`, `title_formatting`, `content` e `buttons` per qualunque blocco, ma quei campi stanno nel gruppo "Blocco: Solo testo" (`acf/only-text`). È un residuo di prima di M30: per i blocchi generati `contents` è quasi tutto `null`, e `RESERVED_NAMES` deve riservare quei nomi.
- **Decisioni (grilling del 2026-11-30)**
  - `data()` restituisce `section` e `contents`; `contents` contiene solo la convenzione dei titoli (`title_tag`, `next_heading`). Il nome `contents` resta, così i template di modulo generati non vanno migrati.
  - La regola del tag del titolo resta in `data()`: legge per nome solo `title_formatting` (h1–h6/p, default `h2`) e calcola `next_heading` con `\App\get_next_heading_level()`. Spariscono `contents.title`, `contents.title_formatting` (il valore grezzo), `contents.content` e `contents.buttons`.
  - `only-text` diventa come un blocco generato: la view dichiara `title`, `content` e `buttons` (repeater con il link `button`) nello schema di `BlockFields::read()`, estrae i pulsanti con un `array_map` e passa al modulo variabili piatte (`$title`, `$content`, `$buttons`).
  - Wizard: `RESERVED_NAMES` perde `buttons` (ora è un nome di campo ammesso) e tiene `title_formatting`.
  - Il placeholder dell'editor (`render()` con `get_field('title')`) non cambia.
  - Test: `contents` ha esattamente `title_tag` e `next_heading`, e `data()` non chiama `get_field()` con `title`, `content` o `buttons`; il test sui pulsanti è tolto (la regola del link è coperta dai test di `BlockFields`).
  - README: nota "Blocchi scritti prima di M55" (da aggiornare solo i blocchi scritti a mano copiando `only-text`).

### M56 – Blocchi di default del boilerplate 🟠 L
*Fonte: richiesta dell'utente (2026-11-30)*
- **Problema:** clonato il boilerplate, l'editor offre un solo blocco del tema (`only-text`). Ogni progetto rifà da zero gli stessi blocchi di base (hero, testo e immagine, card, FAQ, …), e il wizard genera un markup di partenza, non un layout pronto.
- **Soluzione**
  - Otto blocchi generati con `npm run make:block` (non interattivo), quindi coerenti con le convenzioni: `hero` (Hero, `heroes`), `text-image` (Testo e immagine), `cards` (Card) e `gallery` (Galleria) in `static-content`, `cta` (Call to action) e `faq` (FAQ) in `commons`, `divider` (Separatore, `dividers`), `carousel` (Carosello, `carousels`). Slug in inglese, titoli ed etichette in italiano, icone Phosphor fill. Niente Contenuti dinamici per ora.
  - Template di modulo rifiniti a mano: layout responsive in Tailwind con `<x-block.section>`, `<x-ui.title>`, `<x-ui.image>` e `<x-ui.button>`; i select sono varianti reali (Hero `layout` laterale/sfondo, `image_position` sinistra/destra, Separatore `style` linea/spazio). I titoli delle voci usano `next_heading`, o `title_tag` se il blocco non ha un titolo. Le view restano lo schema di `BlockFields::read()` più l'`@include`.
  - Hero: campo `layout` aggiunto su richiesta (laterale con l'immagine in colonna, sotto su mobile; sfondo con l'immagine decorativa a tutta sezione, overlay scuro e testo sempre bianco, che ignora il colore del testo delle Impostazioni blocco; senza immagine vale laterale; le spaziature sono solo quelle delle Impostazioni blocco). `title_formatting` ha `h1` come default, perché l'Hero apre la pagina.
  - FAQ con `<details>`/`<summary>` nativi, senza JS. Separatore senza titolo, con le sole spaziature delle Impostazioni blocco.
  - Carosello con Swiper (`devDependencies`): `view.js` con i soli moduli Navigation, Pagination e A11y, un'istanza per ogni `[data-block="carousel"]`, pulsanti di `<x-content.carousel-navigation tone="solid">` (nuova prop `tone`, contrasto 3:1 su sfondo chiaro), niente autoplay, `prefers-reduced-motion` rispettato. Niente modulo Keyboard (blocca PageUp/PageDown in tutta la pagina): le frecce ←/→ funzionano solo con il focus nella sezione. I messaggi A11y sono stringhe del tema (`data-messages`); `style.css` importa il CSS minimo di Swiper nel layer `components`, così le utility Tailwind lo sovrascrivono. Gli asset si caricano solo nelle pagine con il blocco (`BlockAssets`).
  - Repeater con etichette specifiche (Aggiungi pulsante, card, domanda, slide). Nella checklist del nuovo blocco: niente `>` negli attributi dei template di modulo (`wptexturize` gira dopo il render dei blocchi).
  - Traduzioni `en_US` di tutte le nuove stringhe; documentazione in CONVENTIONS ("Blocchi di default") e nel README del tema: i blocchi sono un punto di partenza da adattare o eliminare per progetto.

### M57 – Passi del setup con tipo esplicito 🟢 S
*Fonte: architecture review del 2026-11-30, candidato 3 (grilling con l'utente)*
- **Problema**
  - `Runner::runSteps()` riconosceva i passi di sola verifica dal titolo italiano (`in_array($title, ['auth.json e .env ignorati da git', 'Connessione al database'])`), e `printPlan()` riconosceva l'inizio dei passi di WordPress da `$title === 'Connessione al database'`.
  - Rinominando un passo, il comportamento cambiava senza errori: riga «…» d'avvio e «fatto» al posto di «ok», oppure il dry-run che lanciava `wp` sui passi di WordPress (che può scrivere nel database).
  - I passi erano tuple posizionali `[titolo, done, action, descrizione]`.
- **Soluzione**
  - `bin/setup/Step.php`: classe `final readonly Step` (`title`, `done`, `run`, `description`, `kind`, `wp`) ed enum `StepKind` (`Action`, `Check`). Scelto l'enum invece delle costanti stringa: un valore sbagliato è un errore di tipo alla costruzione del passo. Enum e classi readonly sono supportati dalla versione minima del setup (PHP 8.2, in `bin/setup.php` e `composer.json`).
  - `runSteps()` decide da `kind` (un `Check` non stampa la riga d'avvio e chiude con «ok»), `printPlan()` da `wp` (i passi WordPress sono «da verificare con wp» e il loro `done` non viene chiamato). Nessuna decisione si basa più sul titolo.
  - `checkGitignore()` e `checkDatabase()` lanciano `StepFailed` (in `Step.php`) con il solo suggerimento; `runSteps()` la cattura e ferma lo script con il titolo del passo. Nel Runner ogni titolo compare una volta sola, in `steps()`; l'output degli errori è invariato.
  - I predicati `done` con effetti collaterali (`languageDone()`, `locale()`) restano come sono; il contratto è scritto su `Step`: `done` viene chiamato una sola volta per run, nell'ordine dei passi, e mai per i passi `wp` in dry-run.
  - Smoke test «tutto già fatto» con i binari finti: secondo run con tutto a posto (i due passi `check` stampano «ok», gli altri «saltato», nessuna riga «…») e dry-run («da verificare con wp» per i passi WordPress e solo per quelli, nessuna chiamata a `wp`). Un secondo smoke test fa fallire i due passi `check` (gitignore senza `auth.json`, database irraggiungibile) e confronta il blocco dello stop. La fixture rinomina i titoli dei due passi `check` nella copia di `Runner.php`. Prova di mutazione: reintroducendo il confronto sui titoli in `runSteps()` o in `printPlan()`, o il titolo scritto a mano nelle chiamate a `stop()`, i test falliscono.
- **Scartato:** ports & adapters con adapter in memoria per i comandi esterni e i prompt. L'orchestrazione è già testata con i binari finti nel PATH, attraverso l'adapter reale (`proc_open`, STDIN, TTY). Il setup è stabile e gira una volta per clone, quindi il costo non è giustificato. Da non riproporre nelle prossime review dell'architettura.

### M58 – Test di parità delle costanti Phosphor JS ↔ PHP 🟢 S
*Fonte: architecture review del 2026-11-30, candidato 5 (grilling con l'utente)*
- **Problema**
  - `WEIGHTS`, `DEFAULT_WEIGHT` e `NAME_PATTERN` sono definite due volte: in `resources/scripts/icons.js` (manifest delle icone e wizard dei blocchi) e in `App\Icons\Phosphor` (rendering di `<x-ui.icon>`).
  - L'allineamento era affidato solo a un commento «Uguale a …». Cambiando una sola delle due copie, il manifest e il rendering divergevano senza errori: un peso accettato dallo script ma rifiutato dal componente, o un nome valido in PHP che lo script non mette nel manifest.
- **Soluzione**
  - Test di parità in `resources/scripts/icons.test.js` (`npm run test:js`): legge `app/Icons/Phosphor.php`, estrae le tre costanti con delle regex e le confronta con quelle esportate da `icons.js`. `WEIGHTS`: stessa lista, nello stesso ordine. `DEFAULT_WEIGHT`: stesso valore. `NAME_PATTERN`: il pattern PHP senza i delimitatori `/…/` è uguale a `.source` di quello JS, e i flag coincidono (oggi nessuno, da entrambe le parti).
  - Se una costante non si trova (rinominata, spostata, scritta su più righe), o non ha la forma attesa (array letterale, stringa tra apici singoli, delimitatori `/…/`), il test fallisce con un messaggio che lo dice, invece di confrontare un valore vuoto.
  - I commenti «Uguale a …» nei due file diventano «Allineato a … (verificato da resources/scripts/icons.test.js)».
  - `identifyIcon()` resta com'è.
  - Prova di mutazione: togliendo un peso, riordinando i pesi, cambiando il default, cambiando il pattern o i flag, rinominando una costante o commentandola (`// public const …` sopra quella vera rinominata) in `Phosphor.php`, il test fallisce ogni volta con un messaggio chiaro.
- **Scartato**
  - Fonte unica generata, cioè un file condiviso da cui produrre le costanti JS e PHP: per tre costanti stabili il generatore costerebbe più della duplicazione.
  - Nome dell'icona nel `block.json`, al posto di `identifyIcon()`: servirebbe una chiave non standard, che WordPress e ACF potrebbero non ignorare in futuro, mentre `identifyIcon()` è di circa 25 righe ed è testata.
  - Da non riproporre nelle prossime review dell'architettura.

### M59 – Controlli automatici dal retro di M52–M58 🟠 S
*Fonte: retro del 2026-12-02 sul ciclo M52–M58*
- **Problema:** tre regole meccaniche erano affidate alla memoria di chi implementa o rivede, e in questo ciclo sono sfuggite tutte e tre:
  - un `>` in un attributo (`[&>*+*]:mt-4`) viene rotto da `wptexturize` dopo il render dei blocchi (M56, visto solo in Chrome); la regola è una frase in `CONVENTIONS.md`;
  - `RESERVED_NAMES` (`resources/scripts/make-block.js`) è una lista scritta a mano che deve coprire le variabili interne di view e modulo generati; la spec di M52 la sbagliava (`item`, `image_id`) e l'ha corretta la review;
  - ogni componente deve avere un esempio nella styleguide e una riga nella tabella di CONVENTIONS; `<x-block.section>` è arrivato in review senza esempio (M54).
- **Soluzione:** un test deterministico per ciascuna regola, nelle suite che la CI fa già girare; le frasi di CONVENTIONS rimandano ai test.
  - `resources/scripts/blade-attributes.test.js`: fallisce se il valore di un attributo HTML di una view contiene `>` (file e riga nel messaggio), e se nel sorgente non commentato compare una variante arbitraria di Tailwind con `>` (`[&>p]:mb-0` anche dentro `@class([...])`, ternari `{{ }}`, `$attributes->class()`, prop con stringa letterale). Nessun falso positivo su `->`, `=>`, confronti in `{{ }}`, `@if`, `:prop="$a > $b"`, commenti, `<script>`/`<style>`. Un PHP senza spazi come `$a[$b>1]` verrebbe segnalato: accettato, perché fallisce in modo evidente.
  - `make-block.test.js`: view e modulo generati da uno schema con tutti i `FIELD_TYPES` e `SUB_FIELD_TYPES`; ogni `$variabile` dell'output è un campo o sta in `RESERVED_NAMES`.
  - `resources/scripts/components.test.js`: ogni componente sta in `components/<ruolo>/`, ha un esempio nella styleguide (non dentro commenti o PHP) e una riga nella tabella della sezione Componenti di CONVENTIONS, e ogni riga corrisponde a un componente che esiste.
  - `resources/scripts/blade-source.js`: mascheramento di commenti e codice Blade condiviso dai due test.
  - Prova di mutazione per ogni controllo; review con un giro di correzioni (stringhe PHP stampate, componenti fuori cartella, esempi nei commenti).

### M60 – Brief riutilizzabili per i subagenti 🟢 S
*Fonte: retro del 2026-12-02 sul ciclo M52–M58*
- **Problema:** l'orchestratore riscrive a mano ogni prompt di implementazione e review (20 in M52–M58): i controlli di base delle review cambiano da una volta all'altra e i prompt su più righe vengono rifiutati da Solo.
- **Soluzione:** `docs/agents/brief-implementazione.md` e `docs/agents/brief-review.md` con le parti fisse (file da leggere, verifiche complete, niente commit, formato e posizione del report); il prompt di avvio diventa una riga con la voce e i controlli specifici.
  - Implementazione: quattro passi (leggi, `/tdd` con prova di mutazione, verifiche, report a forma fissa) e giro di correzioni quando il prompt indica un report di review; nessuna eccezione silenziosa nei controlli nuovi.
  - Review: fotografia con `git status --porcelain` più un'impronta del contenuto (una mutazione lasciata in un file già `M` o `??` non cambia lo status); `mattpocock-skills:code-review` con fixed point `HEAD` sul lavoro non committato; prove su falsi negativi/positivi, casi limite e messaggi, con le classi non pertinenti dichiarate; punti numerati di seguito, così il giro di correzioni li cita per numero.
  - I report dei giri precedenti passano da un giro all'altro come percorsi; _File toccati_ delimita i file della voce rispetto alle modifiche dell'orchestratore.
  - Puntatore in `CLAUDE.md` (sezione "Subagent briefs") con il vincolo di Solo sui prompt di una riga.
  - Collaudato su M60 stesso: la review fatta con il brief nuovo ha trovato due difetti che c'erano già nei prompt scritti a mano di M59 (`/code-review` ambiguo e senza diff sul lavoro non committato, `--porcelain` cieco alle mutazioni rimaste).

### M61 – Opzioni del tema con logo positivo e negativo 🟠 M
*Fonte: grilling con l'utente del 2026-12-02*
- **Problema:** il logo si carica dal Customizer (`custom-logo`), e c'è una sola versione, usata solo nell'header. Il boilerplate non ha un posto per le impostazioni globali del sito, e il footer contiene solo la sidebar `sidebar-footer`, senza logo né struttura.
- **Soluzione**
  - **Opzioni del tema**: pagina registrata in codice con `acf_add_options_page()` su `acf/init`: titolo `__('Opzioni del tema', 'sage')`, slug `theme-options`, voce di primo livello, capability `edit_theme_options`, icona `dashicons-admin-customizer`.
  - **Field group** in `acf-json/` con location *Pagina opzioni = theme-options*, con due campi `image` affiancati (wrapper `width: 50`): `positive_logo` ("Logo positivo") e `negative_logo` ("Logo negativo"). Return format ID, libreria tutte, tipi `svg, png, webp, jpg`, nessuna istruzione. Etichette in italiano, tradotte come gli altri gruppi.
  - **Via il custom logo**: tolti `add_theme_support('custom-logo')`, `customLogo()` del composer `App` e il filtro `custom_logo_image_attributes`. I loghi li legge il composer, che restituisce ID di allegati immagine (0 se assenti).
  - **Header**: mostra il logo positivo, altrimenti `$siteName`, sempre dentro un link alla home (`rel="home"`, `aria-current="page"` sulla prima pagina della front page). Alt = alt dell'allegato, con il nome del sito come ripiego. Classi `h-auto max-h-20 w-auto`.
  - **Footer**: mostra il logo negativo, poi il positivo, altrimenti `<p>{{ $siteName }}</p>`. Il logo è un `<img>` senza link, con la stessa regola dell'alt e classi `h-auto max-h-16 w-auto`.
  - **Struttura del footer**: `<footer class="content-info w-full overflow-x-clip bg-black text-white">` più `BlockSection::PADDING['py']['l']`, letto dalla costante e non ricopiato. Dentro, `<div class="container mx-auto px-6 3xl:px-0">`, poi `<div class="grid grid-cols-12 gap-6">`, con il logo nella prima cella `col-span-12 md:col-span-6 lg:col-span-3`.
  - **`sidebar-footer` rimossa**: tolti sia `dynamic_sidebar()` nel footer sia la `register_sidebar()`. Ci si tornerà in una voce successiva. `sidebar-primary` resta.
  - **CONVENTIONS.md**: nuova sezione *Griglie*, il default per sezioni e blocchi: `grid grid-cols-12 gap-6` con le colonne gestite da `col-span-*`, partendo da `col-span-12 md:col-span-6 lg:col-span-3` e personalizzandole ogni volta. Più una sezione sulle Opzioni del tema: dove sono registrate, il field group e come si leggono i loghi.
  - **GLOSSARY.md**: sezione *Sito* con Opzioni del tema, Logo positivo (per sfondi chiari) e Logo negativo (per sfondi scuri). Già fatto durante il grilling.
  - **Esito della review** (quattro giri, prove sul sito locale con PNG, SVG e allegati non immagine):
    - `logoSizes($id, $maxHeight)` nel composer: `sizes` calcolato sull'altezza massima, 80 nell'header e 64 nel footer, come faceva il filtro del custom logo. Senza un `sizes` esplicito, un logo oltre 3,75:1 usciva alto 30px. Restituisce `''` se l'allegato non ha `srcset` (raster piccolo o SVG), così il browser non lo ingrandisce.
    - In header e footer il logo ha `loading="eager" fetchpriority="auto"`: niente `fetchpriority="high"` del core sui loghi quadrati, che toglierebbe priorità all'immagine LCP. Niente lazy nemmeno nel footer, perché lì l'`auto,` aggiunto dal core a `sizes` ingrandiva i loghi bassi su mobile.
    - La registrazione della pagina opzioni in `setup.php` non ha un test, come gli altri hook del file; è provata a runtime.
- **Scartato**
  - Tenere il custom logo come ripiego: due posti per lo stesso dato.
  - Registrare la pagina dall'interfaccia di ACF (`ui_options_page_*.json`): in codice è versionata, traducibile e non dipende da una sincronizzazione.
  - Ripiegare sul negativo nell'header: un logo negativo su sfondo chiaro rischia di essere invisibile.
  - Footer senza colori: il logo negativo presuppone uno sfondo scuro.

### M62 – Personalizzazione header per pagina 🟠 M
*Fonte: grilling con l'utente del 2026-12-02*
- **Problema:** l'header usa sempre il Logo positivo delle Opzioni del tema e la location `primary_navigation`, e una singola pagina non ha modo di cambiarli.
- **Soluzione**
  - **Field group** "Personalizzazione header" in `acf-json/`: location *Post type = page*, `position: side`. Etichette in italiano, tradotte come gli altri gruppi.
    - `page_logo` ("Logo della pagina"): `image`, return format ID, libreria tutte, tipi `svg, png, webp, jpg`, come `positive_logo`.
    - `page_menu` ("Menu dell'header"): `select` con `allow_null: 1`, nessun default, istruzioni "Lascia vuoto per usare la navigazione principale." Le scelte (ID menu → nome) si popolano con `acf/load_field` da `wp_get_nav_menus()`, in ordine alfabetico; il valore salvato è l'ID del menu.
  - **Composer `App`**
    - `headerLogo()`: su una `page` con `page_logo` popolato (allegato immagine valido) restituisce quello, altrimenti il logo positivo come oggi. Su articoli, archivi, ricerca e 404 resta il positivo.
    - `headerMenu()` (nuovo): il menu da mostrare nell'header. Se la pagina ha un `page_menu` che esiste ancora, quel menu, anche se la location `primary_navigation` è vuota. Altrimenti la location `primary_navigation`, se ha un menu assegnato. Altrimenti niente nav.
    - Test in `tests/Unit/AppComposerTest.php` per entrambi i metodi.
  - **Header**: usa `headerMenu()` per decidere se e cosa stampare con `wp_nav_menu()` (stessi `menu_class` e markup). Alt, `sizes`, `loading`, `fetchpriority` e classi del logo invariati; `aria-label` della nav resta "Menu principale".
  - **Footer** invariato: continua a usare i loghi delle Opzioni del tema.
  - **GLOSSARY.md**: *Logo della pagina* e *Menu della pagina*, già aggiunti durante il grilling.
  - **CONVENTIONS.md**: nella sezione sulle Opzioni del tema, una nota sui campi per pagina che sostituiscono logo e menu dell'header.
  - **Esito della review** (due giri, prove sul sito locale):
    - Le scelte del select non si popolano nelle schermate dei field group e si svuotano in `acf/prepare_field_for_export`: altrimenti gli ID dei menu del sito finivano in `acf-json` (con `wp acf json import` ed `export`).
    - `headerMenu()` accetta un menu solo se esiste con quell'ID, sia per la pagina sia per la location: `wp_get_nav_menu_object()` cerca anche per slug e nome.
    - `wp_nav_menu()` riceve menu e `theme_location` insieme: un menu senza voci non ripiega sull'elenco delle pagine. Resta un `<nav>` vuoto, come già con una primary senza voci.
    - I filtri in `setup.php` e l'header non hanno test unitari: provati a runtime.
- **Scartato**
  - Nome `custom_logo`: coincide con il theme mod del Customizer tolto in M61.
  - Location del tema al posto dei menu WordPress: ogni variante richiederebbe codice.
  - Voce "Predefinito" nel select: il campo vuoto basta.
  - Campi anche su articoli e CPT: per ora solo pagine.
  - Header scuro per pagina: il logo della pagina è per sfondi chiari come il positivo.

### M63 – Posizioni menu Navigazione mobile e Link utili 🟢 S
*Fonte: grilling con l'utente del 2026-12-02*
- **Problema:** il tema registra solo la posizione `primary_navigation`. Servono quelle per il menu mobile e per i link del footer, da implementare in voci successive.
- **Soluzione**
  - **`app/setup.php`**: in `register_nav_menus()` si aggiungono `mobile_navigation` (`__('Navigazione mobile', 'sage')`) e `useful_links` (`__('Link utili', 'sage')`). Gli slug si salvano con le assegnazioni dei menu: rinominarli dopo le fa perdere.
  - **Traduzioni**: "Mobile Navigation" e "Useful Links" in `en_US.po`, con `.pot`, `.mo` e `.l10n.php` rigenerati.
  - **CONVENTIONS.md**: una breve nota con le tre posizioni; le due nuove sono registrate ma non ancora usate nelle view.
  - **GLOSSARY.md**: *Navigazione principale*, *Navigazione mobile* e *Link utili*, già aggiunti durante il grilling.
  - **Verifica**: controlli del brief e `wp menu location list`. Nessun test unitario, come per gli altri hook di `setup.php`.
- **Fuori da questa voce**: menu mobile con button e sidebar dedicata, ripiego se la Navigazione mobile è vuota, rapporto con il Menu della pagina, stampa dei Link utili nel footer. View e composer non cambiano.

### M64 – Sidebar del footer e titoli dei widget 🟢 S
*Fonte: grilling con l'utente del 2026-12-02*
- **Problema:** il footer ha solo la cella del logo, e da M61 nessuna area di widget. I titoli dei widget sono `<h3>` senza classi.
- **Soluzione**
  - **`app/setup.php`**
    - Un'unica `$config` per tutte le sidebar, compresa `sidebar-primary`: `before_widget` e `after_widget` invariati (`<section class="widget %1$s %2$s">`), `before_title` `<p class="widget-title mb-4 font-bold">`, `after_title` `</p>`.
    - Quattro sidebar: `sidebar-footer-1` … `sidebar-footer-4`, con nomi "Footer 1" … "Footer 4". Gli ID si salvano con i widget assegnati: rinominarli dopo li fa perdere.
    - `navigation-widgets` nel supporto `html5`: i menu nei widget classici escono in un `<nav>` con `aria-label`.
    - L'editor dei widget resta quello a blocchi.
  - **`sections/footer.blade.php`**: quattro celle `col-span-12 md:col-span-6 lg:col-span-3`, ognuna `flex flex-col gap-6`. Nella prima il logo (o il nome del sito), fuori dalla sidebar, con `sidebar-footer-1` sotto; nelle altre la loro sidebar. Le celle si stampano sempre, anche con la sidebar vuota. Logo invariato nelle dimensioni: dentro una cella flex non deve allargarsi (la cella lo stira di default).
  - **Traduzioni**: i nomi nuovi in `en_US.po`, con `.pot`, `.mo` e `.l10n.php` rigenerati.
  - **CONVENTIONS.md**: le sidebar, gli ID da non rinominare e il limite sui titoli; aggiornata la nota sul footer. **README.md** se descrive il footer o le sidebar.
  - **GLOSSARY.md**: *Sidebar del footer*, già aggiunto durante il grilling.
  - **Verifica**: controlli del brief e prova sul sito locale. Nessun test unitario per la registrazione, come per gli altri hook di `setup.php`.
- **Limite accettato:** il markup del titolo vale per i widget classici al primo livello e per il Gruppo widget. Un blocco Titolo resta un heading, compresi quelli dei widget di default in `sidebar-primary`; un widget classico annidato in un gruppo usa l'`<h2 class="widgettitle">` del core.
- **Fuori da questa voce**: stampa dei Link utili; i widget rimasti assegnati a `sidebar-footer` nei database esistenti.
- **Scartato**
  - Schermata classica dei widget (`use_widgets_block_editor` a `false`): basta la configurazione delle sidebar.
  - `<div>` al posto di `<section>`.
  - Saltare le celle delle sidebar vuote: le colonne tengono la posizione.

## Già a posto (verificato)
- I salt vengono da env.
- `DISALLOW_FILE_EDIT` e `DISALLOW_FILE_MODS` sono attivi in produzione, e in produzione gli errori non vengono mostrati.
- `DISALLOW_INDEXING` è attivo in staging e development.
- `.env`, `.env.*` e `auth.json` sono gitignorati e non tracciati.
- `roave/security-advisories` è presente e `composer audit` è pulito.
- `wp-config.php`, `index.php`, `wp-cli.yml` e `bedrock-autoloader.php` sono identici a upstream.
- La rimozione delle emoji funziona su WP 6.8.
- Nel tema non ci sono REST route o AJAX senza `permission_callback`.
