<?php

declare(strict_types=1);

/**
 * Caricamento sicuro degli SVG.
 *
 * I file SVG sono documenti XML che possono contenere script, event handler e
 * riferimenti esterni, quindi un caricamento SVG non filtrato è un vettore di XSS
 * persistente. Qui i caricamenti SVG sono:
 *  - consentiti solo agli utenti con la capability `sage/svg_upload_capability`
 *    (default `edit_others_posts`, cioè editor e amministratori);
 *  - sempre sanificati con enshrined/svg-sanitize prima che WordPress li salvi,
 *    e rifiutati se il sanitizer non riesce a produrre un documento pulito;
 *  - rifiutati se compressi (.svgz), perché non si potrebbero ispezionare;
 *  - rifiutati se scritti tramite wp_upload_bits() (XML-RPC
 *    wp.uploadFile / metaWeblog.newMediaObject), che salta i prefiltri di
 *    caricamento e non permette la sanificazione.
 *
 * Riguarda solo i file caricati nella libreria media. Le icone Phosphor del
 * tema (<x-ui.icon>, App\Icons\Phosphor) sono asset fidati, letti dal manifest
 * versionato resources/icons/phosphor.php o dal pacchetto npm: non passano da
 * qui e nessuno di questi filtri le tocca.
 */

namespace App\Svg;

use enshrined\svgSanitize\Sanitizer;
use WP_User;

const MIME_TYPE = 'image/svg+xml';

/**
 * Quanti byte di un file (o di un gzip decompresso) si leggono per riconoscerne
 * il contenuto: bastano per la testa del documento e tengono a bada le gzip bomb.
 */
const HEAD_BYTES = 64 * 1024;

/**
 * Indica se il nome di un file ha un'estensione SVG (svg o svgz).
 */
function is_svg_name(string $name): bool
{
    return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['svg', 'svgz'], true);
}

/**
 * Indica se il contenuto grezzo di un file è un documento SVG (semplice o gzip).
 *
 * È SVG se la radice del documento è <svg> (anche con un prefisso, <svg:svg>),
 * dopo il BOM, gli spazi, le istruzioni di elaborazione (<?xml ...?>), i commenti
 * e il <!DOCTYPE>: non basta che il testo contenga "<svg" da qualche parte. Un
 * testo UTF-16 con BOM si converte in UTF-8 prima di guardarlo.
 *
 * $truncated dice che $bits è solo la testa del file. Se la testa finisce prima
 * della radice (solo spazi, o un prologo che non si chiude), il documento potrebbe
 * proseguire con <svg> e quindi conta come SVG; in un documento completo no.
 *
 * Di un gzip si decomprimono solo i primi HEAD_BYTES byte; se non si riesce a
 * decodificare la testa, il contenuto conta come SVG (fail-closed).
 */
function is_svg_content(string $bits, bool $truncated = false): bool
{
    if (str_starts_with($bits, "\x1f\x8b")) {
        $gzip = gzip_head($bits);

        if ($gzip === null) {
            return true;
        }

        $bits = $gzip['head'];
        $truncated = $truncated || $gzip['truncated'];
    }

    return root_is_svg($bits, $truncated);
}

/**
 * Decomprime i primi HEAD_BYTES byte di un gzip, o null se non ci riesce.
 *
 * Si decomprime a piccoli blocchi fermandosi alla testa, perché gzdecode() non
 * rispetta il suo max_length e una gzip bomb esaurirebbe la memoria.
 *
 * 'truncated' è false solo se la testa è l'intero contenuto: lo stream è finito
 * entro HEAD_BYTES e dopo il primo membro non restano dati (un gzip multi-member
 * conta come troncato, perché i membri successivi non si guardano).
 *
 * @return array{head: string, truncated: bool}|null
 */
