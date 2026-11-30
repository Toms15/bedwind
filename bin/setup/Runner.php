<?php

/**
 * Esecuzione del setup guidato: domande, scrittura di .env e auth.json, comandi
 * esterni e riepilogo. La logica pura (validazioni, escape, rilevamento dei
 * passi) sta in functions.php.
 */

declare(strict_types=1);

namespace Bedwind\Setup;

use RuntimeException;
use Throwable;

final class Runner
{
    /** @var array<string, string|bool> */
    private array $options;

    private bool $dryRun;

    private bool $interactive;

    private bool $color;

    private string $themeDir;

    /** @var list<string> prefisso del comando WP-CLI (wp o vendor/bin/wp) */
    private array $wp = [];

    /** Risposte per il .env, o null se il .env esistente viene tenuto. @var array{domain: string, env: string, db_name: string, db_user: string, db_password: string, db_host: string}|null */
    private ?array $envAnswers = null;

    /** @var array{key: string, url: string}|null credenziali ACF da scrivere, o null */
    private ?array $acf = null;

    private bool $acfFromComposerAuth = false;

    private string $domain = '';

    private string $dbName = '';

    /** Dati per il riepilogo finale. */
    private ?string $adminUser = null;

    private ?string $adminPassword = null;

    private bool $wpInstalledNow = false;

    private ?string $sttyState = null;

    private ?string $locale = null;

    /** Vero quando la lingua del sito è stata verificata o impostata in questo run. */
    private bool $languageSet = false;

    /** Segreti letti da SETUP_DB_PASSWORD e SETUP_ACF_KEY (tolti dall'ambiente). */
    private ?string $envDbPassword;

    private ?string $envAcfKey;

    public function __construct(private readonly string $root, array $argv)
    {
        // Le variabili con i segreti si leggono subito e si tolgono
        // dall'ambiente, così i processi figli (composer, npm, wp…) non le ereditano.
        $this->envDbPassword = takeEnvVar('SETUP_DB_PASSWORD');
        $this->envAcfKey = takeEnvVar('SETUP_ACF_KEY');

        $parsed = parseArgs($argv);
        $this->options = $parsed['options'];
        $this->themeDir = $root . '/web/app/themes/' . THEME;
        $this->dryRun = !empty($this->options['dry_run']);
        $this->interactive = empty($this->options['yes']) && stream_isatty(STDIN);
        $this->color = empty($this->options['no_color'])
            && getenv('NO_COLOR') === false
            && stream_isatty(STDOUT);

        if ($parsed['errors'] !== []) {
            foreach ($parsed['errors'] as $error) {
                $this->error($error);
            }

            throw new SetupAborted(2);
        }
    }

    public function run(): int
    {
        if (!empty($this->options['help'])) {
            $this->line(self::help());

            return 0;
        }

        if (!$this->interactive && empty($this->options['yes']) && !$this->dryRun) {
            $this->error('Nessun terminale interattivo: passa --yes (con i valori come flag) oppure --dry-run. Vedi --help.');

            return 2;
        }

        $this->title('Setup del progetto' . ($this->dryRun ? ' (dry-run: nessun file scritto, solo controlli in sola lettura)' : ''));

        try {
            $this->checkRequirements();
            $this->configureEnv();
            $this->configureAuth();

            if ($this->dryRun) {
                $this->printPlan();

                return 0;
            }

            if ($this->interactive && !$this->confirm('Procedo con il setup?', true)) {
                $this->line('Nessuna modifica: setup annullato.');

                return 1;
            }

            $this->runSteps();
            $this->printSummary();
        } catch (SetupAborted $aborted) {
            return $aborted->exitCode;
        } finally {
            $this->restoreEcho();
        }

        return 0;
    }

    public static function help(): string
    {
        return <<<'TXT'
            Setup guidato del progetto: .env, auth.json di ACF Pro, dipendenze, build
            del tema, sito Herd con HTTPS e installazione di WordPress.

            Uso:
              php bin/setup.php [opzioni]

            Lo script è rilanciabile: i passi già fatti vengono saltati e .env e
            auth.json non vengono sovrascritti senza conferma. Il database va creato
            a mano (es. con Sequel Ace): se non è raggiungibile lo script si ferma
            prima di installare WordPress e spiega come proseguire.

            Opzioni:
              -h, --help            Mostra questo aiuto
                  --dry-run         Mostra cosa farebbe, senza scrivere file né eseguire comandi
              -y, --yes             Nessuna domanda: usa i flag e i default (serve senza terminale)
                  --name=NOME       Sito Herd, servito su https://NOME.test (a-z, 0-9, -)
                  --env=AMBIENTE    WP_ENV: development (default), staging, production
                  --db-name=NOME    Database (default: NOME con _ al posto di -)
                  --db-user=UTENTE  Utente del database (default: root)
                  --db-password=PW  Password del database (default: vuota; meglio SETUP_DB_PASSWORD)
                  --db-host=HOST    Host del database (default: localhost)
                  --acf-key=CHIAVE  Chiave di licenza ACF Pro (per auth.json; meglio SETUP_ACF_KEY)
                  --acf-url=URL     URL del sito per cui la licenza è attivata
                  --keep-env        Tieni il .env esistente (default con --yes)
                  --overwrite-env   Sostituisci il .env esistente (il vecchio viene salvato in .env.backup-…)
                  --keep-auth       Tieni l'auth.json esistente (default con --yes)
                  --overwrite-auth  Sostituisci le credenziali ACF in auth.json
                  --locale=LINGUA   Lingua del sito: it_IT (default) o en_US
                  --title=TITOLO    Titolo del sito (default: dal nome)
                  --admin-user=U    Username admin (default: admin)
                  --admin-email=E   Email admin (default: admin@NOME.test)
                  --skip-wp         Salta i passi di WordPress (database, installazione, tema, ACF)
                  --no-color        Output senza colori (anche con NO_COLOR)

            Le password passate come flag restano nella cronologia della shell e
            compaiono nella lista dei processi: usa invece le variabili d'ambiente
            SETUP_DB_PASSWORD e SETUP_ACF_KEY (lo script le toglie dall'ambiente
            prima di avviare altri comandi).

            Esempio senza domande:
              SETUP_ACF_KEY=… php bin/setup.php --yes --name=project-name \
                --db-name=project_name --acf-url=https://www.example.com --title="Project name"
            TXT;
    }

