<?php

/**
 * Logica pura del setup guidato (bin/setup.php): validazioni, escape del .env,
 * salt e password, rilevamento dei passi già fatti e costruzione dei comandi.
 *
 * Niente I/O sul terminale e niente comandi esterni: tutto qui è coperto dai
 * test in tests/setup-test.php. Il file non ha dipendenze (gira prima di
 * composer install) e resta compatibile con PHP 8.2.
 */

declare(strict_types=1);

namespace Bedwind\Setup;

use InvalidArgumentException;
use JsonException;

/** Host del repository Composer di ACF Pro (chiave di auth.json). */
const ACF_HOST = 'connect.advancedcustomfields.com';

/** Slug del plugin ACF Pro in web/app/plugins. */
const ACF_PLUGIN = 'advanced-custom-fields-pro';

/** Tema da attivare. */
const THEME = 'sage';

/** Struttura dei permalink impostata su un'installazione nuova (come M40). */
const PERMALINK_STRUCTURE = '/%postname%/';

/** Le otto chiavi dei salt di WordPress, nell'ordine del .env.example. */
const SALT_KEYS = [
    'AUTH_KEY',
    'SECURE_AUTH_KEY',
    'LOGGED_IN_KEY',
    'NONCE_KEY',
    'AUTH_SALT',
    'SECURE_AUTH_SALT',
    'LOGGED_IN_SALT',
    'NONCE_SALT',
];

/** Lingue proposte per il sito. */
const LOCALES = ['it_IT', 'en_US'];

/** Valori ammessi per WP_ENV (vedi config/environments). */
const ENVIRONMENTS = ['development', 'staging', 'production'];

/** Chiavi del .env che non vanno mai stampate. */
const SECRET_ENV_KEYS = ['DB_PASSWORD', ...SALT_KEYS];

/**
 * Caratteri dei salt: ASCII stampabile senza spazio, virgolette, backslash, `$`
 * e backtick, così il valore resta leggibile e sicuro anche fuori dal .env.
 */
const SALT_CHARSET = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!#%&()*+,-./:;<=>?@[]^_{|}~';

/** Valore usato in dry-run al posto di un dato obbligatorio non passato. */
const DRY_RUN_PLACEHOLDER = '(da indicare)';

/** Caratteri della password admin generata: solo alfanumerici, facili da copiare. */
const PASSWORD_CHARSET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

// ---------------------------------------------------------------------------
// Validazioni: restituiscono null se il valore va bene, altrimenti il messaggio
// d'errore in italiano (stesso schema di make-block.js).
// ---------------------------------------------------------------------------

/**
 * Vero se il testo contiene caratteri di controllo (C0, DEL, C1), separatori di
 * riga Unicode o non è UTF-8 valido. Blocca a capo, tabulazioni e sequenze ANSI.
 */
function hasControlChars(string $value): bool
{
    $result = preg_match('/[\x{00}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}]/u', $value);

    // preg_match restituisce false sull'UTF-8 non valido: va rifiutato anche quello.
    return $result !== 0;
}

/**
 * Normalizza il nome del sito: minuscole, spazi ai lati e suffisso .test tolti.
 */
function normalizeDomain(string $value): string
{
    $value = strtolower(trim($value));

    return str_ends_with($value, '.test') ? substr($value, 0, -5) : $value;
}

/**
 * Nome del sito Herd (servito su https://<nome>.test): solo [a-z0-9-].
 */
function validateDomain(string $value): ?string
{
    if ($value === '') {
        return 'Il nome del sito è obbligatorio.';
    }

    if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $value) !== 1) {
        return 'Nome del sito non valido: usa solo lettere minuscole, cifre e trattini (a-z, 0-9, -), senza trattino iniziale o finale, al massimo 63 caratteri.';
    }

    return null;
}

/**
 * Ricava un nome di sito valido da un testo qualunque (es. il nome della cartella).
 * Restituisce '' se non ne resta niente.
 */
function suggestDomain(string $value): string
{
    $value = normalizeDomain($value);
    $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = substr(trim($value, '-'), 0, 63);

    return rtrim($value, '-');
}

function validateEnvironment(string $value): ?string
{
    return in_array($value, ENVIRONMENTS, true)
        ? null
        : 'Ambiente non valido: scegli tra ' . implode(', ', ENVIRONMENTS) . '.';
}

