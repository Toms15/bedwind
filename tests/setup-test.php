<?php

/**
 * Test della logica pura di bin/setup.php (bin/setup/functions.php).
 *
 * Nessuna dipendenza: php tests/setup-test.php (anche composer test:setup).
 * Se il vendor della root c'è, il .env generato viene riletto anche con il
 * parser vero di vlucas/phpdotenv (round-trip degli escape).
 */

declare(strict_types=1);

namespace Bedwind\Setup\Tests;

use Bedwind\Setup;
use Throwable;

require dirname(__DIR__) . '/bin/setup/functions.php';

$failures = 0;
$passed = 0;

/**
 * @param callable(): void $body
 */
function test(string $name, callable $body): void
{
    global $failures, $passed;

    try {
        $body();
        $passed++;
        echo "  ✔ {$name}\n";
    } catch (Throwable $e) {
        $failures++;
        echo "  ✖ {$name}\n    " . Setup\safeForOutput($e->getMessage()) . "\n";
    }
}

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new \RuntimeException(($message !== '' ? $message . ': ' : '') . 'atteso ' . var_export($expected, true) . ', ottenuto ' . var_export($actual, true));
    }
}

function ok(bool $condition, string $message): void
{
    if (!$condition) {
        throw new \RuntimeException($message);
    }
}

/**
 * Cartella temporanea con i file dati (percorso relativo → contenuto).
 *
 * @param array<string, string> $files
 */
function tempDir(array $files = []): string
{
    $dir = sys_get_temp_dir() . '/bedwind-setup-test-' . bin2hex(random_bytes(4));
    mkdir($dir, 0700, true);

    foreach ($files as $path => $content) {
        if (!is_dir(dirname($dir . '/' . $path))) {
            mkdir(dirname($dir . '/' . $path), 0700, true);
        }

        file_put_contents($dir . '/' . $path, $content);
    }

    register_shutdown_function(static function () use ($dir): void {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);

        foreach ($it as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($dir);
    });

    return $dir;
}

/** Payload ostili usati in più test. */
const HOSTILE = [
    "apice ' singolo",
    'virgolette " doppie',
    'dollaro $HOME e ${WP_HOME}',
    'cancelletto # non è un commento',
    "a capo\nseconda riga",
    "tab\te ritorno\r",
    'backslash \\ e \\n letterale',
    'riferimenti $1 \\0 \\1',
    '  spazi ai lati  ',
    "mix '\"\$\\#",
    '',
];

echo "Validazioni\n";

test('nome del sito: valido solo [a-z0-9-]', function (): void {
    foreach (['bedwind', 'project-name', 'a', 'x1-2', str_repeat('a', 63)] as $ok) {
        same(null, Setup\validateDomain($ok), $ok);
    }

    foreach (['', '-a', 'a-', 'Bedwind', 'a_b', 'a.b', 'a b', "a\nb", "a\e[31m", str_repeat('a', 64), 'àbc', '../x'] as $bad) {
        ok(Setup\validateDomain($bad) !== null, 'accettato: ' . Setup\safeForOutput($bad));
    }
});

test('normalizza e suggerisce il nome del sito', function (): void {
    same('bedwind', Setup\normalizeDomain('  Bedwind.test '));
    same('my-site', Setup\suggestDomain('My Site!'));
    same('bedwind-setup-e2e', Setup\suggestDomain('bedwind-setup-e2e'));
    same('', Setup\suggestDomain('€€'));
    same(null, Setup\validateDomain(Setup\suggestDomain("a\e[31mb")), 'ANSI nel nome della cartella');
    same('project_name', Setup\suggestDbName('project-name'));
});

test('email, username, titolo', function (): void {
    same(null, Setup\validateEmail('admin@project-name.test'));
    ok(Setup\validateEmail("admin@x.test\n") !== null, 'email con a capo');
    ok(Setup\validateEmail("a\e[2J@x.test") !== null, 'email con ANSI');
    ok(Setup\validateEmail('non-email') !== null, 'email senza @');

    same(null, Setup\validateUsername('admin'));
    same(null, Setup\validateUsername('mario.rossi@x'));

    foreach (['', 'a b', 'a;rm -rf', "a\nb", "a'b", 'a"b', 'a$b'] as $bad) {
        ok(Setup\validateUsername($bad) !== null, 'username accettato: ' . Setup\safeForOutput($bad));
    }

    same(null, Setup\validateText('Il mio sito: "€" & $ \'ok\'', 'titolo'));

    foreach (["a\nb", "a\tb", "a\e[31mb", "a\u{2028}b", "a\x7Fb", "a\u{85}b", "\xC3\x28", '  '] as $bad) {
        ok(Setup\validateText($bad, 'titolo') !== null, 'titolo accettato: ' . Setup\safeForOutput($bad));
    }
});

