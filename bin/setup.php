<?php

/**
 * Setup guidato del progetto: php bin/setup.php (--help per le opzioni).
 *
 * Gira prima di composer install: nessuna dipendenza, solo PHP >= 8.2. Questo
 * file resta leggibile anche da PHP più vecchi, così il controllo della
 * versione può mostrare un messaggio chiaro.
 */

if (PHP_VERSION_ID < 80200) {
    fwrite(STDERR, 'Serve PHP 8.2 o successivo (in uso: ' . PHP_VERSION . "). Con Herd: herd use 8.3\n");
    exit(1);
}

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/setup/functions.php';
require __DIR__ . '/setup/Step.php';
require __DIR__ . '/setup/Runner.php';

try {
    $runner = new Bedwind\Setup\Runner(dirname(__DIR__), array_slice($argv, 1));
} catch (Bedwind\Setup\SetupAborted $aborted) {
    exit($aborted->exitCode);
}

// Ripristina l'eco del terminale anche se lo script viene interrotto durante
// la lettura di una password: a ogni uscita e su Ctrl-C, SIGTERM e SIGHUP. Le
// domande aspettano l'input con stream_select a intervalli brevi, così gli
// handler partono anche mentre lo script è fermo su una domanda.
register_shutdown_function([$runner, 'restoreEcho']);

if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);

    foreach ([SIGINT => 130, SIGTERM => 143, SIGHUP => 129] as $signal => $code) {
        pcntl_signal($signal, static function () use ($runner, $code): void {
            $runner->restoreEcho();
            fwrite(STDERR, "\nSetup interrotto.\n");
            exit($code);
        });
    }
}

exit($runner->run());