function gzip_head(string $gzip): ?array
{
    $context = inflate_init(ZLIB_ENCODING_GZIP);

    if ($context === false) {
        return null;
    }

    $head = '';

    // inflate_add() segnala con un warning i dati corrotti: qui basta il false.
    set_error_handler(static fn (): bool => true);

    try {
        foreach (str_split($gzip, 1024) as $chunk) {
            $part = inflate_add($context, $chunk);

            if ($part === false) {
                return null;
            }

            $head .= $part;

            if (strlen($head) >= HEAD_BYTES || inflate_get_status($context) === ZLIB_STREAM_END) {
                break;
            }
        }
    } finally {
        restore_error_handler();
    }

    $complete = inflate_get_status($context) === ZLIB_STREAM_END
        && inflate_get_read_len($context) === strlen($gzip)
        && strlen($head) <= HEAD_BYTES;

    return ['head' => substr($head, 0, HEAD_BYTES), 'truncated' => ! $complete];
}

/**
 * Indica se la radice di un documento XML è <svg>, saltando il prologo.
 *
 * Se la testa finisce prima della radice, o a metà del tag della radice, la
 * risposta è $truncated: SVG solo se il documento continua oltre la testa.
 */
function root_is_svg(string $xml, bool $truncated = false): bool
{
    $xml = utf16_to_utf8($xml);
    $offset = str_starts_with($xml, "\xEF\xBB\xBF") ? 3 : 0;
    $length = strlen($xml);

    while (true) {
        $offset += strspn($xml, " \t\r\n", $offset);

        if (substr_compare($xml, '<?', $offset, 2) === 0) {
            $offset = position_after($xml, '?>', $offset + 2);
        } elseif (substr_compare($xml, '<!--', $offset, 4) === 0) {
            $offset = position_after($xml, '-->', $offset + 4);
        } elseif (substr_compare($xml, '<!DOCTYPE', $offset, 9, true) === 0) {
            $offset = after_doctype($xml, $offset + 9);
        } elseif (preg_match('/\G<(?:[^\s:<>\/]+:)?svg[\s\/>]/i', $xml, $match, 0, $offset) === 1) {
            return true;
        } else {
            // Fine della testa (solo spazi) o un tag tagliato a metà ("<sv").
            $cut = $offset >= $length
                || ($xml[$offset] === '<' && $offset + strcspn($xml, " \t\r\n/>", $offset) >= $length);

            return $cut && $truncated;
        }

        if ($offset === null) {
            return $truncated;
        }
    }
}

/**
 * Converte in UTF-8 un testo UTF-16 con BOM (LE o BE); gli altri restano come sono.
 *
 * Il BOM si toglie, e l'ultimo byte di una testa troncata a un numero dispari
 * di byte si scarta. UTF-32 non è gestito: i browser non lo supportano.
 */
function utf16_to_utf8(string $text): string
{
    $encoding = match (substr($text, 0, 2)) {
        "\xFF\xFE" => 'UTF-16LE',
        "\xFE\xFF" => 'UTF-16BE',
        default => null,
    };

    if ($encoding === null) {
        return $text;
    }

    $units = substr($text, 2);
    $units = substr($units, 0, strlen($units) - strlen($units) % 2);

    return (string) mb_convert_encoding($units, 'UTF-8', $encoding);
}

/**
 * La posizione subito dopo la prima occorrenza di $needle da $offset, o null.
 */
function position_after(string $haystack, string $needle, int $offset): ?int
{
    $position = strpos($haystack, $needle, $offset);

    return $position === false ? null : $position + strlen($needle);
}

/**
 * La posizione subito dopo il ">" che chiude un <!DOCTYPE, o null.
 *
 * I literal dell'external ID (SYSTEM/PUBLIC) possono contenere ">" e "[", e il
 * subset interno ([...]) può contenere ">" e "]" nelle stringhe, nei commenti e
 * nelle istruzioni di elaborazione.
 */