function validateLocale(string $value): ?string
{
    return in_array($value, LOCALES, true)
        ? null
        : 'Lingua non valida: scegli tra ' . implode(', ', LOCALES) . '.';
}

function validateEmail(string $value): ?string
{
    if ($value === '') {
        return "L'email è obbligatoria.";
    }

    if (hasControlChars($value) || strlen($value) > 100 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return 'Email non valida.';
    }

    return null;
}

/**
 * Username admin di WordPress: il sottoinsieme sicuro di sanitize_user( $u, true ).
 */
function validateUsername(string $value): ?string
{
    if ($value === '') {
        return 'Lo username è obbligatorio.';
    }

    if (preg_match('/^[A-Za-z0-9_.@-]{1,60}$/', $value) !== 1) {
        return 'Username non valido: usa lettere, cifre e . _ - @ (al massimo 60 caratteri).';
    }

    return null;
}

/**
 * Testo libero su una riga (titolo del sito).
 */
function validateText(string $value, string $what): ?string
{
    if (trim($value) === '') {
        return "Il campo «{$what}» è obbligatorio.";
    }

    if (hasControlChars($value)) {
        return "Caratteri di controllo non ammessi ({$what}): usa testo su una riga, senza a capo né tabulazioni.";
    }

    if (strlen($value) > 200) {
        return "Testo troppo lungo ({$what}): al massimo 200 caratteri.";
    }

    return null;
}

function validateDbName(string $value): ?string
{
    if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $value) !== 1) {
        return 'Nome del database non valido: usa lettere, cifre e _ (al massimo 64 caratteri).';
    }

    return null;
}

function validateDbUser(string $value): ?string
{
    if ($value === '') {
        return "L'utente del database è obbligatorio.";
    }

    if (hasControlChars($value) || preg_match('/\s/', $value) === 1 || strlen($value) > 80) {
        return 'Utente del database non valido: niente spazi né caratteri di controllo (al massimo 80 caratteri).';
    }

    return null;
}

/**
 * Host del database: nome host, IP con porta opzionale o percorso di un socket.
 */
function validateDbHost(string $value): ?string
{
    if (preg_match('/^[A-Za-z0-9._:\/-]{1,255}$/', $value) !== 1) {
        return 'Host del database non valido: usa un nome host o un IP, con la porta opzionale (es. 127.0.0.1:3306), oppure il percorso di un socket.';
    }

    return null;
}

/**
 * Password del database: qualunque testo, salvo i caratteri di controllo che il
 * .env non sa rappresentare (ESC, quindi le sequenze ANSI, NUL, DEL…). A capo e
 * tabulazioni sono ammessi e scritti come \n e \t.
 */
function validatePassword(string $value): ?string
{
    if (preg_match('/[\x00-\x08\x0E-\x1F\x7F]/', $value) === 1) {
        return 'La password contiene caratteri di controllo non ammessi (es. ESC).';
    }

    if (strlen($value) > 200) {
        return 'Password troppo lunga: al massimo 200 caratteri.';
    }

    return null;
}

/**
 * Chiave di licenza ACF Pro: niente spazi né caratteri di controllo.
 */
function validateAcfKey(string $value): ?string
{
    if ($value === '') {
        return 'La chiave di licenza ACF Pro è obbligatoria.';
    }

    if (hasControlChars($value) || preg_match('/\s/', $value) === 1 || strlen($value) > 200) {
        return 'Chiave di licenza non valida: niente spazi né caratteri di controllo.';
    }

    return null;
}

/**
 * URL http(s) (sito per cui è attivata la licenza ACF Pro).
 */
function validateUrl(string $value): ?string
{
    if ($value === '') {
        return "L'URL è obbligatorio.";
    }

    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

    if (
        hasControlChars($value)
        || filter_var($value, FILTER_VALIDATE_URL) === false
        || !in_array($scheme, ['http', 'https'], true)
    ) {
        return 'URL non valido: usa un indirizzo completo, es. https://www.example.com.';
    }

    return null;
}

/**
 * Vero se config/application.php (oscarotero/env con le opzioni 31) passerebbe a
 * WordPress un valore diverso da quello scritto: true/false/null (bool e null),
 * cifre con zeri iniziali o fuori dal range di int (convertite in intero),
 * virgolette ai lati (tolte). phpdotenv lo legge identico, è Bedrock a cambiarlo.
 */