    // -----------------------------------------------------------------------
    // Controlli iniziali
    // -----------------------------------------------------------------------

    private function checkRequirements(): void
    {
        $this->section('Controlli');
        $errors = [];
        $path = (string) getenv('PATH');

        if (PHP_VERSION_ID < 80300) {
            $this->warn('PHP ' . PHP_VERSION . ': il composer install completo della root richiede PHP 8.3 (Pint). Usa il PHP di Herd 8.3 o successivo.');
        } else {
            $this->ok('PHP ' . PHP_VERSION);
        }

        foreach (['composer' => 'Composer (incluso in Herd)', 'npm' => 'npm (con Node, es. tramite nvm)', 'herd' => 'Laravel Herd'] as $tool => $label) {
            if (findExecutable($tool, $path) === null) {
                $errors[] = "{$label} non trovato nel PATH: installalo e rilancia lo script.";
            } else {
                $this->ok("{$tool} trovato");
            }
        }

        if (findExecutable('node', $path) === null) {
            $errors[] = 'Node.js non trovato nel PATH: installalo con nvm (in web/app/themes/sage: nvm install).';
        } else {
            $this->checkNodeVersion($errors);
        }

        $wp = findExecutable('wp', $path);

        if ($wp !== null) {
            $this->wp = ['wp'];
            $this->ok('WP-CLI trovato');
        } elseif (is_file($this->root . '/vendor/bin/wp')) {
            $this->wp = [$this->root . '/vendor/bin/wp'];
            $this->ok('WP-CLI: uso vendor/bin/wp');
        } elseif (empty($this->options['skip_wp'])) {
            // vendor/bin/wp esiste solo se il progetto richiede wp-cli/wp-cli-bundle
            // con Composer (oggi no): di solito serve il wp globale.
            $this->warn('WP-CLI (wp) non trovato: serve per installare WordPress. Installalo (https://wp-cli.org) oppure rilancia con --skip-wp.');
        }

        foreach (['.env.example', 'composer.json', 'web/app/themes/' . THEME . '/package.json'] as $file) {
            if (!is_file($this->root . '/' . $file)) {
                $errors[] = "{$file} non trovato: lancia lo script dalla root del progetto (php bin/setup.php).";
            }
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            throw new SetupAborted(1);
        }
    }

    /**
     * @param list<string> $errors
     */
    private function checkNodeVersion(array &$errors): void
    {
        $package = json_decode((string) @file_get_contents($this->themeDir . '/package.json'), true);
        $range = is_array($package) ? (string) ($package['engines']['node'] ?? '') : '';
        $nvmrc = trim((string) @file_get_contents($this->themeDir . '/.nvmrc'));
        [$code, $out] = $this->capture(['node', '-v']);
        $version = trim($out);

        if ($code !== 0 || parseVersion($version) === null) {
            $errors[] = 'Impossibile leggere la versione di Node (node -v).';

            return;
        }

        $hint = 'in web/app/themes/' . THEME . ' esegui nvm install' . ($nvmrc !== '' ? " (legge .nvmrc: {$nvmrc})" : '') . ', poi rilancia lo script.';

        if ($range !== '' && !satisfiesRange($version, $range)) {
            $errors[] = 'Node ' . safeForOutput($version) . ' non soddisfa engines «' . safeForOutput($range) . "»: {$hint}";

            return;
        }

        if ($range === '' && $nvmrc !== '' && parseVersion($nvmrc) !== null && parseVersion($nvmrc)[0] !== parseVersion($version)[0]) {
            $this->warn('Node ' . safeForOutput($version) . " diverso da .nvmrc ({$nvmrc}): {$hint}");

            return;
        }

        $this->ok('Node ' . safeForOutput($version) . ($range !== '' ? ' (engines ' . safeForOutput($range) . ')' : ''));
    }

    // -----------------------------------------------------------------------
    // Configurazione: .env e auth.json
    // -----------------------------------------------------------------------