function after_doctype(string $xml, int $offset): ?int
{
    $length = strlen($xml);

    while ($offset < $length) {
        $offset += strcspn($xml, '>["\'', $offset);

        if ($offset >= $length) {
            return null;
        }

        $char = $xml[$offset];

        if ($char === '>') {
            return $offset + 1;
        }

        if ($char !== '[') {
            // Literal dell'external ID, tra virgolette doppie o singole.
            $offset = position_after($xml, $char, $offset + 1);

            if ($offset === null) {
                return null;
            }

            continue;
        }

        // Subset interno: fino alla "]" che non sta in una stringa, in un
        // commento o in un'istruzione di elaborazione.
        $offset++;

        while (true) {
            $offset += strcspn($xml, ']"\'<', $offset);

            if ($offset >= $length) {
                return null;
            }

            $char = $xml[$offset];

            if ($char === ']') {
                $offset++;
                break;
            }

            if ($char === '<') {
                $offset = match (true) {
                    substr_compare($xml, '<!--', $offset, 4) === 0 => position_after($xml, '-->', $offset + 4),
                    substr_compare($xml, '<?', $offset, 2) === 0 => position_after($xml, '?>', $offset + 2),
                    default => $offset + 1,
                };
            } else {
                $offset = position_after($xml, $char, $offset + 1);
            }

            if ($offset === null) {
                return null;
            }
        }
    }

    return null;
}

/**
 * Capability richiesta per caricare file SVG.
 */
function capability(): string
{
    return (string) apply_filters('sage/svg_upload_capability', 'edit_others_posts');
}

/**
 * Indica se l'utente dato (default: l'utente corrente) può caricare file SVG.
 */
function user_can_upload(int|WP_User|null $user = null): bool
{
    return user_can($user ?? wp_get_current_user(), capability());
}

/**
 * Consente l'estensione svg solo agli utenti autorizzati.
 *
 * @param  array<string, string>  $mimes
 * @return array<string, string>
 */
function filter_upload_mimes(array $mimes, int|WP_User|null $user = null): array
{
    // Le chiavi sono liste di estensioni separate da "|" (es. "jpg|jpeg|jpe"):
    // si toglie ogni voce che ne contiene una SVG, anche aggiunta da altri. La
    // voce sparisce per intero, quindi "svg|xml" toglie anche xml: meglio così
    // che lasciare una via per svg o svgz.
    foreach (array_keys($mimes) as $extensions) {
        foreach (explode('|', (string) $extensions) as $extension) {
            if (is_svg_name('.'.$extension)) {
                unset($mimes[$extensions]);
                break;
            }
        }
    }

    if (user_can_upload($user)) {
        $mimes['svg'] = MIME_TYPE;
    } else {
        unset($mimes['svg']);
    }

    return $mimes;
}
add_filter('upload_mimes', __NAMESPACE__.'\\filter_upload_mimes', 10, 2);

/**
 * Rileva il vero MIME type di un file dal suo contenuto.
 */
function real_mime(string $path): ?string
{
    if ($path === '' || ! is_readable($path) || ! extension_loaded('fileinfo')) {
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $path);
    finfo_close($finfo);

    return $mime ?: null;
}

/**
 * I primi HEAD_BYTES byte di un file ('' se non si legge), e se il file è più
 * lungo della testa.
 *
 * @return array{head: string, truncated: bool}
 */
function file_head(string $path): array
{
    if ($path === '' || ! is_readable($path)) {
        return ['head' => '', 'truncated' => false];
    }

    $head = file_get_contents($path, false, null, 0, HEAD_BYTES);

    return ['head' => $head === false ? '' : $head, 'truncated' => (int) filesize($path) > HEAD_BYTES];
}

/**
 * Sanifica i caricamenti SVG prima che WordPress li sposti nella cartella uploads.
 *
 * Gira sia su wp_handle_upload_prefilter (caricamenti da form/REST multipart) sia
 * su wp_handle_sideload_prefilter (sideload, body REST grezzo, WP-CLI).
 *
 * @param  array<string, mixed>  $file
 * @return array<string, mixed>
 */
