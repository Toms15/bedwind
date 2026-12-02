<?php

use App\View\Composers\App;
use Brain\Monkey\Functions;

/**
 * Valori dei campi delle Opzioni del tema, fuori dalle pagine; per una pagina vedi stub_page().
 *
 * @param  array<string, mixed>  $options
 * @param  array<int>|null  $images
 */
function stub_logos(array $options, ?array $images = null): void
{
    stub_page([], $options, $images, is_page: false);
}

/**
 * Pagina corrente (ID 7) con i suoi campi, letti con get_field($name, 7), e le
 * Opzioni del tema, lette con get_field($name, 'option'); con $is_page false
 * l'oggetto corrente ha gli stessi campi, ma non è una pagina.
 * $images: gli ID che wp_attachment_is_image() riconosce come immagini (default: tutti).
 *
 * @param  array<string, mixed>  $fields
 * @param  array<string, mixed>  $options
 * @param  array<int>|null  $images
 */
function stub_page(array $fields, array $options = [], ?array $images = null, bool $is_page = true): void
{
    Functions\when('is_page')->justReturn($is_page);
    Functions\when('get_queried_object_id')->justReturn(7);
    Functions\when('get_field')->alias(fn (string $name, string|int $post_id) => match ($post_id) {
        'option' => $options[$name] ?? null,
        7 => $fields[$name] ?? null,
        default => null,
    });
    Functions\when('wp_attachment_is_image')->alias(fn (int $id) => $images === null || in_array($id, $images, true));
}

/**
 * Menu WordPress esistenti (ID) e menu assegnato alla location primary_navigation (0: nessuno).
 *
 * @param  array<int>  $menus
 * @param  array<int, int>  $by_name  Menu trovati per slug o nome: valore cercato → ID.
 */
function stub_menus(array $menus, int $primary, array $by_name = []): void
{
    Functions\when('wp_get_nav_menu_object')->alias(function (int $id) use ($menus, $by_name) {
        $found = in_array($id, $menus, true) ? $id : ($by_name[$id] ?? 0);

        return $found ? (object) ['term_id' => $found] : false;
    });
    Functions\when('get_nav_menu_locations')->justReturn($primary ? ['primary_navigation' => $primary] : []);
}

