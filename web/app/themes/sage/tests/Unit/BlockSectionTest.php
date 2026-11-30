<?php

use App\Blocks\BlockSection;
use Brain\Monkey\Functions;

/**
 * Mock di get_field() con le Impostazioni blocco date (campi mancanti: null) e di
 * sanitize_hex_color() con un validatore #rgb/#rrggbb minimo.
 *
 * @param  array<string, mixed>  $settings
 */
function fake_block_settings(array $settings): void
{
    Functions\when('get_field')->alias(fn (string $name) => $settings[$name] ?? null);
    Functions\when('sanitize_hex_color')->alias(
        fn (string $color) => preg_match('/^#([a-f0-9]{3}){1,2}$/i', $color) ? $color : null
    );
}

describe('id', function () {
    test('usa l\'anchor come id, altrimenti l\'id del blocco ACF', function () {
        fake_block_settings([]);

        expect(BlockSection::attributes(['anchor' => 'intro', 'id' => 'block_1'])['id'])->toBe('intro')
            ->and(BlockSection::attributes(['anchor' => '', 'id' => 'block_1'])['id'])->toBe('block_1')
            ->and(BlockSection::attributes([])['id'])->toBe('');
    });

    test('un anchor "0" è un id valido', function () {
        fake_block_settings([]);

        expect(BlockSection::attributes(['anchor' => '0', 'id' => 'block_1'])['id'])->toBe('0');
    });
});

describe('class', function () {
    test('senza spaziature ha solo le classi di base della sezione', function () {
        fake_block_settings(['padding' => 'no', 'margin' => 'no']);

        expect(BlockSection::attributes([])['class'])->toBe('w-full overflow-x-clip');
    });

    test('aggiunge le classi di padding e di margin', function (array $settings, string $class) {
        fake_block_settings($settings);

        expect(BlockSection::attributes([])['class'])->toBe($class);
    })->with([
        'padding' => [
            ['padding' => 'py', 'padding_dimension' => 'xl', 'margin' => 'no'],
            'w-full overflow-x-clip py-9 lg:py-16 xl:py-20',
        ],
        'margin' => [
            ['padding' => 'no', 'margin' => 'mt', 'margin_dimension' => 's'],
            'w-full overflow-x-clip mt-3 lg:mt-6',
        ],
        'entrambi' => [
            ['padding' => 'pb', 'padding_dimension' => 'l', 'margin' => 'my', 'margin_dimension' => 'm'],
            'w-full overflow-x-clip pb-7 lg:pb-12 xl:pb-16 my-5 lg:my-8 xl:my-10',
        ],
    ]);

    test('ignora direzioni e taglie sconosciute o mancanti', function (array $settings) {
        fake_block_settings($settings);

        expect(BlockSection::attributes([])['class'])->toBe('w-full overflow-x-clip');
    })->with([
        'taglia sconosciuta' => [['padding' => 'py', 'padding_dimension' => 'xxl']],
        'direzione sconosciuta' => [['margin' => 'mx', 'margin_dimension' => 'm']],
        'taglia mancante' => [['padding' => 'pt']],
        'nessun campo' => [[]],
        'valori non stringa' => [['padding' => ['py'], 'padding_dimension' => 3]],
    ]);
});

describe('style', function () {
    test('compone lo stile inline con i colori validi', function (array $colors, string $style) {
        fake_block_settings($colors);

        expect(BlockSection::attributes([])['style'])->toBe($style);
    })->with([
        'entrambi' => [['background_color' => '#112233', 'text_color' => '#fff'], 'background-color: #112233; color: #fff;'],
        'solo sfondo' => [['background_color' => '#112233'], 'background-color: #112233;'],
        'solo testo, sfondo non valido' => [['background_color' => 'red', 'text_color' => '#fff'], 'color: #fff;'],
        'nessuno' => [[], ''],
    ]);
});

/**
 * Scelte di un campo del field group delle Impostazioni blocco (acf-json).
 *
 * @return list<string>
 */
function block_settings_choices(string $name): array
{
    $group = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/acf-json/group_69c1778d2ba98.json'), true);

    expect($group)->toBeArray('acf-json/group_69c1778d2ba98.json illeggibile o non è un oggetto JSON.')
        ->and($group['fields'] ?? null)->toBeArray('acf-json/group_69c1778d2ba98.json senza "fields".');

    $field = array_values(array_filter($group['fields'], fn (array $field) => $field['name'] === $name))[0] ?? null;

    expect($field)->not->toBeNull("Campo \"{$name}\" assente dal field group delle Impostazioni blocco.");

    return array_map('strval', array_keys($field['choices']));
}

describe('coerenza con le Impostazioni blocco in ACF', function () {
    test('ogni direzione e taglia di ACF ha le sue classi', function (string $name) {
        $dimensions = block_settings_choices("{$name}_dimension");

        foreach (array_diff(block_settings_choices($name), ['no']) as $direction) {
            foreach ($dimensions as $dimension) {
                fake_block_settings([$name => $direction, "{$name}_dimension" => $dimension]);

                expect(BlockSection::attributes([])['class'])
                    ->not->toBe('w-full overflow-x-clip', "Nessuna classe per {$name} {$direction} {$dimension}.");
            }
        }
    })->with(['padding', 'margin']);

    test('ogni voce delle tabelle corrisponde a una scelta di ACF', function (string $name, array $table) {
        $directions = array_diff(block_settings_choices($name), ['no']);
        $dimensions = block_settings_choices("{$name}_dimension");

        expect(array_keys($table))->toEqualCanonicalizing(array_values($directions));

        foreach ($table as $sizes) {
            expect(array_keys($sizes))->toEqualCanonicalizing($dimensions);
        }
    })->with([
        'padding' => ['padding', BlockSection::PADDING],
        'margin' => ['margin', BlockSection::MARGIN],
    ]);
});
