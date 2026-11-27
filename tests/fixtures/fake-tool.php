<?php

/**
 * Binario finto per gli smoke test di bin/setup.php: simula composer, npm,
 * node, herd e wp leggendo e scrivendo lo stato in $FAKE_STATE/state.json.
 * Ogni chiamata viene registrata in $FAKE_STATE/calls.log, con un segno se
 * nell'ambiente c'è ancora un segreto (SETUP_DB_PASSWORD o SETUP_ACF_KEY).
 *
 * Uso (dai wrapper sh creati dal test): php fake-tool.php <strumento> [argomenti…]
 */

declare(strict_types=1);

$tool = $argv[1] ?? '';
$args = array_slice($argv, 2);
$cmd = implode(' ', $args);
$dir = (string) getenv('FAKE_STATE');
$file = $dir . '/state.json';
$state = is_file($file) ? (array) json_decode((string) file_get_contents($file), true) : [];
$save = static function () use (&$state, $file): void {
    file_put_contents($file, json_encode($state));
};

$leak = getenv('SETUP_DB_PASSWORD') !== false || getenv('SETUP_ACF_KEY') !== false ? ' [SEGRETO-IN-ENV]' : '';
file_put_contents($dir . '/calls.log', $tool . ' ' . $cmd . $leak . "\n", FILE_APPEND);

switch ($tool) {
    case 'node':
        echo ($state['node'] ?? 'v22.23.5') . "\n";
        exit(0);

    case 'composer':
        if (($args[0] ?? '') === 'install') {
            @mkdir('vendor/composer', 0777, true);
            file_put_contents('vendor/autoload.php', '<?php');
            file_put_contents('vendor/composer/installed.json', '{"packages":[]}');
            echo "composer: pacchetti installati\n";
            fwrite(STDERR, "composer: avviso su stderr\n");
        }

        exit(0);

    case 'npm':
        if ($cmd === 'ci') {
            @mkdir('node_modules');
            file_put_contents('node_modules/.package-lock.json', '{"packages":{}}');
        }

        if ($cmd === 'run build') {
            @mkdir('public/build', 0777, true);
            file_put_contents('public/build/manifest.json', '{}');
        }

        exit(0);

    case 'herd':
        if ($cmd === 'links --json') {
            echo json_encode(array_values($state['links'] ?? []));
            exit(0);
        }

        if (($args[0] ?? '') === 'link') {
            $state['links'][$args[1]] = ['site' => $args[1], 'secured' => '', 'url' => 'http://' . $args[1] . '.test', 'path' => getcwd()];
            $save();
            exit(0);
        }

        if (($args[0] ?? '') === 'secure') {
            $state['links'][$args[1]]['secured'] = ' X';
            $save();
            exit(0);
        }

        exit(1);

    case 'wp':
        // Come WP-CLI 2.11 su PHP 8.4: avvisi su stdout prima dell'output.
        echo "Deprecated: avviso finto di WP-CLI\n";

        if ($cmd === 'db check --quiet') {
            exit(empty($state['db']) ? 1 : 0);
        }

        if ($cmd === 'core is-installed') {
            exit(empty($state['installed']) ? 1 : 0);
        }

        if (($args[0] ?? '') === 'core' && ($args[1] ?? '') === 'install') {
            $password = trim((string) fgets(STDIN));
            // WP-CLI con --prompt ristampa il comando con la password.
            echo "wp core install --admin_password='{$password}'\nSuccess: WordPress installed successfully.\n";
            $state['installed'] = true;
            $state['password'] = $password;
            $state['theme'] = true;
            $save();
            exit(0);
        }

        if ($cmd === 'option get WPLANG') {
            echo ($state['wplang'] ?? '') . "\n";
            exit(0);
        }

        if ($cmd === 'option get permalink_structure') {
            echo ($state['permalink'] ?? '') . "\n";
            exit(0);
        }

        if (($args[0] ?? '') === 'language') {
            exit(0);
        }

        if (($args[0] ?? '') === 'site' && ($args[1] ?? '') === 'switch-language') {
            if (!empty($state['fail_language'])) {
                fwrite(STDERR, "Error: rete non disponibile\n");
                exit(1);
            }

            $state['wplang'] = $args[2];
            $save();
            exit(0);
        }

        if ($cmd === 'theme is-active sage') {
            exit(empty($state['theme']) ? 1 : 0);
        }

        if ($cmd === 'theme activate sage') {
            $state['theme'] = true;
            $save();
            exit(0);
        }

        if (($args[0] ?? '') === 'rewrite') {
            $state['permalink'] = $args[2];
            $save();
            exit(0);
        }

        if ($cmd === 'plugin is-active advanced-custom-fields-pro') {
            exit(empty($state['acf']) ? 1 : 0);
        }

        if ($cmd === 'plugin activate advanced-custom-fields-pro') {
            if (!empty($state['acf_missing'])) {
                fwrite(STDERR, "Error: The 'advanced-custom-fields-pro' plugin could not be found.\n");
                exit(1);
            }

            $state['acf'] = true;
            $save();
            exit(0);
        }

        exit(2);
}

exit(127);