    private function configureEnv(): void
    {
        $this->section('Configurazione (.env)');
        $envFile = $this->root . '/.env';

        if (is_file($envFile)) {
            $keep = match (true) {
                !empty($this->options['overwrite_env']) => false,
                !empty($this->options['keep_env']) || !$this->interactive => true,
                default => $this->confirm('Il file .env esiste già. Lo tengo?', true),
            };

            if ($keep) {
                $this->warnIgnoredEnvFlags();
                $content = (string) file_get_contents($envFile);
                $this->dbName = (string) parseEnvValue($content, 'DB_NAME');
                $home = parseEnvValue($content, 'WP_HOME');
                $domain = domainFromHome($home);
                $this->ok('.env esistente: lo tengo' . ($domain !== null ? " (WP_HOME = https://{$domain}.test)" : ''));

                if ($domain === null) {
                    $this->warn('WP_HOME nel .env non ha la forma https://<nome>.test: indica il nome del sito Herd.');
                    $domain = $this->askValidated('Nome del sito Herd', $this->opt('name'), suggestDomain(basename($this->root)), validateDomain(...), normalizeDomain(...));
                }

                $this->domain = $domain;

                return;
            }
        }

        $domain = $this->askValidated(
            'Nome del sito Herd (https://<nome>.test)',
            $this->opt('name'),
            suggestDomain(basename($this->root)),
            validateDomain(...),
            normalizeDomain(...),
        );
        $env = $this->askValidated('Ambiente (development, staging, production)', $this->opt('env'), 'development', validateEnvironment(...));
        $dbName = $this->askValidated('Nome del database', $this->opt('db_name'), suggestDbName($domain), validateDbName(...));
        $dbUser = $this->askValidated('Utente del database', $this->opt('db_user'), 'root', validateDbUser(...));
        $dbPassword = $this->askSecretValidated('Password del database (invio = vuota)', $this->opt('db_password') ?? $this->envDbPassword, true, validatePassword(...));
        $dbHost = $this->askValidated('Host del database', $this->opt('db_host'), 'localhost', validateDbHost(...));

        foreach (['nome del database' => $dbName, 'utente del database' => $dbUser, 'password del database' => $dbPassword] as $what => $value) {
            if (bedrockAltersValue($value)) {
                $this->warn("Il valore indicato come {$what} viene trasformato da config/application.php (oscarotero/env: true/false/null, numeri con zeri iniziali, virgolette ai lati): WordPress riceverà un valore diverso. Se puoi, cambialo.");
            }
        }

        $this->domain = $domain;
        $this->dbName = $dbName;
        $this->envAnswers = [
            'domain' => $domain,
            'env' => $env,
            'db_name' => $dbName,
            'db_user' => $dbUser,
            'db_password' => $dbPassword,
            'db_host' => $dbHost,
        ];
    }

    /**
     * Con un .env tenuto i flag del .env non hanno effetto: lo dice invece di
     * ignorarli in silenzio.
     */
    private function warnIgnoredEnvFlags(): void
    {
        $flags = [];

        foreach (['env' => 'env', 'db_name' => 'db-name', 'db_user' => 'db-user', 'db_password' => 'db-password', 'db_host' => 'db-host'] as $key => $flag) {
            if ($this->opt($key) !== null) {
                $flags[] = '--' . $flag;
            }
        }

        if ($this->envDbPassword !== null) {
            $flags[] = 'SETUP_DB_PASSWORD';
        }

        if ($this->opt('name') !== null) {
            $flags[] = '--name (usato solo se WP_HOME non è https://<nome>.test)';
        }

        if ($flags !== []) {
            $this->warn('Ignorati perché il .env esistente viene tenuto: ' . implode(', ', $flags) . '. Per riscriverlo usa --overwrite-env.');
        }
    }

    private function configureAuth(): void
    {
        $this->section('Credenziali ACF Pro (auth.json)');
        $authFile = $this->root . '/auth.json';

        if (is_file($authFile)) {
            $keep = match (true) {
                !empty($this->options['overwrite_auth']) => false,
                !empty($this->options['keep_auth']) || !$this->interactive => true,
                default => $this->confirm('auth.json esiste già. Lo tengo?', true),
            };

            if ($keep) {
                $this->ok('auth.json esistente: lo tengo');

                return;
            }
        } elseif (authHasAcf($this->envVar('COMPOSER_AUTH')) && $this->opt('acf_key') === null) {
            $this->acfFromComposerAuth = true;
            $this->ok('Credenziali ACF Pro trovate in COMPOSER_AUTH: auth.json non serve');

            return;
        }

        $key = $this->askSecretValidated('Chiave di licenza ACF Pro', $this->opt('acf_key') ?? $this->envAcfKey, false, validateAcfKey(...));
        $url = $this->askValidated('URL del sito per cui la licenza è attivata', $this->opt('acf_url'), null, validateUrl(...));
        $this->acf = ['key' => $key, 'url' => $url];
    }

    // -----------------------------------------------------------------------
    // Piano (dry-run) ed esecuzione
    // -----------------------------------------------------------------------

