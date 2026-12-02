<?php

declare(strict_types=1);

namespace App\View\Composers;

use Roots\Acorn\View\Composer;

class App extends Composer
{
    /**
     * Elenco delle view servite da questo composer.
     *
     * @var array<string>
     */
    protected static $views = [
        '*',
    ];

    /**
     * Restituisce il nome del sito come testo semplice, di cui la view fa l'escape ({{ }}).
     *
     * L'opzione blogname è salvata con l'escape HTML e i filtri 'display'
     * aggiungono entity (wptexturize): vengono decodificate, così Blade non ne
     * fa l'escape una seconda volta.
     */
    public function siteName(): string
    {
        return html_entity_decode(get_bloginfo('name', 'display'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * ID del logo dell'header: il logo della pagina, se la pagina corrente ne
     * ha uno, altrimenti il logo positivo, per sfondi chiari, o 0 se mancano
     * entrambi (l'header mostra il nome del sito).
     *
     * Non ripiega sul logo negativo: su sfondo chiaro rischierebbe di essere
     * invisibile.
     */
    public function headerLogo(): int
    {
        return $this->imageId($this->pageField('page_logo')) ?: $this->logo('positive_logo');
    }

    /**
     * ID del logo del footer, su sfondo scuro: il logo negativo, poi il
     * positivo, o 0 se mancano entrambi (il footer mostra il nome del sito).
     */
    public function footerLogo(): int
    {
        return $this->logo('negative_logo') ?: $this->logo('positive_logo');
    }

    /**
     * ID del menu dell'header: il menu della pagina, se la pagina corrente ne
     * ha uno che esiste ancora, altrimenti quello assegnato alla location
     * primary_navigation, se esiste ancora, o 0 se mancano entrambi (l'header
     * non stampa la nav).
     */
    public function headerMenu(): int
    {
        return $this->menuId($this->pageField('page_menu'))
            ?: $this->menuId(get_nav_menu_locations()['primary_navigation'] ?? null);
    }

    /**
     * Testo alternativo di un logo: l'alt dell'allegato, con il nome del sito
     * come ripiego (il logo è l'unico nome del sito nell'header e nel footer).
     */
    public function logoAlt(int $id): string
    {
        $alt = trim((string) get_post_meta($id, '_wp_attachment_image_alt', true));

        return $alt !== '' ? $alt : $this->siteName();
    }

    /**
     * Attributo sizes di un logo alto al massimo $maxHeight px (max-h-20 = 80
     * nell'header, max-h-16 = 64 nel footer) con larghezza automatica: la
     * larghezza resa è $maxHeight per il rapporto dell'immagine, senza
     * superare la sua larghezza.
     *
     * Senza, WordPress userebbe la larghezza della dimensione richiesta (300px
     * per medium) e, dove non antepone "auto," (immagini non lazy), il browser
     * sceglierebbe una variante troppo piccola per un logo largo (10:1).
     * Stringa vuota, e sizes resta a WordPress, se le dimensioni non si
     * leggono o se l'allegato non ha un srcset (raster senza varianti): senza
     * srcset il core non mette sizes, mentre con il nostro e "auto," (che il
     * core antepone alle immagini lazy) il browser ingrandirebbe un logo più
     * basso. Header e footer stampano comunque i loghi eager, senza "auto,".
     * Il srcset è quello della dimensione usata da header e footer (medium).
     */
    public function logoSizes(int $id, int $maxHeight): string
    {
        if (! wp_get_attachment_image_srcset($id, 'medium')) {
            return '';
        }

        $image = wp_get_attachment_image_src($id, 'full');

        if (! $image || $image[1] <= 0 || $image[2] <= 0) {
            return '';
        }

        $width = (int) min($image[1], ceil($maxHeight * $image[1] / $image[2]));

        return sprintf('(max-width: %1$dpx) 100vw, %1$dpx', $width);
    }

    /**
     * ID di un logo delle Opzioni del tema (campo immagine ACF), 0 se il campo
     * è vuoto, se ACF non è attivo o se l'allegato non è un'immagine.
     */
    private function logo(string $field): int
    {
        return $this->imageId(function_exists('get_field') ? get_field($field, 'option') : null);
    }

    /**
     * ID dell'allegato del valore di un campo immagine ACF, 0 se il valore è
     * vuoto o se l'allegato non è un'immagine.
     */
    private function imageId(mixed $value): int
    {
        $id = \App\get_attachment_id($value);

        return $id > 0 && wp_attachment_is_image($id) ? $id : 0;
    }

    /**
     * ID di un menu esistente, 0 se il valore è vuoto o se il menu non esiste.
     *
     * wp_get_nav_menu_object() cerca anche per slug e per nome: il menu vale
     * solo se l'ID è quello richiesto.
     */
    private function menuId(mixed $value): int
    {
        $id = is_numeric($value) ? (int) $value : 0;
        $menu = wp_get_nav_menu_object($id);

        return $menu && (int) $menu->term_id === $id ? $id : 0;
    }

    /**
     * Valore di un campo ACF della pagina corrente, null fuori dalle pagine
     * (anche sulla pagina degli articoli, che è un archivio) o se ACF non è attivo.
     *
     * Legge l'oggetto della query principale, non il post globale, che un loop
     * secondario può aver cambiato.
     */
    private function pageField(string $field): mixed
    {
        return function_exists('get_field') && is_page() ? get_field($field, get_queried_object_id()) : null;
    }

    /**
     * Indica se la pagina corrente è la prima pagina della front page: in quel
     * caso l'header marca il link alla home con aria-current="page".
     */
    public function isFrontPage(): bool
    {
        return is_front_page() && ! is_paged();
    }
}