test('database, URL, chiave ACF, ambiente e lingua', function (): void {
    same(null, Setup\validateDbName('project_name'));
    ok(Setup\validateDbName('project-name') !== null, 'trattino nel nome del DB');
    ok(Setup\validateDbName('x`; DROP') !== null, 'iniezione nel nome del DB');
    same(null, Setup\validateDbHost('127.0.0.1:3307'));
    same(null, Setup\validateDbHost('/tmp/mysql.sock'));
    ok(Setup\validateDbHost('host; rm') !== null, 'host con ;');
    same(null, Setup\validateDbUser('root'));
    ok(Setup\validateDbUser("ro ot") !== null, 'utente con spazio');

    same(null, Setup\validateUrl('https://www.example.com'));
    ok(Setup\validateUrl('ftp://x.com') !== null, 'schema ftp');
    ok(Setup\validateUrl("https://x.com/\e[31m") !== null, 'URL con ANSI');
    ok(Setup\validateUrl('javascript:alert(1)') !== null, 'URL javascript:');

    same(null, Setup\validateAcfKey('b3JkZXJfaWQ9MTIzfHR5cGU9ZGV2'));
    ok(Setup\validateAcfKey('') !== null, 'chiave vuota');
    ok(Setup\validateAcfKey("abc\e[0m") !== null, 'chiave con ANSI');
    ok(Setup\validateAcfKey('a b') !== null, 'chiave con spazio');

    same(null, Setup\validateEnvironment('development'));
    ok(Setup\validateEnvironment('local') !== null, 'ambiente local');
    same(null, Setup\validateLocale('it_IT'));
    ok(Setup\validateLocale('fr_FR') !== null, 'lingua fr_FR');
});

test('password: ammessi a capo e simboli, rifiutati ESC e NUL', function (): void {
    foreach (HOSTILE as $value) {
        same(null, Setup\validatePassword($value), Setup\safeForOutput($value));
    }

    ok(Setup\validatePassword("pw\e[31m") !== null, 'password con ANSI');
    ok(Setup\validatePassword("pw\0") !== null, 'password con NUL');
});

echo "\n.env\n";

test('escape: apici singoli per i valori semplici', function (): void {
    same("'root'", Setup\escapeEnvValue('root'));
    same("'a \$b #c \\d'", Setup\escapeEnvValue('a $b #c \\d'));
    same("''", Setup\escapeEnvValue(''));
});

test('escape: virgolette doppie con apici, a capo e $', function (): void {
    same('"it\'s"', Setup\escapeEnvValue("it's"));
    same('"a\\nb"', Setup\escapeEnvValue("a\nb"));
    same('"\'\\${WP_HOME}\\"\\\\"', Setup\escapeEnvValue("'\${WP_HOME}\"\\"));
});

test('escape: rifiuta le sequenze ANSI', function (): void {
    foreach (["\e[31mrosso", "a\0b", "a\x7F"] as $bad) {
        try {
            Setup\escapeEnvValue($bad);
            throw new \RuntimeException('accettato: ' . Setup\safeForOutput($bad));
        } catch (\InvalidArgumentException) {
            // atteso
        }
    }
});

test('escape: round-trip con parseEnvValue per i payload ostili', function (): void {
    foreach (HOSTILE as $value) {
        $env = Setup\buildEnv("DB_PASSWORD='x'\n", ['DB_PASSWORD' => $value]);
        same($value, Setup\parseEnvValue($env, 'DB_PASSWORD'), Setup\safeForOutput($value));
    }
});

$template = (string) file_get_contents(dirname(__DIR__) . '/.env.example');

test('buildEnv dal .env.example: sostituisce, decommenta DB_HOST, tiene WP_SITEURL', function () use ($template): void {
    $salts = Setup\generateSalts();
    $values = Setup\envValues([
        'domain' => 'project-name',
        'env' => 'development',
        'db_name' => 'project_name',
        'db_user' => 'root',
        'db_password' => "p'w\$1\n#",
        'db_host' => '127.0.0.1:3307',
    ], $salts);
    $env = Setup\buildEnv($template, $values);

    same('project_name', Setup\parseEnvValue($env, 'DB_NAME'));
    same("p'w\$1\n#", Setup\parseEnvValue($env, 'DB_PASSWORD'));
    same('127.0.0.1:3307', Setup\parseEnvValue($env, 'DB_HOST'));
    same('https://project-name.test', Setup\parseEnvValue($env, 'WP_HOME'));
    ok(str_contains($env, 'WP_SITEURL="${WP_HOME}/wp"'), 'WP_SITEURL modificato');
    ok(!str_contains($env, 'generateme'), 'salt non sostituiti');
    ok(str_contains($env, "# DB_PREFIX='wp_'"), 'commenti persi');

    foreach ($salts as $key => $salt) {
        same($salt, Setup\parseEnvValue($env, $key), $key);
    }

    same(1, substr_count($env, "\nDB_HOST="), 'DB_HOST duplicato');
});

test('buildEnv: con localhost DB_HOST resta commentato', function () use ($template): void {
    $values = Setup\envValues([
        'domain' => 'x', 'env' => 'development', 'db_name' => 'x', 'db_user' => 'root', 'db_password' => '', 'db_host' => 'localhost',
    ], Setup\generateSalts());
    $env = Setup\buildEnv($template, $values);

    same(null, Setup\parseEnvValue($env, 'DB_HOST'));
    ok(str_contains($env, "# DB_HOST='localhost'"), 'DB_HOST decommentato');
});

test('buildEnv: chiave assente aggiunta in fondo, valori con $1 non interpretati', function (): void {
    $env = Setup\buildEnv("# commento\nA='1'\n", ['A' => '$1\\0', 'NEW_KEY' => 'v']);

    same("# commento\nA='\$1\\0'\n\nNEW_KEY='v'\n", $env);
});