function bedrockAltersValue(string $value): bool
{
    if (in_array(strtolower($value), ['true', 'false', 'null'], true)) {
        return true;
    }

    if (ctype_digit($value)) {
        return (string) (int) $value !== $value;
    }

    return $value !== ''
        && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")));
}

/**
 * Nome del database proposto dal nome del sito (trattini → underscore).
 */
function suggestDbName(string $domain): string
{
    return substr(str_replace('-', '_', $domain), 0, 64);
}

// ---------------------------------------------------------------------------
// .env
// ---------------------------------------------------------------------------

/**
 * Scrive un valore nella sintassi di vlucas/phpdotenv 5.
 *
 * Tra apici singoli tutto è letterale (`$`, `#`, spazi, backslash): è la forma
 * usata quando il valore non contiene apici né a capo. Altrimenti si usano le
 * virgolette doppie, dove `\`, `"` e `$` vanno preceduti da un backslash (un `$`
 * non protetto verrebbe interpolato, es. `${WP_HOME}`) e a capo/tabulazioni
 * diventano \n, \r, \t, \f, \v.
 *
 * @throws InvalidArgumentException se il valore contiene caratteri di controllo
 *                                  non rappresentabili (es. ESC).
 */
function escapeEnvValue(string $value): string
{
    if (preg_match('/[\x00-\x08\x0E-\x1F\x7F]/', $value) === 1) {
        throw new InvalidArgumentException('Valore non scrivibile nel .env: contiene caratteri di controllo.');
    }

    if (!str_contains($value, "'") && preg_match('/[\t\n\x0B\f\r]/', $value) !== 1) {
        return "'" . $value . "'";
    }

    return '"' . strtr($value, [
        '\\' => '\\\\',
        '"' => '\\"',
        '$' => '\\$',
        "\n" => '\\n',
        "\r" => '\\r',
        "\t" => '\\t',
        "\f" => '\\f',
        "\x0B" => '\\v',
    ]) . '"';
}

/**
 * Costruisce il .env partendo dal .env.example.
 *
 * Per ogni chiave di $values: sostituisce la riga `CHIAVE=…` attiva; se c'è solo
 * quella commentata (`# CHIAVE=…`, es. DB_HOST) la decommenta; se non c'è la
 * aggiunge in fondo. Il resto del template (commenti, WP_SITEURL) resta com'è.
 * Le righe vengono ricostruite per intero, mai con preg_replace sul valore,
 * così sequenze come `$1` o `\0` nel valore non vengono interpretate.
 *
 * @param array<string, string> $values
 */
function buildEnv(string $template, array $values): string
{
    $lines = preg_split('/\R/', $template) ?: [];
    $done = [];

    foreach ($lines as $i => $line) {
        if (preg_match('/^\s*(#\s*)?(?:export\s+)?([A-Z][A-Z0-9_]*)\s*=/', $line, $m) !== 1) {
            continue;
        }

        $key = $m[2];
        $commented = $m[1] !== '';

        if (!array_key_exists($key, $values) || isset($done[$key])) {
            continue;
        }

        // Una riga commentata si usa solo se non c'è una riga attiva per la stessa chiave.
        if ($commented && activeLineIndex($lines, $key) !== null) {
            continue;
        }

        $lines[$i] = $key . '=' . escapeEnvValue($values[$key]);
        $done[$key] = true;
    }

    $missing = array_diff_key($values, $done);

    if ($missing !== []) {
        while ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }

        $lines[] = '';

        foreach ($missing as $key => $value) {
            $lines[] = $key . '=' . escapeEnvValue($value);
        }
    }

    return rtrim(implode("\n", $lines), "\n") . "\n";
}

/**
 * Indice della riga attiva (non commentata) che assegna $key, o null.
 *
 * @param list<string> $lines
 */
function activeLineIndex(array $lines, string $key): ?int
{
    foreach ($lines as $i => $line) {
        if (preg_match('/^\s*(?:export\s+)?' . preg_quote($key, '/') . '\s*=/', $line) === 1) {
            return $i;
        }
    }

    return null;
}

