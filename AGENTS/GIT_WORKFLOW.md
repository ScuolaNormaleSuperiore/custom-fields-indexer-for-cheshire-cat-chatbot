# Flusso di lavoro Git

Applicare queste regole solo quando il compito comprende branch, commit o pull request.

**Le AI non fanno mai commit** (decisione dell'utente del 04/12/2026), nemmeno se il compito sembra richiederlo. Alla fine di un intervento propongono il messaggio di commit secondo le regole qui sotto, e il commit lo fa l'utente. Per la stessa ragione non fanno push e non aprono pull request; possono proporne il testo.

## Branch

- Branch di base: `main`.
- Non fare commit direttamente su `main` senza l'approvazione esplicita dell'utente.
- Nome del branch: `<tipo>/<sintesiBreveInCamelCase>`, con tipo `feature/`, `bugfix/`, `security/`, `refactor/`, `docs/` o `build/`.

## Commit

- Titolo in inglese, all'imperativo, di massimo 72 caratteri.
- Non mettere nello stesso commit modifiche non correlate.
- Non aggiungere righe `Co-authored-by` riferite a un'AI: l'hook `commit-msg` le rifiuta.
- Prima di aggiungere i file all'indice, controllare il diff esatto. Non devono entrare credenziali, chiavi del Cat, dettagli della produzione o dati personali. Se si trova un possibile segreto, fermarsi e chiedere all'utente.
- Non aggiungere i file esclusi da Git, come i file delle issue in `AGENTS/`.
- Gli hook in `.githooks/` controllano segreti, sintassi PHP e PHPCS. Vanno attivati come descritto nel README. Non saltarli con `--no-verify`: se un hook fallisce, correggere la causa.

## Pull request

Descrivere:
- il comportamento visibile all'utente;
- le scelte che riguardano la sicurezza;
- le verifiche eseguite e il loro esito;
- gli effetti su installazione e configurazione;
- l'eventuale procedura di rollback, distinguendo codice, dati indicizzati nel Cat e patch.

Citare le voci pertinenti di `DEV/CODE_REVIEW/ISSUES_TODO.md`, se ce ne sono.
