<?php

use App\Blocks\BlockFields;
use Brain\Monkey\Functions;

/**
 * Mock di get_field() con i valori dei campi del blocco dati (campi mancanti: null).
 *
 * @param  array<string, mixed>  $values
 */
function fake_field_values(array $values): void
{
    Functions\when('get_field')->alias(fn (string $name) => $values[$name] ?? null);
}

describe('text e textarea', function () {
    test('tolgono gli spazi ai lati; un valore non stringa diventa \'\'', function (string $type, mixed $value, string $expected) {
        fake_field_values(['campo' => $value]);

        expect(BlockFields::read(['campo' => $type]))->toBe(['campo' => $expected]);
    })->with([
        ['text', '  Ciao  ', 'Ciao'],
        ['text', null, ''],
        ['text', 42, ''],
        ['textarea', "\n riga uno\nriga due \n", "riga uno\nriga due"],
        ['textarea', false, ''],
    ]);
});

describe('wysiwyg', function () {
    test('restituisce l\'HTML così com\'è; un valore non stringa diventa \'\'', function (mixed $value, string $expected) {
        fake_field_values(['testo' => $value]);

        expect(BlockFields::read(['testo' => 'wysiwyg']))->toBe(['testo' => $expected]);
    })->with([
        ["<p>Uno</p>\n", "<p>Uno</p>\n"],
        [null, ''],
        [['<p>no</p>'], ''],
    ]);
});

/**
 * Mock di wp_attachment_is_image(): sono immagini solo gli allegati dati.
 *
 * @param  list<int>  $images
 */
function fake_images(array $images): void
{
    Functions\when('wp_attachment_is_image')->alias(fn (int $id) => in_array($id, $images, true));
}

describe('image', function () {
    test('restituisce l\'ID di un allegato immagine, altrimenti 0', function (mixed $value, int $expected) {
        fake_field_values(['foto' => $value]);
        fake_images([12]);

        expect(BlockFields::read(['foto' => 'image']))->toBe(['foto' => $expected]);
    })->with([
        'ID' => [12, 12],
        'ID come stringa' => ['12', 12],
        'formato Array di ACF' => [['ID' => 12, 'url' => '/a.jpg'], 12],
        'ID di un PDF' => [34, 0],
        'campo vuoto' => [null, 0],
        'valore non valido' => ['abc', 0],
    ]);
});

describe('gallery', function () {
    test('restituisce la lista degli ID dei soli allegati immagine', function (mixed $value, array $expected) {
        fake_field_values(['galleria' => $value]);
        fake_images([12, 13]);

        expect(BlockFields::read(['galleria' => 'gallery']))->toBe(['galleria' => $expected]);
    })->with([
        'ID' => [[12, '13'], [12, 13]],
        'PDF e valori non validi scartati' => [[34, 12, 'abc', null, 13], [12, 13]],
        'formato Array di ACF' => [[['ID' => 13], ['id' => 12]], [13, 12]],
        'campo vuoto' => [false, []],
    ]);
});

/**
 * Mock di sanitize_url(): '' per i protocolli non ammessi da WordPress, come
 * javascript: o data:; gli altri URL restano invariati.
 */
function fake_sanitize_url(): void
{
    Functions\when('sanitize_url')->alias(
        fn (string $url) => preg_match('/^\s*(javascript|data|vbscript):/i', $url) ? '' : trim($url)
    );
}

describe('link', function () {
    test('restituisce url, target e label, oppure null se l\'URL non è valido', function (mixed $value, ?array $expected) {
        fake_field_values(['cta' => $value]);
        fake_sanitize_url();

        expect(BlockFields::read(['cta' => 'link']))->toBe(['cta' => $expected]);
    })->with([
        'link completo' => [
            ['url' => '/contatti', 'title' => 'Contattaci', 'target' => '_blank'],
            ['url' => '/contatti', 'target' => '_blank', 'label' => 'Contattaci'],
        ],
        'senza titolo: la label è l\'URL' => [
            ['url' => 'https://example.com', 'title' => '', 'target' => ''],
            ['url' => 'https://example.com', 'target' => '_self', 'label' => 'https://example.com'],
        ],
        'target non ammesso' => [
            ['url' => '/a', 'title' => 'A', 'target' => '_parent'],
            ['url' => '/a', 'target' => '_self', 'label' => 'A'],
        ],
        'URL javascript:' => [['url' => 'javascript:alert(1)', 'title' => 'X'], null],
        'URL vuoto' => [['url' => '', 'title' => 'X'], null],
        'campo vuoto' => [null, null],
        'valore non array' => ['/contatti', null],
    ]);
});

describe('true_false', function () {
    test('restituisce un booleano', function (mixed $value, bool $expected) {
        fake_field_values(['bordo' => $value]);

        expect(BlockFields::read(['bordo' => 'true_false']))->toBe(['bordo' => $expected]);
    })->with([
        [true, true],
        [1, true],
        ['1', true],
        [false, false],
        [0, false],
        [null, false],
    ]);
});

