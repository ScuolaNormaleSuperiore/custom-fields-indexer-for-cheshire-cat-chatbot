# Direttive per le AI del progetto

Direttive concordate con l'utente il 4 dicembre 2026. Si applicano a tutte le AI che lavorano a questo progetto e sono richiamate da AGENTS.md e CLAUDE.md.

La specifica, le decisioni, le verifiche e i passi del progetto sono in [PROJECT.md](PROJECT.md); il comportamento visibile a chi usa il plugin è nel [README](../README.md). Le istruzioni esplicite dell'utente prevalgono sulle indicazioni di questi documenti.

## Bootstrap della sessione

Eseguire una sola volta all'inizio della sessione. Ripeterlo solo su richiesta esplicita dell'utente, per esempio «ricarica gli agenti» o «rileggi AGENTS».

1. Leggere questo file.
2. Leggere [PROJECT.md](PROJECT.md) e il [README](../README.md).
3. Leggere `DEV/CODE_REVIEW/ISSUES_TODO.md`, se esiste.
   Leggere anche `DEV/strumenti-locali/README.md`, se esiste: descrive gli strumenti locali e come preparare una nuova installazione locale.
4. Leggere [GIT_WORKFLOW.md](GIT_WORKFLOW.md) solo quando il compito comprende branch, commit o pull request.
5. Rispondere con `Bootstrap completato`, l'elenco dei file letti, quelli mancanti e il numero di issue aperte per priorità.

## File di contesto

| File | Contenuto | In Git |
| --- | --- | --- |
| `AGENTS.md`, `CLAUDE.md` (nella root) | Punti di ingresso: rimandano a questo file | Sì |
| `README.md` (nella root) | Documentazione pubblica: requisiti, patch, configurazione, campi supportati, limiti, ripristino, sviluppo | Sì |
| `AGENTS/AI_BEHAVIOUR.md` | Direttive, bootstrap e gestione delle issue | Sì |
| `AGENTS/PROJECT.md` | Specifica tecnica, decisioni, fasi, verifiche e passi | Sì |
| `AGENTS/GIT_WORKFLOW.md` | Branch, commit e pull request | Sì |
| `DEV/` (nella root) | Link simbolico locale a una cartella privata di sviluppo, fuori dal repository | No, locale |
| `DEV/CODE_REVIEW/ISSUES_TODO.md` | Issue aperte e decisioni non ancora prese | No, locale |
| `DEV/CODE_REVIEW/ISSUES_RESOLVED.md` | Archivio delle issue risolte | No, locale |
| `DEV/strumenti-locali/` | Script di verifica contro il sito e il Cat locali; il loro `README.md` descrive anche la preparazione di una nuova installazione locale | No, locale |

`AGENTS/ISSUES_TODO.md` e `AGENTS/ISSUES_RESOLVED.md` possono esistere come link ai file in `DEV/CODE_REVIEW/`: sono gli stessi file.

Ogni informazione ha un solo file di riferimento: non copiarla in un altro, ma rimandare a quello.

## Gestione delle issue

Registrare in `DEV/CODE_REVIEW/ISSUES_TODO.md` il lavoro concreto emerso durante le attività e non svolto subito, con questo formato:

```markdown
### [PRIORITÀ] Titolo breve
- **Stato:** Aperta | Idea | In valutazione
- **Data:** AAAA-MM-GG
- **Categoria:** Sicurezza | Bug | Refactoring | Stile | Prestazioni | Accessibilità | Funzionalità | Documentazione
- **Descrizione:** Cosa non va o cosa resta da decidere, e perché conta.
- **Area:** File, impostazione o flusso interessato.
- **Note:** Prossimo passo, dipendenze, riferimenti.
```

Le priorità sono `Critica`, `Alta`, `Media` e `Bassa`, secondo l'impatto. Quando un'issue è risolta, spostarla in `DEV/CODE_REVIEW/ISSUES_RESOLVED.md` aggiungendo la data di risoluzione, un riepilogo della soluzione e l'eventuale commit. Se uno dei due file non esiste, crearlo.

Le decisioni prese con l'utente vanno in `PROJECT.md` o nel README, non nelle issue. Poiché questi file sono nel repository, non scriverci credenziali, dettagli dell'infrastruttura di produzione, percorsi locali o riferimenti a materiale privato.

## 1. Plugin semplice e pubblicabile su WordPress.org

