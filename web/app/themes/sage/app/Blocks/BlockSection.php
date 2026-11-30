<?php

declare(strict_types=1);

namespace App\Blocks;

/**
 * Sezione di blocco: l'elemento più esterno del template di modulo.
 *
 * Legge le Impostazioni blocco (spaziature e colori, field group
 * acf-json/group_69c1778d2ba98.json) e restituisce gli attributi della
 * <section>, applicati dal componente <x-block.section :section="$section">.
 */
final class BlockSection
{
    /** Classi di base di ogni sezione di blocco. */
    private const BASE_CLASS = 'w-full overflow-x-clip';

    /**
     * Classi Tailwind del padding, per direzione (campo ACF "padding") e taglia
     * ("padding_dimension"). Le chiavi corrispondono alle scelte del field group
     * delle Impostazioni blocco (tranne "no", che non ha classi): un test di
     * coerenza le confronta con il JSON ACF.
     *
     * @var array<string, array<string, string>>
     */
    public const PADDING = [
        'py' => [
            'xl' => 'py-9 lg:py-16 xl:py-20',
            'l' => 'py-7 lg:py-12 xl:py-16',
            'm' => 'py-5 lg:py-8 xl:py-10',
            's' => 'py-3 lg:py-6',
        ],
        'pt' => [
            'xl' => 'pt-9 lg:pt-16 xl:pt-20',
            'l' => 'pt-7 lg:pt-12 xl:pt-16',
            'm' => 'pt-5 lg:pt-8 xl:pt-10',
            's' => 'pt-3 lg:pt-6',
        ],
        'pb' => [
            'xl' => 'pb-9 lg:pb-16 xl:pb-20',
            'l' => 'pb-7 lg:pb-12 xl:pb-16',
            'm' => 'pb-5 lg:pb-8 xl:pb-10',
            's' => 'pb-3 lg:pb-6',
        ],
    ];

    /**
     * Classi Tailwind del margin, per direzione (campo ACF "margin") e taglia
     * ("margin_dimension"); come PADDING.
     *
     * @var array<string, array<string, string>>
     */
    public const MARGIN = [
        'my' => [
            'xl' => 'my-9 lg:my-16 xl:my-20',
            'l' => 'my-7 lg:my-12 xl:my-16',
            'm' => 'my-5 lg:my-8 xl:my-10',
            's' => 'my-3 lg:my-6',
        ],
        'mt' => [
            'xl' => 'mt-9 lg:mt-16 xl:mt-20',
            'l' => 'mt-7 lg:mt-12 xl:mt-16',
            'm' => 'mt-5 lg:mt-8 xl:mt-10',
            's' => 'mt-3 lg:mt-6',
        ],
        'mb' => [
            'xl' => 'mb-9 lg:mb-16 xl:mb-20',
            'l' => 'mb-7 lg:mb-12 xl:mb-16',
            'm' => 'mb-5 lg:mb-8 xl:mb-10',
            's' => 'mb-3 lg:mb-6',
        ],
    ];

    /**
     * Attributi della sezione di blocco, pronti per <x-block.section>.
     *
     * - id: l'anchor del blocco se impostata, altrimenti l'id del blocco ACF
     *   (es. "block_abc123"), così ogni sezione di blocco ha sempre un id;
     * - class: 'w-full overflow-x-clip' più le classi di padding e margin
     *   (PADDING, MARGIN); una direzione "no", sconosciuta o senza una taglia
     *   valida non aggiunge classi;
     * - style: i colori di sfondo e testo validati con sanitize_hex_color()
     *   (es. "background-color: #112233; color: #fff;"), '' senza colori validi.
     *
     * @param  array<string, mixed>  $block  I dati del blocco ACF (id, anchor, ...).
     * @return array{id: string, class: string, style: string}
     */
    public static function attributes(array $block): array
    {
        $anchor = $block['anchor'] ?? '';
        $id = is_string($anchor) && $anchor !== '' ? $anchor : ($block['id'] ?? '');

        $background_color = self::color('background_color');
        $text_color = self::color('text_color');

        return [
            'id' => is_string($id) ? $id : '',
            'class' => implode(' ', array_filter([
                self::BASE_CLASS,
                self::spacing(self::PADDING, 'padding'),
                self::spacing(self::MARGIN, 'margin'),
            ])),
            'style' => implode(' ', array_filter([
                $background_color !== '' ? "background-color: {$background_color};" : '',
                $text_color !== '' ? "color: {$text_color};" : '',
            ])),
        ];
    }

    /**
     * Classi di una spaziatura: la tabella indicizzata con la direzione (campo
     * $name) e la taglia (campo "{$name}_dimension"); '' se non c'è la voce.
     *
     * @param  array<string, array<string, string>>  $table
     */
    private static function spacing(array $table, string $name): string
    {
        $direction = get_field($name);
        $dimension = get_field("{$name}_dimension");

        if (! is_string($direction) || ! is_string($dimension)) {
            return '';
        }

        return $table[$direction][$dimension] ?? '';
    }

    /**
     * Colore esadecimale valido di un campo, '' se assente o non valido.
     */
    private static function color(string $name): string
    {
        $value = get_field($name);

        return is_string($value) ? (sanitize_hex_color($value) ?: '') : '';
    }
}