test('parseEnvValue: valori senza virgolette, commenti, ultima assegnazione', function (): void {
    same('abc', Setup\parseEnvValue("X=abc # commento\n", 'X'));
    same('2', Setup\parseEnvValue("X='1'\n# X='3'\nX=\"2\"\n", 'X'));
    same(null, Setup\parseEnvValue("# X='1'\n", 'X'));
});

test('domainFromHome', function (): void {
    same('sage', Setup\domainFromHome('https://sage.test'));
    same('sage', Setup\domainFromHome('https://sage.test/'));
    same(null, Setup\domainFromHome('https://www.example.com'));
    same(null, Setup\domainFromHome('https://Bad_Name.test'));
    same(null, Setup\domainFromHome(null));
});

$autoload = dirname(__DIR__) . '/vendor/autoload.php';

test('round-trip con il parser di vlucas/phpdotenv' . (is_file($autoload) ? '' : ' (saltato: manca vendor/)'), function () use ($autoload): void {
    if (!is_file($autoload)) {
        return;
    }

    require_once $autoload;
    $values = [];

    foreach (HOSTILE as $i => $value) {
        $values['K' . $i] = $value;
    }

    $values['WP_HOME'] = 'https://x.test';
    $env = Setup\buildEnv("WP_HOME='x'\nWP_SITEURL=\"\${WP_HOME}/wp\"\n", $values);
    // createArrayBacked + load() risolve anche ${WP_HOME}, come config/application.php.
    $parsed = \Dotenv\Dotenv::createArrayBacked(tempDir(['.env' => $env]))->load();

    foreach ($values as $key => $value) {
        same($value, $parsed[$key] ?? null, $key . ' = ' . Setup\safeForOutput($value));
    }

    same('https://x.test/wp', $parsed['WP_SITEURL']);
});

echo "\nSalt, password e auth.json\n";

test('salt: otto chiavi, 64 caratteri, nessun carattere pericoloso, tutti diversi', function (): void {
    $salts = Setup\generateSalts();

    same(Setup\SALT_KEYS, array_keys($salts));
    same(8, count(array_unique($salts)));

    foreach ($salts as $salt) {
        same(64, strlen($salt));
        ok(preg_match('/[\'"\\\\$`\s]/', $salt) === 0, 'carattere pericoloso nel salt');
        same("'" . $salt . "'", Setup\escapeEnvValue($salt));
    }
});

test('password admin: 24 caratteri alfanumerici', function (): void {
    $a = Setup\generatePassword();
    same(24, strlen($a));
    ok(preg_match('/^[A-Za-z0-9]+$/', $a) === 1, 'caratteri non alfanumerici');
    ok($a !== Setup\generatePassword(), 'password ripetuta');
});

test('auth.json: forma di Composer e altre credenziali mantenute', function (): void {
    $json = Setup\buildAuthJson("k\"ey", 'https://www.example.com');
    $data = json_decode($json, true);

    same('k"ey', $data['http-basic'][Setup\ACF_HOST]['username']);
    same('https://www.example.com', $data['http-basic'][Setup\ACF_HOST]['password']);
    ok(Setup\authHasAcf($json), 'authHasAcf');

    $merged = json_decode(Setup\buildAuthJson('new', 'https://n.example', '{"github-oauth":{"github.com":"t"},"http-basic":{"other.host":{"username":"u","password":"p"}}}'), true);
    same('t', $merged['github-oauth']['github.com']);
    same('u', $merged['http-basic']['other.host']['username']);
    same('new', $merged['http-basic'][Setup\ACF_HOST]['username']);

    $broken = json_decode(Setup\buildAuthJson('k', 'https://x.example', '{non json'), true);
    same(['http-basic'], array_keys($broken));

    ok(!Setup\authHasAcf('{}'), 'authHasAcf su JSON vuoto');
    ok(!Setup\authHasAcf(null), 'authHasAcf su null');
});

test('gitignoreCovers', function (): void {
    ok(Setup\gitignoreCovers("# x\n/vendor\nauth.json\n", 'auth.json'), 'auth.json');
    ok(Setup\gitignoreCovers(".env\n.env.*\n!.env.example\n", '.env'), '.env');
    ok(!Setup\gitignoreCovers(".env.*\n!.env.example\n", '.env.example'), '.env.example negato');
    ok(!Setup\gitignoreCovers("vendor\n", 'auth.json'), 'auth.json assente');
    ok(Setup\gitignoreCovers((string) file_get_contents(dirname(__DIR__) . '/.gitignore'), 'auth.json'), '.gitignore del repo');
});

echo "\nPassi già fatti\n";

test('composerInstalled: confronta lock e installed.json', function (): void {
    $lock = json_encode(['packages' => [['name' => 'a/a', 'version' => '1.0.0']], 'packages-dev' => [['name' => 'b/b', 'version' => 'v2.0.0']]]);
    $installed = json_encode(['packages' => [['name' => 'a/a', 'version' => '1.0.0'], ['name' => 'b/b', 'version' => 'v2.0.0']]]);

    ok(!Setup\composerInstalled(tempDir(['composer.lock' => $lock])), 'senza vendor');
    ok(Setup\composerInstalled(tempDir(['composer.lock' => $lock, 'vendor/autoload.php' => '<?php', 'vendor/composer/installed.json' => $installed])), 'allineato');

    $old = json_encode(['packages' => [['name' => 'a/a', 'version' => '0.9.0'], ['name' => 'b/b', 'version' => 'v2.0.0']]]);
    ok(!Setup\composerInstalled(tempDir(['composer.lock' => $lock, 'vendor/autoload.php' => '<?php', 'vendor/composer/installed.json' => $old])), 'versione vecchia');

    $noDev = json_encode(['packages' => [['name' => 'a/a', 'version' => '1.0.0']]]);
    ok(!Setup\composerInstalled(tempDir(['composer.lock' => $lock, 'vendor/autoload.php' => '<?php', 'vendor/composer/installed.json' => $noDev])), 'installato con --no-dev');
});