    /**
     * Passi in ordine. Il Runner decide come eseguirli e mostrarli da kind e
     * wp, mai dal titolo (vedi Step).
     *
     * @return list<Step>
     */
    private function steps(): array
    {
        $root = $this->root;
        $theme = $this->themeDir;
        $domain = $this->domain;

        $steps = [
            new Step(
                'Scrittura del .env',
                fn() => $this->envAnswers === null ? 'tenuto quello esistente' : false,
                fn() => $this->writeEnv(),
                'scrive .env da .env.example (DB_*, WP_ENV, WP_HOME, salt nuovi)' . (is_file($root . '/.env') ? '; il .env attuale viene salvato in .env.backup-…' : ''),
            ),
            new Step(
                'Scrittura di auth.json',
                fn() => $this->acf === null ? ($this->acfFromComposerAuth ? 'credenziali da COMPOSER_AUTH' : 'tenuto quello esistente') : false,
                fn() => $this->writeAuth(),
                'scrive auth.json (permessi 600) con le credenziali ACF Pro',
            ),
            new Step(
                'auth.json e .env ignorati da git',
                fn() => false,
                fn() => $this->checkGitignore(),
                'verifica con git check-ignore',
                kind: StepKind::Check,
            ),
            new Step(
                'composer install (root)',
                fn() => composerInstalled($root) ? 'vendor allineato al composer.lock' : false,
                fn() => $this->exec(composerInstallCommand(), $root),
                formatCommand(composerInstallCommand()),
            ),
            new Step(
                'composer install (tema)',
                fn() => composerInstalled($theme) ? 'vendor allineato al composer.lock' : false,
                fn() => $this->exec(composerInstallCommand(), $theme),
                'cd web/app/themes/' . THEME . ' && ' . formatCommand(composerInstallCommand()),
            ),
            new Step(
                'npm ci (tema)',
                fn() => npmInstalled($theme) ? 'node_modules allineato al package-lock.json' : false,
                fn() => $this->exec(npmCiCommand(), $theme),
                'cd web/app/themes/' . THEME . ' && ' . formatCommand(npmCiCommand()),
            ),
            new Step(
                'Build del tema',
                fn() => buildPresent($theme) ? 'public/build presente; npm run build per rifarla' : false,
                fn() => $this->exec(npmBuildCommand(), $theme),
                'cd web/app/themes/' . THEME . ' && ' . formatCommand(npmBuildCommand()),
            ),
            new Step(
                "Sito Herd {$domain}.test",
                fn() => in_array($this->herdState(), ['linked', 'secured'], true) ? 'già collegato' : false,
                fn() => $this->exec(herdLinkCommand($domain), $root),
                formatCommand(herdLinkCommand($domain)),
            ),
            new Step(
                "HTTPS per {$domain}.test",
                fn() => $this->herdState() === 'secured' ? 'certificato già presente' : false,
                fn() => $this->exec(herdSecureCommand($domain), $root),
                formatCommand(herdSecureCommand($domain)),
            ),
        ];

        if (!empty($this->options['skip_wp'])) {
            return $steps;
        }

        return [
            ...$steps,
            new Step(
                'Connessione al database',
                fn() => false,
                fn() => $this->checkDatabase(),
                'wp db check (se fallisce: crea il database e rilancia)',
                kind: StepKind::Check,
                wp: true,
            ),
            new Step(
                'Installazione di WordPress',
                fn() => $this->wpOk(['core', 'is-installed']) ? 'WordPress è già installato' : false,
                fn() => $this->installWordPress(),
                'wp core install (titolo, admin, password generata) se wp core is-installed fallisce',
                wp: true,
            ),
            new Step(
                'Lingua del sito',
                fn() => $this->languageDone(),
                fn() => $this->switchLanguage(),
                'wp language core install + wp site switch-language (it_IT o en_US)',
                wp: true,
            ),
            new Step(
                'Tema ' . THEME . ' attivo',
                fn() => $this->wpOk(['theme', 'is-active', THEME]) ? 'già attivo' : false,
                fn() => $this->wpRun(['theme', 'activate', THEME]),
                'wp theme activate ' . THEME,
                wp: true,
            ),
            new Step(
                'Permalink ' . PERMALINK_STRUCTURE,
                fn() => $this->permalinkDone(),
                fn() => $this->wpRun(['rewrite', 'structure', PERMALINK_STRUCTURE]),
                "wp rewrite structure '" . PERMALINK_STRUCTURE . "' (solo se non è impostata una struttura)",
                wp: true,
            ),
            new Step(
                'ACF Pro attivo',
                fn() => $this->wpOk(['plugin', 'is-active', ACF_PLUGIN]) ? 'già attivo' : false,
                fn() => $this->wpRun(['plugin', 'activate', ACF_PLUGIN]),
                'wp plugin activate ' . ACF_PLUGIN,
                wp: true,
            ),
        ];
    }

    private function printPlan(): void
    {
        $this->section('Passi (dry-run)');
        $n = 0;

        foreach ($this->steps() as $step) {
            $n++;

            // In dry-run i passi di WordPress non vengono verificati: wp carica
            // WordPress, che può scrivere nel database. Gli altri controlli
            // leggono solo file e herd links.
            try {
                $state = $step->wp ? false : ($step->done)();
            } catch (Throwable $e) {
                $state = false;
                $this->warn(safeForOutput($e->getMessage()));
            }

            $label = is_string($state) ? $this->paint('2', "salto ({$state})") : $this->paint('33', $step->wp ? 'da verificare con wp' : 'da eseguire');
            $this->line(sprintf('  %2d. %s: %s', $n, $step->title, $label));
            $this->line('      ' . $this->paint('2', $step->description));
        }

        if ($this->envAnswers !== null) {
            $this->line('');
            $this->line('Valori del .env (le password e i salt non vengono mostrati):');

            foreach (envValues($this->envAnswers, array_fill_keys(SALT_KEYS, '')) as $key => $value) {
                $shown = in_array($key, SECRET_ENV_KEYS, true) ? '(nascosto)' : safeForOutput($value);
                $this->line("  {$key} = {$shown}");
            }
        }

        $this->line('');
        $this->line('Dry-run: nessun file scritto e nessun comando eseguito (solo node -v e herd links --json, in sola lettura). Rilancia senza --dry-run per procedere.');
    }

    private function runSteps(): void
    {
        $steps = $this->steps();
        $total = count($steps);

        foreach ($steps as $i => $step) {
            $prefix = sprintf('[%d/%d] %s', $i + 1, $total, $step->title);

            try {
                $state = ($step->done)();

                if (is_string($state)) {
                    $this->line($prefix . ': ' . $this->paint('2', "saltato ({$state})"));
                    continue;
                }

                // I passi di sola verifica (gitignore, database) non hanno un «già fatto».
                $check = $step->kind === StepKind::Check;

                if (!$check) {
                    $this->line($this->paint('1', $prefix . '…'));
                }

                ($step->run)();
                $this->line($prefix . ': ' . $this->paint('32', $check ? 'ok' : 'fatto'));
            } catch (SetupAborted $aborted) {
                throw $aborted;
            } catch (StepFailed $failed) {
                $this->stop($step->title, $failed->hint);
            } catch (Throwable $e) {
                $this->error(safeForOutput($e->getMessage()));
                $this->stop($step->title);
            }
        }
    }