describe('select', function () {
    /**
     * Mock di get_field_object() per il campo "stile": scelte chiaro/scuro,
     * default scuro, con il valore dato; nessun altro campo esiste.
     */
    $fake_select = function (mixed $value, mixed $default = 'scuro'): void {
        Functions\when('get_field_object')->alias(fn (string $name) => $name === 'stile' ? [
            'name' => 'stile',
            'type' => 'select',
            'choices' => ['chiaro' => 'Chiaro', 'scuro' => 'Scuro'],
            'default_value' => $default,
            'value' => $value,
        ] : false);
    };

    test('restituisce il valore se è fra le scelte del campo in ACF', function () use ($fake_select) {
        $fake_select('chiaro');

        expect(BlockFields::read(['stile' => 'select']))->toBe(['stile' => 'chiaro']);
    });

    test('un valore fuori dalle scelte diventa il default del campo', function (mixed $value) use ($fake_select) {
        $fake_select($value);

        expect(BlockFields::read(['stile' => 'select']))->toBe(['stile' => 'scuro']);
    })->with([
        'fuori dalle scelte' => ['medio'],
        'vuoto' => [''],
        'null' => [null],
        'array' => [['chiaro']],
    ]);

    test('un default che non è fra le scelte diventa \'\'', function () use ($fake_select) {
        $fake_select('medio', 'medio');

        expect(BlockFields::read(['stile' => 'select']))->toBe(['stile' => '']);
    });

    test('un campo che ACF non trova diventa \'\'', function () use ($fake_select) {
        $fake_select('chiaro');

        expect(BlockFields::read(['assente' => 'select']))->toBe(['assente' => '']);
    });

    test('le scelte numeriche restano stringhe', function () {
        Functions\when('get_field_object')->justReturn([
            'choices' => [1 => 'Uno', 2 => 'Due'],
            'default_value' => '1',
            'value' => '2',
        ]);

        expect(BlockFields::read(['colonne' => 'select']))->toBe(['colonne' => '2']);
    });
});

describe('repeater', function () {
    $schema = ['voci' => ['repeater' => [
        'testo' => 'text',
        'foto' => 'image',
        'link' => 'link',
        'evidenza' => 'true_false',
    ]]];

    test('normalizza ogni riga con i tipi dei sotto-campi', function () use ($schema) {
        fake_field_values(['voci' => [
            ['testo' => ' Uno ', 'foto' => '12', 'link' => ['url' => '/uno', 'title' => 'Vai'], 'evidenza' => 1],
            ['testo' => 'Due', 'foto' => 34],
        ]]);
        fake_images([12]);
        fake_sanitize_url();

        expect(BlockFields::read($schema))->toBe(['voci' => [
            [
                'testo' => 'Uno',
                'foto' => 12,
                'link' => ['url' => '/uno', 'target' => '_self', 'label' => 'Vai'],
                'evidenza' => true,
            ],
            ['testo' => 'Due', 'foto' => 0, 'link' => null, 'evidenza' => false],
        ]]);
    });

    test('scarta le righe senza contenuto, anche con solo il true_false attivo', function () use ($schema) {
        fake_field_values(['voci' => [
            3 => ['testo' => '  ', 'foto' => 34, 'link' => ['url' => 'javascript:alert(1)'], 'evidenza' => 0],
            5 => ['evidenza' => 1],
            7 => 'non una riga',
            9 => ['testo' => 'Resta'],
        ]]);
        fake_images([]);
        fake_sanitize_url();

        expect(BlockFields::read($schema))->toBe(['voci' => [
            ['testo' => 'Resta', 'foto' => 0, 'link' => null, 'evidenza' => false],
        ]]);
    });

    test('senza righe restituisce una lista vuota', function (mixed $value) use ($schema) {
        fake_field_values(['voci' => $value]);

        expect(BlockFields::read($schema))->toBe(['voci' => []]);
    })->with([
        'false' => [false],
        'null' => [null],
        'array vuoto' => [[]],
    ]);
});

describe('schema', function () {
    test('un tipo sconosciuto è un errore con il nome del campo e il tipo', function (array $schema, string $message) {
        fake_field_values([]);
        Functions\when('get_field_object')->justReturn(false);

        expect(fn () => BlockFields::read($schema))->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'tipo inesistente' => [['data' => 'date_picker'], 'Campo "data": tipo "date_picker" sconosciuto.'],
        'tipo non stringa' => [['voci' => ['gruppo' => []]], 'Campo "voci": tipo "array" sconosciuto.'],
        'select in un repeater' => [['voci' => ['repeater' => ['stile' => 'select']]], 'Campo "voci.stile": tipo "select" sconosciuto.'],
        'repeater annidato' => [['voci' => ['repeater' => ['sotto' => ['repeater' => []]]]], 'Campo "voci.sotto": tipo "array" sconosciuto.'],
    ]);

    test('un nome di campo non stringa è un errore, anche fra i sotto-campi di un repeater', function (array $schema, string $message) {
        fake_field_values([]);
        Functions\when('get_field_object')->justReturn(false);

        expect(fn () => BlockFields::read($schema))->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'chiave intera' => [['select'], 'Campo "0": il nome deve essere una stringa.'],
        'chiave intera nel repeater' => [['voci' => ['repeater' => ['text']]], 'Campo "voci.0": il nome deve essere una stringa.'],
    ]);

    test('il tipo è controllato anche quando il repeater non ha righe', function () {
        fake_field_values(['voci' => false]);

        expect(fn () => BlockFields::read(['voci' => ['repeater' => ['x' => 'colore']]]))
            ->toThrow(InvalidArgumentException::class, 'Campo "voci.x": tipo "colore" sconosciuto.');
    });
});
