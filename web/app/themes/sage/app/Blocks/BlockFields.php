<?php

declare(strict_types=1);

namespace App\Blocks;

use InvalidArgumentException;

/**
 * Lettura dei campi del blocco.
 *
 * La view del blocco dichiara i campi del blocco con uno schema (nome del
 * campo => tipo ACF) e riceve i valori già normalizzati, pronti per il
 * template di modulo:
 *
 *     $fields = \App\Blocks\BlockFields::read([
 *         'title' => 'text',
 *         'cta' => 'link',
 *         'stile' => 'select',
 *         'voci' => ['repeater' => ['testo' => 'text', 'foto' => 'image']],
 *     ]);
 *
 * @phpstan-type SimpleType 'text'|'textarea'|'wysiwyg'|'image'|'gallery'|'link'|'true_false'
 */
final class BlockFields
{
    /** Tipi ammessi come sotto-campi di un repeater (niente select né repeater annidati). */
    private const SIMPLE_TYPES = ['text', 'textarea', 'wysiwyg', 'image', 'gallery', 'link', 'true_false'];

    /**
     * Legge con get_field() i campi del blocco dello schema e li normalizza.
     *
     * Restituisce un valore per ogni campo dello schema, con il suo nome:
     * - text, textarea: stringa senza spazi ai lati, '' se assente;
     * - wysiwyg: l'HTML (già filtrato da WordPress), '' se assente;
     * - image: ID di un allegato immagine (wp_attachment_is_image()), 0 altrimenti
     *   (un PDF nel campo image vale 0); regge anche il formato Array di ACF;
     * - gallery: lista degli ID dei soli allegati immagine, vuota se non ce ne sono;
     * - link: {url, target, label}, null se l'URL non è valido: url passa da
     *   sanitize_url() (javascript: e gli altri protocolli non ammessi diventano
     *   null), target è _self o _blank, label è il titolo del link o l'URL;
     * - true_false: bool;
     * - select: il valore se è fra le scelte del campo in ACF (get_field_object()),
     *   altrimenti il suo default_value (se è fra le scelte), altrimenti '';
     *   '' anche quando ACF non trova il campo;
     * - repeater (['repeater' => [sotto-campo => tipo]]): le righe con almeno un
     *   valore non booleano non vuoto, ogni sotto-campo normalizzato con il suo
     *   tipo (solo i tipi semplici, niente select né repeater).
     *
     * @param  array<string, mixed>  $schema  Nome del campo => tipo.
     * @return array<string, mixed> Nome del campo => valore normalizzato.
     *
     * @throws InvalidArgumentException Se lo schema contiene un tipo sconosciuto o un nome non stringa.
     */
    public static function read(array $schema): array
    {
        self::validate($schema);

        $fields = [];

        foreach ($schema as $name => $type) {
            $fields[$name] = match (true) {
                $type === 'select' => self::select($name),
                is_array($type) => self::repeater($type['repeater'], get_field($name)),
                default => self::value($type, get_field($name)),
            };
        }

        return $fields;
    }

    /**
     * Controlla lo schema prima di leggere i campi, anche i sotto-campi di un
     * repeater senza righe: un tipo sbagliato è un errore subito.
     *
     * @param  array<array-key, mixed>  $schema
     *
     * @phpstan-assert array<string, SimpleType|'select'|array{repeater: array<string, SimpleType>}> $schema
     */
    private static function validate(array $schema, string $parent = ''): void
    {
        foreach ($schema as $name => $type) {
            $path = $parent === '' ? (string) $name : "{$parent}.{$name}";

            if (! is_string($name)) {
                throw new InvalidArgumentException(sprintf('Campo "%s": il nome deve essere una stringa.', $path));
            }

            if ($parent === '' && is_array($type) && array_keys($type) === ['repeater'] && is_array($type['repeater'])) {
                self::validate($type['repeater'], $path);

                continue;
            }

            $allowed = $parent === '' ? [...self::SIMPLE_TYPES, 'select'] : self::SIMPLE_TYPES;

            if (! in_array($type, $allowed, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Campo "%s": tipo "%s" sconosciuto.',
                    $path,
                    is_string($type) ? $type : get_debug_type($type),
                ));
            }
        }
    }

    /**
     * Valore normalizzato di un campo di tipo semplice.
     *
     * @param  SimpleType  $type
     */
    private static function value(string $type, mixed $value): mixed
    {
        return match ($type) {
            'text', 'textarea' => is_string($value) ? trim($value) : '',
            'wysiwyg' => is_string($value) ? $value : '',
            'image' => self::image($value),
            'gallery' => is_array($value)
                ? array_values(array_filter(array_map(self::image(...), $value)))
                : [],
            'link' => self::link($value),
            'true_false' => ! empty($value),
        };
    }

    /**
     * Righe valide di un repeater: una riga resta se almeno un valore non
     * booleano è non vuoto (un true_false da solo non basta).
     *
     * @param  array<string, SimpleType>  $schema  Sotto-campo => tipo.
     * @return list<array<string, mixed>>
     */
    private static function repeater(array $schema, mixed $rows): array
    {
        $items = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $item = [];

            foreach ($schema as $name => $type) {
                $item[$name] = self::value($type, $row[$name] ?? null);
            }

            if (array_filter($item, fn (mixed $value) => ! is_bool($value) && $value)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Valore di un select fra le scelte del campo in ACF.
     */
    private static function select(string $name): string
    {
        $field = get_field_object($name);

        if (! is_array($field) || ! is_array($field['choices'] ?? null)) {
            return '';
        }

        // Le chiavi numeriche di un array PHP sono int: le scelte si confrontano come stringhe.
        $choices = array_map('strval', array_keys($field['choices']));

        foreach ([$field['value'] ?? null, $field['default_value'] ?? null] as $value) {
            if ((is_string($value) || is_int($value)) && in_array((string) $value, $choices, true)) {
                return (string) $value;
            }
        }

        return '';
    }

    /**
     * ID di un allegato immagine, 0 se il valore non lo è.
     */
    private static function image(mixed $value): int
    {
        $id = \App\get_attachment_id($value);

        return $id && wp_attachment_is_image($id) ? $id : 0;
    }

    /**
     * Link ACF (url, title, target) per <x-ui.button>; null se l'URL non è valido.
     *
     * @return array{url: string, target: '_self'|'_blank', label: string}|null
     */
    private static function link(mixed $link): ?array
    {
        $raw = is_array($link) && is_string($link['url'] ?? null) ? $link['url'] : '';
        $url = $raw !== '' ? sanitize_url($raw) : '';

        if ($url === '') {
            return null;
        }

        $title = $link['title'] ?? '';

        return [
            'url' => $url,
            'target' => ($link['target'] ?? '') === '_blank' ? '_blank' : '_self',
            'label' => is_string($title) && $title !== '' ? $title : $raw,
        ];
    }
}