describe('Composer App', function () {
    test("l'header mostra il logo positivo", function () {
        stub_logos(['positive_logo' => 12, 'negative_logo' => 34]);

        expect((new App)->headerLogo())->toBe(12);
    });

    test("l'header non ripiega sul logo negativo: senza positivo restituisce 0 e mostra il nome del sito", function () {
        stub_logos(['positive_logo' => null, 'negative_logo' => 34]);

        expect((new App)->headerLogo())->toBe(0);
    });

    test('il footer mostra il logo negativo', function () {
        stub_logos(['positive_logo' => 12, 'negative_logo' => 34]);

        expect((new App)->footerLogo())->toBe(34);
    });

    test('il footer ripiega sul logo positivo senza negativo', function () {
        stub_logos(['positive_logo' => 12, 'negative_logo' => '']);

        expect((new App)->footerLogo())->toBe(12);
    });

    test('il footer restituisce 0 senza loghi, così mostra il nome del sito', function () {
        stub_logos(['positive_logo' => null, 'negative_logo' => false]);

        expect((new App)->footerLogo())->toBe(0);
    });

    test('legge i loghi dalle Opzioni del tema, accettando anche il formato Array di ACF', function () {
        Functions\when('is_page')->justReturn(false);
        Functions\expect('get_field')->once()->with('positive_logo', 'option')->andReturn(['ID' => 12]);
        Functions\when('wp_attachment_is_image')->justReturn(true);

        expect((new App)->headerLogo())->toBe(12);
    });

    test("su una pagina l'header mostra il logo della pagina al posto del positivo", function () {
        stub_page(['page_logo' => 56], ['positive_logo' => 12, 'negative_logo' => 34]);

        expect((new App)->headerLogo())->toBe(56);
    });

    test("su una pagina senza logo della pagina valido l'header mostra il positivo", function (mixed $logo) {
        stub_page(['page_logo' => $logo], ['positive_logo' => 12], images: [12]);

        expect((new App)->headerLogo())->toBe(12);
    })->with(['campo mai salvato' => [null], 'campo vuoto' => [''], "allegato che non è un'immagine" => [56]]);

    test("fuori dalle pagine l'header mostra il positivo anche se l'oggetto corrente ha un logo della pagina", function () {
        stub_page(['page_logo' => 56], ['positive_logo' => 12], is_page: false);

        expect((new App)->headerLogo())->toBe(12);
    });

    test('il footer non usa il logo della pagina', function () {
        stub_page(['page_logo' => 56], ['positive_logo' => 12, 'negative_logo' => 34]);

        expect((new App)->footerLogo())->toBe(34);
    });

    test("un allegato che non è un'immagine vale come logo assente", function () {
        stub_logos(['positive_logo' => 12, 'negative_logo' => 34], images: [12]);

        expect((new App)->footerLogo())->toBe(12);

        stub_logos(['positive_logo' => 56, 'negative_logo' => null], images: []);

        expect((new App)->headerLogo())->toBe(0)
            ->and((new App)->footerLogo())->toBe(0);
    });

    test("su una pagina l'header mostra il menu della pagina al posto della navigazione principale", function (mixed $menu) {
        stub_page(['page_menu' => $menu]);
        stub_menus([3, 5], primary: 3);

        expect((new App)->headerMenu())->toBe(5);
    })->with(['stringa, come la salva ACF' => ['5'], 'intero' => [5]]);

    test("l'header mostra il menu della pagina anche se primary_navigation è vuota", function () {
        stub_page(['page_menu' => '5']);
        stub_menus([5], primary: 0);

        expect((new App)->headerMenu())->toBe(5);
    });

    test("senza menu della pagina l'header mostra primary_navigation", function (mixed $menu) {
        stub_page(['page_menu' => $menu]);
        stub_menus([3, 5], primary: 3);

        expect((new App)->headerMenu())->toBe(3);
    })->with(['campo mai salvato' => [null], 'campo vuoto' => [''], 'select vuoto in ACF' => [false]]);

    test("se il menu della pagina è stato eliminato l'header ripiega su primary_navigation", function () {
        stub_page(['page_menu' => '9']);
        stub_menus([3, 5], primary: 3);

        expect((new App)->headerMenu())->toBe(3);
    });

    test("fuori dalle pagine l'header mostra primary_navigation anche se l'oggetto corrente ha un menu della pagina", function () {
        stub_page(['page_menu' => '5'], is_page: false);
        stub_menus([3, 5], primary: 3);

        expect((new App)->headerMenu())->toBe(3);
    });

    test("senza menu da mostrare restituisce 0 e l'header non stampa la nav", function (mixed $menu) {
        stub_page(['page_menu' => $menu]);
        stub_menus([3], primary: 0);

        expect((new App)->headerMenu())->toBe(0);
    })->with(['nessun menu della pagina' => [''], 'menu della pagina eliminato' => ['9']]);

    test("se il menu di primary_navigation non esiste restituisce 0 e l'header non stampa la nav", function () {
        stub_page(['page_menu' => '']);
        stub_menus([3], primary: 9);

        expect((new App)->headerMenu())->toBe(0);
    });

    test("un menu della pagina eliminato non vale per un altro menu che ha l'ID salvato come slug o nome", function () {
        stub_page(['page_menu' => '9']);
        stub_menus([3, 5], primary: 3, by_name: [9 => 5]);

        expect((new App)->headerMenu())->toBe(3);
    });

    test("l'alt del logo è quello dell'allegato", function () {
        Functions\expect('get_post_meta')->once()->with(12, '_wp_attachment_image_alt', true)->andReturn(' Logo di Rossi ');
        Functions\expect('get_bloginfo')->never();

        expect((new App)->logoAlt(12))->toBe('Logo di Rossi');
    });

    test("l'alt del logo ripiega sul nome del sito se l'allegato non ne ha uno", function (mixed $alt) {
        Functions\when('get_post_meta')->justReturn($alt);
        Functions\when('get_bloginfo')->justReturn('Rossi &amp; Figli');

        expect((new App)->logoAlt(12))->toBe('Rossi & Figli');
    })->with(['vuoto' => [''], 'solo spazi' => ['  '], 'meta assente' => [false]]);

    test("sizes del logo segue la larghezza resa all'altezza massima, anche per un logo 10:1", function (int $maxHeight, string $expected) {
        Functions\expect('wp_get_attachment_image_srcset')->once()->with(12, 'medium')->andReturn('logo-300x30.png 300w, logo.png 2000w');
        Functions\expect('wp_get_attachment_image_src')->once()->with(12, 'full')->andReturn(['logo.png', 2000, 200, false]);

        expect((new App)->logoSizes(12, $maxHeight))->toBe($expected);
    })->with([
        'header, 80px' => [80, '(max-width: 800px) 100vw, 800px'],
        'footer, 64px' => [64, '(max-width: 640px) 100vw, 640px'],
    ]);

    test("sizes del logo arrotonda per eccesso e non supera la larghezza dell'immagine", function (array $image, string $expected) {
        Functions\when('wp_get_attachment_image_src')->justReturn($image);
        Functions\when('wp_get_attachment_image_srcset')->justReturn('logo-300x30.png 300w, logo.png 2000w');

        expect((new App)->logoSizes(12, 80))->toBe($expected);
    })->with([
        'più basso del massimo' => [['logo.png', 120, 40, false], '(max-width: 120px) 100vw, 120px'],
        'rapporto non intero' => [['logo.png', 1000, 333, false], '(max-width: 241px) 100vw, 241px'],
    ]);

    test('sizes del logo è vuoto se le dimensioni non si leggono o non c\'è srcset, così lo decide WordPress', function (mixed $image, string|false $srcset) {
        Functions\when('wp_get_attachment_image_src')->justReturn($image);
        Functions\when('wp_get_attachment_image_srcset')->justReturn($srcset);

        expect((new App)->logoSizes(12, 80))->toBe('');
    })->with([
        'allegato illeggibile' => [false, 'logo-300x100.png 300w, logo.png 1200w'],
        'altezza 0' => [['logo.svg', 100, 0, false], 'logo.svg 100w'],
        // Un raster senza varianti: senza srcset il core non mette sizes, e il
        // nostro, con "auto," su un'immagine lazy, lo farebbe ingrandire.
        'senza srcset' => [['logo.png', 120, 40, false], false],
    ]);

    test('restituisce il nome del sito come testo semplice, decodificando le entity dei filtri display', function () {
        Functions\expect('get_bloginfo')->once()->with('name', 'display')->andReturn('Rossi &amp; Figli &#8211; l&#8217;officina');

        expect((new App)->siteName())->toBe('Rossi & Figli – l’officina');
    });

    test('marca come corrente la prima pagina della front page', function (bool $front, bool $paged, bool $expected) {
        Functions\when('is_front_page')->justReturn($front);
        Functions\when('is_paged')->justReturn($paged);

        expect((new App)->isFrontPage())->toBe($expected);
    })->with([
        'front page' => [true, false, true],
        'front page, pagina 2' => [true, true, false],
        'altra pagina' => [false, false, false],
    ]);
});