/**
 * Legge il valore di una chiave da un .env (ultima assegnazione attiva).
 * Supporta apici singoli, virgolette doppie con gli escape di escapeEnvValue()
 * e valori senza virgolette (con commento in linea). Non risolve `${VAR}`.
 */
function parseEnvValue(string $content, string $key): ?string
{
    $value = null;
    $pattern = '/^\s*(?:export\s+)?' . preg_quote($key, '/') . '\s*=(.*)$/';

    foreach (preg_split('/\R/', $content) ?: [] as $line) {
        if (preg_match($pattern, $line, $m) !== 1) {
            continue;
        }

        $raw = ltrim($m[1]);

        if (str_starts_with($raw, "'")) {
            $end = strpos($raw, "'", 1);
            $value = $end === false ? substr($raw, 1) : substr($raw, 1, $end - 1);
        } elseif (str_starts_with($raw, '"')) {
            $value = '';
            $length = strlen($raw);

            for ($i = 1; $i < $length; $i++) {
                $char = $raw[$i];

                if ($char === '"') {
                    break;
                }

                if ($char === '\\' && $i + 1 < $length) {
                    $next = $raw[++$i];
                    $value .= match ($next) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        'f' => "\f",
                        'v' => "\x0B",
                        default => $next,
                    };

                    continue;
                }

                $value .= $char;
            }
        } else {
            $value = rtrim((string) preg_replace('/\s+#.*$/', '', $raw));
        }
    }

    return $value;
}

/**
 * Nome del sito Herd da WP_HOME (https://<nome>.test), o null se WP_HOME non ha
 * questa forma.
 */
function domainFromHome(?string $home): ?string
{
    if ($home === null || $home === '') {
        return null;
    }

    $host = parse_url($home, PHP_URL_HOST);

    if (!is_string($host) || !str_ends_with($host, '.test')) {
        return null;
    }

    $domain = substr($host, 0, -5);

    return validateDomain($domain) === null ? $domain : null;
}

/**
 * Valori del .env da scrivere per le risposte date.
 *
 * DB_HOST viene impostato solo se diverso da localhost (il default di Bedrock):
 * altrimenti resta commentato come nel .env.example.
 *
 * @param array{domain: string, env: string, db_name: string, db_user: string, db_password: string, db_host: string} $answers
 * @param array<string, string> $salts
 * @return array<string, string>
 */
function envValues(array $answers, array $salts): array
{
    $values = [
        'DB_NAME' => $answers['db_name'],
        'DB_USER' => $answers['db_user'],
        'DB_PASSWORD' => $answers['db_password'],
    ];

    if ($answers['db_host'] !== '' && $answers['db_host'] !== 'localhost') {
        $values['DB_HOST'] = $answers['db_host'];
    }

    $values['WP_ENV'] = $answers['env'];
    $values['WP_HOME'] = homeUrl($answers['domain']);

    return $values + $salts;
}

function homeUrl(string $domain): string
{
    return 'https://' . $domain . '.test';
}

/**
 * Percorso del backup di un file: <file>.backup-AAAAMMGG-HHMMSSZ (ora UTC,
 * dichiarata dalla Z), con un suffisso -2, -3… se esiste già.
 *
 * @param callable(string): bool $exists
 */
function backupPath(string $file, int $time, callable $exists): string
{
    $base = $file . '.backup-' . gmdate('Ymd-His', $time) . 'Z';
    $path = $base;

    for ($n = 2; $exists($path); $n++) {
        $path = $base . '-' . $n;
    }

    return $path;
}

/**
 * Legge una variabile d'ambiente e la toglie dall'ambiente del processo (e da
 * $_ENV/$_SERVER), così i comandi avviati dopo non la ereditano.
 */
function takeEnvVar(string $name): ?string
{
    $value = getenv($name);
    putenv($name);
    unset($_ENV[$name], $_SERVER[$name]);

    return $value === false ? null : $value;
}

// ---------------------------------------------------------------------------
// Salt e password
// ---------------------------------------------------------------------------

/**
 * Stringa casuale (random_int, crittograficamente sicura) dai caratteri dati.
 */
function randomString(int $length, string $charset): string
{
    $max = strlen($charset) - 1;
    $out = '';

    for ($i = 0; $i < $length; $i++) {
        $out .= $charset[random_int(0, $max)];
    }

    return $out;
}

