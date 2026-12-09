# Custom Fields Indexer for Cheshire Cat Chatbot

Aggiunge i campi ACF scelti dall'amministratore ai documenti che il plugin [Cheshire Cat Chatbot](https://github.com/webgrafia/cheshire-cat-chatbot) invia alla memoria dichiarativa di [Cheshire Cat AI](https://cheshirecat.ai/).

Cheshire Cat Chatbot indicizza solo il contenuto principale dei post (`post_content`). Se un tema tiene parti importanti delle pagine in campi ACF, il chatbot non le conosce. Questo plugin le aggiunge al testo indicizzato, senza cambiare né il contenuto principale né i metadati.

**Stato:** in sviluppo, nessuna versione rilasciata.

## Requisiti

| Componente | Versione minima |
| --- | --- |
| WordPress | 5.8 |
| PHP | 7.4 |
| Advanced Custom Fields | 6.0, versione gratuita. ACF PRO non è supportato |
| Cheshire Cat Chatbot | 2.0.3 **con il filtro `cheshirecat_declarative_memory_data`** (vedi sotto) |

### Il filtro richiesto in Cheshire Cat Chatbot

Cheshire Cat Chatbot, fino alla 2.0.3, non offre un filtro sul documento che invia al Cat. Serve una modifica di due righe. Finché non è inclusa in una versione ufficiale, va applicata a mano:

1. in `inc/declarative-memory.php`, nella funzione `cheshirecat_upload_to_declarative_memory`, subito prima della riga `$response = $client->createMemoryPoint('declarative', $data);`:

   ```php
   $data = apply_filters( 'cheshirecat_declarative_memory_data', $data, $post );
   ```
2. in `cheshire-cat-chatbot.php`, subito dopo la riga `define( 'CHESHIRE_CAT_VERSION', … );`:

   ```php
   define( 'CHESHIRE_CAT_DECLARATIVE_DATA_FILTER', true );
   ```

Le stesse due righe sono nel file [`cheshire-cat-chatbot-hook.patch`](cheshire-cat-chatbot-hook.patch), per Cheshire Cat Chatbot 2.0.3. Per applicarlo, dalla cartella `wp-content/plugins/cheshire-cat-chatbot`:

```sh
git apply --check percorso/di/cheshire-cat-chatbot-hook.patch
git apply percorso/di/cheshire-cat-chatbot-hook.patch
```

Il primo comando verifica senza modificare niente. Se segnala un errore, il plugin è cambiato rispetto alla 2.0.3: le due righe vanno inserite a mano. Per controllare l'esito, cercare nei due file `cheshirecat_declarative_memory_data` e `CHESHIRE_CAT_DECLARATIVE_DATA_FILTER`.

Da sapere:
- **ogni aggiornamento di Cheshire Cat Chatbot cancella la modifica**, che va riapplicata. Conviene spegnere gli aggiornamenti automatici di quel plugin e riapplicare la patch subito dopo ogni aggiornamento manuale;
- la pagina di questo plugin dice se il filtro c'è: controlla sia la costante sia la riga del filtro nel file, e segnala anche una patch applicata a metà;
- gli scanner di integrità dei plugin, come Wordfence, segnaleranno i due file come modificati;
- senza funzioni agganciate, il filtro restituisce i dati invariati: la patch da sola non cambia niente.

## Installazione

1. Crea il pacchetto dal repository, con `HEAD` sul commit da installare (per un rilascio, sul relativo tag):

   ```sh
   composer build:zip
   ```

   Crea `dist/custom-fields-indexer-for-cheshire-cat-chatbot-<versione>.zip` con `git archive`, quindi solo dal codice committato: se ci sono modifiche non committate a file tracciati si ferma, come se la versione nell'intestazione del plugin e in `WPCA_VERSION` non coincidono. Lo zip contiene solo il codice del plugin, il README, la licenza e il file della patch: test, configurazioni di sviluppo, script e documenti per gli agenti sono esclusi (`export-ignore` in `.gitattributes`), e lo script verifica che non ci siano.
2. Caricalo da **Plugin → Aggiungi nuovo → Carica plugin**, oppure estrailo in `wp-content/plugins/`.
3. Applica la patch a Cheshire Cat Chatbot (vedi «Il filtro richiesto in Cheshire Cat Chatbot») e attiva il plugin.
4. Scegli tipi e campi nella pagina del plugin, poi rilancia la sincronizzazione massiva di Cheshire Cat Chatbot.

## Come funziona

