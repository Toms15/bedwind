<?php

declare(strict_types=1);

namespace App\Blocks;

/**
 * Render dei blocchi ACF del tema.
 *
 * render() è la render callback ACF condivisa (block.json
 * "acf.renderCallback": "App\\Blocks\\BlockRenderer::render"); data() prepara
 * i dati comuni dei blocchi per i template dei blocchi (resources/views/blocks).
 */
class BlockRenderer
{
    /**
     * Render callback condivisa da tutti i blocchi ACF.
     *
     * Nell'editor: nessuna anteprima, un placeholder "Modifica blocco" per ogni blocco.
     * Nel frontend: la view blocks/<slug>/<slug> con $block (lo slug e il "name"
     * "acf/<slug>" del block.json devono corrispondere); nulla se la view manca.
     * I file opzionali blocks/<slug>/{view.js,style.css} vengono caricati solo
     * quando la view è renderizzata (BlockAssets).
     *
     * ACF la chiama con ($block, $content, $is_preview, $post_id, $wp_block,
     * $context). Sono dichiarati solo i primi tre, gli altri non servono:
     * $post_id arriva da get_the_ID() (int|false) e $context può essere false,
     * quindi dichiararli aggiungerebbe solo rischi di TypeError.
     * $content è l'HTML delle InnerBlocks: i blocchi del tema non usano InnerBlocks
     * (niente supports.jsx), quindi non viene passato alle view. Da non confondere
     * con il campo ACF "content", letto da data() con get_field().
     *
     * @param  array<string, mixed>  $block  I dati del blocco ACF (name, id, anchor, ...).
     * @param  string  $content  L'HTML delle InnerBlocks (non usato).
     * @param  bool  $is_preview  Indica se il blocco è renderizzato nell'editor.
     */
    public static function render(array $block, string $content = '', bool $is_preview = false): void
    {
        $slug = self::slug($block);
        $block['slug'] = $slug;

        if ($is_preview) {
            echo view('components.acf.placeholder', [
                'block' => $block,
                'title' => get_field('title'),
            ])->render();

            return;
        }

        $view = "blocks.{$slug}.{$slug}";

        if ($slug !== '' && view()->exists($view)) {
            BlockAssets::enqueue($slug);

            echo view($view, ['block' => $block])->render();
        }
    }

    /**
     * Slug del blocco: il nome del blocco senza il "acf/" iniziale (solo il prefisso).
     *
     * @param  array<string, mixed>  $block  I dati del blocco ACF.
     */
    private static function slug(array $block): string
    {
        $name = is_string($block['name'] ?? null) ? $block['name'] : '';

        return str_starts_with($name, 'acf/') ? substr($name, 4) : $name;
    }

    /**
     * Recupera e prepara i dati comuni di un blocco.
     *
     * section sono gli attributi della sezione di blocco (id, class, style) da
     * BlockSection::attributes(), pronti per <x-block.section :section="$section">.
     *
     * contents.buttons sono i pulsanti del blocco Solo testo (repeater "buttons",
     * sotto-campo link "button") già normalizzati con la regola del link di
     * BlockFields: url sanificato, target _self/_blank, label; i pulsanti senza
     * un URL valido sono scartati.
     *
     * Convenzione dei titoli per ogni blocco:
     * - contents.title_tag è il tag del titolo del blocco (title_formatting ACF,
     *   limitato a h1..h6/p, default 'h2'): <x-ui.title :tag="$contents['title_tag']">.
     * - contents.next_heading è il tag per i titoli figli del blocco
     *   (sottotitoli, titoli delle card, ...), da \App\get_next_heading_level(title_tag).
     *
     * @param  array<string, mixed>  $block  I dati del blocco ACF.
     * @return array{
     *     section: array{id: string, class: string, style: string},
     *     contents: array{
     *         title: mixed,
     *         title_formatting: mixed,
     *         title_tag: 'h1'|'h2'|'h3'|'h4'|'h5'|'h6'|'p',
     *         next_heading: 'h2'|'h3'|'h4'|'h5'|'h6'|'p',
     *         content: mixed,
     *         buttons: list<array{url: string, target: '_self'|'_blank', label: string}>
     *     }
     * } I dati del blocco preparati, raggruppati per tipo.
     */
    public static function data(array $block): array
    {
        // Pulsanti: le righe del repeater con un link valido, con la regola del
        // link dei campi del blocco (BlockFields); [] quando non ci sono righe.
        $buttons = array_map(
            fn (array $row) => $row['button'],
            BlockFields::read(['buttons' => ['repeater' => ['button' => 'link']]])['buttons'],
        );

        $title_formatting = get_field('title_formatting');
        $title_tag = in_array($title_formatting, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p'], true)
            ? $title_formatting
            : 'h2';

        return [
            'section' => BlockSection::attributes($block),

            'contents' => [
                'title' => get_field('title'),
                'title_formatting' => $title_formatting,
                'title_tag' => $title_tag,
                'next_heading' => \App\get_next_heading_level($title_tag),
                'content' => get_field('content'),
                'buttons' => $buttons,
            ],
        ];
    }
}