test('npmInstalled: confronta package-lock e lockfile nascosto, opzionali esclusi', function (): void {
    $lock = json_encode(['packages' => [
        '' => ['name' => 'sage'],
        'node_modules/vite' => ['version' => '8.0.0'],
        'node_modules/@esbuild/linux-x64' => ['version' => '0.25.0', 'optional' => true],
    ]]);
    $hidden = json_encode(['packages' => ['node_modules/vite' => ['version' => '8.0.0']]]);
    $old = json_encode(['packages' => ['node_modules/vite' => ['version' => '7.0.0']]]);

    ok(!Setup\npmInstalled(tempDir(['package-lock.json' => $lock])), 'senza node_modules');
    ok(Setup\npmInstalled(tempDir(['package-lock.json' => $lock, 'node_modules/.package-lock.json' => $hidden])), 'allineato');
    ok(!Setup\npmInstalled(tempDir(['package-lock.json' => $lock, 'node_modules/.package-lock.json' => $old])), 'versione vecchia');
});

test('buildPresent', function (): void {
    ok(!Setup\buildPresent(tempDir()), 'senza build');
    ok(Setup\buildPresent(tempDir(['public/build/manifest.json' => '{}'])), 'con manifest');
});

test('herd links --json: stati missing, linked, secured, conflict', function (): void {
    $dir = tempDir();
    $json = json_encode([
        ['site' => 'one', 'secured' => ' X', 'url' => 'https://one.test', 'path' => $dir],
        ['site' => 'two', 'secured' => '', 'url' => 'http://two.test', 'path' => $dir . '/'],
        ['site' => 'other', 'secured' => ' X', 'url' => 'https://other.test', 'path' => '/altrove'],
    ]);
    $links = Setup\parseHerdLinks((string) $json);

    same('secured', Setup\herdState($links, 'one', $dir));
    same('linked', Setup\herdState($links, 'two', $dir));
    same('conflict', Setup\herdState($links, 'other', $dir));
    same('missing', Setup\herdState($links, 'three', $dir));
    same([], Setup\parseHerdLinks('non json'));
});

echo "\nVersioni\n";

test('satisfiesRange con gli engines del tema', function (): void {
    $range = '^22.22.2 || ^24.15.0 || >=26';

    foreach (['v22.22.2', 'v22.23.5', '24.15.0', 'v26.0.0', 'v30.1.0'] as $v) {
        ok(Setup\satisfiesRange($v, $range), "{$v} rifiutata");
    }

    foreach (['v22.22.1', 'v20.19.0', 'v23.0.0', 'v24.14.9', 'v25.9.0', 'non-versione'] as $v) {
        ok(!Setup\satisfiesRange($v, $range), "{$v} accettata");
    }

    ok(Setup\satisfiesRange('22.5.0', '22'), 'versione parziale');
    ok(Setup\satisfiesRange('8.3.1', '>=8.2 <9'), 'intervallo');
    ok(!Setup\satisfiesRange('9.0.0', '>=8.2 <9'), 'limite superiore');
    ok(Setup\satisfiesRange('1.2.9', '~1.2.3'), 'tilde');
    ok(!Setup\satisfiesRange('1.3.0', '~1.2.3'), 'tilde oltre la minor');
    ok(Setup\satisfiesRange('0.2.5', '^0.2.1') && !Setup\satisfiesRange('0.3.0', '^0.2.1'), 'caret 0.x');
});

echo "\nComandi e argomenti\n";

test('comandi come array: i valori ostili restano un solo argomento', function (): void {
    $cmd = Setup\wpCoreInstallCommand(['wp'], 'https://x.test', "Titolo'; rm -rf / #", 'admin', 'a@x.test');

    same(['wp', 'core', 'install', '--url=https://x.test', "--title=Titolo'; rm -rf / #", '--admin_user=admin', '--admin_email=a@x.test', '--skip-email', '--prompt=admin_password'], $cmd);

    foreach ($cmd as $arg) {
        ok(!str_contains($arg, 'admin_password='), 'password tra gli argomenti');
    }

    same(['herd', 'link', 'project-name'], Setup\herdLinkCommand('project-name'));
    same(['herd', 'secure', 'project-name'], Setup\herdSecureCommand('project-name'));
    same(['/p/vendor/bin/wp', 'theme', 'activate', 'sage'], Setup\wpCommand(['/p/vendor/bin/wp'], ['theme', 'activate', 'sage']));
    same("wp core install '--title=Titolo'\\''; rm -rf / #'", Setup\formatCommand(['wp', 'core', 'install', "--title=Titolo'; rm -rf / #"]));
});