Il plugin si aggancia al filtro `cheshirecat_declarative_memory_data`. Quando Cheshire Cat Chatbot indicizza un post, al salvataggio o nella sincronizzazione massiva, il plugin aggiunge dopo `post_content` i campi ACF scelti per quel tipo di post. L'invio al Cat resta di Cheshire Cat Chatbot: questo plugin non fa chiamate a servizi esterni.

Ogni campo diventa un blocco «Etichetta: valore», con l'etichetta ACF, nello stesso stile che Cheshire Cat Chatbot usa per i prodotti WooCommerce. I blocchi sono separati da una riga vuota. Se il valore inizia con un elenco o una tabella, dopo l'etichetta si va a capo:

```text
<post_content>

Ufficio: Servizio Sistemi Informativi

Prerequisiti: Essere dipendenti o collaboratori.
Avere un account istituzionale.

Funzionalità:
- Accesso remoto sicuro alle risorse interne
- Connessione alle workstation di ricerca
```

- `post_content` arriva al Cat come lo prepara Cheshire Cat Chatbot; i metadati (`origin`, `url`, `wp_id`, `title`) restano invariati, quindi il widget mostra le fonti come prima.
- Se `post_content` è vuoto, il documento inizia dal primo campo.
- I campi vuoti si saltano, anche quando contengono solo HTML vuoto come `<p></p>`.
- Senza ACF, senza impostazioni, o in caso di errore interno, il documento resta quello originale. Un errore viene scritto nel log di PHP e mostrato nella pagina del plugin.

## Configurazione

La pagina è in **Impostazioni → Cheshire ACF Indexer** ed è riservata agli amministratori (`manage_options`). Ci si arriva anche dal link «Settings» del plugin nell'elenco dei plugin. Ha due schede: **Settings**, con la scelta di tipi e campi, e **Preview**, con l'anteprima. Gli avvisi compaiono sopra le schede, visibili da entrambe.

- **Tipi di post:** sono proposti solo i tipi già indicizzati da Cheshire Cat Chatbot che hanno almeno un campo ACF supportato. Se in Cheshire Cat Chatbot non è selezionato nessun tipo, quel plugin li indicizza tutti, e sono proposti tutti i tipi pubblici con almeno un campo supportato. All'inizio nessun tipo è abilitato.
- **Campi:** sotto ogni tipo, una casella per ogni campo supportato, con etichetta, nome e tipo. Tipo e campi sono collegati: abilitando un tipo si spuntano tutti i suoi campi, e basta togliere quelli che non servono; togliendo la spunta al tipo si tolgono anche quelle dei campi. Spuntare un campo abilita il suo tipo. I campi di un tipo non abilitato non si salvano.
- **Campi aggiunti in seguito** al tema o ai gruppi ACF: compaiono non spuntati e non entrano finché non si spuntano e si salva.
- **Rinominare un campo** non rompe la scelta, perché si salvano le chiavi ACF (`field_…`), non i nomi. Le chiavi di campi eliminati si tolgono da sole al salvataggio successivo.
- **Togliere la spunta a tutti i campi** di un tipo equivale a disabilitarlo.
- **Se un tipo viene disabilitato in Cheshire Cat Chatbot** (pagina *Configuration*), la sua scelta di campi si toglie da sola: riabilitandolo, i campi vanno scelti di nuovo. In ogni caso il plugin non aggiunge campi a un tipo che Cheshire Cat Chatbot non indicizza secondo la sua configurazione, nemmeno se lo si spunta in una sincronizzazione massiva.
- **Se ACF non è attivo**, salvare non modifica la scelta dei campi, perché il plugin non può verificarli.
- **Dopo ogni modifica** alle impostazioni o ai campi ACF del tema, va rilanciata la sincronizzazione massiva di Cheshire Cat Chatbot per i tipi interessati: i documenti già nel Cat si aggiornano solo così, o con un nuovo salvataggio del post. Dopo il salvataggio la pagina lo ricorda, con un link a Cheshire Cat Chatbot.

### Riservatezza

Un campo non è necessariamente pubblico solo perché il post è pubblicato: il tema potrebbe non mostrarlo. Prima di abilitare un tipo, controlla con l'anteprima che non entrino dati interni. Attenzione in particolare alle relazioni verso persone, che portano nel Cat dei nomi.

## Campi supportati

Il plugin trova i campi con le API di ACF (`acf_get_field_groups` per il tipo di post, poi `acf_get_fields`), nell'ordine dei gruppi e dei campi. Legge i valori **non formattati**, per chiave, così non passano dai filtri di `the_content`.

