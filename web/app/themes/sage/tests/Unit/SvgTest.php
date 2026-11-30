<?php

use Brain\Monkey\Functions;

use function App\Svg\attachment_metadata;
use function App\Svg\dimensions;
use function App\Svg\filter_upload_mimes;
use function App\Svg\is_svg_content;
use function App\Svg\is_svg_name;
use function App\Svg\reject_upload_bits;
use function App\Svg\sanitize_upload;

/*
| Test dell'upload SVG (app/svg.php). File temporanei veri, enshrined/svg-sanitize
| vero e finfo vero: con Brain Monkey si simulano solo le funzioni di WordPress.
*/

const SVG_NS = 'xmlns="http://www.w3.org/2000/svg"';

/** Un PNG 1×1 valido. */
const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

/**
 * Scrive $contents in un file temporaneo e ne restituisce il percorso
 * (cancellato in afterEach).
 */
function svg_tmp_file(string $contents): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'sage-svg-');
    file_put_contents($path, $contents);
    $GLOBALS['sage_svg_tmp_files'][] = $path;

    return $path;
}

/**
 * Un elemento di $_FILES come lo riceve wp_handle_upload_prefilter.
 *
 * @return array<string, mixed>
 */
function svg_upload(string $name, string $contents): array
{
    return [
        'name' => $name,
        'type' => 'application/octet-stream',
        'tmp_name' => svg_tmp_file($contents),
        'error' => 0,
        'size' => strlen($contents),
    ];
}

/** Concede (o nega) la capability di upload SVG all'utente corrente. */
function svg_user_can(bool $can): void
{
    Functions\when('wp_get_current_user')->justReturn(7);
    Functions\expect('user_can')->with(7, 'edit_others_posts')->andReturn($can);
}

beforeEach(function () {
    $GLOBALS['sage_svg_tmp_files'] = [];
    Functions\stubTranslationFunctions();
});

afterEach(function () {
    foreach ($GLOBALS['sage_svg_tmp_files'] as $path) {
        @unlink($path);
    }
});

describe('is_svg_name()', function () {
    test('riconosce le estensioni svg e svgz senza badare alle maiuscole', function (string $name) {
        expect(is_svg_name($name))->toBeTrue();
    })->with(['logo.svg', 'logo.SVG', 'logo.Svgz', 'a.b.svg', '/tmp/x/logo.svgz']);

    test('non riconosce le altre estensioni', function (string $name) {
        expect(is_svg_name($name))->toBeFalse();
    })->with(['logo.png', 'logo.svg.png', 'svg', 'logo.svgx', '']);
});