    /**
     * Ferma lo script dopo un passo non riuscito, con l'istruzione per riprendere.
     */
    private function stop(string $title, ?string $hint = null): never
    {
        $this->line('');
        $this->error("Passo non riuscito: {$title}.");

        if ($hint !== null) {
            $this->line($hint);
        }

        if ($this->adminPassword !== null && $this->adminUser !== null) {
            $this->line('');
            $this->warn('WordPress è installato: la password dell\'admin «' . $this->adminUser . '» è quella mostrata sopra, subito dopo l\'installazione. Salvala prima di rilanciare: non verrà mostrata di nuovo (se l\'hai persa: wp user reset-password ' . $this->adminUser . ' --show-password).');
        }

        // Su un sito installato in un run precedente la lingua non viene cambiata
        // senza --locale: se l'installazione è di questo run, va ripetuta.
        $resume = 'php bin/setup.php';

        if ($this->wpInstalledNow && !$this->languageSet && $this->locale !== null) {
            $resume .= ' --locale=' . $this->locale;
        }

        $this->line('');
        $this->line("Risolvi il problema e rilancia «{$resume}»: i passi già completati verranno saltati (rispondi «sì» per tenere .env e auth.json).");

        throw new SetupAborted(1);
    }

    // -----------------------------------------------------------------------
    // Azioni
    // -----------------------------------------------------------------------

    private function writeEnv(): void
    {
        assert($this->envAnswers !== null);
        $envFile = $this->root . '/.env';
        $template = (string) file_get_contents($this->root . '/.env.example');
        $content = buildEnv($template, envValues($this->envAnswers, generateSalts()));

        if (is_file($envFile)) {
            $backup = backupPath($envFile, time(), is_file(...));
            $previous = umask(0077);

            try {
                // Con umask 077 la copia nasce già con permessi 600.
                $copied = copy($envFile, $backup);
            } finally {
                umask($previous);
            }

            if (!$copied) {
                throw new RuntimeException('Impossibile salvare il .env esistente in ' . basename($backup) . '.');
            }

            chmod($backup, 0600);
            $this->line('  Il .env precedente è in ' . basename($backup));
        }

        $this->writePrivateFile($envFile, $content);
    }

    private function writeAuth(): void
    {
        assert($this->acf !== null);
        $authFile = $this->root . '/auth.json';
        $existing = is_file($authFile) ? (string) file_get_contents($authFile) : null;

        $this->writePrivateFile($authFile, buildAuthJson($this->acf['key'], $this->acf['url'], $existing));
    }

    /**
     * Scrive un file con permessi 600: prima un file temporaneo nella stessa
     * cartella (creato già con 600), poi rename atomico.
     */
    private function writePrivateFile(string $file, string $content): void
    {
        $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
        $previous = umask(0077);

        try {
            if (file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)) {
                throw new RuntimeException('Impossibile scrivere ' . basename($file) . '.');
            }
        } finally {
            umask($previous);
        }

        chmod($tmp, 0600);

        if (!rename($tmp, $file)) {
            @unlink($tmp);

            throw new RuntimeException('Impossibile scrivere ' . basename($file) . '.');
        }

