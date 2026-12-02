# Brief di implementazione

Il prompt di avvio nomina la voce (es. `M61`) ed eventuali indicazioni specifiche: quelle prevalgono su questo brief. Il prompt può indicare anche il report dell'implementazione e del giro precedente: leggili, perché portano le indicazioni specifiche di quei giri e i file della voce (quelli elencati in _File toccati_). Percorsi relativi alla root del repo; il tema è `web/app/themes/sage`.

## 1. Leggi

- La voce in `MIGLIORIE.md` (root): è la spec.
- `web/app/themes/sage/CONVENTIONS.md` e `GLOSSARY.md`; gli ADR in `docs/adr/` che toccano l'area, se la cartella esiste.
- Se il prompt indica un **report di review**, è un giro di correzioni: il lavoro è già nel working tree e il compito è applicare i punti del report che il prompt elenca (tutti, se non ne elenca). Nel report finale, in _Scelte_, dai conto di ogni punto.

Fatto quando sai quali file toccherai e quale comportamento ogni test nuovo deve fissare.

## 2. Implementa con `/tdd`

Per ogni test nuovo fai una **prova di mutazione**: rompi il codice che il test protegge, verifica che il test fallisca con un messaggio che nomina file e causa, poi ripristina. Se aggiungi o modifichi stringhe traducibili, segui la sezione _Internazionalizzazione_ di `CONVENTIONS.md`. Se cambia una regola documentata, aggiorna `CONVENTIONS.md`. Se un controllo nuovo fallisce sul codice esistente, correggi il codice quando la correzione è ovvia, altrimenti segnalalo in _Dubbi aperti_: in entrambi i casi senza eccezioni nel test.

Fatto quando ogni test nuovo ha la sua mutazione provata e ripristinata.

## 3. Verifica

Tutte verdi, rilanciate dopo l'ultima modifica:

- dal tema: `npm run lint`, `npm run test:js`, `npm run blocks:manifest:check`, `npm run icons:check`, e `npm run build` se tocchi CSS, JS, asset o view Blade;
- dalla root: `composer check` (comprende il `composer check` del tema).

Se una verifica fallisce per cause estranee alla voce, riportalo con l'output invece di correggerla.

## 4. Chiudi

Commit e `MIGLIORIE.md` restano all'orchestratore: lascia il lavoro nel working tree. Report su stdout, in questa forma:

```
## File toccati
- percorso: cosa cambia
## Scelte
- decisione: motivo (alternative scartate)
## Mutazioni
- mutazione → test che fallisce, messaggio
## Verifiche
- comando: esito
## Dubbi aperti
- … (oppure "nessuno")
```