test('parseArgs: flag con =, con valore separato, booleani ed errori', function (): void {
    $r = Setup\parseArgs(['--yes', '--name=project-name', '--db-password', 'p w', '--title=-titolo', '--dry-run']);

    same([], $r['errors']);
    same(true, $r['options']['yes']);
    same(true, $r['options']['dry_run']);
    same('project-name', $r['options']['name']);
    same('p w', $r['options']['db_password']);
    same('-titolo', $r['options']['title']);

    ok(Setup\parseArgs(['--bogus'])['errors'] !== [], 'flag sconosciuto');
    ok(Setup\parseArgs(['--name'])['errors'] !== [], 'valore mancante');
    ok(Setup\parseArgs(['--name', '--yes'])['errors'] !== [], 'valore che è un flag');
    ok(Setup\parseArgs(['--yes=1'])['errors'] !== [], 'booleano con valore');
    ok(Setup\parseArgs(['--keep-env', '--overwrite-env'])['errors'] !== [], 'flag in conflitto');
    ok(!str_contains(Setup\parseArgs(["--x\e[2J"])['errors'][0], "\e"), 'ANSI nel messaggio di errore');
});

test('stripPhpNotices e redact', function (): void {
    $out = "Deprecated: WP_CLI\\Runner::x(): Implicitly marking ... on line 1958\n/%postname%/\n";
    same('/%postname%/', Setup\stripPhpNotices($out));
    same('', Setup\stripPhpNotices("PHP Warning:  x\n\n"));
    same("Notice ok\nvalore", Setup\stripPhpNotices("Notice ok\nvalore"));

    $echo = "wp core install --admin_password='s3gr3t0' --skip-email\nSuccess";
    ok(!str_contains(Setup\redact($echo, 's3gr3t0'), 's3gr3t0'), 'password non oscurata');
    same('x', Setup\redact('x', ''));
});

test('safeForOutput neutralizza le sequenze ANSI', function (): void {
    same('\x1b[31mrosso\x0a', Setup\safeForOutput("\e[31mrosso\n"));
    same('testo è ok', Setup\safeForOutput('testo è ok'));
    same('?(', Setup\safeForOutput("\xC3\x28"));
});

echo "\nAggiunte della review (backup, conversioni di Bedrock, ambiente)\n";

test('bedrockAltersValue: valori che oscarotero/env trasforma', function (): void {
    foreach (['true', 'FALSE', 'null', '0123', '99999999999999999999', '"x"', "'x'", '"'] as $value) {
        ok(Setup\bedrockAltersValue($value), 'non segnalato: ' . $value);
    }

    foreach (['', 'root', '123', '0', 'p"w', "it's", 'nullo', 'x"'] as $value) {
        ok(!Setup\bedrockAltersValue($value), 'segnalato: ' . $value);
    }
});

test('backupPath: ora UTC con Z e suffisso se il file esiste', function (): void {
    $time = gmmktime(15, 58, 54, 11, 27, 2026);
    same('/p/.env.backup-20261127-155854Z', Setup\backupPath('/p/.env', $time, static fn(string $f): bool => false));

    $taken = ['/p/.env.backup-20261127-155854Z' => true, '/p/.env.backup-20261127-155854Z-2' => true];
    same('/p/.env.backup-20261127-155854Z-3', Setup\backupPath('/p/.env', $time, static fn(string $f): bool => isset($taken[$f])));
});

test('takeEnvVar toglie la variabile dall\'ambiente', function (): void {
    putenv('SETUP_TEST_SECRET=valore');
    $_ENV['SETUP_TEST_SECRET'] = 'valore';
    same('valore', Setup\takeEnvVar('SETUP_TEST_SECRET'));
    same(false, getenv('SETUP_TEST_SECRET'));
    ok(!isset($_ENV['SETUP_TEST_SECRET']), '$_ENV non ripulito');
    same(null, Setup\takeEnvVar('SETUP_TEST_SECRET'));
});

test('.gitignore del repo ignora i temporanei di auth.json e i backup del .env', function (): void {
    $gitignore = (string) file_get_contents(dirname(__DIR__) . '/.gitignore');

    ok(Setup\gitignoreCovers($gitignore, 'auth.json.tmp-abcd1234'), 'auth.json.tmp-…');
    ok(Setup\gitignoreCovers($gitignore, '.env.tmp-abcd1234'), '.env.tmp-…');
    ok(Setup\gitignoreCovers($gitignore, '.env.backup-20261127-155854Z'), '.env.backup-…');
});

echo "\nRunner (smoke test con binari finti)\n";

/**
 * Progetto finto con bin/setup.php, .env.example e .gitignore del repo, un tema
 * minimo e una cartella di binari finti (tests/fixtures/fake-tool.php).
 *
 * @param array<string, mixed> $state stato iniziale dei binari finti
 * @param list<string> $tools binari da mettere nel PATH
 * @param array<string, string> $rename titoli dei passi da rinominare nella copia di Runner.php
 * @return array{dir: string, state: string, bin: string}
 */