        chmod($file, 0600);
    }

    private function checkGitignore(): void
    {
        foreach (['auth.json', '.env'] as $file) {
            $ignored = null;

            if (is_dir($this->root . '/.git') && findExecutable('git', (string) getenv('PATH')) !== null) {
                [$code] = $this->capture(['git', 'check-ignore', '-q', '--', $file], $this->root);
                $ignored = $code === 0 ? true : ($code === 1 ? false : null);
            }

            if ($ignored === null) {
                $ignored = gitignoreCovers((string) @file_get_contents($this->root . '/.gitignore'), $file);
            }

            if (!$ignored) {
                throw new StepFailed("{$file} non risulta in .gitignore: aggiungilo prima di continuare, contiene credenziali.");
            }
        }

        if (is_file($this->root . '/auth.json') && (fileperms($this->root . '/auth.json') & 0077) !== 0) {
            chmod($this->root . '/auth.json', 0600);
            $this->line('  Permessi di auth.json portati a 600');
        }
    }

    private function herdState(): string
    {
        [$code, $out] = $this->capture(['herd', 'links', '--json']);

        if ($code !== 0) {
            throw new RuntimeException('herd links non risponde: Herd è avviato?');
        }

        $state = herdState(parseHerdLinks($out), $this->domain, $this->root);

        if ($state === 'conflict') {
            $links = parseHerdLinks($out);

            throw new RuntimeException("Il sito {$this->domain}.test è già collegato a un'altra cartella (" . safeForOutput($links[$this->domain]['path']) . '): scegli un altro nome o scollegalo con herd unlink ' . $this->domain . '.');
        }

        return $state;
    }

    private function resolveWp(): void
    {
        if ($this->wp !== []) {
            return;
        }

        if (is_file($this->root . '/vendor/bin/wp')) {
            $this->wp = [$this->root . '/vendor/bin/wp'];

            return;
        }

        $this->stop('WP-CLI', 'WP-CLI (wp) non trovato: installalo da https://wp-cli.org, oppure rilancia con --skip-wp e installa WordPress a mano (README, «Installare WordPress»).');
    }

    private function checkDatabase(): void
    {
        $this->resolveWp();
        [$code, $out, $err] = $this->capture(wpCommand($this->wp, ['db', 'check', '--quiet']), $this->root);

        if ($code === 0) {
            return;
        }

        $name = $this->dbName !== '' ? safeForOutput($this->dbName) : '(DB_NAME del .env)';
        $detail = stripPhpNotices($err . "\n" . $out);

        throw new StepFailed(
            "WordPress non raggiunge il database «{$name}».\n"
            . ($detail !== '' ? '  ' . safeForOutput(substr($detail, 0, 500)) . "\n" : '')
            . "Crea il database (es. con Sequel Ace: nome «{$name}», codifica utf8mb4), controlla DB_USER, DB_PASSWORD e DB_HOST nel .env, poi rilancia.\n"
            . 'Per fermarti qui e installare WordPress dopo, rilancia con --skip-wp.',
        );
    }

    private function installWordPress(): void
    {
        $this->resolveWp();
        $default = ucwords(str_replace('-', ' ', $this->domain));
        $title = $this->askValidated('Titolo del sito', $this->opt('title'), $default, static fn(string $v): ?string => validateText($v, 'titolo'));
        $user = $this->askValidated('Username admin', $this->opt('admin_user'), 'admin', validateUsername(...));
        $email = $this->askValidated('Email admin', $this->opt('admin_email'), "admin@{$this->domain}.test", validateEmail(...));
        // La lingua si chiede qui, così un rilancio dopo un errore sa quale usare.
        $this->locale();
        $password = generatePassword();

        // WP-CLI con --prompt ristampa il comando equivalente con la password:
        // l'output si cattura e la password viene oscurata prima di mostrarlo.
        $command = wpCoreInstallCommand($this->wp, homeUrl($this->domain), $title, $user, $email);
        $this->line('  $ ' . $this->paint('2', formatCommand($command)));
        [$code, $out, $err] = $this->capture($command, $this->root, $password . "\n");
        $output = stripPhpNotices(redact($out . "\n" . $err, $password));

        if ($output !== '') {
            $this->line(implode("\n", array_map(safeForOutput(...), explode("\n", $output))));
        }

        if ($code !== 0) {
            throw new RuntimeException('wp core install è terminato con codice ' . $code . '.');
        }

        $this->wpInstalledNow = true;
        $this->adminUser = $user;
        $this->adminPassword = $password;

        // Le credenziali si mostrano subito, una sola volta: se un passo
        // successivo fallisce lo script si ferma prima del riepilogo.
        $this->line('');
        $this->line($this->paint('1;33', '  ┌─ Credenziali admin: mostrate solo ora, salvale subito nel password manager'));
        $this->line($this->paint('1;33', '  │') . ' Utente:   ' . $user);
        $this->line($this->paint('1;33', '  │') . ' Password: ' . $password);
        $this->line($this->paint('1;33', '  └─'));
        $this->line('');
    }

    /**
     * Verifica la lingua a ogni run. Dopo un'installazione di questo run, o con
     * --locale, la imposta se serve. Su un sito installato in un run precedente
     * non la cambia (il setup non modifica un sito esistente), ma se è ancora
     * en_US lo segnala con il comando per completarla.
     */
    private function languageDone(): bool|string
    {
        $current = $this->currentLocale();

        if (!$this->wpInstalledNow && $this->opt('locale') === null) {
            $this->languageSet = true;

            if ($current === 'en_US') {
                $this->warn('Il sito è in en_US. Se avevi scelto l\'italiano (o il passo della lingua era fallito), rilancia con --locale=it_IT.');
            }

            return "{$current}; per cambiarla usa --locale";
        }

        $locale = $this->locale();

        if ($current === $locale) {
            $this->languageSet = true;

            return "già {$locale}";
        }

        return false;
    }

    /**
     * Lingua attuale del sito (WPLANG vuota = en_US).
     */
    private function currentLocale(): string
    {
        [$code, $out] = $this->capture(wpCommand($this->wp, ['option', 'get', 'WPLANG']), $this->root);
        $current = $code === 0 ? stripPhpNotices($out) : '';

        return $current === '' ? 'en_US' : $current;
    }

    private function switchLanguage(): void
    {
        $locale = $this->locale();

        if ($locale !== 'en_US' && !$this->wpOk(['language', 'core', 'is-installed', $locale])) {
            $this->wpRun(['language', 'core', 'install', $locale]);
        }

        $this->wpRun(['site', 'switch-language', $locale]);
        $this->languageSet = true;
    }

    private function locale(): string
    {
        return $this->locale ??= $this->askValidated('Lingua del sito (it_IT, en_US)', $this->opt('locale'), 'it_IT', validateLocale(...));
    }

    private function permalinkDone(): bool|string
    {
        [$code, $out] = $this->capture(wpCommand($this->wp, ['option', 'get', 'permalink_structure']), $this->root);
        $current = stripPhpNotices($out);

        if ($code === 0 && $current !== '') {
            return $current === PERMALINK_STRUCTURE ? 'già ' . PERMALINK_STRUCTURE : 'struttura già impostata (' . safeForOutput($current) . '): non la tocco';
        }

        return false;
    }

    /**
     * @param list<string> $args
     */
    private function wpOk(array $args): bool
    {
        $this->resolveWp();
        [$code] = $this->capture(wpCommand($this->wp, $args), $this->root);

        return $code === 0;
    }

    /**
     * @param list<string> $args
     */
    private function wpRun(array $args): void
    {
        $this->resolveWp();
        $this->exec(wpCommand($this->wp, $args), $this->root);
    }

    // -----------------------------------------------------------------------
    // Riepilogo
    // -----------------------------------------------------------------------

    private function printSummary(): void
    {
        $url = homeUrl($this->domain);
        $this->section('Fatto');
        $this->line("  Sito:        {$url}");
        $this->line("  Admin:       {$url}/wp/wp-admin");

        if ($this->adminPassword !== null && $this->adminUser !== null) {
            $this->line('  Utente:      ' . $this->adminUser . ' (password mostrata sopra, dopo l\'installazione)');
        } elseif (empty($this->options['skip_wp'])) {
            $this->line('  Utente e password admin: invariati (WordPress era già installato).');
            $this->line('  Password persa? wp user reset-password <utente> --show-password');
        }

        $this->line('');
        $this->line('Prossimi passi:');

        if (!empty($this->options['skip_wp'])) {
            $this->line('  - crea il database, poi rilancia php bin/setup.php (oppure importa un dump: README, «Installare WordPress»);');
        }

        $this->line('  - avvia il dev server: cd web/app/themes/' . THEME . ' && npm run dev (o il processo Vite di Solo);');
        $this->line("  - styleguide dei componenti (solo in development): {$url}/styleguide/;");
        $this->line('  - nuovo blocco ACF: npm run make:block nel tema (vedi CONVENTIONS.md).');
    }

    // -----------------------------------------------------------------------
    // Domande
    // -----------------------------------------------------------------------

    private function opt(string $key): ?string
    {
        $value = $this->options[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    private function envVar(string $name): ?string
    {
        $value = getenv($name);

        return $value === false ? null : $value;
    }

    /**
     * Valore da flag (validato, senza domanda) o dalla domanda, ripetuta finché
     * il valore non è valido. Senza terminale si usa il default.
     *
     * @param callable(string): ?string $validate
     * @param (callable(string): string)|null $normalize
     */
    private function askValidated(string $question, ?string $flag, ?string $default, callable $validate, ?callable $normalize = null): string
    {
        $normalize ??= static fn(string $v): string => trim($v);

        if ($flag !== null) {
            $value = $normalize($flag);
            $error = $validate($value);

            if ($error !== null) {
                $this->error($error);

                throw new SetupAborted(2);
            }

            return $value;
        }

        if ($default !== null && $validate($default) !== null) {
            $default = null;
        }

        if (!$this->interactive) {
            if ($default === null) {
                if ($this->dryRun) {
                    $this->warn("Manca un valore: {$question}. In dry-run uso un segnaposto; nel run vero passalo come flag (vedi --help).");

                    return DRY_RUN_PLACEHOLDER;
                }

                $this->error("Manca un valore obbligatorio: {$question}. Passalo come flag (vedi --help).");

                throw new SetupAborted(2);
            }

            return $default;
        }

        while (true) {
            $answer = $this->readLine($question . ($default !== null ? " [{$default}]" : '') . ': ');
            $value = $normalize($answer);

            if ($value === '' && $default !== null) {
                return $default;
            }

            $error = $validate($value);

            if ($error === null) {
                return $value;
            }

            $this->error($error);
        }
    }

    /**
     * Come askValidated(), ma senza eco del testo digitato e senza mai stampare
     * il valore.
     *
     * @param callable(string): ?string $validate
     */
    private function askSecretValidated(string $question, ?string $flag, bool $allowEmpty, callable $validate): string
    {
        if ($flag !== null) {
            $error = $flag === '' && !$allowEmpty ? 'Il valore è obbligatorio.' : $validate($flag);

            if ($error !== null) {
                $this->error($error);

                throw new SetupAborted(2);
            }

            return $flag;
        }

        if (!$this->interactive) {
            if ($allowEmpty) {
                return '';
            }

            if ($this->dryRun) {
                $this->warn("Manca un valore: {$question}. In dry-run uso un segnaposto; nel run vero passalo con la variabile d'ambiente (vedi --help).");

                return DRY_RUN_PLACEHOLDER;
            }

            $this->error("Manca un valore obbligatorio: {$question}. Passalo con la variabile d'ambiente o come flag (vedi --help).");

            throw new SetupAborted(2);
        }

        while (true) {
            $value = $this->readSecret($question . ': ');

            if ($value === '' && !$allowEmpty) {
                $this->error('Il valore è obbligatorio.');
                continue;
            }

            $error = $validate($value);

            if ($error === null) {
                return $value;
            }

            $this->error($error);
        }
    }

    private function confirm(string $question, bool $default): bool
    {
        if (!$this->interactive) {
            return $default;
        }

        while (true) {
            $answer = strtolower(trim($this->readLine($question . ($default ? ' [S/n]' : ' [s/N]') . ' ')));

            if ($answer === '') {
                return $default;
            }

            if (in_array($answer, ['s', 'si', 'sì', 'y', 'yes'], true)) {
                return true;
            }

            if (in_array($answer, ['n', 'no'], true)) {
                return false;
            }

            $this->error('Rispondi s (sì) o n (no).');
        }
    }

    /**
     * Legge una riga con fgets. Prima aspetta l'input con stream_select a
     * intervalli brevi: un fgets bloccante non lascerebbe partire gli handler
     * dei segnali (Ctrl-C, SIGTERM), perché PHP riprende la read dopo EINTR.
     */
    private function readLine(string $prompt): string
    {
        $this->write($prompt);
        $this->waitForInput();
        $line = fgets(STDIN);
        $line = $line === false ? false : rtrim($line, "\r\n");

        if ($line === false) {
            $this->line('');
            $this->error('Input terminato: setup interrotto.');

            throw new SetupAborted(130);
        }

        return $line;
    }

    /**
     * Legge una riga senza eco (stty -echo). Se stty non è disponibile avvisa
     * che il testo sarà visibile.
     */
    private function readSecret(string $prompt): string
    {
        [$code, $state] = $this->capture(['stty', '-g'], null, null, true);
        $hidden = false;

        if ($code === 0 && trim($state) !== '') {
            $this->sttyState = trim($state);
            [$code] = $this->capture(['stty', '-echo'], null, null, true);
            $hidden = $code === 0;
        }

        if (!$hidden) {
            $this->warn('Impossibile nascondere il testo digitato: sarà visibile.');
        }

        $this->write($prompt);
        $this->waitForInput();
        $line = fgets(STDIN);
        $this->restoreEcho();

        if ($hidden) {
            $this->line('');
        }

        if ($line === false) {
            $this->error('Input terminato: setup interrotto.');

            throw new SetupAborted(130);
        }

        return rtrim($line, "\r\n");
    }

    private function waitForInput(): void
    {
        $failures = 0;

        while (true) {
            $read = [STDIN];
            $write = null;
            $except = null;
            $ready = @stream_select($read, $write, $except, 0, 200000);

            if ($ready === false) {
                // Interrotto da un segnale: se l'handler non ha chiuso lo script si
                // riprova; dopo troppi errori si passa al fgets bloccante.
                if (++$failures > 50) {
                    return;
                }

                continue;
            }

            if ($ready > 0) {
                return;
            }
        }
    }

    public function restoreEcho(): void
    {
        if ($this->sttyState === null) {
            return;
        }

        $state = $this->sttyState;
        $this->sttyState = null;
        $this->capture(['stty', $state], null, null, true);
    }

    // -----------------------------------------------------------------------
    // Comandi esterni (proc_open con array: nessuna shell)
    // -----------------------------------------------------------------------

    /**
     * Esegue un comando mostrando il suo output; eccezione se fallisce.
     *
     * @param list<string> $command
     */
    private function exec(array $command, ?string $cwd = null): void
    {
        $this->line('  $ ' . $this->paint('2', formatCommand($command)));
        // Descrittori non indicati = ereditati così come sono. Passare le risorse
        // STDOUT/STDERR farebbe scrivere il figlio da una posizione sua quando
        // l'output è rediretto su file (> setup.log 2>&1), sovrascrivendo righe.
        $process = @proc_open($command, [], $pipes, $cwd);

        if (!is_resource($process)) {
            throw new RuntimeException('Impossibile avviare ' . $command[0] . '.');
        }

        $code = proc_close($process);

        if ($code !== 0) {
            throw new RuntimeException(formatCommand($command) . " è terminato con codice {$code}.");
        }
    }

    /**
     * Esegue un comando catturando l'output: [codice, stdout, stderr].
     * stdout e stderr si leggono insieme con stream_select, così un figlio che
     * scrive molto su stderr non resta bloccato con la pipe piena.
     *
     * @param list<string> $command
     * @param string|null $input testo da scrivere sullo standard input
     * @param bool $inheritStdin il figlio usa lo stdin dello script (stty)
     * @return array{int, string, string}
     */
    private function capture(array $command, ?string $cwd = null, ?string $input = null, bool $inheritStdin = false): array
    {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];

        if ($input !== null) {
            $descriptors[0] = ['pipe', 'r'];
        } elseif (!$inheritStdin) {
            $descriptors[0] = ['file', '/dev/null', 'r'];
        }

        $process = @proc_open($command, $descriptors, $pipes, $cwd);

        if (!is_resource($process)) {
            return [127, '', ''];
        }

        if ($input !== null) {
            fwrite($pipes[0], $input);
            fclose($pipes[0]);
        }

        $buffers = [1 => '', 2 => ''];
        $open = [1 => $pipes[1], 2 => $pipes[2]];

        foreach ($open as $pipe) {
            stream_set_blocking($pipe, false);
        }

        while ($open !== []) {
            $read = array_values($open);
            $write = null;
            $except = null;

            if (@stream_select($read, $write, $except, 1) === false) {
                continue;
            }

            foreach ($read as $pipe) {
                $index = (int) array_search($pipe, $open, true);
                $chunk = fread($pipe, 65536);

                if ($chunk !== false && $chunk !== '') {
                    $buffers[$index] .= $chunk;
                } elseif (feof($pipe)) {
                    fclose($pipe);
                    unset($open[$index]);
                }
            }
        }

        return [proc_close($process), $buffers[1], $buffers[2]];
    }

    // -----------------------------------------------------------------------
    // Output
    // -----------------------------------------------------------------------

    private function paint(string $code, string $text): string
    {
        return $this->color ? "\033[{$code}m{$text}\033[0m" : $text;
    }

    private function write(string $text): void
    {
        fwrite(STDOUT, $text);
    }

    private function line(string $text): void
    {
        $this->write($text . "\n");
    }

    private function title(string $text): void
    {
        $this->line($this->paint('1', $text));
    }

    private function section(string $text): void
    {
        $this->line('');
        $this->line($this->paint('1;36', $text));
    }

    private function ok(string $text): void
    {
        $this->line('  ' . $this->paint('32', '✔') . ' ' . $text);
    }

    private function warn(string $text): void
    {
        $this->line('  ' . $this->paint('33', '!') . ' ' . $text);
    }

    private function error(string $text): void
    {
        fwrite(STDERR, $this->paint('31', '✖ ' . $text) . "\n");
    }
}

/**
 * Interrompe il setup con un codice d'uscita (il messaggio è già stato stampato).
 */
final class SetupAborted extends RuntimeException
{
    public function __construct(public readonly int $exitCode)
    {
        parent::__construct('Setup interrotto');
    }
}
