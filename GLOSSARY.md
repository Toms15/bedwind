# Bedwind

Boilerplate Bedrock + Sage per siti WordPress costruiti a blocchi ACF: ogni progetto nasce da un clone e aggiunge i propri blocchi.

## Blocchi

**Blocco**:
Un blocco ACF dell'editor, identificato da `acf/<slug>`, con i suoi campi e il suo markup.
_Avoid_: componente, widget, modulo

**View del blocco**:
Il template che prepara i dati di un blocco e li passa al template di modulo, senza markup.
_Avoid_: template del blocco, controller

**Template di modulo**:
Il template di markup di un blocco, che riceve dati già pronti dalla view del blocco.
_Avoid_: modulo (da solo), partial

**Impostazioni blocco**:
Il gruppo di campi condiviso da tutti i blocchi: spaziature e colori della sezione di blocco.
_Avoid_: campi comuni, settings

**Campo del blocco**:
Un campo ACF specifico di un blocco, normalizzato prima di arrivare al template di modulo.
_Avoid_: custom field, proprietà

**Sezione di blocco**:
L'elemento più esterno del template di modulo: porta l'id del blocco, le spaziature e i colori delle Impostazioni blocco e contiene il container.
_Avoid_: wrapper, guscio, section

## Sito

**Opzioni del tema**:
Le impostazioni globali del sito, non legate a un blocco né a una pagina.
_Avoid_: impostazioni, settings, options

**Logo positivo**:
La versione del logo per sfondi chiari.
_Avoid_: logo scuro, logo dark

**Logo negativo**:
La versione del logo per sfondi scuri.
_Avoid_: logo chiaro, logo light, logo bianco

**Logo della pagina**:
Il logo che sostituisce il Logo positivo nell'header di una singola pagina; come il positivo, è pensato per sfondi chiari.
_Avoid_: custom logo, logo personalizzato

**Navigazione principale**:
Il menu dell'header del sito, salvo quando una pagina ha il proprio.
_Avoid_: menu primario, primary

**Navigazione mobile**:
Il menu mostrato su mobile al posto della navigazione principale.
_Avoid_: menu hamburger, menu mobile

**Link utili**:
L'elenco di link di servizio del footer.
_Avoid_: useful links, menu del footer

**Sidebar del footer**:
Una delle quattro aree di widget del footer, una per colonna; la prima sta nella colonna del logo, sotto il logo.
_Avoid_: footer widget, colonna widget, sidebar (da solo)

**Menu della pagina**:
Il menu che sostituisce la navigazione principale nell'header di una singola pagina.
_Avoid_: custom menu, menu personalizzato
