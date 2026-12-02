# Brief di review

Il prompt di avvio nomina la voce (es. `M61`), i controlli specifici ed eventualmente il file del report: i controlli specifici si aggiungono a quelli di questo brief. Il prompt può indicare anche il report dell'implementazione e del giro precedente: leggili. Le _Scelte_ e i _Dubbi aperti_ dicono dove guardare; i file della voce sono quelli elencati in _File toccati_, e le altre modifiche nel working tree (per esempio quelle dell'orchestratore) restano fuori dalla review. Percorsi relativi alla root del repo; il tema è `web/app/themes/sage`.

Il codice resta com'è: la review produce solo il report, e commit e correzioni restano all'orchestratore.

## 1. Fotografa lo stato

Salva l'output di `git status --porcelain` e l'impronta del contenuto, che cambia anche quando una mutazione resta in un file già modificato o nuovo:

```sh
{ git diff HEAD; git ls-files -o --exclude-standard -z | xargs -0 shasum; } | shasum
```

Alla fine entrambi devono essere identici.

## 2. Review con `/mattpocock-skills:code-review`

Fixed point `HEAD`. Il lavoro non è committato, quindi il diff da revisionare è `git diff HEAD` più i file elencati da `git ls-files -o --exclude-standard` (non `git diff HEAD...HEAD`, che è vuoto). Due assi:

- **Standards**: `web/app/themes/sage/CONVENTIONS.md` e lo stile del codice e dei test vicini.
- **Spec**: la voce in `MIGLIORIE.md` e [brief-implementazione.md](brief-implementazione.md) (verifiche, mutazioni, documentazione aggiornata).

## 3. Prova, non ipotizzare

Ogni affermazione sul comportamento è sostenuta da una prova eseguita, in una copia temporanea o modificando e ripristinando subito:

- **falsi negativi**: input che dovrebbero far fallire un test o un controllo e non lo fanno;
- **falsi positivi**: input validi che lo fanno fallire;
- **casi limite** dell'area: vuoto, assente, multiriga, caratteri speciali, file in posizioni inattese;
- **messaggi d'errore**: dicono file, riga e cosa fare.

Fatto quando ogni controllo o comportamento nuovo della voce è provato in ogni classe pertinente, ogni controllo specifico del prompt ha la sua prova, le classi che non si applicano sono dichiarate nel report con il motivo, e ogni mutazione è ripristinata.

## 4. Rilancia le verifiche

Quelle della sezione _Verifica_ di [brief-implementazione.md](brief-implementazione.md), con l'esito di ognuna. Poi confronta `git status --porcelain` e l'impronta con quelli del passo 1.

## 5. Report

Su stdout e nel file indicato dal prompt; senza indicazione, in `<scratchpad della sessione>/<voce>-review.md` (es. `m61-review.md`), e scrivi il percorso assoluto in cima allo stdout. Forma:

```
## Bloccanti
1. file:riga — difetto. Caso: input/prova → risultato osservato. Correzione suggerita.
## Da correggere
2. …
## Nit
3. …
## Cosa funziona (provato)
- prova → esito
## Verifiche
- comando: esito
```

Numerazione continua tra le sezioni, così il giro di correzioni può citare i punti per numero. Sezioni vuote: "nessuno".
