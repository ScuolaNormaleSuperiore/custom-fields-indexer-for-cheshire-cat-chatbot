# Changelog

Le modifiche di ogni versione di Custom Fields Indexer for Cheshire Cat Chatbot. Formato [Keep a Changelog](https://keepachangelog.com/it/1.1.0/), [versionamento semantico](https://semver.org/lang/it/).


## [0.1.1] - 2026-12-09
### Corretto
- Un errore nella lettura dei campi non interrompe più l'anteprima: pagina e CLI mostrano una diagnosi con il contenuto originale.
- Conversione da HTML: gli attributi che contengono `>` non lasciano frammenti nel testo; il testo dopo un sottoelenco resta nella voce padre.
- L'anteprima indica perché un campo è saltato: vuoto, non valido o collegato a contenuto mancante.
- L'anteprima applica le stesse condizioni dell'indicizzazione: i campi di un tipo non più indicizzato non compaiono come aggiunti.
### Sicurezza
- Validazione rigorosa dei parametri dell'indirizzo della pagina del plugin.
- Il messaggio d'errore scritto nel log PHP resta su una sola riga.
### Sviluppo
- `CHANGELOG.md` e `VERSION.txt`; `composer build:zip` verifica che la versione sia coerente.


## [0.1.0] - 2026-12-09
Prima versione installabile.
### Aggiunto
- Campi ACF scelti aggiunti al documento che Cheshire Cat Chatbot invia alla memoria dichiarativa, tramite una patch di due righe a Cheshire Cat Chatbot 2.0.3.
- Dieci tipi di campo ACF supportati, estendibili con il filtro `wpca_field_handlers`; conversione da HTML che conserva paragrafi, elenchi e tabelle.
- Pagina **Impostazioni → Cheshire ACF Indexer** con le schede Settings e Preview.
- Avvisi su patch, plugin richiesti, ultimo errore e tipi non più indicizzati.
- Comando `wp custom-fields-indexer preview` e `composer build:zip`.