/**
 * Gli otto salt di WordPress, 64 caratteri ciascuno.
 *
 * @return array<string, string>
 */
function generateSalts(): array
{
    $salts = [];

    foreach (SALT_KEYS as $key) {
        $salts[$key] = randomString(64, SALT_CHARSET);
    }

    return $salts;
}

function generatePassword(int $length = 24): string
{
    return randomString($length, PASSWORD_CHARSET);
}

// ---------------------------------------------------------------------------
// auth.json
// ---------------------------------------------------------------------------

/**
 * Contenuto di auth.json con le credenziali ACF Pro. Se c'è un auth.json
 * esistente valido, le altre credenziali vengono mantenute e si sostituisce
 * solo quella di connect.advancedcustomfields.com.
 *
 * @throws JsonException
 */
function buildAuthJson(string $licenseKey, string $siteUrl, ?string $existing = null): string
{
    $data = [];

    if ($existing !== null) {
        try {
            $decoded = json_decode($existing, true, 512, JSON_THROW_ON_ERROR);
            $data = is_array($decoded) ? $decoded : [];
        } catch (JsonException) {
            $data = [];
        }
    }

    if (!isset($data['http-basic']) || !is_array($data['http-basic'])) {
        $data['http-basic'] = [];
    }

    $data['http-basic'][ACF_HOST] = [
        'username' => $licenseKey,
        'password' => $siteUrl,
    ];

    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
}

/**
 * Vero se un JSON di autenticazione Composer (auth.json o COMPOSER_AUTH)
 * contiene le credenziali http-basic di ACF Pro.
 */
function authHasAcf(?string $json): bool
{
    if ($json === null || $json === '') {
        return false;
    }

    $data = json_decode($json, true);

    return is_array($data)
        && isset($data['http-basic'][ACF_HOST]['username'], $data['http-basic'][ACF_HOST]['password']);
}

/**
 * Vero se una riga del .gitignore ignora $file nella root (verifica di riserva
 * quando git non è disponibile; di solito si usa git check-ignore).
 */
function gitignoreCovers(string $gitignore, string $file): bool
{
    $ignored = false;

    foreach (preg_split('/\R/', $gitignore) ?: [] as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $negated = str_starts_with($line, '!');
        $pattern = ltrim($negated ? substr($line, 1) : $line, '/');

        if ($pattern === $file || fnmatch($pattern, $file)) {
            $ignored = !$negated;
        }
    }

    return $ignored;
}

// ---------------------------------------------------------------------------
// Rilevamento dei passi già fatti
// ---------------------------------------------------------------------------

/**
 * Vero se in $dir le dipendenze Composer corrispondono al composer.lock: ogni
 * pacchetto del lock (dev compresi) risulta installato alla stessa versione in
 * vendor/composer/installed.json.
 */
function composerInstalled(string $dir): bool
{
    $installedFile = $dir . '/vendor/composer/installed.json';
    $lockFile = $dir . '/composer.lock';

    if (!is_file($installedFile) || !is_file($dir . '/vendor/autoload.php')) {
        return false;
    }

    if (!is_file($lockFile)) {
        return true;
    }

    $lock = json_decode((string) file_get_contents($lockFile), true);
    $installed = json_decode((string) file_get_contents($installedFile), true);

    if (!is_array($lock) || !is_array($installed)) {
        return false;
    }

    // Composer 2: {"packages": [...]}; Composer 1: [...].
    $installedPackages = $installed['packages'] ?? $installed;
    $versions = [];

    foreach ($installedPackages as $package) {
        if (is_array($package) && isset($package['name'], $package['version'])) {
            $versions[$package['name']] = $package['version'];
        }
    }

    foreach ([...($lock['packages'] ?? []), ...($lock['packages-dev'] ?? [])] as $package) {
        if (!is_array($package) || !isset($package['name'], $package['version'])) {
            continue;
        }

        if (($versions[$package['name']] ?? null) !== $package['version']) {
            return false;
        }
    }

    return true;
}

/**
 * Vero se node_modules corrisponde al package-lock.json: ogni pacchetto non
 * opzionale del lock compare nel lockfile nascosto di npm
 * (node_modules/.package-lock.json) alla stessa versione. Gli opzionali (es. i
 * binari di altre piattaforme) possono mancare.
 */