- Progettare fin dall'inizio un plugin semplice, mantenibile e pubblicabile su WordPress.org.
- Verificare le linee guida ufficiali aggiornate, il nome, lo slug, le licenze e le dipendenze prima di fissare le relative scelte e prima del rilascio.
- Distinguere la preparazione di un pacchetto pubblicabile dalla sua effettiva pubblicazione: la pubblicabilità richiesta non autorizza da sola l'invio alla directory.
- Il codice deve essere conforme da subito, ma la pubblicazione è possibile solo quando una versione ufficiale di Cheshire Cat Chatbot contiene il filtro: vedi `PROJECT.md` (§ 1).

## 2. Standard WordPress

- Seguire WordPress Coding Standards e usare le API native per impostazioni, hook, permessi, traduzioni e disinstallazione.
- Usare il prefisso `wpca_` per funzioni, opzioni, hook e nonce, `WPCA_` per le costanti, oppure un namespace PHP coerente.
- Preferire le convenzioni WordPress a soluzioni personalizzate equivalenti.

## 3. Skill WordPress nelle fasi pertinenti

Leggere e applicare le skill prima di svolgere il lavoro a cui si riferiscono.

| Skill | Quando usarla |
| --- | --- |
| `wordpress-router` | Orientamento iniziale e scelta del flusso WordPress pertinente |
| `wp-project-triage` | Verifica iniziale del repository, degli strumenti e dei test |
| `wp-plugin-development` | Struttura, sviluppo, hook, impostazioni, sicurezza, ciclo di vita e pacchetto |
| `wp-plugin-directory-guidelines` | Prima dello sviluppo e dei rilasci; verifiche di pubblicabilità, nome, licenze e Plugin Check |
| `wp-wpcli-and-ops` | Comandi WP-CLI e operazioni WordPress |
| `wp-phpstan` | Configurazione, esecuzione e correzione dell'analisi statica |

Usare ulteriori skill WordPress quando il lavoro lo richiede. Se una skill necessaria non è disponibile, segnalarlo senza fingere di averla applicata.

## 4. Perimetro della prima versione

- Realizzare una pagina di impostazioni, una sola opzione di configurazione (`wpca_fields`), l'aggancio al filtro, l'estrazione dei campi, l'anteprima, gli avvisi e le istruzioni della patch manuale.
- Rispettare i tipi di campo e i limiti descritti nel README e in `PROJECT.md`.
- Rimandare automazione della patch, campo contenitore `group`, estrazione del testo dei PDF, divisione dei documenti e integrazioni future alle estensioni successive.
- Non implementare la convivenza con un futuro modulo dell'autore finché la sua interfaccia non è stata concordata.

## 5. Architettura essenziale

- Preferire funzioni piccole, gestori condivisi fra tipi simili e un semplice array come registro dei gestori.
- Consentire l'estensione dei gestori tramite il filtro `wpca_field_handlers`.
- Aggiungere classi, dipendenze o livelli di astrazione solo quando risolvono una necessità concreta del progetto.

## 6. Codice generico

- Non inserire nel codice applicativo nomi di campi, tipi di post, gruppi, etichette, URL o altri riferimenti specifici del sito ICT.
- Leggere i tipi indicizzati dalle impostazioni del plugin originale e scoprire gruppi e campi tramite le API ACF.
- Usare riferimenti al sito soltanto nella documentazione e nei test come esempi.

## 7. Integrazione attraverso l'hook

- Usare il filtro `cheshirecat_declarative_memory_data`; non intercettare le chiamate HTTP.
- Lasciare al plugin originale gli invii al Cat. Non introdurre chiamate a servizi esterni da parte di questo plugin.
- Non modificare il Cat o RAG Guardrails.
- Conservare il contenuto originale di `post_content` ricevuto dal filtro e tutti i metadati, aggiungendo soltanto il testo ACF previsto.
- Senza configurazione attiva o senza ACF, restituire i dati invariati.

## 8. Sicurezza e riservatezza

