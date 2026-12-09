# Changelog

Le modifiche di ogni versione di Custom Fields Indexer for Cheshire Cat Chatbot. Il formato segue [Keep a Changelog](https://keepachangelog.com/it/1.1.0/) e i numeri di versione seguono il [versionamento semantico](https://semver.org/lang/it/).

## [0.1.1] - 2026-12-09

### Corretto

- **Conversione da HTML:** un attributo tra virgolette che contiene `>`, per esempio `<p title="x > y">`, non lascia più frammenti dell'attributo nel testo indicizzato.
- **Anteprima coerente con l'indicizzazione:** pagina e comando WP-CLI applicano le stesse condizioni del filtro. Se per un tipo che Cheshire Cat Chatbot non indicizza più resta salvata una scelta di campi, l'anteprima mostra il documento senza campi, come quello inviato, segna i campi come non aggiunti e il comando avvisa di salvare le impostazioni.

### Sicurezza

- **Parametri dell'indirizzo validati in modo rigoroso:** l'ID del post dell'anteprima accetta solo cifre (`12abc` o `-5` non vengono più convertiti in un altro ID) e un valore non valido è spiegato nella pagina. I segnali `settings-updated` e `wpca-error-cleared` contano solo con i valori scritti da WordPress e dal plugin.
- **Log PHP:** gli a capo del messaggio d'errore diventano spazi nella riga di log, così un messaggio non può simulare altre voci. Il messaggio mostrato nella pagina non cambia.

### Sviluppo

- File `CHANGELOG.md` e `VERSION.txt`; `composer build:zip` verifica che la versione coincida nell'intestazione del plugin, in `WPCA_VERSION` e in `VERSION.txt`, e che il changelog abbia una sezione per quella versione.

## [0.1.0] - 2026-12-09

Prima versione installabile.

### Aggiunto

- Aggiunta dei campi ACF scelti al documento che Cheshire Cat Chatbot invia alla memoria dichiarativa, tramite il filtro `cheshirecat_declarative_memory_data` (patch di due righe a Cheshire Cat Chatbot 2.0.3, file `cheshire-cat-chatbot-hook.patch`).
- Tipi di campo supportati: `text`, `textarea`, `wysiwyg`, `email`, `file`, `relationship`, `post_object`, `date_picker`, `date_time_picker`, `time_picker`; filtro `wpca_field_handlers` per aggiungere o sostituire i gestori.
- Conversione da HTML a testo che conserva paragrafi, elenchi (anche annidati) e tabelle.
- Pagina **Impostazioni → Cheshire ACF Indexer** con le schede Settings e Preview: scelta di tipi e campi, collegata ai tipi indicizzati da Cheshire Cat Chatbot, validazione dell'opzione `wpca_fields`, promemoria della sincronizzazione, anteprima del documento con link per ogni tipo.
- Avvisi su Cheshire Cat Chatbot non attivo, patch assente o parziale, ACF non attivo, ultimo errore (con pulsante per cancellarlo) e tipi non più indicizzati; avviso in tutta l'amministrazione se manca il filtro.
- Comando `wp custom-fields-indexer preview <post_id>`.
- `composer build:zip` per creare lo zip da installare.

[0.1.1]: https://github.com/ScuolaNormaleSuperiore/custom-fields-indexer-for-cheshire-cat-chatbot/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/ScuolaNormaleSuperiore/custom-fields-indexer-for-cheshire-cat-chatbot/releases/tag/0.1.0