function fixture(array $state = [], bool $auth = true, array $tools = ['composer', 'npm', 'node', 'herd', 'wp'], array $rename = []): array
{
    $repo = dirname(__DIR__);
    $runner = (string) file_get_contents($repo . '/bin/setup/Runner.php');

    // Rinomina solo il titolo passato a new Step(…), non altre occorrenze
    // della stringa: un confronto sul titolo nel Runner resterebbe com'è.
    foreach ($rename as $from => $to) {
        $runner = (string) preg_replace('/(new Step\(\s*)' . preg_quote("'{$from}'", '/') . '/', '${1}' . var_export($to, true), $runner, -1, $count);
        ok($count === 1, "titolo da rinominare non trovato in Runner.php: {$from}");
    }

    $files = [
        'bin/setup.php' => (string) file_get_contents($repo . '/bin/setup.php'),
        'bin/setup/functions.php' => (string) file_get_contents($repo . '/bin/setup/functions.php'),
        'bin/setup/Runner.php' => $runner,
        'bin/setup/Step.php' => (string) file_get_contents($repo . '/bin/setup/Step.php'),
        '.env.example' => (string) file_get_contents($repo . '/.env.example'),
        '.gitignore' => (string) file_get_contents($repo . '/.gitignore'),
        'composer.json' => '{}',
        'web/app/themes/sage/package.json' => '{"engines":{"node":"^22.22.2 || ^24.15.0 || >=26"}}',
        'web/app/themes/sage/.nvmrc' => "22\n",
        'web/app/themes/sage/package-lock.json' => '{"packages":{"":{}}}',
        'web/app/themes/sage/composer.json' => '{}',
        'state/state.json' => (string) json_encode($state + ['db' => true]),
    ];

    if ($auth) {
        $files['auth.json'] = Setup\buildAuthJson('chiave-finta', 'https://www.example.com');
    }

    $dir = tempDir($files);
    mkdir($dir . '/fakebin');

    foreach ($tools as $tool) {
        $wrapper = $dir . '/fakebin/' . $tool;
        file_put_contents($wrapper, "#!/bin/sh\nexec " . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/fake-tool.php') . ' ' . $tool . " \"\$@\"\n");
        chmod($wrapper, 0755);
    }

    return ['dir' => $dir, 'state' => $dir . '/state', 'bin' => $dir . '/fakebin'];
}

/**
 * Lancia bin/setup.php nel progetto finto, con stdout e stderr rediretti sullo
 * stesso file (> out 2>&1) e lo stdin da /dev/null.
 *
 * @param array{dir: string, state: string, bin: string} $fx
 * @param list<string> $args
 * @param array<string, string> $env
 * @return array{int, string}
 */
function runSetup(array $fx, array $args, array $env = []): array
{
    $out = $fx['dir'] . '/state/out-' . bin2hex(random_bytes(3)) . '.log';
    $script = 'dir=$1; php=$2; out=$3; shift 3; cd "$dir" && exec "$php" bin/setup.php "$@" < /dev/null > "$out" 2>&1';
    $process = proc_open(
        ['/bin/sh', '-c', $script, 'sh', $fx['dir'], PHP_BINARY, $out, ...$args],
        [],
        $pipes,
        null,
        ['PATH' => $fx['bin'], 'FAKE_STATE' => $fx['state'], 'NO_COLOR' => '1'] + $env,
    );
    $code = proc_close($process);
    $output = (string) file_get_contents($out);

    // SETUP_TEST_VERBOSE=1 mostra l'output di ogni run (utile per il debug).
    if (getenv('SETUP_TEST_VERBOSE') !== false) {
        echo '    $ setup.php ' . implode(' ', $args) . " (exit {$code})\n" . preg_replace('/^/m', '    | ', $output) . "\n";
    }

    return [$code, $output];
}

/**
 * @param array{dir: string, state: string, bin: string} $fx
 * @return array<string, mixed>
 */
function fakeState(array $fx): array
{
    return (array) json_decode((string) file_get_contents($fx['state'] . '/state.json'), true);
}

/**
 * Blocco dello stop dopo un passo non riuscito: dalla riga «✖ Passo non
 * riuscito» alla riga «Risolvi il problema…» esclusa.
 */
function stopBlock(string $out): string
{
    $start = strpos($out, '✖ Passo non riuscito');
    $end = strpos($out, 'Risolvi il problema');

    return $start === false || $end === false ? '(nessuno stop)' : substr($out, $start, $end - $start);
}

$wpFlags = ['--yes', '--name=prova-setup', '--title=Prova', '--admin-email=admin@prova-setup.test'];

// Titoli dei due passi check rinominati nella copia di Runner.php: il
// comportamento deve dipendere dal tipo del passo, non dal titolo.
$checkRenames = [
    'auth.json e .env ignorati da git' => 'Gitignore (titolo rinominato)',
    'Connessione al database' => 'Database (titolo rinominato)',
];

test('--help, flag non validi e assenza di terminale', function (): void {
    $fx = fixture();

    [$code, $out] = runSetup($fx, ['--help']);
    same(0, $code, 'exit di --help');
    ok(str_contains($out, 'Uso:') && str_contains($out, 'SETUP_ACF_KEY=… php bin/setup.php --yes'), 'aiuto incompleto');

    [$code, $out] = runSetup($fx, ['--bogus']);
    same(2, $code, 'exit con flag sconosciuto');
    ok(str_contains($out, 'Opzione sconosciuta'), $out);

    [$code, $out] = runSetup($fx, []);
    same(2, $code, 'exit senza terminale e senza --yes');
    ok(str_contains($out, 'Nessun terminale interattivo'), $out);
});

test('Node troppo vecchio e strumenti mancanti: exit 1 con messaggio chiaro', function (): void {
    [$code, $out] = runSetup(fixture(['node' => 'v20.19.0']), ['--dry-run']);
    same(1, $code, 'exit con Node vecchio');
    ok(str_contains($out, 'non soddisfa engines') && str_contains($out, 'nvm install'), $out);

    [$code, $out] = runSetup(fixture([], true, ['npm', 'node', 'herd', 'wp']), ['--dry-run']);
    same(1, $code, 'exit senza composer');
    ok(str_contains($out, 'Composer (incluso in Herd) non trovato'), $out);
});

test('dry-run senza auth.json né chiave ACF: piano con segnaposto, nessun file scritto', function (): void {
    $fx = fixture([], false);
    [$code, $out] = runSetup($fx, ['--dry-run', '--yes', '--name=prova-setup']);

    same(0, $code, $out);
    ok(str_contains($out, 'Passi (dry-run)') && str_contains($out, 'segnaposto'), $out);
    ok(!is_file($fx['dir'] . '/.env') && !is_file($fx['dir'] . '/auth.json'), 'file scritti in dry-run');
    ok(!str_contains((string) @file_get_contents($fx['state'] . '/calls.log'), 'wp '), 'wp eseguito in dry-run');
});

test('ACF che fallisce dopo l\'install: password mostrata subito, una volta; la ripresa la segnala persa', function () use ($wpFlags): void {
    $fx = fixture(['acf_missing' => true], false);
    $env = ['SETUP_DB_PASSWORD' => "p'w\$x #1", 'SETUP_ACF_KEY' => 'chiave-segreta-finta'];
    [$code, $out] = runSetup($fx, [...$wpFlags, '--acf-url=https://www.example.com'], $env);
    $password = (string) (fakeState($fx)['password'] ?? '');

    same(1, $code, $out);
    same(24, strlen($password), 'password generata');
    same(1, substr_count($out, $password), 'la password deve comparire una volta');
    ok(str_contains($out, 'Password: ' . $password), 'credenziali non mostrate dopo l\'install');
    ok(str_contains($out, "--admin_password='********'"), 'eco di WP-CLI non oscurato');
    ok(str_contains($out, 'Salvala prima di rilanciare') && str_contains($out, 'wp user reset-password admin --show-password'), 'promemoria assente');
    ok(!str_contains($out, 'chiave-segreta-finta') && !str_contains($out, "p'w"), 'segreto nell\'output');
    ok(!str_contains((string) file_get_contents($fx['state'] . '/calls.log'), '[SEGRETO-IN-ENV]'), 'segreti ereditati dai processi figli');
    same(0600, fileperms($fx['dir'] . '/.env') & 0777, 'permessi del .env');
    same(0600, fileperms($fx['dir'] . '/auth.json') & 0777, 'permessi di auth.json');

    // Redirezione > out 2>&1: le righe dello script, dei figli e degli errori restano in ordine.
    $start = strpos($out, '[4/15] composer install (root)…');
    $child = strpos($out, 'composer: avviso su stderr');
    $end = strpos($out, '[4/15] composer install (root): fatto');
    ok($start !== false && $child !== false && $end !== false && $start < $child && $child < $end, 'ordine dell\'output rediretto');
    ok(str_contains($out, "Error: The 'advanced-custom-fields-pro' plugin could not be found.") && str_contains($out, 'Passo non riuscito: ACF Pro attivo.'), 'errore perso nel file');

    $state = fakeState($fx);
    $state['acf_missing'] = false;
    file_put_contents($fx['state'] . '/state.json', json_encode($state));
    [$code, $out] = runSetup($fx, ['--yes']);

    same(0, $code, $out);
    ok(str_contains($out, 'ACF Pro attivo: fatto'), 'ACF non attivato alla ripresa');
    ok(str_contains($out, 'Lingua del sito: saltato (it_IT'), 'lingua non verificata');
    ok(!str_contains($out, $password), 'password ristampata alla ripresa');
    ok(str_contains($out, 'wp user reset-password <utente> --show-password'), 'suggerimento per la password persa');
});

test('lingua che fallisce: la ripresa suggerisce --locale e con il flag la completa', function () use ($wpFlags): void {
    $fx = fixture(['fail_language' => true, 'acf' => true]);
    [$code, $out] = runSetup($fx, [...$wpFlags, '--locale=it_IT']);

    same(1, $code, $out);
    ok(str_contains($out, 'Passo non riuscito: Lingua del sito.') && str_contains($out, 'rilancia «php bin/setup.php --locale=it_IT»'), $out);

    $state = fakeState($fx);
    $state['fail_language'] = false;
    file_put_contents($fx['state'] . '/state.json', json_encode($state));

    [$code, $out] = runSetup($fx, ['--yes']);
    same(0, $code, $out);
    ok(str_contains($out, 'Il sito è in en_US') && str_contains($out, '--locale=it_IT'), 'nessun avviso sulla lingua');
    ok(str_contains($out, 'Permalink /%postname%/: fatto'), 'permalink non verificati dopo l\'errore');

    [$code, $out] = runSetup($fx, ['--yes', '--locale=it_IT']);
    same(0, $code, $out);
    ok(str_contains($out, 'Lingua del sito: fatto'), $out);
    same('it_IT', fakeState($fx)['wplang'] ?? null);
});

test('tutto già fatto: i passi check stampano ok, gli altri saltato; il dry-run verifica con wp solo i passi WordPress', function () use ($wpFlags, $checkRenames): void {
    $fx = fixture(['acf' => true], true, rename: $checkRenames);
    [$code, $out] = runSetup($fx, $wpFlags);
    same(0, $code, $out);

    // Secondo run: .env e auth.json tenuti, vendor e node_modules allineati,
    // build presente, sito Herd collegato e sicuro, WordPress installato,
    // lingua, tema, permalink e ACF già a posto.
    [$code, $out] = runSetup($fx, ['--yes']);
    same(0, $code, $out);
    preg_match_all('/^\[\d+\/\d+\] (.+)…$/mu', $out, $started);
    same([], $started[1], 'passi avviati invece di saltati o verificati');

    preg_match_all('/^\[(\d+)\/(\d+)\] .+?: (\w+)/mu', $out, $lines, PREG_SET_ORDER);
    same(15, count($lines), 'righe di stato dei passi');

    foreach ($lines as [$line, $n, $total, $status]) {
        same('15', $total, $line);
        same(in_array((int) $n, [3, 10], true) ? 'ok' : 'saltato', $status, $line);
    }

    // Dry-run: «da verificare con wp» per i passi WordPress (10–15) e solo per quelli.
    $callsBefore = strlen((string) file_get_contents($fx['state'] . '/calls.log'));
    [$code, $out] = runSetup($fx, ['--dry-run', '--yes']);
    same(0, $code, $out);
    preg_match_all('/^\s+(\d+)\. .+?: (salto \(.*\)|da eseguire|da verificare con wp)$/mu', $out, $plan, PREG_SET_ORDER);
    same(15, count($plan), 'righe del piano');

    foreach ($plan as [$line, $n, $label]) {
        ok(((int) $n >= 10) === ($label === 'da verificare con wp'), "passo WordPress riconosciuto male: {$line}");
    }

    ok(!str_contains(substr((string) file_get_contents($fx['state'] . '/calls.log'), $callsBefore), 'wp '), 'wp eseguito in dry-run');
});

test('passi check che falliscono: stop con il titolo del passo e il suggerimento, una volta', function () use ($wpFlags, $checkRenames): void {
    $fx = fixture([], true, rename: $checkRenames);
    file_put_contents($fx['dir'] . '/.gitignore', "vendor/\n");
    [$code, $out] = runSetup($fx, $wpFlags);
    $hint = 'auth.json non risulta in .gitignore: aggiungilo prima di continuare, contiene credenziali.';

    same(1, $code, 'exit del gitignore');
    same("✖ Passo non riuscito: Gitignore (titolo rinominato).\n{$hint}\n\n", stopBlock($out), 'stop del gitignore');
    same(1, substr_count($out, $hint), 'suggerimento del gitignore');

    $fx = fixture(['db' => false], true, rename: $checkRenames);
    [$code, $out] = runSetup($fx, $wpFlags);
    $hint = "WordPress non raggiunge il database «prova_setup».\n"
        . "Crea il database (es. con Sequel Ace: nome «prova_setup», codifica utf8mb4), controlla DB_USER, DB_PASSWORD e DB_HOST nel .env, poi rilancia.\n"
        . 'Per fermarti qui e installare WordPress dopo, rilancia con --skip-wp.';

    same(1, $code, 'exit del database');
    ok(str_contains($out, "[9/15] HTTPS per prova-setup.test: fatto\n\n✖ Passo non riuscito:"), 'lo stop deve seguire il passo 9');
    same("✖ Passo non riuscito: Database (titolo rinominato).\n{$hint}\n\n", stopBlock($out), 'stop del database');
    same(1, substr_count($out, 'WordPress non raggiunge il database'), 'suggerimento del database');
});

test('.env tenuto: i flag del .env vengono segnalati come ignorati', function (): void {
    $fx = fixture();
    runSetup($fx, ['--yes', '--skip-wp', '--name=prova-setup']);
    [$code, $out] = runSetup($fx, ['--yes', '--skip-wp', '--db-name=altro', '--env=staging']);

    same(0, $code, $out);
    ok(str_contains($out, 'Ignorati perché il .env esistente viene tenuto: --env, --db-name'), $out);
});

test('--overwrite-env due volte nello stesso secondo: due backup distinti con permessi 600', function (): void {
    $fx = fixture();
    runSetup($fx, ['--yes', '--skip-wp', '--name=prova-setup']);
    runSetup($fx, ['--yes', '--skip-wp', '--overwrite-env', '--name=prova-setup']);
    runSetup($fx, ['--yes', '--skip-wp', '--overwrite-env', '--name=prova-setup']);
    $backups = glob($fx['dir'] . '/.env.backup-*') ?: [];

    same(2, count($backups), 'numero di backup');

    foreach ($backups as $backup) {
        ok(preg_match('/\.env\.backup-\d{8}-\d{6}Z(-\d+)?$/', $backup) === 1, 'nome del backup: ' . basename($backup));
        same(0600, fileperms($backup) & 0777, 'permessi del backup');
    }
});

echo "\n" . ($failures === 0 ? "OK: {$passed} test superati\n" : "FALLITI: {$failures} su " . ($passed + $failures) . "\n");

exit($failures === 0 ? 0 : 1);