- Verificare le capacità richieste (`manage_options` per l'amministrazione del plugin) e i nonce delle operazioni che modificano lo stato.
- Validare e sanificare gli input ed effettuare escaping degli output nel relativo contesto.
- Preferire le API WordPress; eventuali query SQL con valori variabili devono usare `$wpdb->prepare`.
- Escludere i campi `password` e proteggere credenziali e segreti, senza stamparli o inserirli nel repository.
- Non presumere che un campo ACF sia pubblico solo perché il post è pubblicato. L'anteprima deve permettere all'amministratore di controllare cosa verrà inviato.
- Per le relazioni, includere soltanto i titoli dei post collegati con stato `publish`.

## 9. Estrazione conforme alla specifica

- Salvare le selezioni tramite chiavi ACF e leggere i valori non formattati.
- Includere soltanto i campi selezionati dei tipi ammessi, rispettando ordine ed etichette.
- Applicare le regole del README (*Campi supportati*) per testo, email, file, relazioni, date e conversione dell'HTML in testo semplice.
- Saltare valori vuoti o non validi secondo le regole di ciascun gestore.
- I campi aggiunti successivamente restano esclusi finché non vengono selezionati.
- Usare le etichette ACF e i formati di data concordati senza dipendenze dalla lingua del sito.

## 10. Anteprima fedele e guasti visibili

- Condividere la logica di estrazione e composizione fra anteprima e indicizzazione.
- L'anteprima non invia dati al Cat e deve riprodurre il documento finale, compresa la pulizia del contenuto originale effettuata dal plugin principale.
- Segnalare dipendenze mancanti, hook assente, patch parziale e configurazioni non più applicabili.
- Non dichiarare verificata la presenza effettiva del filtro basandosi soltanto sulla costante: applicare il controllo descritto in `PROJECT.md` (§ 5).

## 11. Patch separata e documentata

- Nella prima versione fornire il file di patch e istruzioni per l'applicazione manuale e la verifica dell'esito.
- Non riscrivere automaticamente i file di altri plugin.
- Verificare qualsiasi futura automazione rispetto ai requisiti di pubblicabilità; se incompatibile, mantenerla fuori dal pacchetto pubblicabile.
- Documentare che gli aggiornamenti del plugin originale possono rimuovere la patch e richiederne la riapplicazione.

## 12. Compatibilità, licenza e traduzioni

- Dichiarare le versioni minime indicate nel README (*Requisiti*). WordPress 5.8, PHP 7.4 e ACF 6.0 sono decise: vedi `PROJECT.md` (§ 1).
- Mantenere la licenza `GPL-3.0-or-later`, coerente tra intestazione, documentazione e `LICENSE`, e verificare la compatibilità delle dipendenze e degli asset distribuiti.
- Rendere traducibili le stringhe dell'interfaccia con il text domain `custom-fields-indexer-for-cheshire-cat-chatbot`.
- Gestire attivazione, disattivazione e disinstallazione tramite i meccanismi WordPress. Alla disinstallazione eliminare solo le opzioni appartenenti a questo plugin.

## 13. Verifiche proporzionate e documentate

- Eseguire i test unitari e di integrazione pertinenti alle modifiche, secondo i casi definiti in `PROJECT.md` (§ 7).
- Verificare in particolare conversione HTML, gestori, selezione dei campi, validazione dell'opzione, scoperta ACF, filtro e corrispondenza dell'anteprima.
- Eseguire PHPCS con WordPress Coding Standards, PHPStan e Plugin Check prima del rilascio.
- Riportare i controlli realmente eseguiti, i risultati e i limiti. Non dichiarare superata una verifica mai effettuata.
- Correggere i problemi rilevati e ripetere i controlli pertinenti prima di dichiarare completato il lavoro.
- Tenere aggiornata la colonna «Stato» del piano in `PROJECT.md` (§ 8): segnare ✅ con la data un passo o un sotto-passo solo quando il suo criterio di fine è verificato, nello stesso intervento; segnare 🔄 quello avviato.

## 14. Collaudo locale prima della produzione

- Sviluppare e collaudare nella copia locale contro il Cat locale, con configurazione di embedding coerente con quella usata per il confronto.
- Procedere dai pochi documenti rappresentativi al pilota e alla misura completa, seguendo i passi di `PROJECT.md` (§ 8).
- Verificare la corrispondenza fra anteprima e memoria, l'assenza di documenti persi o duplicati e la qualità del recupero e delle risposte.
- Distinguere le prove locali dalle operazioni in produzione e svolgere queste ultime solo nell'ambito autorizzato dall'utente.

## 15. Documentazione e rollback

- Mantenere aggiornati `README.md`, `readme.txt`, istruzioni della patch e procedure di ripristino.
- Documentare i limiti della prima versione e le dipendenze necessarie.
- Chiarire che disattivare il plugin, deselezionare campi o disabilitare tipi non rimuove i dati già inviati al Cat: occorre risincronizzare con la configurazione desiderata.
- Distinguere il ripristino del codice, dei dati indicizzati e della patch.

## 16. Conclusione verificabile

- Considerare conclusa la prima versione quando collaudo, misure e documentazione previsti fino al passo 6 di `PROJECT.md` sono completi, con i requisiti di pubblicabilità verificati.
- L'automazione della patch, la risposta dell'autore e la migrazione futura non bloccano la conclusione della prima versione.
- Segnalare esplicitamente eventuali criteri non soddisfatti, evitando di presentare il lavoro come completo se mancano verifiche richieste.