describe('is_svg_content()', function () {
    test('riconosce un documento con radice <svg>', function (string $bits) {
        expect(is_svg_content($bits))->toBeTrue();
    })->with([
        'semplice' => '<svg '.SVG_NS.'></svg>',
        'maiuscolo' => '<SVG></SVG>',
        'autochiuso' => '<svg/>',
        'chiuso subito' => '<svg>',
        'con BOM e spazi' => "\xEF\xBB\xBF \n\t<svg ".SVG_NS.'/>',
        'con dichiarazione xml' => '<?xml version="1.0" encoding="UTF-8"?>'."\n<svg/>",
        'con commento in testa' => "<!-- fatto con Inkscape -->\n<svg/>",
        'con commenti multipli' => '<!-- a --><!-- b <svg> -->  <svg/>',
        'con doctype' => '<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd"><svg/>',
        'con doctype e subset interno' => '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY a "<b>">]><!-- c --><svg/>',
        'con doctype e "]>" nel subset' => '<!DOCTYPE svg [<!ENTITY a "]>"><!ENTITY b \'>\'><!-- ]> -->]><svg/>',
        'con istruzione di elaborazione' => '<?xml-stylesheet href="a.css"?><svg/>',
        'con prefisso di namespace' => '<svg:svg xmlns:svg="http://www.w3.org/2000/svg"/>',
        'con istruzione di elaborazione e "]>" nel subset' => '<!DOCTYPE svg [<?pi ]> ?>]><svg/>',
        'con ">" nel literal SYSTEM tra virgolette doppie' => '<!DOCTYPE svg SYSTEM "a>b"><svg/>',
        'con ">" nel literal SYSTEM tra virgolette singole' => "<!DOCTYPE svg SYSTEM 'a>b'><svg/>",
        'con ">" nel literal PUBLIC' => '<!DOCTYPE svg PUBLIC "-//x>y//EN" "z"><svg/>',
        'con "[" nel literal SYSTEM' => '<!DOCTYPE svg SYSTEM "a[b"><svg/>',
        'con literal e subset interno' => '<!DOCTYPE svg SYSTEM "a>b" [<!ENTITY c "]>">]><svg/>',
        'con prefisso di namespace non ASCII' => '<ñ:svg xmlns:ñ="http://www.w3.org/2000/svg"/>',
        'con prefisso di namespace maiuscolo' => '<Ñ:SVG xmlns:Ñ="http://www.w3.org/2000/svg"/>',
        'UTF-16 LE con BOM' => "\xFF\xFE".mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><svg '.SVG_NS.'/>', 'UTF-16LE', 'UTF-8'),
        'UTF-16 BE con BOM' => "\xFE\xFF".mb_convert_encoding("<!-- c -->\n<svg ".SVG_NS.'/>', 'UTF-16BE', 'UTF-8'),
        'UTF-16 con un numero dispari di byte' => "\xFF\xFE".mb_convert_encoding('<svg/>', 'UTF-16LE', 'UTF-8')."\x00",
        'gzip' => gzencode("<?xml version=\"1.0\"?>\n<svg/>"),
    ]);

    test('in una testa troncata, un prologo che non si chiude conta come SVG', function (string $bits) {
        expect(is_svg_content($bits, true))->toBeTrue();
    })->with([
        'commento' => '<!-- mai chiuso <svg/>',
        'dichiarazione xml' => '<?xml version="1.0"',
        'doctype' => '<!DOCTYPE svg [<!ENTITY a "x">',
        'literal del doctype' => '<!DOCTYPE svg SYSTEM "a>b',
        'solo spazi' => str_repeat(' ', 100),
        'tag tagliato' => '<!-- c --><sv',
    ]);

    test('in un documento completo, un prologo che non si chiude non è SVG', function (string $bits) {
        expect(is_svg_content($bits))->toBeFalse();
    })->with([
        'commento' => '<!-- mai chiuso <svg/>',
        'dichiarazione xml' => '<?xml version="1.0"',
        'doctype' => '<!DOCTYPE svg [<!ENTITY a "x">',
        'literal del doctype' => '<!DOCTYPE svg SYSTEM "a><svg/>',
        'php senza chiusura' => "<?php\n\nnamespace App;\n\necho '<svg/>';\n",
        'solo spazi' => " \n\t",
    ]);

    test('un gzip la cui testa decompressa è troncata', function (string $bits) {
        expect(is_svg_content($bits))->toBeTrue();
    })->with([
        'prologo oltre la testa' => gzencode('<!--'.str_repeat('x', 100 * 1024).'--><svg/>'),
        'spazi oltre la testa' => gzencode(str_repeat(' ', 70 * 1024).'<svg/>'),
        'più membri' => gzencode('').gzencode('<svg '.SVG_NS.'/>'),
        'più membri con spazi' => gzencode('  ').gzencode('<svg/>'),
    ]);

    test('non basta che il testo contenga <svg', function (string $bits) {
        expect(is_svg_content($bits))->toBeFalse();
    })->with([
        'vuoto' => '',
        'testo' => 'solo testo',
        'svg non in testa' => 'testo che cita <svg> in mezzo',
        'svg dentro html' => '<html><body><svg/></body></html>',
        'doctype html' => "<!DOCTYPE html>\n<html><svg/></html>",
        'doctype html con ">" nel literal' => '<!DOCTYPE html SYSTEM "a><svg/>"><html/>',
        'doctype html con ">" nel literal singolo' => "<!DOCTYPE html PUBLIC '-//x>y//EN' 'z'><html><svg/></html>",
        'prefisso di namespace vuoto' => '<:svg/>',
        'altro elemento' => '<svgfoo/>',
        'svg solo nel commento' => '<!-- <svg/> --><html/>',
        'png' => base64_decode(PNG_1X1),
        'gzip di testo' => gzencode('testo che cita <svg> in mezzo'),
        'gzip di un prologo non chiuso' => gzencode('<!-- mai chiuso'),
        'UTF-16 LE di testo' => "\xFF\xFE".mb_convert_encoding('testo che cita <svg> in mezzo', 'UTF-16LE', 'UTF-8'),
        'UTF-16 BE di testo' => "\xFE\xFF".mb_convert_encoding("Note\n<svg> è un tag", 'UTF-16BE', 'UTF-8'),
        'UTF-16 vuoto' => "\xFF\xFE",
        'UTF-16 di un solo byte' => "\xFE\xFF\x00",
    ]);

    test('un gzip che non si decodifica conta come SVG', function () {
        expect(is_svg_content("\x1f\x8b".'non è un gzip'))->toBeTrue();
    });

    test('di un gzip enorme legge solo la testa', function () {
        $svg_bomb = gzencode('<svg>'.str_repeat(' ', 30 * 1024 * 1024).'</svg>');
        $zero_bomb = gzencode(str_repeat("\0", 30 * 1024 * 1024));

        expect(is_svg_content($svg_bomb))->toBeTrue()
            ->and(is_svg_content($zero_bomb))->toBeFalse();
    });
});