function npmInstalled(string $dir): bool
{
    $hiddenFile = $dir . '/node_modules/.package-lock.json';
    $lockFile = $dir . '/package-lock.json';

    if (!is_file($hiddenFile) || !is_file($lockFile)) {
        return false;
    }

    $lock = json_decode((string) file_get_contents($lockFile), true);
    $hidden = json_decode((string) file_get_contents($hiddenFile), true);

    if (!is_array($lock) || !is_array($hidden) || !isset($lock['packages']) || !is_array($lock['packages'])) {
        return false;
    }

    $installed = is_array($hidden['packages'] ?? null) ? $hidden['packages'] : [];

    foreach ($lock['packages'] as $path => $package) {
        if ($path === '' || !is_array($package) || !empty($package['optional']) || !empty($package['link'])) {
            continue;
        }

        $version = $installed[$path]['version'] ?? null;

        if (isset($package['version']) && $version !== $package['version']) {
            return false;
        }
    }

    return true;
}

/**
 * Vero se la build del tema c'è (public/build/manifest.json).
 */
function buildPresent(string $themeDir): bool
{
    return is_file($themeDir . '/public/build/manifest.json');
}

/**
 * Siti collegati da `herd links --json`: nome → [secured, path].
 *
 * @return array<string, array{secured: bool, path: string}>
 */
function parseHerdLinks(string $json): array
{
    $data = json_decode($json, true);
    $links = [];

    if (!is_array($data)) {
        return $links;
    }

    foreach ($data as $row) {
        if (!is_array($row) || !isset($row['site']) || !is_string($row['site'])) {
            continue;
        }

        $links[$row['site']] = [
            'secured' => trim((string) ($row['secured'] ?? '')) !== '',
            'path' => (string) ($row['path'] ?? ''),
        ];
    }

    return $links;
}

/**
 * Stato del sito Herd: missing (da collegare), linked (collegato, senza HTTPS),
 * secured (collegato con HTTPS), conflict (il nome è collegato a un'altra cartella).
 *
 * @param array<string, array{secured: bool, path: string}> $links
 */
function herdState(array $links, string $domain, string $projectDir): string
{
    if (!isset($links[$domain])) {
        return 'missing';
    }

    if (normalizePath($links[$domain]['path']) !== normalizePath($projectDir)) {
        return 'conflict';
    }

    return $links[$domain]['secured'] ? 'secured' : 'linked';
}

/**
 * Percorso confrontabile: realpath se esiste, senza / finale. Su macOS /tmp e
 * /var sono link a /private/…: realpath li unifica.
 */
function normalizePath(string $path): string
{
    $real = realpath($path);

    return rtrim($real === false ? $path : $real, '/');
}

// ---------------------------------------------------------------------------
// Versioni (Node e PHP)
// ---------------------------------------------------------------------------

/**
 * [major, minor, patch] da "v22.23.5", "22.1" o "22"; null se non è una versione.
 *
 * @return array{int, int, int}|null
 */
function parseVersion(string $version): ?array
{
    if (preg_match('/^\s*v?(\d+)(?:\.(\d+))?(?:\.(\d+))?/', $version, $m) !== 1) {
        return null;
    }

    return [(int) $m[1], (int) ($m[2] ?? 0), (int) ($m[3] ?? 0)];
}

/**
 * Vero se $version soddisfa un range semver nella forma usata da `engines`:
 * alternative separate da `||`, ognuna con comparatori separati da spazi
 * (`^x.y.z`, `~x.y.z`, `>=`, `>`, `<=`, `<`, `=`, versione esatta o parziale).
 */
