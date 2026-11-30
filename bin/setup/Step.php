<?php

/**
 * Un passo del setup guidato, con il tipo dichiarato: il Runner decide come
 * eseguirlo e mostrarlo da questi campi, mai dal titolo.
 */

declare(strict_types=1);

namespace Bedwind\Setup;

use Closure;
use RuntimeException;

/**
 * Tipo di passo.
 *
 * Enum e non costanti stringa: con il tipo StepKind un valore sbagliato è un
 * errore di tipo subito, alla costruzione del passo. Enum e classi readonly
 * richiedono PHP 8.2, la versione minima del setup (bin/setup.php e
 * composer.json).
 */
enum StepKind
{
    /** Cambia qualcosa: riga «…» d'avvio, poi «fatto» (o «saltato» se già fatto). */
    case Action;

    /** Solo verifica, senza un «già fatto»: niente riga d'avvio, poi «ok». */
    case Check;
}

/**
 * Contratto di $done: restituisce una stringa (il motivo per cui il passo è già
 * fatto e va saltato) oppure false (il passo va eseguito). Può avere effetti
 * collaterali (avvisi, domande, stato del Runner: vedi languageDone() e
 * locale()), perciò il Runner lo chiama una sola volta per run, nell'ordine
 * dei passi (prima di $run, se il passo va eseguito); in dry-run non lo chiama
 * mai per i passi con $wp = true, perché wp carica WordPress, che può scrivere
 * nel database.
 */
final readonly class Step
{
    /**
     * @param Closure(): (bool|string) $done già fatto? stringa = motivo, false = da eseguire
     * @param Closure(): void $run azione del passo
     * @param string $description cosa fa il passo, mostrato nel dry-run
     * @param bool $wp il passo usa WP-CLI (e quindi WordPress e il database)
     */
    public function __construct(
        public string $title,
        public Closure $done,
        public Closure $run,
        public string $description,
        public StepKind $kind = StepKind::Action,
        public bool $wp = false,
    ) {}
}

/**
 * Un passo non riuscito, con il suggerimento per risolvere. La lancia l'azione
 * del passo; runSteps() la cattura e ferma lo script con il titolo del passo,
 * così l'azione non deve ripeterlo.
 */
final class StepFailed extends RuntimeException
{
    public function __construct(public readonly string $hint)
    {
        parent::__construct($hint);
    }
}