describe('sanitize_upload()', function () {
    test('ripulisce script, event handler e riferimenti remoti', function () {
        svg_user_can(true);
        $file = svg_upload('logo.svg', '<svg '.SVG_NS.' xmlns:xlink="http://www.w3.org/1999/xlink" width="10" height="10" onload="alert(1)">'
            .'<script>alert(2)</script>'
            .'<use xlink:href="https://evil.example/x.svg#a"/>'
            .'<rect width="10" height="10" fill="red"/></svg>');

        $result = sanitize_upload($file);
        $clean = (string) file_get_contents($file['tmp_name']);

        expect($result['error'])->toBe(0)
            ->and($result['type'])->toBe('image/svg+xml')
            ->and($result['size'])->toBe(strlen($clean))
            ->and($clean)->toContain('<rect')
            ->not->toContain('script')
            ->not->toContain('onload')
            ->not->toContain('evil.example');
    });

    test('rifiuta i file .svgz', function () {
        $result = sanitize_upload(svg_upload('logo.svgz', gzencode('<svg/>')));

        expect($result['error'])->toBe('I file SVG compressi (.svgz) non sono consentiti.');
    });

    test('rifiuta il contenuto SVG in un file senza estensione .svg', function (string $contents) {
        $result = sanitize_upload(svg_upload('foto.png', $contents));

        expect($result['error'])->toBe('Il contenuto SVG è consentito solo nei file con estensione .svg.');
    })->with([
        'svg' => '<svg '.SVG_NS.'><script>alert(1)</script></svg>',
        'svg con dichiarazione xml' => '<?xml version="1.0"?><svg '.SVG_NS.'/>',
        'svg con commento in testa' => "<!-- c -->\n<svg ".SVG_NS.'><script>alert(1)</script></svg>',
        'svg con riga vuota in testa' => "\n<svg ".SVG_NS.'><script>alert(1)</script></svg>',
        'svg con prefisso di namespace' => '<svg:svg xmlns:svg="http://www.w3.org/2000/svg"/>',
    ]);

    test('rifiuta un .txt con più di 64 KB di spazi prima di <svg>', function () {
        $result = sanitize_upload(svg_upload('nota.txt', str_repeat(' ', 70 * 1024).'<svg '.SVG_NS.'/>'));

        expect($result['error'])->toBe('Il contenuto SVG è consentito solo nei file con estensione .svg.');
    });

    test('rifiuta un PNG rinominato .svg', function () {
        svg_user_can(true);
        $file = svg_upload('foto.svg', base64_decode(PNG_1X1));

        expect(sanitize_upload($file)['error'])
            ->toBe('Non è stato possibile ripulire questo file SVG, che è stato quindi rifiutato.');
    });

    test('rifiuta un file .svg vuoto', function () {
        svg_user_can(true);

        expect(sanitize_upload(svg_upload('vuoto.svg', ''))['error'])
            ->toBe('Non è stato possibile ripulire questo file SVG, che è stato quindi rifiutato.');
    });

    test('rifiuta gli SVG senza la capability', function () {
        svg_user_can(false);
        $contents = '<svg '.SVG_NS.'><script>alert(1)</script></svg>';
        $file = svg_upload('logo.svg', $contents);

        expect(sanitize_upload($file)['error'])->toBe('Non hai i permessi per caricare file SVG.')
            ->and(file_get_contents($file['tmp_name']))->toBe($contents);
    });

    test('lascia intatti i file che non sono SVG', function (string $name, string $contents) {
        $file = svg_upload($name, $contents);

        expect(sanitize_upload($file))->toBe($file)
            ->and(file_get_contents($file['tmp_name']))->toBe($contents);
    })->with([
        'png' => ['foto.png', base64_decode(PNG_1X1)],
        'testo che cita svg' => ['nota.txt', 'testo che cita <svg> in mezzo'],
        'php senza chiusura' => ['nota.txt', "<?php\n\necho '<svg/>';\n"],
        'testo UTF-16' => ['nota.txt', "\xFF\xFE".mb_convert_encoding('Ciao, è un testo.', 'UTF-16LE', 'UTF-8')],
        'testo lungo' => ['nota.txt', str_repeat('riga di testo con <svg> in mezzo'."\n", 4000)],
    ]);

    test('lascia intatto un file che ha già un errore', function () {
        $file = ['name' => 'logo.svg', 'tmp_name' => '', 'error' => 'Errore del core'];

        expect(sanitize_upload($file))->toBe($file);
    });
});