function sanitize_upload(array $file): array
{
    if (! empty($file['error'])) {
        return $file;
    }

    $name = (string) ($file['name'] ?? '');
    $path = (string) ($file['tmp_name'] ?? '');
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if ($ext === 'svgz') {
        $file['error'] = __('I file SVG compressi (.svgz) non sono consentiti.', 'sage');

        return $file;
    }

    // finfo riconosce un SVG solo se il file inizia con <svg o <?xml (con un
    // commento in testa dice text/plain): basta che uno dei due segnali lo veda.
    $head = file_head($path);
    $looks_like_svg = is_svg_content($head['head'], $head['truncated']) || real_mime($path) === MIME_TYPE;

    if (! is_svg_name($name) && ! $looks_like_svg) {
        return $file;
    }

    if ($ext !== 'svg') {
        $file['error'] = __('Il contenuto SVG è consentito solo nei file con estensione .svg.', 'sage');

        return $file;
    }

    if (! user_can_upload()) {
        $file['error'] = __('Non hai i permessi per caricare file SVG.', 'sage');

        return $file;
    }

    $dirty = is_readable($path) ? file_get_contents($path) : false;

    $sanitizer = new Sanitizer;
    $sanitizer->removeRemoteReferences(true);
    $clean = $dirty === false || $dirty === '' ? false : $sanitizer->sanitize($dirty);

    if (! is_string($clean) || trim($clean) === '' || file_put_contents($path, $clean) === false) {
        $file['error'] = __('Non è stato possibile ripulire questo file SVG, che è stato quindi rifiutato.', 'sage');

        return $file;
    }

    $file['size'] = strlen($clean);
    $file['type'] = MIME_TYPE;

    return $file;
}
add_filter('wp_handle_upload_prefilter', __NAMESPACE__.'\\sanitize_upload');
add_filter('wp_handle_sideload_prefilter', __NAMESPACE__.'\\sanitize_upload');

/**
 * Rifiuta i file SVG scritti con wp_upload_bits() (caricamenti media via XML-RPC).
 *
 * wp_upload_bits() salta i prefiltri di caricamento, e il core ignora qualsiasi
 * modifica fatta a 'bits' da questo filtro, quindi questi file non si possono
 * sanificare: restituire una stringa fa interrompere al core il caricamento con quell'errore.
 */
function reject_upload_bits(mixed $upload): mixed
{
    if (! is_array($upload)) {
        return $upload;
    }

    $bits = $upload['bits'] ?? '';

    if (is_svg_name((string) ($upload['name'] ?? '')) || (is_string($bits) && is_svg_content($bits))) {
        return __('I file SVG devono essere caricati dalla libreria media.', 'sage');
    }

    return $upload;
}
add_filter('wp_upload_bits', __NAMESPACE__.'\\reject_upload_bits');

/**
 * Legge la dimensione intrinseca di un SVG da width/height o dal viewBox.
 *
 * @return array{width: int, height: int}|null
 */
function dimensions(string $path): ?array
{
    $xml = is_readable($path) ? file_get_contents($path) : false;

    if (! $xml) {
        return null;
    }

    $dom = new \DOMDocument;
    $internal_errors = libxml_use_internal_errors(true);
    $loaded = $dom->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($internal_errors);

    if (! $loaded || ! $dom->documentElement) {
        return null;
    }

    $svg = $dom->documentElement;
    $width = (float) $svg->getAttribute('width');
    $height = (float) $svg->getAttribute('height');

    if (($width <= 0 || $height <= 0) && $svg->hasAttribute('viewBox')) {
        $box = preg_split('/[\s,]+/', trim($svg->getAttribute('viewBox')));

        if (count($box) === 4) {
            $width = (float) $box[2];
            $height = (float) $box[3];
        }
    }

    if ($width <= 0 || $height <= 0) {
        return null;
    }

    return ['width' => (int) round($width), 'height' => (int) round($height)];
}

/**
 * Salva width/height per gli allegati SVG.
 *
 * WordPress tratta image/svg+xml come un'immagine (wp_attachment_is_image) ma
 * non sa misurarla, quindi il codice che legge $meta['width'] (es. il campo REST
 * missing_image_sizes usato dal block editor) genera warning.
 *
 * @param  array<string, mixed>|false  $metadata
 * @return array<string, mixed>|false
 */
function attachment_metadata(array|false $metadata, int $attachment_id): array|false
{
    if (get_post_mime_type($attachment_id) !== MIME_TYPE) {
        return $metadata;
    }

    $path = (string) get_attached_file($attachment_id);
    $size = dimensions($path);

    if (! $size) {
        return $metadata;
    }

    return array_merge(is_array($metadata) ? $metadata : [], $size, [
        'file' => _wp_relative_upload_path($path),
        'sizes' => [],
    ]);
}
add_filter('wp_generate_attachment_metadata', __NAMESPACE__.'\\attachment_metadata', 10, 2);