| Tipo ACF | Cosa entra nel testo |
| --- | --- |
| `text`, `textarea`, `wysiwyg` | Il testo, convertito come descritto sotto |
| `email` | L'indirizzo |
| `file` | Titolo, descrizione (o, se manca, didascalia) e URL assoluto dell'allegato, uno per riga. Non il contenuto del file. Se l'allegato non esiste più, il campo si salta |
| `relationship`, `post_object` | I titoli dei post collegati **pubblicati**, separati da «, », nell'ordine salvato. Né contenuto né URL. Se nessun post collegato è pubblicato, il campo si salta |
| `date_picker`, `date_time_picker`, `time_picker` | La data o l'ora in ISO 8601 (`2026-12-02`, `2026-12-02 14:30`, `14:30`), senza conversione di fuso orario. I valori non validi si saltano |

Titoli di post collegati e allegati si leggono da `post_title` e si puliscono come il testo, senza passare dal filtro `the_title`.

**Tipi non supportati:**

| Tipo ACF | Perché |
| --- | --- |
| `password` | Mai: è un segreto |
| `url`, `link`, `oembed`, `page_link` | Link esterni o ad altre pagine |
| `image` | Nessun testo utile |
| `taxonomy`, `user` | ID di termini o utenti; i nomi degli utenti possono non essere pubblici |
| `select`, `radio`, `checkbox`, `button_group` | Valori tecnici delle scelte |
| `true_false`, `number`, `range` | Valori senza contesto |
| `color_picker`, `google_map` e altri tipi di mappa | Valori tecnici |
| `message`, `tab`, `accordion` | Elementi di impaginazione |
| `group` | Non ancora supportato |
| `repeater`, `flexible_content`, `clone`, `gallery` | Esistono solo in ACF PRO, che il plugin non gestisce |
| Tipi aggiunti da altri plugin | Non supportati, salvo un gestore aggiunto con il filtro `wpca_field_handlers` |

### Conversione da HTML a testo

Il risultato è testo semplice, senza markup. La pulizia segue quella che Cheshire Cat Chatbot applica a `post_content`, con un passo prima per non perdere la struttura:

1. i tag di struttura diventano testo:
   - paragrafi, `br`, titoli e `div` diventano a capo;
   - ogni voce di elenco, numerato o no, inizia con «- »; le voci di un elenco annidato sono rientrate di due spazi per livello;
   - il testo della voce padre che riprende dopo un sottoelenco va su una nuova riga, allo stesso rientro del padre e senza un nuovo trattino; se non c'è testo visibile, non si aggiunge una riga vuota;
   - le celle di tabella sono separate da « | », una riga per riga; le intestazioni sono una riga come le altre;
   - dentro una voce di elenco o una tabella, paragrafi e `br` diventano spazi, così ogni tratto di testo della voce e ogni riga di tabella restano su una riga;
2. `strip_shortcodes`;
3. `wp_strip_all_tags`, che toglie tutti gli altri tag e lascia il testo dei link, senza URL;
4. decodifica delle entità HTML in UTF-8 (`&nbsp;` diventa uno spazio). Avviene per ultima: un testo scritto come `&lt;b&gt;` resta il testo letterale `<b>`;
5. spazi multipli ridotti a uno, salvo il rientro degli elenchi annidati; al massimo una riga vuota consecutiva; le voci di elenco vuote si tolgono.

Esempio, da un campo «Per iniziare»:

```text
Per iniziare:
- Scaricare il software GlobalProtect Agent.
- Seguire le istruzioni per il proprio sistema operativo:
  - Windows: consultare la guida dedicata per Windows.
  - Mac: consultare la guida dedicata per Mac.
- Avviare GlobalProtect Agent.
```

## Anteprima

Mostra, per un post, il documento che verrebbe inviato al Cat, **senza inviare niente**: testo completo, campi inclusi (chiave, etichetta, tipo, lunghezza), campi saltati con il motivo e lunghezza totale. I motivi sono: campo vuoto (`empty`); valore non valido, come un'email malformata o una data in un altro formato (`invalid`); allegato o post collegato che non esiste più o non è pubblicato (`unavailable`); valore scartato da un gestore aggiunto con `wpca_field_handlers`, di cui il plugin non conosce il motivo (`skipped`). Sopra una soglia di lunghezza compare un avviso, perché il documento diventa un solo vettore e i modelli di embedding hanno un limite di token. Il testo non viene mai troncato.

