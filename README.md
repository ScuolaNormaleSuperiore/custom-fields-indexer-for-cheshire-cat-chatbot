# WP-Cheshire-ACF-Fields

## Standard di codice

La configurazione PHPCS deriva dal progetto `rag-interaction-logger-monitor`,
con text domain `wp-cheshire-acf-fields` e prefisso `wpca_`.
Controlla i file PHP del progetto, escludendo dipendenze, build, test e traduzioni.

Installare gli strumenti di sviluppo ed eseguire il controllo:

```sh
composer install
composer lint
```

È disponibile anche l'alias `composer lint:php`.
Finché il progetto non contiene file PHP, il comando non analizza codice applicativo.

I parametri di compatibilità sono WordPress 5.8 e PHP 7.4, come dichiarato
da Cheshire Cat Chatbot 2.0.3. Come nel progetto sorgente, le dipendenze
PHPCompatibility sono predisposte, ma il ruleset attiva soltanto lo standard `WordPress`.

## Hook Git

Attivare gli hook una volta per ogni clone:

```sh
git config --local core.hooksPath .githooks
```

Gli hook richiedono Bash (incluso in Git for Windows), PHP e le dipendenze
installate con `composer install`. È possibile indicare PHP con `PHP_BINARY`.
Su sistemi Unix rendere eseguibili gli hook, se necessario:

```sh
chmod +x .githooks/pre-commit .githooks/commit-msg .githooks/check-staged-secrets.sh
```

- `pre-commit` controlla i segreti nelle righe aggiunte all'indice Git e la
  sintassi delle versioni PHP nell'indice, poi esegue PHPCS sul working tree.
  Se in futuro sarà definito lo script Composer `test:unit`, eseguirà anche quello.
  Un errore o l'assenza degli strumenti richiesti blocca il commit.
- `check-staged-secrets.sh` riconosce alcuni formati comuni di credenziali e
  blocca il commit senza stampare i valori. Non sostituisce la revisione dei contenuti.
- `commit-msg` richiede un titolo non vuoto di massimo 72 caratteri e vieta
  i trailer `Co-authored-by` riferiti a Claude, Codex, ChatGPT o OpenAI.

Gli hook non modificano file o indice Git. Le impostazioni locali degli hook
non vengono trasferite automaticamente quando si clona il repository.
