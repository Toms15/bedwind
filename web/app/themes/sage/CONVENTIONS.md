# Convenzioni

Convenzioni adottate per questo tema. Gli strumenti (build, lint, qualità PHP, script di traduzione) sono descritti nel [README](README.md); il setup del progetto nel [README del progetto](../../../../README.md).

- [Blocchi ACF](#blocchi-acf)
- [Asset dei blocchi](#asset-dei-blocchi)
- [Nuovo blocco con il wizard](#nuovo-blocco-con-il-wizard)
- [Checklist per un nuovo blocco](#checklist-per-un-nuovo-blocco)
- [Internazionalizzazione](#internazionalizzazione)
- [PHP](#php)
- [Sicurezza ed escaping](#sicurezza-ed-escaping)
- [Griglie](#griglie)
- [Opzioni del tema](#opzioni-del-tema)
- [Componenti](#componenti)
- [Styleguide](#styleguide)
- [Rinominare il tema](#rinominare-il-tema)

## Blocchi ACF

Ogni blocco è un blocco ACF (`acf/<slug>`) diviso in tre file, più due asset facoltativi. Implementazione di riferimento: il blocco `only-text`.

| File                                             | Ruolo                                                                                            |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------ |
| `resources/views/blocks/<slug>/block.json`       | Metadati del blocco, registrato da `app/blocks.php` tramite il manifest dei blocchi              |
| `resources/views/blocks/<slug>/<slug>.blade.php` | View del blocco: prepara i dati, nessun markup                                                   |
| `resources/views/modules/<slug>.blade.php`       | Modulo: il markup, riceve dati pronti da stampare                                                |
| `resources/views/blocks/<slug>/view.js`          | Facoltativo: script module del frontend, caricato solo dove il blocco viene renderizzato         |
| `resources/views/blocks/<slug>/style.css`        | Facoltativo: foglio di stile del frontend, caricato solo dove il blocco viene renderizzato       |
| `resources/views/blocks/blocks-manifest.php`     | Generato da tutti i `block.json` (`npm run blocks:manifest`): versionato, non modificarlo a mano |

**Manifest dei blocchi**: `app/blocks.php` registra i blocchi con `wp_register_block_types_from_metadata_collection()` (WordPress 6.8+), leggendo i metadati di ogni blocco da `blocks-manifest.php` invece di cercare le cartelle con un glob e decodificare ogni `block.json` a ogni richiesta (senza la funzione o senza il manifest ripiega su un `register_block_type()` per cartella). La registrazione passa comunque da `register_block_type_from_metadata()` e dai suoi filtri, quindi ACF e le traduzioni (`textdomain`) funzionano come con `block.json`. Vengono registrati solo i blocchi elencati nel manifest, con i metadati che contiene: Vite lo riscrive a ogni build e, con `npm run dev`, ogni volta che un `block.json` viene aggiunto, modificato o rimosso; altrimenti esegui `npm run blocks:manifest`. Committalo insieme alle modifiche ai `block.json`: la CI fallisce se non è aggiornato (`npm run blocks:manifest:check`).

**`block.json`**

- `"name": "acf/<slug>"`, `"textdomain": "sage"`, `title`, `description` e `keywords` in italiano;
- `"supports": { "anchor": true, "align": false }`:
  - `align: false`: i blocchi del tema non usano l'allineamento dei blocchi (la sezione è già `w-full` con il suo `container`), quindi la toolbar di allineamento è nascosta (ACF registra `align: true` di default);
  - i blocchi del tema non usano InnerBlocks, quindi niente `supports.jsx` in `block.json`: ACF lo registra comunque come `true` di default, ma con `blockVersion` 3 l'editor lo ignora, quindi non va dichiarato (nemmeno come `false`). Il render callback non passa alle view il `$content` delle InnerBlocks; il campo ACF `content` è un'altra cosa e si legge con `get_field()`;
- `"acf": { "blockVersion": 3, "renderCallback": "App\\Blocks\\BlockRenderer::render" }`: un unico render callback per tutti i blocchi. Nell'editor mostra il `<x-acf.placeholder>` (nome del blocco, descrizione, campo titolo) invece di un'anteprima; nel frontend renderizza la view `blocks.<slug>.<slug>` (`blocks/<slug>/<slug>.blade.php`) con `$block` (il nome del file deve coincidere con lo slug, il prefisso `acf/` di `name` viene tolto), e nulla se la view manca;
- `category`: una delle categorie del tema registrate in `app/blocks.php` (`carousels`, `dynamic-content`, `static-content`, `commons`, `heroes`, `dividers`), mostrate per prime nell'inserter.

I blocchi ACF sono consentiti in ogni editor; i blocchi core solo nei post type di `sage/core_blocks_post_types` (`post`, `faq`) e negli editor dei widget e del sito; gli altri blocchi (es. di terze parti) solo se elencati da `sage/extra_blocks` (`app/blocks.php`).

**View del blocco** (`blocks/<slug>/<slug>.blade.php`): un unico blocco `@php`, racchiuso fra `{{-- blade-formatter-disable --}}`/`{{-- blade-formatter-enable --}}`, che

- chiama `\App\Blocks\BlockRenderer::data($block)`, che restituisce i dati comuni raggruppati in `section` (gli attributi della sezione di blocco, `id`, `class` e `style`, preparati da `\App\Blocks\BlockSection` con le Impostazioni blocco) e `contents`, la convenzione dei titoli (`title_tag` e `next_heading`, da `title_formatting`, l'unico campo che `data()` legge per nome);
- legge i campi del blocco con `\App\Blocks\BlockFields::read([...])`, dichiarandoli con uno schema (nome del campo => tipo ACF, `['repeater' => [...]]` per un repeater): la normalizzazione per tipo sta lì, testata con Pest (vedi [Campi del blocco](#campi-del-blocco));
- è seguito da `@include('modules.<slug>', [...])`, che passa solo ciò che il modulo stampa.

```blade
{{-- blade-formatter-disable --}}
@php
  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'content' => 'wysiwyg',
    'buttons' => ['repeater' => ['button' => 'link']],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.only-text', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'content' => $fields['content'],
  'buttons' => array_map(fn ($row) => $row['button'], $fields['buttons']),
])
```

Un repeater con più sotto-campi, es. `'voci' => ['repeater' => ['testo' => 'text', 'foto' => 'image']]`, si passa al modulo così com'è (`'voci' => $fields['voci']`) e il modulo lo scorre con `@foreach ($voci as $item)`, leggendo `$item['testo']` e `$item['foto']`.

**Modulo** (`modules/<slug>.blade.php`): un'intestazione `{{-- --}}` con il `@var` di ogni variabile, poi:

```blade
<x-block.section :section="$section">
  @if ($title)
    <x-ui.title :tag="$contents['title_tag']" class="mb-6">{{ $title }}</x-ui.title>
  @endif
  ...
</x-block.section>
```

- la sezione di blocco è il componente `<x-block.section :section="$section">`, unico proprietario del suo markup: una `<section>` con l'id (l'**anchor** del blocco se impostata, altrimenti l'id del blocco ACF `block_…`, quindi ogni sezione ha un id), `w-full overflow-x-clip` più le classi di padding/margin e lo stile inline dei colori validi; il contenuto sta in `<div class="container mx-auto px-6 3xl:px-0">` (`:container="false"` per toglierlo, es. un layout a tutta larghezza). Non scrivere la `<section>` a mano nel modulo;
- attributi extra del componente: una `class` si somma alle classi della sezione, `data-*` e gli altri passano (es. `data-block="<slug>"` per `view.js`); `id` e `style` passati dall'esterno sono ignorati, perché arrivano dalle Impostazioni blocco;
- le classi di padding e margin stanno nelle tabelle `BlockSection::PADDING` e `BlockSection::MARGIN`, indicizzate per direzione e taglia: una scelta aggiunta ai campi `padding`/`margin`/`*_dimension` del gruppo _Impostazioni blocco_ va aggiunta anche lì, altrimenti il test di coerenza (`tests/Unit/BlockSectionTest.php`, legge `acf-json/group_69c1778d2ba98.json`) fallisce;
- le classi variabili di un elemento del modulo si compongono con `@class(array_filter([...]))` (i valori vuoti vengono scartati); un `@class` su più righe va racchiuso fra i marcatori di blade-formatter, dentro il tag, con l'array a 2 spazi;
- titoli: il titolo del blocco usa `<x-ui.title :tag="$contents['title_tag']">` (`title_formatting` di ACF, h1–h6/p, default `h2`); i titoli figli (sottotitoli, titoli delle card) usano `$contents['next_heading']`, calcolato da `\App\get_next_heading_level($title_tag)` (un livello sotto, `p` dopo `h6`). Per i livelli annidati passa `next_heading` più in basso con `\App\get_next_heading_level($contents['next_heading'])`.

**Field group**: stanno in `acf-json/` (local JSON di ACF, salvati lì da `acf/settings/save_json` in `app/setup.php`). Etichette, istruzioni e scelte sono in **italiano** (tradotte a runtime, vedi [Internazionalizzazione](#internazionalizzazione)). Ci sono due tipi di gruppi:

| Gruppo                            | File                       | Posizione                                    | Campi                                                                                                                           |
| --------------------------------- | -------------------------- | -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| _Impostazioni blocco_ (condiviso) | `group_69c1778d2ba98.json` | _Blocco è uguale a Tutti_                    | accordion _Spaziature e colori_, `padding`, `padding_dimension`, `margin`, `margin_dimension`, `background_color`, `text_color` |
| _Blocco: …_ (uno per blocco)      | `group_<id>.json`          | _Blocco è uguale a_ il blocco (`acf/<slug>`) | i campi del blocco, es. _Blocco: Solo testo_ (`group_6b0457c69122b.json`): `title`, `title_formatting`, `content`, `buttons`    |

- il gruppo condiviso ha `menu_order` 100, i gruppi dei blocchi 0: nel form del blocco i campi del blocco vengono prima, le impostazioni condivise per ultime, in un accordion chiuso;
- sono condivisi solo spaziature e colori: un nuovo blocco non riceve nient'altro. `BlockRenderer::data()` legge per nome solo `title_formatting`, per la convenzione dei titoli (default `h2` quando il blocco non ha il campo): per scegliere il tag del titolo in un nuovo blocco crea nel suo gruppo un campo `title_formatting` (chiave nuova: una chiave di campo appartiene a un solo gruppo; il wizard lo aggiunge insieme a `title`). `title`, `content`, `buttons` e gli altri sono campi del blocco come tutti gli altri, da dichiarare nello schema di `BlockFields::read()` nella view;
- **non cambiare mai la chiave o il nome di un campo esistente**, nemmeno spostandolo in un altro gruppo: i dati dei blocchi in `post_content` salvano ogni valore per nome con un riferimento `_<name>` → chiave del campo, e `get_field()` e il form del blocco risolvono il campo da quella chiave (`acf_get_field()` lo trova in qualunque gruppo). Una chiave o un nome nuovi rendono orfani i valori salvati. I campi si spostano fra gruppi modificando il JSON (o con _Sposta_ nella schermata del field group), mantenendo chiave e nome, e aggiornando `modified`;
- i gruppi esistono solo in `acf-json/` (non nel database): _Sincronizzazione disponibile_ in _ACF → Gruppi di campi_ li elenca perché non c'è una copia nel database; sincronizzarli li importa con le stesse chiavi (senza duplicati), ma non è necessario.

### Campi del blocco

`BlockFields::read(array $schema): array` legge ogni campo dello schema con `get_field()` e restituisce un array piatto con lo stesso nome di campo:

| Tipo                | Valore                                                                                                                                                              |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `text`, `textarea`  | stringa senza spazi ai lati, `''` se assente                                                                                                                        |
| `wysiwyg`           | l'HTML (già filtrato da WordPress), `''` se assente                                                                                                                 |
| `image`             | ID di un allegato immagine (`wp_attachment_is_image()`), `0` altrimenti (anche per un PDF); regge il formato _Array_ di ACF (`\App\get_attachment_id()`)            |
| `gallery`           | lista degli ID dei soli allegati immagine, vuota se non ce ne sono                                                                                                  |
| `link`              | `{url, target, label}`, `null` se l'URL non è valido: `sanitize_url()` (un `javascript:` diventa `null`), target `_self`/`_blank`, label = titolo o URL             |
| `true_false`        | `bool`                                                                                                                                                              |
| `select`            | il valore se è fra le scelte del campo in ACF (`get_field_object()`), altrimenti il suo `default_value` (se è fra le scelte) o `''`; `''` se ACF non trova il campo |
| `['repeater' => …]` | le righe con almeno un valore non booleano non vuoto (un `true_false` da solo non basta), ogni sotto-campo con il suo tipo (niente `select` né `repeater`)          |

Le scelte dei select non sono ripetute nella view: se cambiano in ACF, la view le segue. Un tipo sconosciuto nello schema (anche fra i sotto-campi di un repeater) è un `InvalidArgumentException` con il nome del campo e il tipo; lo stesso vale per un nome di campo che non è una stringa (es. `['select']` invece di `['stile' => 'select']`).

### Blocchi di default

Il boilerplate parte con questi blocchi, generati con `npm run make:block` e rifiniti a mano nel template di modulo (layout responsive in Tailwind, varianti dei select). Sono un **punto di partenza**: in ogni progetto adattali (campi, markup, stile) o eliminali. Per eliminare un blocco rimuovi la sua cartella in `resources/views/blocks/`, il template di modulo, il field group in `acf-json/` (location `acf/<slug>`) ed eventuali asset, poi `npm run blocks:manifest` e `npm run translate`. Prima di farlo in un sito già in uso, controlla che nessuna pagina usi il blocco: i blocchi salvati in `post_content` restano lì, ma non vengono più renderizzati.

| Blocco                          | Categoria        | Campi (`!` = obbligatorio)                                                                                        | Note                                                                                                                                                                                                                                                                 |
| ------------------------------- | ---------------- | ----------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Hero (`hero`)                   | `heroes`         | `title`!, `title_formatting` (default `h1`), `text` (wysiwyg), `image`, `layout` (`laterale`/`sfondo`), `buttons` | `laterale`: immagine in una colonna accanto al testo (sotto su mobile); `sfondo`: immagine decorativa (alt vuoto) a tutta sezione con overlay scuro e testo sempre bianco (il colore del testo delle Impostazioni blocco è ignorato); senza immagine vale `laterale` |
| Testo e immagine (`text-image`) | `static-content` | `title`, `title_formatting`, `text`! (wysiwyg), `image`!, `image_position` (`sinistra`/`destra`), `buttons`       | Due colonne da `lg`, immagine sotto il testo su mobile                                                                                                                                                                                                               |
| Card (`cards`)                  | `static-content` | `title`, `title_formatting`, `intro` (textarea), `cards` (repeater: `title`!, `text`, `image`, `link`)            | Griglia 1/2/3 colonne                                                                                                                                                                                                                                                |
| Galleria (`gallery`)            | `static-content` | `title`, `title_formatting`, `images`! (gallery)                                                                  | Griglia 2/3/4 colonne di immagini quadrate                                                                                                                                                                                                                           |
| Call to action (`cta`)          | `commons`        | `title`!, `title_formatting`, `text` (textarea), `cta`! (link)                                                    | Colori dalle Impostazioni blocco                                                                                                                                                                                                                                     |
| FAQ (`faq`)                     | `commons`        | `title`, `title_formatting`, `questions` (repeater: `question`!, `answer`! wysiwyg)                               | `<details>`/`<summary>` nativi, senza JS                                                                                                                                                                                                                             |
| Separatore (`divider`)          | `dividers`       | `style` (`linea`/`spazio`)                                                                                        | Nessun titolo; le spaziature sono solo quelle delle Impostazioni blocco                                                                                                                                                                                              |
| Carosello (`carousel`)          | `carousels`      | `title`, `title_formatting`, `slides` (repeater: `image`!, `title`, `text`, `link`)                               | `view.js` e `style.css` con Swiper (vedi sotto)                                                                                                                                                                                                                      |

Nei blocchi con un repeater di voci (Card, FAQ, Carosello) il titolo di ogni voce usa `next_heading`, oppure `title_tag` se il blocco non ha un titolo, così i livelli non saltano. I pulsanti (`buttons`) sono un repeater con il link `button`, passati al modulo come in `only-text`.

**Carosello e Swiper**: `swiper` è fra le `devDependencies` (Vite fa il bundle). `view.js` importa solo i moduli Navigation, Pagination e A11y e inizializza ogni `[data-block="carousel"]` in modo indipendente, con i pulsanti di `<x-content.carousel-navigation id="carousel" tone="solid">` e la paginazione cercati dentro la sezione. Niente autoplay; con `prefers-reduced-motion` le slide cambiano senza animazione. Niente modulo Keyboard: ascolta `keydown` su `document` e, finché un carosello è visibile, blocca PageUp/PageDown e le frecce in tutta la pagina; le frecce ←/→ sono gestite da un `keydown` sulla sezione, quindi funzionano solo con il focus nel carosello. I messaggi di accessibilità di Swiper sono stringhe del tema, preparate nel modulo e passate in `data-messages` (JSON, con `%1$s`/`%2$s` al posto di `{{index}}`/`{{slidesLength}}`: un `{{…}}` in Blade diventerebbe un echo). `style.css` importa il CSS core di Swiper e quello di Navigation, Pagination e A11y nel layer `components` (`@import … layer(components)`, con l'ordine dei layer di `app.css` dichiarato in testa), così le utility del modulo lo sovrascrivono, e lo personalizza con i token del tema (bullet inattivi al 50% del colore del testo, per il contrasto 3:1).

Nei template di modulo niente `>` nelle classi (es. `[&>*+*]:mt-4`): vedi il punto 5 della [checklist](#checklist-per-un-nuovo-blocco).

## Asset dei blocchi

La maggior parte dei blocchi non ha bisogno di asset propri: bastano le classi Tailwind nel modulo e `resources/js/app.js`. Quando un blocco ha bisogno di JS o CSS propri, mettili nella cartella del blocco:

- `view.js`: caricato come script module (`wp_enqueue_script_module()`, `type="module"` nel footer, handle `sage-block-<slug>`). Viene eseguito una volta per pagina anche con più istanze del blocco: selezionale tutte (`document.querySelectorAll('.cards')`). Non importare CSS da qui (in build Vite produrrebbe un file separato che non viene caricato): usa `style.css`;
- `style.css`: caricato come foglio di stile (`wp_enqueue_style()`, handle `sage-block-<slug>`); da WordPress 6.9 gli stili caricati durante il rendering vengono spostati nell'`<head>`. Le utility Tailwind sono già in `app.css`: usalo per ciò che non riescono a esprimere. Per usare i token del tema inizia il file con `@reference "../../../css/app.css";`.

Entrambi sono entry di Vite (`vite.config.js` cerca `resources/views/blocks/*/{view.js,style.css}` con un glob all'avvio: dopo aver aggiunto il primo asset di un blocco riavvia `npm run dev`, poi esegui `npm run build`) e vengono caricati da `App\Blocks\BlockAssets`, chiamato da `BlockRenderer::render()`, solo quando la view del blocco viene renderizzata nel frontend: le pagine senza il blocco non li caricano, e nell'editor (placeholder) non viene caricato nulla. Con il dev server arrivano da Vite (una modifica ricarica la pagina); un asset assente dal manifest della build viene saltato.

## Nuovo blocco con il wizard

Un nuovo blocco parte da `npm run make:block` (`resources/scripts/make-block.js`, test in `make-block.test.js`), che genera i file seguendo queste convenzioni. Chiede solo i valori non passati come flag:

| Domanda / flag                                     | Note                                                                                                                                                                  |
| -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `--title`                                          | Titolo in italiano                                                                                                                                                    |
| `--slug`                                           | Proposto dal titolo (kebab-case); rifiutato se esiste già una cartella in `resources/views/blocks/` o un field group con location `acf/<slug>`: niente sovrascritture |
| `--description`, `--keywords`                      | In italiano; le parole chiave sono proposte dal titolo (separate da virgola)                                                                                          |
| `--category`                                       | Una delle categorie registrate in `app/blocks.php` (lette dal file)                                                                                                   |
| `--icon`                                           | Slug [Phosphor](https://phosphoricons.com), peso **fisso `fill`**, con suggerimenti per i refusi; vuoto = casuale fra le icone non usate dagli altri blocchi          |
| `--fields`                                         | Campi ACF, uno alla volta nel wizard (vedi sotto)                                                                                                                     |
| `--view-js`/`--no-view-js`, `--style`/`--no-style` | [Asset del blocco](#asset-dei-blocchi) facoltativi                                                                                                                    |
| `--yes`, `--dry-run`, `--no-translate`             | Salta la conferma; mostra i file senza scriverli; non esegue gli script di traduzione                                                                                 |

Senza un terminale interattivo (script, agenti, CI) non c'è nessuna domanda: servono almeno `--title`, `--description`, `--category` e `--yes` (o `--dry-run`), gli altri valori prendono il default. Aiuto: `npm run make:block -- --help`. Un valore che inizia con `-` va passato nella forma `--title="-…"` (con `=`), altrimenti viene letto come un flag. Se dal titolo non si ricava uno slug (nessuna lettera a-z né cifra, es. `"€€"`), passalo con `--slug`. Titolo, descrizione, parole chiave, etichette e istruzioni sono testo su una riga: i caratteri di controllo (a capo, tabulazioni) vengono rifiutati. Un'icona già usata da un altro blocco è ammessa, con un avviso che dice quale blocco la usa.

```bash
npm run make:block -- --title "Card in evidenza" --description "Elenco di card con immagine" \
  --category static-content --icon cards \
  --fields "Titolo=title:text!,Card=cards:repeater[Titolo:text!,Immagine:image,Link:link]" --yes
```

**Formato di `--fields`**: campi separati da virgole, ognuno `<Etichetta>[=<name>]:<tipo>[!]`:

- l'etichetta è in italiano; il `name` (snake_case, univoco) se omesso è l'etichetta convertita (`Testo del pulsante` → `testo_del_pulsante`);
- `!` = obbligatorio;
- tipi: `text`, `textarea`, `wysiwyg`, `image` (ID), `gallery` (ID, es. `Galleria:gallery`), `link`, `true_false`, `select`, `repeater`;
- `select` con le scelte fra tonde separate da `|`: `Stile:select(Chiaro|Scuro)` o `Stile:select(chiaro=Chiaro|scuro=Scuro)`;
- `repeater` con i sotto-campi fra quadre, con i tipi semplici (`text`, `textarea`, `wysiwyg`, `image`, `gallery`, `link`, `true_false`): `Voci:repeater[Testo:text!,Immagine:image,Foto:gallery]`;
- un campo `title` (di tipo `text`) è il titolo del blocco: il wizard aggiunge anche `title_formatting` (come in _Solo testo_), il modulo lo stampa con `<x-ui.title :tag="$contents['title_tag']">` e il placeholder dell'editor lo mostra. Sono riservati i nomi del gruppo condiviso (`padding`, `margin`, …), `title_formatting` (l'unico campo letto per nome da `BlockRenderer::data()`) e le variabili del modulo (le chiavi passate dalla view `section` e `contents`; le variabili della view `block`, `data`, `fields`, che `@include` passa anche al modulo; le variabili dei cicli `item` e `image_id`; …). L'elenco è `RESERVED_NAMES` in `resources/scripts/make-block.js`: che copra ogni variabile di view e modulo generati lo verifica `resources/scripts/make-block.test.js`.

**Cosa genera**:

- `block.json` come al punto 1 della checklist, con `icon` = SVG Phosphor fill (`getIconSvg()`);
- la view, che chiama `BlockRenderer::data()` e dichiara lo schema dei campi per `BlockFields::read()` (vedi [Campi del blocco](#campi-del-blocco)), senza altra logica, e il modulo con `<x-block.section :section="$section">`, `<x-ui.title>` (`title_tag` per il titolo; per il primo campo testo di ogni voce del repeater `next_heading`, oppure `title_tag` se il blocco non ha un campo `title`, così i livelli dei titoli non saltano), `<x-ui.image>` e `<x-ui.button>`. Una gallery è una griglia `grid-cols-2 md:grid-cols-3` di `<x-ui.image size="medium_large">` con `sizes` coerente con le colonne (`(min-width: 48rem) 33vw, 50vw`; nel repeater, dove la voce è già 1/2 o 1/3 della riga, `(min-width: 64rem) 11vw, (min-width: 48rem) 17vw, 50vw`). `true_false` e `select` non hanno markup: sono elencati in un commento come varianti da usare;
- `acf-json/group_<id>.json` (_Blocco: <titolo>_; `image` e `gallery` con return format `id`, `library` e `preview_size` come in ACF, la gallery senza `min`/`max`; un repeater con textarea, wysiwyg o gallery ha il layout a blocchi; location `acf/<slug>`, ordine 0, chiavi nel formato di `uniqid()` univoche rispetto a quelle esistenti, `modified`), senza i campi del gruppo condiviso;
- `view.js` (con `data-block="<slug>"` su `<x-block.section>`, quindi sulla `<section>`) e `style.css` minimi e commentati, se richiesti;
- titolo ed etichette finiscono anche nei commenti dei file generati (docblock, `{{-- --}}`, `@var`): lì sono ridotti a una riga e senza le sequenze che chiudono un commento o aprono codice (`*/`, `?>`, `--}}`, `{{`, `{!!`, `@`, …), così nessun testo diventa codice eseguibile;
- tutti i file formattati con Prettier e blade-formatter (un errore di formattazione interrompe il wizard senza scrivere nulla); i file sono scritti senza sovrascrivere e, se una scrittura fallisce, quelli già creati vengono rimossi; poi `npm run translate` e `translate:compile`, il manifest dei blocchi e quello delle icone. Il blocco è subito nell'inserter: i blocchi `acf/*` sono sempre ammessi (`allowed_block_types`).

**Cosa resta manuale**: le traduzioni in `en_US.po` (il wizard elenca le stringhe con `msgstr` vuoto; poi `npm run translate:compile`), il markup e lo stile definitivi del modulo, le istruzioni, larghezze e opzioni dei campi in ACF, il testo alternativo degli allegati usati nei campi `image` e `gallery` (il modulo lo prende dall'allegato: compilalo in _Media → Dettagli allegato_, altrimenti resta il nome del file o un `alt` vuoto), la logica non banale in `app/` con i test (punto 7), la verifica in una pagina (punto 10). L'icona dei blocchi già esistenti si riconosce confrontando il loro SVG con quelli del pacchetto (nessun metadato in più nel `block.json`).

## Checklist per un nuovo blocco

Slug di esempio: `cards`. Il punto di partenza è `npm run make:block` ([wizard](#nuovo-blocco-con-il-wizard)), che esegue i punti 1, 2 (con il field group in `acf-json/`), 3, 4, 5, 6 e 8 (salvo la traduzione in `en_US.po`); la checklist resta il riferimento per controllare il risultato e per i blocchi scritti a mano, copiando da `only-text`.

1. **Metadati**: crea `resources/views/blocks/cards/block.json` con `"name": "acf/cards"`, `title`/`description`/`keywords` in italiano, una `category` del tema, `icon` = SVG di un'icona Phosphor con peso `fill`, `"textdomain": "sage"`, `"apiVersion": 3`, `supports` con solo `"anchor": true` e `"align": false` (niente `supports.jsx`: i blocchi del tema non usano InnerBlocks e `blockVersion` 3 lo ignora), `acf.blockVersion: 3` e `acf.renderCallback: "App\\Blocks\\BlockRenderer::render"`. Non serve registrarlo in PHP: `app/blocks.php` registra i blocchi del manifest, che `npm run dev`/`npm run build` (o `npm run blocks:manifest`) rigenerano dai `block.json`. Committa anche `resources/views/blocks/blocks-manifest.php`.
2. **Campi**: in locale, in _ACF → Gruppi di campi_, crea un gruppo con il nome del blocco (es. _Blocco: Card_) con etichette in italiano, posizione _Blocco è uguale a_ il nuovo blocco (`acf/cards`) e ordine 0. Spaziature e colori arrivano dal gruppo condiviso _Impostazioni blocco_: non aggiungerli. Per il tag del titolo usa il nome `title_formatting` (letto da `BlockRenderer::data()`); titolo, testo, pulsanti e gli altri campi del blocco si dichiarano nello schema di `BlockFields::read()` nella view (es. `title`, `content`, `buttons` come in _Solo testo_). Il salvataggio scrive `acf-json/group_*.json`: committalo. Non cambiare mai chiave o nome dei campi già usati da blocchi salvati (vedi [Blocchi ACF](#blocchi-acf)).
3. **View del blocco**: crea `resources/views/blocks/cards/cards.blade.php`: `BlockRenderer::data($block)`, `BlockFields::read([...])` con lo schema dei campi del blocco, poi `@include('modules.cards', [...])`.
4. **Asset (facoltativi)**: solo se il blocco ha bisogno di JS o CSS propri, aggiungi `resources/views/blocks/cards/view.js` e/o `style.css` (vedi [Asset dei blocchi](#asset-dei-blocchi)), poi riavvia `npm run dev`.
5. **Modulo**: crea `resources/views/modules/cards.blade.php` con l'intestazione `@var`, il markup dentro `<x-block.section :section="$section">` (la sezione di blocco con il container), `<x-ui.title :tag>` per il titolo e `next_heading` per i titoli figli. Usa i [componenti](#componenti) per pulsanti, immagini e titoli. Niente `>` negli attributi, nemmeno nelle varianti arbitrarie di Tailwind (`[&>*+*]:mt-4`): lo verifica `resources/scripts/blade-attributes.test.js` (`npm run test:js`), che nel commento di testa spiega il perché. Usa le utility equivalenti (`space-y-4`, `*:`) o un `style.css` del blocco.
6. **Stringhe**: ogni stringa visibile in italiano con il text domain `sage` (`{{ __('Leggi di più', 'sage') }}`).
7. **Logica e test**: sposta la preparazione dei dati non banale (query, mappature) in una classe in `app/` (es. `App\Queries\…` o un metodo statico in `App\Blocks\`), con un test Pest in `tests/Unit/` che simula `get_field()` con Brain Monkey (vedi `tests/Unit/BlockRendererTest.php`). Esegui `composer test` e `composer analyse`.
8. **Traduzioni**: `npm run translate` (block.json, Blade e il nuovo gruppo ACF finiscono in `sage.pot` e nei `.po`), traduci le nuove voci in `resources/lang/en_US.po`, poi `npm run translate:compile`.
9. **Lint**: `npm run format` (o `npm run format:blade`), poi `npm run lint` e `composer lint`.
10. **Verifica**: `npm run build` (o `npm run dev`), inserisci il blocco in una pagina: placeholder nell'editor; markup, anchor, spaziature e livelli dei titoli nel frontend; con il sito in inglese (`wp site switch-language en_US`) le etichette sono tradotte.

## Internazionalizzazione

- Lingua sorgente: **italiano**. Ogni stringa del tema (PHP, Blade, `block.json`, `theme.json`, `style.css`, field group ACF) è scritta in italiano con il text domain `sage`; l'inglese è una traduzione (`resources/lang/en_US.po`).
- Usa `__()`, `_x()` (con contesto per le stringhe brevi o ambigue), `_n()` e un commento `/* translators: */` per i segnaposto. In Blade: `{{ __('…', 'sage') }}`.
- I field group ACF restano in italiano in `acf-json/`: ACF li traduce a runtime tramite `acf/settings/l10n_textdomain` (`sage`, disattivato mentre si modificano i field group).
- Dopo aver aggiunto o modificato stringhe: `npm run translate`, aggiorna `en_US.po`, `npm run translate:compile`. Committa `.pot`, `.po`, `.mo` e `.l10n.php` (`acf-json.php` è generato e in `.gitignore`). Dettagli in [Traduzioni](README.md#traduzioni).
- Anche commenti, docblock e descrizioni dei test sono in italiano; restano in inglese i file upstream (core, Bedrock) e i termini tecnici.

## PHP

- Namespace `App`, autoload PSR-4 da `app/` (`composer.json`). Ogni file inizia con `declare(strict_types=1);`.
- Classi, una per file:
  - `App\PostTypes\*`: custom post type, con un `register()` statico che chiama `register_post_type()`; elencati in `$postTypes` di `App\Providers\ThemeServiceProvider`, che li aggancia a `init` (tassonomie: `$taxonomies`, stesso contratto, registrate prima);
  - `App\Queries\*`: metodi statici di query che restituiscono array semplici per le view (`Posts::data()`, `Posts::latest()`, `Posts::paginated()`, `Pages::children()`);
  - `App\Blocks\*`: rendering dei blocchi e dati comuni (`BlockRenderer`), lettura dei campi del blocco (`BlockFields`), asset per blocco (`BlockAssets`);
  - `App\Navigation\*`: helper di navigazione (`Breadcrumbs`);
  - `App\View\Composers\*`: view composer di Acorn. I loro metodi pubblici arrivano alle view come variabili lazy (`InvokableComponentVariable`): stampati con `{{ }}` vengono calcolati solo quando servono, ma in una condizione sono sempre truthy, quindi vanno chiamati (`$headerLogo()`) per testarne il valore; i metodi con parametri arrivano come closure (`$logoAlt($id)`). `App` (tutte le view) fornisce `$siteName` (testo semplice, da stampare con `{{ }}`), `$headerLogo` e `$footerLogo` (ID dei loghi) e `$headerMenu` (ID del menu dell'header; vedi [Opzioni del tema](#opzioni-del-tema)), `$logoAlt`, `$logoSizes` e `$isFrontPage` (prima pagina della front page: `aria-current="page"` sul link alla home dell'header); `Post` fornisce titolo e paginazione a `partials.page-header` e `partials.content*`, `Comments` i dati di `partials.comments`;
  - `App\Styleguide`: la route `/styleguide/`, solo in development (vedi [Styleguide](#styleguide)).
- Hook e funzioni senza classe stanno nei file caricati da `functions.php` (`setup`, `filters`, `blocks`, `helpers`, `svg`, `rewrites`). Le funzioni helper stanno in `app/helpers.php`, namespace `App`, e in Blade si chiamano con il nome completo: `\App\get_next_heading_level()`, `\App\get_trimmed_excerpt()`, `\App\random_string_for_id()`, `\App\get_fallback_image_url()`, `\App\get_attachment_id()`.
- Posizioni dei menu, registrate con `register_nav_menus()` in `app/setup.php`: `primary_navigation` (_Navigazione principale_), `mobile_navigation` (_Navigazione mobile_) e `useful_links` (_Link utili_). Le ultime due sono registrate ma non ancora usate nelle view. Gli slug si salvano con le assegnazioni dei menu: rinominarli le fa perdere.
- Sidebar, registrate con `register_sidebar()` in `app/setup.php` con un'unica `$config` (widget in `<section class="widget …">`, titolo in `<p class="widget-title mb-4 font-bold">`): `sidebar-primary` (_Principale_) e le quattro Sidebar del footer, `sidebar-footer-1` … `sidebar-footer-4` (_Footer 1_ … _Footer 4_). Gli ID si salvano con i widget assegnati: rinominarli li fa perdere. Il markup del titolo vale per i widget classici al primo livello e per il Gruppo widget: un blocco Titolo resta un heading e un widget classico annidato in un gruppo usa l'`<h2 class="widgettitle">` del core.
- I filtri del tema hanno il prefisso `sage/` (elenco nel [README](README.md#filtri-del-tema)).
- Tipi: tipi nativi dove WordPress chiama con tipi noti, array shape in PHPDoc altrove. PHPStan livello 6 deve passare (`composer analyse`); test unitari con Pest e Brain Monkey (`composer test`). Pint (preset `laravel`) formatta `app/` (`composer lint:fix`).

## Sicurezza ed escaping

- `{{ }}` di Blade fa l'escape con `htmlspecialchars()`: al suo interno usa `sanitize_url()` per gli URL, **non** `esc_url()` (che codificherebbe `&` come `&#038;`, poi codificato una seconda volta da Blade). `esc_url()`/`esc_attr()` servono al PHP che stampa direttamente (`printf` in `app/`).
- I colori da ACF o dalle props passano da `sanitize_hex_color()`; i valori non validi diventano `''`/`null` e non viene stampato nulla.
- I target dei link sono limitati a `_self`/`_blank`; `_blank` aggiunge `rel="noopener noreferrer"` (`<x-ui.button>`).
- `{!! !!}` solo per HTML affidabile: il contenuto wysiwyg di ACF, già filtrato da WordPress, o markup costruito dal tema.
- I tag dei titoli sono limitati ai valori ammessi (`<x-ui.title>`, `BlockRenderer::data()`), mai stampati da input grezzo.
- Gli upload SVG vengono sanificati con `enshrined/svg-sanitize` e limitati a `sage/svg_upload_capability` (`app/svg.php`).

## Griglie

Il default per sezioni e blocchi è una griglia a 12 colonne, `grid grid-cols-12 gap-6`, dentro il `container`: le colonne le decidono le celle con `col-span-*`. Si parte da `col-span-12 md:col-span-6 lg:col-span-3` (una colonna su mobile, due da `md`, quattro da `lg`) e si personalizzano ogni volta in base al contenuto. Esempio: il footer (`sections/footer.blade.php`).

```blade
<div class="container mx-auto px-6 3xl:px-0">
  <div class="grid grid-cols-12 gap-6">
    <div class="col-span-12 md:col-span-6 lg:col-span-3">…</div>
  </div>
</div>
```

## Opzioni del tema

Le impostazioni globali del sito stanno nella pagina ACF _Opzioni del tema_ (voce di primo livello, slug `theme-options`, capability `edit_theme_options`), registrata in codice con `acf_add_options_page()` su `acf/init` in `app/setup.php`: è versionata e traducibile, senza `ui_options_page_*.json`. I campi stanno nel field group _Opzioni del tema_ (`acf-json/group_6b1023833c907.json`, location _Pagina opzioni = theme-options_) e si leggono con `get_field($name, 'option')`.

- **Loghi**: `positive_logo` (_Logo positivo_, per sfondi chiari) e `negative_logo` (_Logo negativo_, per sfondi scuri), campi `image` con return format ID e tipi `svg, png, webp, jpg`. Li legge solo il composer `App` (`app/View/Composers/App.php`), che restituisce ID di allegati immagine (0 se il campo è vuoto, se ACF non è attivo o se l'allegato non è un'immagine):
  - `$headerLogo()`: il [logo della pagina](#personalizzazione-header-per-pagina), poi il positivo, altrimenti 0 (non ripiega sul negativo, che su sfondo chiaro rischia di essere invisibile);
  - `$footerLogo()`: il negativo, poi il positivo, altrimenti 0;
  - `$logoAlt($id)`: l'alt dell'allegato, con il nome del sito come ripiego;
  - `$logoSizes($id, $maxHeight)`: l'attributo `sizes` sulla larghezza resa all'altezza massima (`min(larghezza, ⌈altezza massima × larghezza / altezza⌉)`), così anche un logo molto largo (10:1) prende la variante giusta; `''` se le dimensioni non si leggono o se l'allegato non ha `srcset` (raster senza varianti: senza `sizes`, come fa il core, non viene ingrandito).
- **Header** (`sections/header.blade.php`): il logo, o `$siteName`, sempre dentro il link alla home (`rel="home"`, `aria-current="page"` sulla prima pagina della front page), con `<x-ui.image>` e classi `h-auto max-h-20 w-auto`, `:sizes="$logoSizes($logo, 80)"`, `loading="eager"` (è sopra la piega) e `fetchpriority="auto"`: senza, il core darebbe `fetchpriority="high"` a un logo di almeno 50000 px² (es. quadrato) e lo stesso farebbe la prop `eager`, togliendo priorità all'immagine LCP.
- **Footer** (`sections/footer.blade.php`): sfondo nero, padding `BlockSection::PADDING['py']['l']` letto dalla costante, logo come `<img>` senza link (`h-auto max-h-16 w-auto self-start`, perché la cella flex non lo stiri; `:sizes="$logoSizes($logo, 64)"`, `loading="eager" fetchpriority="auto"` come nell'header: con lazy il core antepone `auto,` a `sizes` e, con `w-auto`, il browser allargherebbe alla cella un logo più stretto e più basso di 64px; il costo è un logo piccolo scaricato subito anche sotto la piega), altrimenti `<p>{{ $siteName }}</p>`, nella prima delle quattro celle della [griglia](#griglie), sopra `sidebar-footer-1`. Ogni cella (`flex flex-col gap-6`) ha la sua Sidebar del footer e si stampa anche se è vuota, così le colonne tengono la posizione.
- Il custom logo del Customizer non è attivo: il logo del sito ha un solo posto, le Opzioni del tema.

### Personalizzazione header per pagina

Il field group _Personalizzazione header_ (`acf-json/group_6b1023a4d1df4.json`, location _Post type = page_, nella sidebar dell'editor) sostituisce logo e menu dell'header di una singola pagina. I campi li legge solo il composer `App`, quando `is_page()`: non valgono su articoli, archivi (compresa la pagina degli articoli), ricerca e 404. Il footer non cambia.

- `page_logo` (_Logo della pagina_): `image` come `positive_logo`, per sfondi chiari; vuoto o non valido, `$headerLogo()` restituisce il logo positivo.
- `page_menu` (_Menu dell'header_): `select` con i menu WordPress (ID → nome), popolato da `acf/load_field/name=page_menu` in `app/setup.php`, tranne mentre si modificano i field group; `acf/prepare_field_for_export/type=select` ne svuota le scelte in scrittura ed export (anche con `wp acf json import` ed `export`), così gli ID dei menu non finiscono in `acf-json/`. `$headerMenu()` restituisce l'ID del menu della pagina se esiste ancora (anche con `primary_navigation` vuota), poi quello della location `primary_navigation` se esiste, altrimenti 0 e l'header non stampa la nav.

## Componenti

Componenti Blade anonimi in `resources/views/components/`, raggruppati per cartella (la cartella è il prefisso del tag: `components/ui/button.blade.php` → `<x-ui.button>`); la documentazione completa delle props è nel commento in testa a ogni file. Gli attributi aggiuntivi (`class`, `id`, `data-*`) vengono uniti all'elemento radice.

| Cartella   | Contenuto                                                                |
| ---------- | ------------------------------------------------------------------------ |
| `ui/`      | Elementi generici, che non sanno nulla del contenuto                     |
| `content/` | Elementi legati al contenuto corrente, pagina o articolo (o a un elenco) |
| `acf/`     | Helper dei blocchi ACF usati da `BlockRenderer`                          |
| `block/`   | Elementi comuni ai template di modulo dei blocchi                        |

| Componente                        | Uso                                                                                      | Props principali                                                                                                           |
| --------------------------------- | ---------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `<x-ui.button>`                   | Link o pulsante disabilitato; non stampa nulla se `link` non è valido e non è `disabled` | `link`, `target` (`_self`/`_blank`), `type` (`primary`, `secondary`, `white`, `black`), `label`, `disabled`, `customColor` |
| `<x-ui.title>`                    | Titolo con tag fra quelli ammessi                                                        | `tag` (h1–h6, `p`, `span`; default `h2`), `textColor`                                                                      |
| `<x-ui.alert>`                    | Riquadro di avviso, nulla senza contenuto                                                | `type` (`success`, `caution`, `warning`, default informativo), `message` (o lo slot), `role` (`status`/`alert`)            |
| `<x-ui.icon>`                     | Icona Phosphor come SVG inline, decorativa salvo `label` ([Icone](#icone))               | `name`, `weight` (`thin`, `light`, `regular` default, `bold`, `fill`, `duotone`), `label`                                  |
| `<x-ui.image>`                    | Immagine allegata (`wp_get_attachment_image()`)                                          | `id` (ID, array ACF o `WP_Post`), `size` (default `large`), `sizes`, `eager`, `alt`, `fallback`, `img-id`                  |
| `<x-content.share>`               | Link di condivisione social + pulsante Web Share API                                     | `title`, `link` (default: post corrente), `facebook`, `twitter` (X), `linkedin`, `whatsapp`                                |
| `<x-content.breadcrumbs>`         | Breadcrumb con JSON-LD                                                                   | `items` (default `Breadcrumbs::items()`), `jsonld` (default `true`)                                                        |
| `<x-content.carousel-navigation>` | Pulsanti precedente/successivo di un carosello                                           | `id` (prefisso delle classi `-prev`/`-next`), `tone` (`overlay` sopra un'immagine, default; `solid` su sfondo chiaro)      |
| `<x-acf.placeholder>`             | Placeholder dei blocchi ACF nell'editor (usato da `BlockRenderer`)                       | `block`, `title`, `message`                                                                                                |
| `<x-block.section>`               | Sezione di blocco di un template di modulo, con il container                             | `section` (`$section` di `BlockRenderer::data()`), `container` (default `true`)                                            |

`<x-ui.image>` accetta come `id` l'ID dell'allegato (intero o stringa di cifre), l'array del formato _Array_ di ACF (chiave `ID` o `id`) o un `WP_Post` di tipo attachment; ogni altro valore vale come ID vuoto e mostra il fallback. La normalizzazione è `\App\get_attachment_id()` (testata con Pest). Nei campi immagine e gallery di ACF il return format consigliato resta **`id`**: al componente serve solo l'ID, da cui `wp_get_attachment_image()` ricava `src`, `srcset`, `sizes` e `alt`, mentre con _Array_ ACF calcola a ogni lettura URL e metadati di tutte le dimensioni, che non vengono usati. L'array è accettato per non rompere i campi già configurati così.

Un nuovo componente va nella cartella che corrisponde al suo ruolo (nessun componente nella radice di `components/`), è documentato nel suo commento di testa e in questa tabella e ha un esempio nella [styleguide](#styleguide); cartella, tabella ed esempio li verifica `resources/scripts/components.test.js` (`npm run test:js`).

### Icone

Le icone sono quelle di [Phosphor](https://phosphoricons.com) (pacchetto npm `@phosphor-icons/core`, SVG ufficiali; niente web font né sprite), stampate inline da `<x-ui.icon>` tramite `App\Icons\Phosphor`.

```blade
<x-ui.icon name="arrow-right" />
<x-ui.icon name="heart" weight="fill" class="size-6 text-primary-500" />
<x-ui.icon name="warning" weight="bold" :label="__('Attenzione', 'sage')" />
```

- **Nomi**: gli slug di phosphoricons.com (`magnifying-glass`, `caret-down`): solo minuscole, cifre e trattini, validati con una regex prima di qualsiasi accesso ai file.
- **Pesi**: `thin`, `light`, `regular` (default), `bold`, `fill`, `duotone` (la parte secondaria del duotone ha `opacity="0.2"` sullo stesso colore).
- **Dimensione e colore**: `1em` di default, così l'icona segue il `font-size` del testo o del pulsante in cui si trova; `width`/`height` sono attributi di presentazione, quindi qualsiasi classe (`size-5`, `w-5 h-auto`) li sostituisce. L'`<svg>` ha l'attributo `data-icon`, agganciato da una regola di base in `resources/css/app.css` (e `editor.css`): `display: inline-block` con `vertical-align: -0.125em`, così senza classi l'icona resta sulla riga del testo (il preflight di Tailwind rende gli svg `display: block`); `block`, `flex` o `align-*` la sostituiscono. Il colore è `currentColor`: si cambia con `text-*` (o `fill-*`).
- **Accessibilità**: senza `label` l'icona è decorativa (`aria-hidden="true" focusable="false"`), ed è il caso normale: accanto a un testo, o dentro un link/pulsante che ha già un nome (`aria-label` sul pulsante, come in `<x-content.carousel-navigation>`). Con `label` (un'icona che da sola porta un significato) diventa `role="img"` con `aria-label` e `<title>`.
- **Attributi**: solo `name` e `weight` vengono validati; gli altri (`class`, `id`, `data-*`, anche `on*`) arrivano all'`<svg>` così come sono, solo escapati, come in ogni componente Blade. Non passare mai a `<x-ui.icon>` attributi o chiavi presi da input utente o da campi ACF.
- **Solo le icone usate**: in produzione `node_modules` non c'è, quindi le icone arrivano da `resources/icons/phosphor.php`, generato da `npm run icons` (e da Vite in build e in dev) e versionato. Lo script trova da solo i tag `<x-ui.icon>` con `name` e `weight` **statici** nelle view; i commenti Blade (`{{-- --}}`) e HTML (`<!-- -->`) vengono ignorati, i blocchi `@php` no (un tag scritto lì dentro viene contato).
- **Icone dinamiche**: se il nome o il peso arrivano da una variabile (`:name="$icon"`, `name="{{ $icon }}"`: un valore con `{{` o `{!!` è dinamico e lo scanner lo salta; un campo ACF; una chiamata a `App\Icons\Phosphor::svg()` da PHP), elenca le combinazioni possibili in `resources/icons/allowlist.json`, un array JSON di `"nome"` (peso regular) o `"nome:peso"`, es. `["phone", "envelope-simple:bold"]`, poi `npm run icons`.
- **Errori**: un nome o un peso inesistente nelle view o nell'allowlist fa fallire `npm run icons` e la build, con il file, la riga e dei suggerimenti. A runtime, un'icona non valida o assente dal manifest non stampa nulla negli ambienti diversi da development; in development il componente la legge da `node_modules` se esiste e segnala il problema senza interrompere la pagina: una riga in `error_log` (`logs/debug.log`), un avviso in Query Monitor (azione `qm/warning`) e un commento HTML `<!-- x-ui.icon: … -->`. Niente `trigger_error`/`wp_trigger_error`: con `WP_DEBUG` il gestore degli errori di Acorn trasforma ogni warning in eccezione e mostrerebbe la pagina d'errore.
- **SVG fidati**: le icone vengono dal pacchetto e dal manifest versionato, non dagli utenti: non passano dal sanitizer degli upload SVG di `app/svg.php`, i cui filtri riguardano solo i file caricati nella libreria media.

`App\Icons\Phosphor` (PHP) e `resources/scripts/icons.js` (Node) espongono anche il catalogo, per il wizard dei nuovi blocchi (M47) e per l'icona dei `block.json`:

| Operazione                     | PHP (`App\Icons\Phosphor`)                                      | Node (`resources/scripts/icons.js`)                    |
| ------------------------------ | --------------------------------------------------------------- | ------------------------------------------------------ |
| Slug disponibili               | `names()` (dal pacchetto; dal manifest se il pacchetto non c'è) | `listIconNames()`, `listIcons()` (con categorie e tag) |
| Esiste nome + peso             | `exists($name, $weight)`                                        | `iconExists(name, weight)`                             |
| Stampabile in questo ambiente  | `available($name, $weight)`                                     | —                                                      |
| SVG del pacchetto (block.json) | `source($name, $weight)`                                        | `getIconSvg(name, weight)`                             |
| SVG con attributi del tema     | `svg($name, $weight, $attributes, $label)`                      | —                                                      |
| Suggerimenti per un refuso     | —                                                               | `suggestIcons(query)`                                  |
| Icona casuale                  | `random($exclude)`                                              | `randomIcon({ exclude, random })`                      |

L'icona di un blocco va nel `block.json` come SVG inline (`"icon": "<svg …>…</svg>"`, formato accettato da ACF), sempre con il peso `fill` (`getIconSvg(name, 'fill')`, come fa `npm run make:block`; `only-text` usa `article`), quindi non passa dal manifest delle icone.

## Styleguide

`/styleguide/` mostra i design token (colori, famiglie e dimensioni dei font, letti da `public/build/assets/theme.json`, generato dalla build dal `@theme` di `resources/css/theme.css`), i titoli h1–h6, link e focus, e tutti i componenti con le varianti principali su dati di esempio statici. View: `resources/views/styleguide.blade.php`; logica: `App\Styleguide` (`app/Styleguide.php`), agganciata da `ThemeServiceProvider::boot()`.

- **Solo in development**: la regola di rewrite, la query var `sage_styleguide` e il template vengono registrati solo con `WP_ENV === 'development'` (nessun filtro per attivarla altrove). In tutti gli altri ambienti `/styleguide/` è un normale 404 e `?sage_styleguide=1` viene ignorato.
- **Nessuna pagina nel database**: una regola di rewrite (`^styleguide/?$`) renderizza la view con il layout del tema; la query principale non esegue nessuna query sui post, la pagina è `noindex, nofollow` (`wp_robots`), ha il titolo _Styleguide_ e la classe `styleguide` sul body. Nessun link del sito porta lì.
- **Regole di rewrite**: sono salvate nel database, quindi non vengono rigenerate a ogni richiesta. Su `init` il tema confronta le regole salvate con l'ambiente e le rigenera una volta quando non corrispondono: la prima richiesta in development aggiunge la regola, la prima richiesta (o il primo comando WP-CLI) in un altro ambiente rimuove una regola rimasta lì, ad esempio da un database copiato dal development. L'opzione `sage_styleguide_rewrite` ricorda l'ultima rigenerazione, così una regola rimossa da qualcos'altro non provoca una rigenerazione a ogni richiesta. Con i permalink semplici non ci sono regole salvate: usa `/?sage_styleguide=1`. Se in development la pagina dà 404, esegui `wp rewrite flush`.
- **Foglio di stile proprio**: le utility della view sono compilate in `resources/css/styleguide.css`, caricato da `Styleguide::enqueueAssets()` solo sulla styleguide. `app.css` ed `editor.css` escludono la view (`@source not '../views/styleguide.blade.php'`), così le sue classi non arrivano mai nei fogli di stile di produzione. `styleguide.css` compila nel layer `styleguide`, dichiarato dopo `utilities`, le utility di **tutta la pagina** (rilevamento automatico e `@source` di `app.css`, senza escludere la view): stampato in `wp_head()` prima di `app.css`, nello stesso layer perderebbe contro la copia di `app.css` (una variante solo della view, es. `md:grid-cols-4`, non batterebbe `grid-cols-2`); con le sole classi della view in un layer successivo, una classe base della view (es. `flex-col`) batterebbe le varianti dei componenti (`md:flex-row`). Con un solo insieme ordinato da Tailwind le varianti vincono ovunque. Le sorgenti di `styleguide.css` vanno tenute allineate a quelle di `app.css`: lo verifica `resources/scripts/styleguide-sources.test.js` (`npm run test:js`), che fallisce indicando la riga `@source` che diverge. Entrambi escludono anche `resources/lang/`: le traduzioni sono testo, e una parola inglese che è anche il nome di una utility la aggiungerebbe ai fogli di stile.
- **Titoli**: i titoli di esempio (h1–h6 e `<x-ui.title>`) hanno `role="presentation"`, così la struttura dei titoli della pagina è un h1 e un h2 per sezione.
- **Contrasto**: ogni colore della palette mostra il suo contrasto WCAG 2.2 con il bianco e con il nero e il livello raggiunto (AA/AAA, testo normale e grande), calcolato da `Styleguide::contrasts()` (hex e oklch di `theme.json`, convertiti in sRGB). La pagina non esegue query sui contenuti: `<x-ui.image>` mostra il fallback del tema.
- Quando aggiungi o modifichi un componente o un token, aggiorna la styleguide: è il controllo visivo rapido del tema (`npm run dev`, poi `https://<sito>/styleguide/`).

## Rinominare il tema

Il nome della cartella è lo slug del tema per WordPress. Per rinominare `sage` in `<nuovo>`:

1. Rinomina `web/app/themes/sage` in `web/app/themes/<nuovo>`. La base degli asset di Vite deriva dal nome della cartella (`vite.config.js`): non c'è niente da cambiare. `VITE_THEME_SLUG` serve solo per un tema installato come **symlink** con una cartella di destinazione dal nome diverso, e si passa come variabile di shell (`VITE_THEME_SLUG=<nuovo> npm run build`), non in `.env`.
2. Aggiorna i percorsi fuori dal tema: `--working-dir=web/app/themes/sage` negli script del `composer.json` della root, `working_dir` e `restart_when_changed` in `solo.yml`, `.github/workflows/ci.yml` (working directory, `node-version-file`, `cache-dependency-path`), `.github/dependabot.yml` (directory), `WP_DEFAULT_THEME` in `config/application.php` e i percorsi nei due README (`grep -rn "themes/sage" --exclude-dir=vendor --exclude-dir=node_modules .`).
3. Aggiorna l'identità del tema: `Theme Name` in `style.css`, `name` in `composer.json` (`toms15/sage`) e in `package.json` (`sage`).
4. Text domain (facoltativo, può restare `sage`): sostituiscilo in ogni chiamata `__()`/`_x()`, in `"textdomain"` dei `block.json`, in `Text Domain` di `style.css`, in `load_theme_textdomain()` e nel filtro `acf/settings/l10n_textdomain` di `app/setup.php`, poi ricostruisci il catalogo (`npm run translate`, `npm run translate:compile`). I prefissi dei filtri `sage/` e `sage.pot` sono nomi, non il text domain: possono restare.
5. `composer dump-autoload`, `npm run build`, `wp theme activate <nuovo>`, `wp acorn optimize:clear`.