function satisfiesRange(string $version, string $range): bool
{
    $current = parseVersion($version);

    if ($current === null) {
        return false;
    }

    foreach (explode('||', $range) as $alternative) {
        $comparators = preg_split('/\s+/', trim($alternative), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($comparators === []) {
            continue;
        }

        $ok = true;

        foreach ($comparators as $comparator) {
            if (!satisfiesComparator($current, $comparator)) {
                $ok = false;
                break;
            }
        }

        if ($ok) {
            return true;
        }
    }

    return false;
}

/**
 * @param array{int, int, int} $current
 */
function satisfiesComparator(array $current, string $comparator): bool
{
    if (preg_match('/^(\^|~|>=|<=|>|<|=)?\s*v?(\d+)(?:\.(\d+|x|\*))?(?:\.(\d+|x|\*))?$/', $comparator, $m) !== 1) {
        return false;
    }

    $op = $m[1] ?? '';
    $parts = [(int) $m[2]];
    $partial = 1;

    foreach ([3, 4] as $index) {
        if (isset($m[$index]) && $m[$index] !== '' && is_numeric($m[$index])) {
            $parts[] = (int) $m[$index];
            $partial++;
        } else {
            break;
        }
    }

    $target = array_pad($parts, 3, 0);
    $cmp = $current <=> $target;

    return match ($op) {
        '>=' => $cmp >= 0,
        '>' => $cmp > 0,
        '<=' => $cmp <= 0,
        '<' => $cmp < 0,
        '^' => $cmp >= 0 && caretUpper($current, $target),
        '~' => $cmp >= 0 && ($partial === 1 ? $current[0] === $target[0] : $current[0] === $target[0] && $current[1] === $target[1]),
        default => $partial === 3
            ? $cmp === 0
            : array_slice($current, 0, $partial) === array_slice($target, 0, $partial),
    };
}

/**
 * Limite superiore del caret: stesso primo numero diverso da zero.
 *
 * @param array{int, int, int} $current
 * @param array{int, int, int} $target
 */
function caretUpper(array $current, array $target): bool
{
    if ($target[0] > 0) {
        return $current[0] === $target[0];
    }

    if ($target[1] > 0) {
        return $current[0] === 0 && $current[1] === $target[1];
    }

    return $current === $target;
}

// ---------------------------------------------------------------------------
// Comandi esterni: sempre array di argomenti (proc_open senza shell).
// ---------------------------------------------------------------------------

/**
 * Cerca un eseguibile nel PATH; null se non c'è.
 */
function findExecutable(string $name, string $path): ?string
{
    foreach (explode(PATH_SEPARATOR, $path) as $dir) {
        if ($dir === '') {
            continue;
        }

        $candidate = rtrim($dir, '/') . '/' . $name;

        if (is_file($candidate) && is_executable($candidate)) {
            return $candidate;
        }
    }

    return null;
}

/** @return list<string> */
function composerInstallCommand(): array
{
    return ['composer', 'install', '--no-interaction'];
}

/** @return list<string> */
function npmCiCommand(): array
{
    return ['npm', 'ci'];
}

/** @return list<string> */
function npmBuildCommand(): array
{
    return ['npm', 'run', 'build'];
}

/** @return list<string> */
function herdLinkCommand(string $domain): array
{
    return ['herd', 'link', $domain];
}

/** @return list<string> */
function herdSecureCommand(string $domain): array
{
    return ['herd', 'secure', $domain];
}

/**
 * wp core install: la password admin non è tra gli argomenti (sarebbe visibile
 * in `ps`), WP-CLI la legge dallo standard input con --prompt=admin_password.
 *
 * @param list<string> $wp
 * @return list<string>
 */
function wpCoreInstallCommand(array $wp, string $url, string $title, string $user, string $email): array
{
    return [
        ...$wp,
        'core',
        'install',
        '--url=' . $url,
        '--title=' . $title,
        '--admin_user=' . $user,
        '--admin_email=' . $email,
        '--skip-email',
        '--prompt=admin_password',
    ];
}

/**
 * @param list<string> $wp
 * @param list<string> $args
 * @return list<string>
 */
function wpCommand(array $wp, array $args): array
{
    return [...$wp, ...$args];
}

/**
 * Toglie dall'output di un comando le righe degli avvisi PHP (es. i Deprecated
 * che WP-CLI 2.11 stampa su stdout con PHP 8.4) e restituisce il resto, trim.
 */
function stripPhpNotices(string $output): string
{
    $lines = array_filter(
        preg_split('/\R/', $output) ?: [],
        static fn(string $line): bool => preg_match('/^\s*(?:PHP\s+)?(?:Deprecated|Notice|Warning|Strict Standards):\s/', $line) !== 1,
    );

    return trim(implode("\n", $lines));
}

/**
 * Sostituisce ogni occorrenza di un segreto con asterischi.
 */
function redact(string $text, string $secret): string
{
    return $secret === '' ? $text : str_replace($secret, '********', $text);
}

/**
 * Comando leggibile per l'output, con ogni argomento quotato per la shell.
 *
 * @param list<string> $command
 */
function formatCommand(array $command): string
{
    return implode(' ', array_map(
        static fn(string $arg): string => preg_match('/^[A-Za-z0-9_\/.:=@%+,-]+$/', $arg) === 1 ? $arg : escapeshellarg($arg),
        $command,
    ));
}

// ---------------------------------------------------------------------------
// Argomenti della riga di comando
// ---------------------------------------------------------------------------

/** Flag con valore: nome → chiave delle opzioni. */
const VALUE_FLAGS = [
    'name' => 'name',
    'env' => 'env',
    'db-name' => 'db_name',
    'db-user' => 'db_user',
    'db-password' => 'db_password',
    'db-host' => 'db_host',
    'acf-key' => 'acf_key',
    'acf-url' => 'acf_url',
    'locale' => 'locale',
    'title' => 'title',
    'admin-user' => 'admin_user',
    'admin-email' => 'admin_email',
];

/** Flag booleani: nome → chiave delle opzioni. */
const BOOL_FLAGS = [
    'help' => 'help',
    'h' => 'help',
    'dry-run' => 'dry_run',
    'yes' => 'yes',
    'y' => 'yes',
    'keep-env' => 'keep_env',
    'overwrite-env' => 'overwrite_env',
    'keep-auth' => 'keep_auth',
    'overwrite-auth' => 'overwrite_auth',
    'skip-wp' => 'skip_wp',
    'no-color' => 'no_color',
];

/**
 * Legge gli argomenti: `--flag=valore` o `--flag valore`; un valore che inizia
 * con `-` va passato con `=`.
 *
 * @param list<string> $argv argomenti senza il nome dello script
 * @return array{options: array<string, string|bool>, errors: list<string>}
 */
function parseArgs(array $argv): array
{
    $options = [];
    $errors = [];
    $count = count($argv);

    for ($i = 0; $i < $count; $i++) {
        $arg = $argv[$i];

        if (preg_match('/^--?([a-z][a-z-]*)(?:=(.*))?$/s', $arg, $m) !== 1) {
            $errors[] = 'Argomento non riconosciuto: ' . safeForOutput($arg);
            continue;
        }

        $flag = $m[1];
        $inline = $m[2] ?? null;

        if (isset(BOOL_FLAGS[$flag])) {
            if ($inline !== null) {
                $errors[] = "--{$flag} non accetta un valore.";
            }

            $options[BOOL_FLAGS[$flag]] = true;
            continue;
        }

        if (!isset(VALUE_FLAGS[$flag])) {
            $errors[] = 'Opzione sconosciuta: ' . safeForOutput($arg) . ' (vedi --help).';
            continue;
        }

        if ($inline === null) {
            $next = $argv[$i + 1] ?? null;

            if ($next === null || str_starts_with($next, '-')) {
                $errors[] = "--{$flag} richiede un valore (se inizia con «-», usa --{$flag}=…).";
                continue;
            }

            $inline = $next;
            $i++;
        }

        $options[VALUE_FLAGS[$flag]] = $inline;
    }

    foreach ([['keep_env', 'overwrite_env'], ['keep_auth', 'overwrite_auth']] as [$a, $b]) {
        if (!empty($options[$a]) && !empty($options[$b])) {
            $errors[] = '--' . str_replace('_', '-', $a) . ' e --' . str_replace('_', '-', $b) . ' si escludono a vicenda.';
        }
    }

    return ['options' => $options, 'errors' => $errors];
}

/**
 * Rende stampabile un testo arbitrario: i caratteri di controllo (sequenze ANSI
 * comprese) diventano escape visibili, es. \x1b.
 */
function safeForOutput(string $value): string
{
    if (preg_match('//u', $value) !== 1) {
        $value = scrubInvalidUtf8($value);
    }

    return (string) preg_replace_callback(
        '/[\x{00}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}]/u',
        static fn(array $m): string => '\\x' . bin2hex($m[0]),
        $value,
    );
}

/**
 * Sostituisce i byte non UTF-8 con «?» (senza dipendere da mbstring).
 */
function scrubInvalidUtf8(string $value): string
{
    return (string) preg_replace('/[\x80-\xFF]/', '?', $value);
}