describe('reject_upload_bits()', function () {
    $error = 'I file SVG devono essere caricati dalla libreria media.';

    test('rifiuta i nomi con estensione svg o svgz', function (string $name) use ($error) {
        expect(reject_upload_bits(['name' => $name, 'bits' => 'innocuo']))->toBe($error);
    })->with(['logo.svg', 'LOGO.SVGZ']);

    test('rifiuta il contenuto SVG con qualunque nome', function (string $bits) use ($error) {
        expect(reject_upload_bits(['name' => 'foto.png', 'bits' => $bits]))->toBe($error);
    })->with([
        'svg' => '<svg '.SVG_NS.'/>',
        'svg con commento in testa' => "<!-- c -->\n<svg/>",
        'gzip con svg' => gzencode('<svg '.SVG_NS.'/>'),
        'gzip bomb con svg' => gzencode('<svg>'.str_repeat(' ', 20 * 1024 * 1024)),
        'gzip non decodificabile' => "\x1f\x8b".'rotto',
        'svg con prefisso di namespace' => '<svg:svg xmlns:svg="http://www.w3.org/2000/svg"/>',
        'doctype con istruzione di elaborazione nel subset' => '<!DOCTYPE svg [<?pi ]> ?>]><svg '.SVG_NS.'/>',
        'doctype con ">" nel literal SYSTEM' => '<!DOCTYPE svg SYSTEM "a>b"><svg '.SVG_NS.'/>',
        'doctype con ">" nel literal SYSTEM singolo' => "<!DOCTYPE svg SYSTEM 'a>b'><svg ".SVG_NS.'/>',
        'doctype con ">" nel literal PUBLIC' => '<!DOCTYPE svg PUBLIC "-//x>y//EN" "z"><svg '.SVG_NS.'/>',
        'doctype con "[" nel literal SYSTEM' => '<!DOCTYPE svg SYSTEM "a[b"><svg '.SVG_NS.'/>',
        'svg con prefisso di namespace non ASCII' => '<ñ:svg xmlns:ñ="http://www.w3.org/2000/svg"/>',
        'UTF-16 LE con BOM' => "\xFF\xFE".mb_convert_encoding('<svg '.SVG_NS.'/>', 'UTF-16LE', 'UTF-8'),
        'UTF-16 BE con BOM' => "\xFE\xFF".mb_convert_encoding('<svg '.SVG_NS.'/>', 'UTF-16BE', 'UTF-8'),
        'gzip con più di 64 KB di spazi prima di svg' => gzencode(str_repeat(' ', 70 * 1024).'<svg/>'),
        'gzip multi-member' => gzencode('').gzencode('<svg '.SVG_NS.'/>'),
    ]);

    test('lascia passare i file che non sono SVG', function (string $bits) {
        $upload = ['name' => 'nota.txt', 'bits' => $bits, 'time' => null];

        expect(reject_upload_bits($upload))->toBe($upload);
    })->with([
        'testo' => 'solo testo',
        'testo che cita svg' => 'testo che cita <svg> in mezzo',
        'png' => base64_decode(PNG_1X1),
        'html con ">" nel literal del doctype' => '<!DOCTYPE html SYSTEM "a><svg/>"><html/>',
        'gzip bomb di zeri' => gzencode(str_repeat("\0", 20 * 1024 * 1024)),
    ]);

    test('ignora i valori che non sono array', function () {
        expect(reject_upload_bits('errore precedente'))->toBe('errore precedente');
    });
});