- Nella scheda **Preview** della pagina del plugin, per un post pubblicato di un tipo abilitato: scegliendolo fra gli ultimi 20 di ogni tipo o indicandone l'ID. Usa le impostazioni salvate: le modifiche non ancora salvate nella scheda Settings non contano. Nella scheda Settings, ogni tipo già abilitato con almeno un post pubblicato ha un link «Preview» che apre l'anteprima del suo post più recente.
- Da terminale: `wp custom-fields-indexer preview <post_id>`. Accetta qualsiasi ID, ma segnala se il post non verrebbe indicizzato. Mostra sempre il documento effettivo: se per un tipo che Cheshire Cat Chatbot non indicizza più è rimasta una scelta di campi, i campi non vengono aggiunti, come nell'indicizzazione, compaiono con stato `not_applied` e un avviso invita a salvare le impostazioni.

L'anteprima usa lo stesso codice dell'indicizzazione. La pulizia di `post_content` invece riproduce quella di Cheshire Cat Chatbot 2.0.3: se una versione futura la cambia, anteprima e documento inviato possono differire.

Se la lettura di un campo o un suo gestore genera un errore, la pagina e il comando CLI mostrano una diagnosi e soltanto il contenuto originale, senza i campi ACF. Il report dei campi non viene mostrato, perché potrebbe essere incompleto. L'anteprima non invia nulla, non scrive un errore di indicizzazione nel log PHP e non modifica l'ultimo errore salvato in `wpca_last_error`.

## Avvisi nella pagina del plugin

- Cheshire Cat Chatbot non attivo.
- Filtro assente, patch applicata a metà, o file di Cheshire Cat Chatbot non leggibile.
- ACF non attivo.
- Errore durante l'ultima indicizzazione, con data, post e messaggio. Il pulsante «Clear» lo toglie, quando è risolto.
- Un tipo abilitato che Cheshire Cat Chatbot non indicizza più, o che non ha più campi supportati.

Se il filtro manca o la patch è applicata a metà e almeno un tipo è abilitato, l'avviso compare anche nel resto dell'amministrazione, agli amministratori, con il link alla pagina del plugin: succede tipicamente dopo un aggiornamento di Cheshire Cat Chatbot.

## Limiti noti

- Sono trovati solo i gruppi ACF che si applicano al **tipo di post** nel suo insieme. Comportamento verificato con ACF 6.8.12 dai test di integrazione:
  - un gruppo legato solo a un modello di pagina, o al tipo di post **e** a un'altra condizione (modello di pagina, categoria, singolo post), non compare: i suoi campi non si possono scegliere e non vengono indicizzati;
  - un gruppo con più regole alternative (**o**) compare se una di esse è il solo tipo di post; nei post a cui non si applica, i suoi campi sono vuoti e vengono saltati.
- Il campo contenitore `group` non è supportato.
- ACF PRO e i suoi tipi di campo (`repeater`, `flexible_content`, `clone`, `gallery`) non sono gestiti.
- Il contenuto dei file allegati, per esempio il testo dei PDF, non viene indicizzato.
- Le etichette sono quelle dei gruppi ACF, nella lingua in cui sono scritte; se sono traducibili, nella lingua dell'amministrazione, perché l'indicizzazione gira in WP-Cron o in AJAX. In un sito multilingue una pagina italiana può quindi avere etichette inglesi, o il contrario. Il testo dei campi resta nella lingua del post.
- I titoli dei post collegati sono quelli del momento dell'indicizzazione: se cambiano, i documenti che li citano si aggiornano alla sincronizzazione successiva.
- Cheshire Cat Chatbot non decodifica le entità HTML di `post_content`, mentre questo plugin le decodifica nei campi ACF.
- I prodotti WooCommerce, che Cheshire Cat Chatbot tratta in modo particolare, non sono riprodotti dall'anteprima.

## Disattivazione e ripristino

- **Codice:** disattivando il plugin, i nuovi invii contengono solo `post_content`.
- **Dati già nel Cat:** disattivare il plugin, togliere un campo o disabilitare un tipo **non toglie dal Cat il testo già inviato.** Per tornare ai documenti originali, rilancia la sincronizzazione massiva di Cheshire Cat Chatbot per i tipi interessati.
- **Patch:** senza questo plugin non ha effetto; sparisce al prossimo aggiornamento di Cheshire Cat Chatbot, se non la si riapplica.
- **Disinstallazione:** cancella le opzioni del plugin (`wpca_*`).

## Estendere il plugin

Il filtro `wpca_field_handlers` permette di aggiungere o sostituire il gestore di un tipo di campo ACF, anche di tipi definiti da altri plugin. Riceve l'array che collega ogni tipo al suo gestore. Un gestore ha questa firma:

```php
/**
 * @param array   $field     Definizione del campo ACF.
 * @param mixed   $raw_value Valore non formattato.
 * @param WP_Post $post      Post indicizzato.
 * @return string Testo pulito, senza etichetta; stringa vuota per saltare il campo.
 */
function ( array $field, $raw_value, WP_Post $post ): string
```

Etichetta, formato del blocco e ordine sono gestiti dal plugin. Se un gestore aggiunto o sostituito restituisce una stringa vuota per un valore non vuoto, l'anteprima mostra il campo come `skipped`, perché il plugin non conosce le regole di quel gestore.

## Sviluppo

La specifica, le decisioni e i passi del progetto sono in [AGENTS/PROJECT.md](AGENTS/PROJECT.md).

### Standard di codice

La configurazione PHPCS deriva dal progetto `rag-interaction-logger-monitor`,
con text domain `custom-fields-indexer-for-cheshire-cat-chatbot` e prefisso `wpca_`.
Controlla i file PHP del progetto, escludendo dipendenze, build, test e traduzioni.

Installare gli strumenti di sviluppo ed eseguire il controllo:

```sh
composer install
composer lint
```

È disponibile anche l'alias `composer lint:php`.

I parametri di compatibilità sono WordPress 5.8 e PHP 7.4, come dichiarato
da Cheshire Cat Chatbot 2.0.3. Come nel progetto sorgente, le dipendenze
PHPCompatibility sono predisposte, ma il ruleset attiva soltanto lo standard `WordPress`.

### Test e analisi statica

```sh
composer test:unit
composer phpstan
```

- `test:unit` esegue i test di unità con PHPUnit 9.6 e Brain Monkey, senza WordPress
  (`phpunit.xml.dist`, cartella `tests/Unit`).
- `phpstan` analizza il codice del plugin e i test al livello 8, come PHP 7.4,
  con gli stub di WordPress, ACF, WP-CLI e della libreria di test di WordPress (`phpstan.neon.dist`).

### Test di integrazione

Girano su un WordPress vero con ACF gratuito 6.8.12 e PHP 7.4, in Docker con
[`wp-env`](https://www.npmjs.com/package/@wordpress/env) (`.wp-env.json`).
Richiedono Docker e Node 22.13 o successivo, oltre a `composer install`.

```sh
npm install          # una volta: installa wp-env
npm run env:start    # avvia l'ambiente (il primo avvio scarica immagini, WordPress e ACF)
composer test:integration
npm run env:stop     # ferma l'ambiente
```

- `test:integration` esegue PHPUnit nel container `cli` di `wp-env`
  (`phpunit-integration.xml.dist`, cartella `tests/Integration`). La libreria di test
  di WordPress usa tabelle con il prefisso `wptests_` e le ricrea a ogni esecuzione.
- I test registrano nel codice un tipo di post e alcuni gruppi ACF, e verificano
  scoperta dei campi, lettura dei valori salvati, filtro, anteprima e gruppi con condizioni miste.
- `composer test:all` esegue i test di unità e poi quelli di integrazione; si ferma al primo
  gruppo che fallisce. Richiede anch'esso l'ambiente `wp-env` avviato.
- Il sito di sviluppo di `wp-env` risponde su `http://localhost:8888`
  (utente `admin`, password `password`).

### Hook Git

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
  Esegue poi i test di unità (`composer test:unit`).
  Un errore o l'assenza degli strumenti richiesti blocca il commit.
- `check-staged-secrets.sh` riconosce alcuni formati comuni di credenziali e
  blocca il commit senza stampare i valori. Non sostituisce la revisione dei contenuti.
- `commit-msg` richiede un titolo non vuoto di massimo 72 caratteri e vieta
  i trailer `Co-authored-by` riferiti a Claude, Codex, ChatGPT o OpenAI.

Gli hook non modificano file o indice Git. Le impostazioni locali degli hook
non vengono trasferite automaticamente quando si clona il repository.

### Nuova versione

Le modifiche di ogni versione sono in [CHANGELOG.md](CHANGELOG.md). Per una nuova versione:

1. aggiorna il numero, secondo il versionamento semantico, in tre punti: intestazione del plugin (`Version:`), costante `WPCA_VERSION` e `VERSION.txt`, che contiene solo il numero;
2. aggiungi in `CHANGELOG.md` la sezione `## [x.y.z] - AAAA-MM-GG` e il link di confronto in fondo;
3. dopo il commit, crea lo zip con `composer build:zip`: si ferma se i tre numeri non coincidono o se il changelog non ha la sezione della versione.

## Licenza

GPL-3.0-or-later, come Cheshire Cat Chatbot. Vedi [LICENSE](LICENSE).