describe('filter_upload_mimes()', function () {
    $mimes = ['jpg|jpeg|jpe' => 'image/jpeg', 'svg' => 'image/svg+xml', 'svgz' => 'image/svg+xml'];

    test('con la capability consente svg ma non svgz', function () use ($mimes) {
        svg_user_can(true);

        expect(filter_upload_mimes($mimes))->toBe(['jpg|jpeg|jpe' => 'image/jpeg', 'svg' => 'image/svg+xml']);
    });

    test('senza la capability toglie svg e svgz', function () use ($mimes) {
        svg_user_can(false);

        expect(filter_upload_mimes($mimes))->toBe(['jpg|jpeg|jpe' => 'image/jpeg']);
    });

    test('toglie anche le voci con più estensioni che includono svg', function () {
        svg_user_can(false);

        expect(filter_upload_mimes(['svg|svgz' => 'image/svg+xml', 'png' => 'image/png']))->toBe(['png' => 'image/png']);
    });

    test('controlla l\'utente passato dal filtro', function () {
        Functions\expect('wp_get_current_user')->never();
        Functions\expect('user_can')->with(3, 'edit_others_posts')->andReturn(true);

        expect(filter_upload_mimes([], 3))->toBe(['svg' => 'image/svg+xml']);
    });
});

describe('dimensions()', function () {
    test('legge width e height', function () {
        expect(dimensions(svg_tmp_file('<svg '.SVG_NS.' width="120.6px" height="40" viewBox="0 0 10 10"/>')))
            ->toBe(['width' => 121, 'height' => 40]);
    });

    test('ripiega sul viewBox', function (string $attributes) {
        expect(dimensions(svg_tmp_file('<svg '.SVG_NS.' '.$attributes.'/>')))
            ->toBe(['width' => 300, 'height' => 150]);
    })->with([
        'senza width/height' => 'viewBox="0 0 300 150"',
        'con virgole' => 'viewBox="0,0,300,150"',
        'width invalido' => 'width="auto" height="20" viewBox="0 0 300 150"',
    ]);

    test('restituisce null quando la dimensione non si ricava', function (string $contents) {
        expect(dimensions(svg_tmp_file($contents)))->toBeNull();
    })->with([
        'vuoto' => '',
        'non xml' => 'non è xml',
        'senza dimensioni' => '<svg '.SVG_NS.'/>',
        'width zero' => '<svg '.SVG_NS.' width="0" height="10"/>',
        'viewBox incompleto' => '<svg '.SVG_NS.' viewBox="0 0 300"/>',
        'viewBox negativo' => '<svg '.SVG_NS.' viewBox="0 0 -3 10"/>',
    ]);

    test('restituisce null per un file che non esiste', function () {
        expect(dimensions('/non/esiste.svg'))->toBeNull();
    });
});

describe('attachment_metadata()', function () {
    test('aggiunge width e height agli allegati SVG', function () {
        $path = svg_tmp_file('<svg '.SVG_NS.' viewBox="0 0 64 32"/>');
        Functions\when('get_post_mime_type')->justReturn('image/svg+xml');
        Functions\when('get_attached_file')->justReturn($path);
        Functions\when('_wp_relative_upload_path')->justReturn('2026/11/logo.svg');

        expect(attachment_metadata(['filesize' => 99], 5))->toBe([
            'filesize' => 99,
            'width' => 64,
            'height' => 32,
            'file' => '2026/11/logo.svg',
            'sizes' => [],
        ])->and(attachment_metadata(false, 5))->toBe([
            'width' => 64,
            'height' => 32,
            'file' => '2026/11/logo.svg',
            'sizes' => [],
        ]);
    });

    test('lascia invariati i metadati di un SVG senza dimensioni', function () {
        Functions\when('get_post_mime_type')->justReturn('image/svg+xml');
        Functions\when('get_attached_file')->justReturn(svg_tmp_file('<svg '.SVG_NS.'/>'));

        expect(attachment_metadata(['filesize' => 99], 5))->toBe(['filesize' => 99]);
    });

    test('lascia invariati i metadati degli allegati non SVG', function () {
        Functions\expect('get_post_mime_type')->with(5)->andReturn('image/png');
        Functions\expect('get_attached_file')->never();

        expect(attachment_metadata(['width' => 1], 5))->toBe(['width' => 1]);
    });
});
