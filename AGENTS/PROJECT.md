# Progetto

Specifica, decisioni e passi di Custom Fields Indexer for Cheshire Cat Chatbot, per chi sviluppa il plugin, persone o AI. Il comportamento visibile a chi usa il plugin è descritto nel [README](../README.md), che è il riferimento per: requisiti, patch, formato del documento, configurazione, tipi di campo supportati, conversione da HTML, anteprima, avvisi, limiti e ripristino. Questo file non lo ripete.

Le decisioni sono state prese con l'utente tra il 2 e il 9 dicembre 2026. Per cambiarne una, aggiornare questo file o il README nello stesso intervento.

## 1. Identità

| | Valore |
| --- | --- |
| Nome | Custom Fields Indexer for Cheshire Cat Chatbot |
| Slug e text domain | `custom-fields-indexer-for-cheshire-cat-chatbot` (46 caratteri). Il nome precedente, «WP Cheshire ACF Fields», non era ammesso su WordPress.org: «WP» è vietato, `wp` è bloccato nello slug, e ACF e Cheshire Cat Chatbot sono nomi di terzi, ammessi solo dopo «for» o «with» (linea guida 17). ACF si cita nella descrizione |
| File principale | `custom-fields-indexer-for-cheshire-cat-chatbot.php` |
| Cartella | `custom-fields-indexer-for-cheshire-cat-chatbot`, uguale allo slug, sia in sviluppo sia nello zip di rilascio. Fino al 4 dicembre 2026 si chiamava `wp-cheshire-acf-fields` |
| Prefisso | `wpca_` per funzioni, opzioni, hook e nonce; `WPCA_` per le costanti. Segue la famiglia: `wpct_` (WP Cheshire Timeout), `wpctw_` (WP Cheshire Typewriter). Scartato `wcaf_`, perché `wc_` è di WooCommerce |
| Opzioni | `wpca_fields` (configurazione), `wpca_last_error` (ultimo errore del filtro) |
| Comandi WP-CLI | `wp custom-fields-indexer preview <post_id>`; più avanti, forse, `wp custom-fields-indexer patch` (§ 9) |
| Repository | <https://github.com/ScuolaNormaleSuperiore/custom-fields-indexer-for-cheshire-cat-chatbot>. GitHub reindirizza il vecchio indirizzo, `wp-cheshire-acf-fields` |
| Licenza | GPL-3.0-or-later, come Cheshire Cat Chatbot, così il codice si può portare nel plugin originale |
| Plugin originale | [webgrafia/cheshire-cat-chatbot](https://github.com/webgrafia/cheshire-cat-chatbot), 2.0.3 |
| Versioni minime | WordPress 5.8 e PHP 7.4, come Cheshire Cat Chatbot 2.0.3. ACF 6.0, solo versione gratuita (decisione del 4 dicembre 2026): PRO non si gestisce né si collauda. Il collaudo locale avviene su ACF gratuito 6.8.12 |

**Pubblicabilità** (decisione del 4 dicembre 2026, dopo la verifica con la skill `wp-plugin-directory-guidelines`):
- **il codice è conforme fin da subito** alle linee guida di WordPress.org;
- **la pubblicazione è possibile solo quando una versione ufficiale di Cheshire Cat Chatbot contiene il filtro** (fase 2, § 10). La linea guida 16 respinge un plugin la cui funzione principale richiede qualcosa che non esiste nel plugin pubblicato da cui dipende, e chiedere di modificare i file di un altro plugin non sarebbe accettato;
- pubblicabile non vuol dire pubblicato: l'invio alla directory si fa solo su decisione esplicita dell'utente;
- l'eventuale automazione della patch (§ 9) resta comunque fuori dal pacchetto pubblicabile: le linee guida non la citano esplicitamente, ma non avrebbe senso in un plugin che si pubblica solo quando la patch non serve più.

## 2. Problema

Cheshire Cat Chatbot 2.0.3 indicizza solo `post_content`: la funzione `cheshirecat_upload_to_declarative_memory` in `inc/declarative-memory.php` lo invia come un solo documento e non legge campi ACF né offre un filtro.

Sul sito ICT della Scuola Normale il tema tiene le sezioni delle pagine dei servizi (Funzionalità, Prerequisiti, Per iniziare, Tariffe) in campi ACF `wysiwyg`. Una misura del 2 dicembre 2026 ha trovato che il Cat ha solo il primo paragrafo delle pagine dei servizi, con circa 1770 frasi mancanti su 145 pagine, mentre le FAQ, che stanno in `post_content`, sono coperte al 94%. Esempio: la pagina della VPN spiega nella sezione «Per iniziare» quale client usare su Windows e Mac, ma il chatbot conosce solo la procedura Linux, che è una FAQ.

## 3. Strategia: due fasi

| Fase | Cosa | Per chi |
| --- | --- | --- |
| **1, attuale** | Patch di due righe a Cheshire Cat Chatbot (il filtro e una costante) e questo plugin, che usa il filtro | Per noi: funziona subito, senza aspettare l'autore. Il plugin si disattiva con un clic |
| **2, definitiva** | Pull request all'autore: il filtro più un modulo integrato che aggiunge i campi ACF, con l'interfaccia nel backoffice di Cheshire Cat Chatbot (§ 10) | Per tutti: elimina la patch e il plugin separato |

- Le due fasi devono produrre **lo stesso testo indicizzato**, così il passaggio non cambia il recall.
- Stato del repository dell'autore al 2 dicembre 2026: `main` alla 2.0.1, mentre WordPress.org distribuisce la 2.0.3; una pull request precedente sul timeout è aperta senza risposta dal 25 novembre. L'accettazione è incerta, quindi **la fase 1 deve reggersi da sola per un tempo indefinito**.

**Perimetro della prima versione:** una pagina di impostazioni, una sola opzione di configurazione, l'aggancio al filtro, l'estrazione dei campi, l'anteprima, gli avvisi e le istruzioni per la patch manuale.

**Fuori dalla prima versione:** l'automazione della patch, la convivenza con un futuro modulo dell'autore, il campo contenitore `group`, le regole di posizione diverse dal tipo di post, il testo dei PDF, la divisione dei documenti lunghi (§ 11).

**Il progetto è concluso al passo 6** (§ 8): collaudo, misura superata, documentazione completa. Automazione della patch, risposta dell'autore e migrazione non bloccano la conclusione.

## 4. Principi

- **Nessun valore scritto nel codice.** I tipi si leggono dall'opzione `cheshire_plugin_declarative_memory_post_types` di Cheshire Cat Chatbot, i campi dalle API di ACF. Nessun nome di tipo, campo, gruppo, etichetta o URL del sito ICT nel codice: solo nella documentazione e nei test, come esempi. Lezione da WP Cheshire Timeout, che dipendeva da un indirizzo scritto nel codice e ha smesso di funzionare senza avvisi quando l'indirizzo è cambiato.
- **Nessun guasto silenzioso.** Ogni condizione che fa smettere il plugin di agire si vede nella sua pagina (elenco nel README, *Avvisi*).
- **La pagina mostra a cosa si applica:** per ogni tipo, i campi letti in quel momento, lo stato del filtro e l'anteprima.
- **Un solo meccanismo, il filtro.** Niente intercettazione delle chiamate HTTP, nessuna modifica al Cat o a RAG Guardrails, nessuna chiamata a servizi esterni.
- **Senza impostazioni attive, il testo indicizzato resta identico a oggi.**
- **Semplicità.** Funzioni piccole, gestori condivisi fra tipi simili, un array come registro. Classi, dipendenze e astrazioni solo per una necessità concreta.

## 5. Specifica tecnica

### Il filtro nel plugin originale

Il codice della patch è nel README. Le due righe servono a cose diverse:

| Segnale | Significa | Chi lo definisce |
| --- | --- | --- |
| Costante `CHESHIRE_CAT_DECLARATIVE_DATA_FILTER` | Il filtro esiste | La patch della fase 1 e poi la versione dell'autore |
| Un secondo segnale, per esempio `CHESHIRE_CAT_ACF_FIELDS_MODULE` | Il modulo ACF è integrato nel plugin originale | Solo la versione dell'autore, da concordare (§ 10). La prima versione non lo legge |

Il filtro copre sia il salvataggio di un post sia la sincronizzazione massiva, perché passano entrambi da `cheshirecat_upload_to_declarative_memory`.

**Controllo della patch**, in sola lettura: la costante è definita? Il file `inc/declarative-memory.php` contiene `apply_filters( 'cheshirecat_declarative_memory_data'`?

| Costante | Stringa nel file | Avviso |
| --- | --- | --- |
| Sì | Sì | Nessuno |
| No | No | «Filtro assente», con il rimando alle istruzioni |
| Sì | No, o il contrario | «Patch applicata a metà», con il punto mancante |
| — | File non trovato o non leggibile | «Impossibile verificare la patch», con il percorso cercato |

Non verifica posizione né duplicati: quella diagnostica spetta all'eventuale script di riapplicazione (§ 9).

Realizzazione (sotto-passo 4.4, 9 dicembre 2026), in `includes/status.php`:
- Cheshire Cat Chatbot è considerato attivo se definisce `CHESHIRE_CAT_PLUGIN_DIR`, da cui si ricava il percorso del file; altrimenti l'esito è «non attivo» e la patch non si controlla;
- la riga del filtro si riconosce con un'espressione regolare che accetta qualsiasi spaziatura e tipo di virgolette, così anche la versione dell'autore, formattata in un altro modo, risulta valida;
- `wpca_get_notices()` raccoglie gli avvisi come dati (codice, gravità `error` o `warning`, dettagli); i testi e la visualizzazione sono del sotto-passo 4.6. Senza ACF i tipi abilitati non si controllano, perché risulterebbero tutti senza campi: basta l'avviso «ACF non attivo».

### Comportamento verificato di Cheshire Cat Chatbot 2.0.3

Verificato nel codice il 4 dicembre 2026:
- `content` è `post_content` passato da `strip_shortcodes` e poi `wp_strip_all_tags`, senza il titolo, che va solo nei metadati. Fanno eccezione i prodotti WooCommerce, con «Short Description: …» e «Product Characteristics:», da cui viene lo stile dei blocchi;
- la funzione è protetta da `try/catch (\Exception)`, che non intercetta gli `Error` di PHP;
- al salvataggio di un post programma un evento WP-Cron; un secondo salvataggio entro 10 secondi è ignorato per via di un transient;
- la sincronizzazione massiva gira in una richiesta AJAX dell'amministrazione;
- per ogni post, **prima cancella** il documento per `wp_id` e **poi carica** quello nuovo: se il caricamento fallisce, il post sparisce dal Cat fino alla sincronizzazione successiva;
- intestazione: `Requires at least: 5.8`, `Requires PHP: 7.4`.

### Scoperta e lettura dei campi

1. Gruppi del tipo: `acf_get_field_groups( [ 'post_type' => $tipo ] )`, ordinati per `menu_order`. Comprende i gruppi registrati nel codice con `acf_add_local_field_group`. Interfaccia e indicizzazione usano lo stesso metodo, così ogni campo selezionabile è indicizzabile e viceversa.
2. Campi di ogni gruppo: `acf_get_fields( $gruppo )`, nell'ordine del gruppo.
3. Si scartano i tipi non supportati e i contenitori; restano solo i campi la cui chiave è tra quelle scelte.
4. Valore: `get_field( $campo['key'], $post->ID, false )`, per chiave e non formattato.

Le regole per ogni tipo di campo e per la conversione da HTML sono nel README (*Campi supportati*).

### Gestori dei tipi di campo

- Un gestore per tipo: una funzione che riceve definizione, valore non formattato e post, e restituisce il testo pulito senza etichetta, o una stringa vuota per «salta». Firma nel README (*Estendere il plugin*): è un'interfaccia pubblica, non va cambiata.
- Tipi simili condividono il gestore: `text`, `textarea` e `wysiwyg`; `relationship` e `post_object`; i tre tipi di data.
- Un array collega ogni tipo ACF al suo gestore, estendibile con il filtro `wpca_field_handlers`. Nella fase 2 diventa un filtro del plugin originale.
- In PHP 7.4 `mixed` non si può dichiarare come tipo: resta nel PHPDoc.
- **Motivo dei campi saltati** (decisione del 9 dicembre 2026, dopo la revisione del codice): un gestore restituisce solo testo o stringa vuota, quindi il motivo non può venire da lui senza cambiare la firma pubblica. Lo ricava `wpca_get_skip_status()` (`includes/fields.php`) da tipo, valore non formattato e gestore usato: `empty` se il valore è vuoto (`wpca_is_empty_value()`) o è testo senza contenuto dopo la pulizia dell'HTML; `invalid` e `unavailable` solo per i gestori del plugin, che si riconoscono confrontandoli con `wpca_get_default_field_handlers()`; `skipped`, neutro, per un gestore sostituito o aggiunto con il filtro, di cui il plugin non conosce le regole. Le etichette sono nel README (*Anteprima*).

### Conversione da HTML: decisioni

Prese il 4 dicembre 2026 al passo 2, sui campi pubblicati del sito ICT; le regole sono nel README (*Conversione da HTML a testo*):
- **elenchi annidati rientrati di due spazi per livello**: 11 campi dei servizi ne contengono, e il rientro tiene i dettagli sotto il passo a cui appartengono;
- **tabelle con la regola semplice**, intestazioni come una riga qualsiasi: nessun campo di testo pubblicato contiene tabelle;
- **etichette ACF lasciate come sono**: nel tema sono scritte in inglese anche per le pagine italiane. Il loro effetto si valuta con i criteri 4 e 5 del § 7; se peggiorano, si decide allora fra etichette personalizzate nel plugin o tradotte nel tema.

### Interfaccia e test di integrazione: decisioni

Prese il 9 dicembre 2026, prima del passo 4. Il comportamento visibile all'amministratore è nel README (*Configurazione*, *Anteprima*, *Avvisi*); qui le ragioni e i dettagli per lo sviluppo.

**Test di integrazione**
- **WordPress di test con `wp-env`** (Docker e Node), non con `install-wp-tests.sh`: ambiente isolato e ripetibile, che non tocca il database del sito Local. Node diventa un prerequisito di sviluppo, solo per questi test.
- **ACF gratuito con versione fissa** nella configurazione di `wp-env` (lo zip di WordPress.org), così i test girano davvero sulla versione gratuita e si accorgono dell'uso di funzioni di PRO, che gli stub di PHPStan non segnalano (§ 7).
- **Realizzazione** (sotto-passo 4.2, 9 dicembre 2026):
  - `@wordpress/env` fissato alla 12.2.0, PHP 7.4 come la versione minima, ACF 6.8.12 come il sito locale; WordPress è l'ultima versione;
  - un solo ambiente, con `testsEnvironment: false`: `wp-env` 12 dichiara deprecato l'ambiente di test separato. I test girano nel container `cli`, che contiene la libreria di test; questa usa tabelle con il prefisso `wptests_` e non tocca il sito di sviluppo di `wp-env`;
  - configurazione PHPUnit separata, `phpunit-integration.xml.dist`, invece di una seconda suite in `phpunit.xml.dist`: i due bootstrap sono incompatibili, perché i test di unità simulano le funzioni di WordPress con Brain Monkey;
  - `yoast/phpunit-polyfills`, richiesto dalla libreria di test di WordPress, e `php-stubs/wordpress-tests-stubs` per PHPStan, che analizza anche i test di integrazione.

**Pagina delle impostazioni**
- **Posizione:** in Impostazioni, non nel menu di Cheshire Cat Chatbot; link «Impostazioni» nell'elenco dei plugin. Opzione registrata con la Settings API, che gestisce anche il nonce; validazione nel `sanitize_callback` (§ 5, *Opzione `wpca_fields`*).
- **Tipi proposti quando Cheshire Cat Chatbot non ha tipi selezionati:** con `cheshire_plugin_declarative_memory_post_types` vuota il plugin originale indicizza tutti i tipi (`wpca_is_indexed_post_type`), quindi la pagina propone tutti i tipi pubblici con almeno un campo supportato. La validazione segue la stessa regola.
- **Tipo e campi collegati, con un piccolo script** (decisione rivista il 9 dicembre 2026, dopo le prove dell'utente sull'interfaccia: con i campi sempre spuntati, togliere la spunta a un tipo lasciava spuntati i suoi campi, ed era controintuitivo). `assets/js/admin.js`, JavaScript senza dipendenze, caricato solo nella pagina del plugin:
  - togliere la spunta a un tipo la toglie a tutti i suoi campi, spuntarlo li spunta tutti;
  - spuntare un campo abilita il tipo, togliere l'ultimo lo disabilita;
  - all'apertura, i campi dei tipi non abilitati compaiono vuoti.

  Senza JavaScript la pagina resta funzionante come prima: il server stampa i campi di un tipo non abilitato già spuntati, e al salvataggio si ignorano se la casella del tipo non è spuntata. Per un tipo abilitato si spuntano solo le chiavi salvate, così i campi nuovi restano fuori.
- **Scelta del post per l'anteprima:** un tipo può avere centinaia di post (234 FAQ sul sito ICT), quindi un campo per l'ID più un menu con gli ultimi 20 post pubblicati per ogni tipo abilitato. Invio con GET e ricarica della pagina, senza AJAX. L'anteprima della pagina accetta solo post pubblicati di tipi abilitati; da WP-CLI resta possibile qualsiasi ID.
- **Schede Settings e Preview** (decisione del 9 dicembre 2026, dopo il passo 4, per separare meglio le due parti): schede native `nav-tab-wrapper`, scelte con il parametro `tab` dell'indirizzo (`tab=preview`; qualsiasi altro valore mostra Settings), senza JavaScript. Avvisi e promemoria della sincronizzazione restano sopra le schede; il modulo dell'anteprima porta `tab=preview` per restare sulla sua scheda; le due schede si collegano a vicenda con un link nel testo, e la Preview ricorda che usa le impostazioni salvate. Ogni tipo abilitato (secondo le impostazioni salvate) con almeno un post pubblicato ha nella scheda Settings un link «Preview» all'anteprima del suo post pubblicato più recente (`wpca_get_latest_post_id()`). In `includes/admin.php`: `wpca_get_current_tab()`, `wpca_get_tab_url()`, `wpca_render_tabs()`, `wpca_render_settings_form()`.
- **Realizzazione dell'anteprima** (sotto-passo 4.7, 9 dicembre 2026), in `includes/admin.php`: inizialmente una sezione «Preview» sotto il modulo delle impostazioni, poi spostata nella scheda Preview con il sotto-passo 4.9. Usa un modulo GET separato (parametri `wpca_preview` dal menu e `wpca_preview_id`, che prevale). `wpca_get_preview_post()` accetta solo post pubblicati di tipi abilitati e ammessi; il documento va in una `textarea` in sola lettura, che conserva gli a capo e passa da `esc_textarea`. Collaudo: sui 10 documenti di prova l'anteprima della pagina, scaricata via HTTP, coincide con quella di WP-CLI.
- **Collaudo del passo 4** (sotto-passo 4.8, 9 dicembre 2026), nel sito locale con la configurazione di 8 tipi scelta dall'utente: `composer test:all`, `composer lint` e `composer phpstan` superati; `wpca_fields` salvato già valido (`wpca_validate_fields()` lo restituisce invariato), patch «ok», nessun avviso; documenti di prova sincronizzati con il Cat locale, criteri 1 e 2 superati su tutti e 10; pagina del plugin (con anteprima, ID inesistente e promemoria), pagina di sincronizzazione di Cheshire Cat Chatbot, elenco dei plugin, bacheca ed editor aperti via HTTP senza avvisi PHP, né nella pagina né nel `debug.log`.
- **Promemoria dopo il salvataggio:** un messaggio ricorda di rilanciare la sincronizzazione massiva, con un link alla pagina di Cheshire Cat Chatbot.
- **Realizzazione** (sotto-passo 4.5, 9 dicembre 2026), in `includes/admin.php`:
  - i dati della pagina vengono da `wpca_get_settings_rows()`, separata dalla stampa dell'HTML e provata nei test di integrazione;
  - il modulo invia per ogni tipo `wpca_fields[tipo][enabled]` e `wpca_fields[tipo][fields][]`; `wpca_fields_from_form()` lo traduce nella forma salvata dentro il `sanitize_callback`, ignorando i campi dei tipi non abilitati;
  - **coerenza con i tipi di Cheshire Cat Chatbot** (decisione del 9 dicembre 2026, dopo le prove dell'utente): non ha senso che un tipo resti abilitato qui se non è abilitato nella configurazione di Cheshire Cat Chatbot. Le caselle della sua pagina di sincronizzazione invece non contano: valgono per una sola sincronizzazione e non si salvano. Due regole:
    - il filtro lascia invariato il documento di un tipo non ammesso (`wpca_get_candidate_post_types()`). Serve perché la sincronizzazione massiva di Cheshire Cat Chatbot 2.0.3 invia i tipi spuntati in quel momento, anche se non abilitati nella configurazione;
    - quando l'opzione `cheshire_plugin_declarative_memory_post_types` viene creata o cambia, `wpca_revalidate_fields()` risalva `wpca_fields`, e la validazione toglie i tipi non più ammessi. Se il tipo si riabilita, la scelta dei campi si rifà; per un tipo appena abilitato i campi sono tutti spuntati. Senza ACF la validazione conserva il valore, e l'avviso «tipo non più indicizzato» lo segnala;
  - il promemoria compare quando `options.php` torna con `settings-updated`. Il link porta alla pagina «Declarative Memory» di Cheshire Cat Chatbot (`cheshire-cat-declarative-memory-sync`), lo slug della 2.0.3; compare solo con il plugin attivo. È l'unico riferimento a un'interfaccia dell'altro plugin: se l'autore cambia lo slug, il link non porta più alla pagina, ma niente si rompe.
- **Validazione degli input della pagina** (revisione del codice del 9 dicembre 2026, regole di WordPress.org su sanitizzazione, validazione ed escaping): ogni valore letto dall'indirizzo si sanitizza appena letto e si confronta con i valori ammessi. Gli ID dell'anteprima passano da `wpca_get_query_post_id()`: solo stringhe di cifre maggiori di zero, verificate sul valore ricevuto prima di ogni altra trasformazione (così `1<b>2` non diventa 12), perché `absint()` trasformerebbe `12abc` in 12 e `-5` in 5 e aprirebbe un altro post; un valore non valido (-1) è spiegato nella pagina. `tab` ammette solo `preview` ed è letto solo se è una stringa, perché prima di WordPress 6.1 `sanitize_key()` non controlla il tipo; `settings-updated` conta solo con `true`, il valore di `options.php`, e `wpca-error-cleared` solo con `1`, il valore del redirect del plugin. Le letture in GET non hanno nonce perché non cambiano dati; l'unica azione che scrive, la cancellazione dell'ultimo errore, controlla capability e nonce. Tutto ciò che si stampa passa da `esc_html`, `esc_attr`, `esc_url`, `esc_textarea` o, per gli avvisi con link, da `wp_kses` con i soli tag `a`, `code` e `strong`.
- **Lingua:** stringhe in inglese, traducibili con il text domain del plugin. La traduzione italiana (`.po`/`.mo`) si fa al passo 6, con `readme.txt`; su WordPress.org le traduzioni arriveranno da translate.wordpress.org.

**Avvisi**
- **Cheshire Cat Chatbot non attivo** è un avviso a sé, non «filtro assente», che sarebbe fuorviante. Il controllo della patch (§ 5) si fa solo con il plugin attivo; il percorso del file si ricava da `CHESHIRE_CAT_PLUGIN_DIR`.
- **Avviso anche fuori dalla pagina del plugin:** un aggiornamento di Cheshire Cat Chatbot cancella la patch, e nessuno se ne accorge se non apre la pagina: è il guasto silenzioso che il § 4 vuole evitare. Quando il filtro manca o la patch è a metà e almeno un tipo è abilitato, compare un avviso in tutta l'amministrazione, solo a chi ha `manage_options`, con il link alla pagina.
- **Ultimo errore cancellabile:** un pulsante «Cancella» (nonce, `manage_options`) elimina `wpca_last_error`, così un errore già risolto non resta visibile per sempre.
- **Realizzazione** (sotto-passo 4.6, 9 dicembre 2026), in `includes/admin-notices.php`:
  - `wpca_get_notice_message()` dà a ogni avviso di `wpca_get_notices()` un testo traducibile; le parti variabili (percorso, tipo, titolo del post, messaggio d'errore) sono sempre passate da escaping;
  - nella pagina gli avvisi stanno in cima, con la classe `inline` perché WordPress non li sposti; senza ACF la pagina mostra solo gli avvisi, senza il modulo;
  - il pulsante (in inglese «Clear») invia a `admin-post.php` l'azione `wpca_clear_last_error`; la richiesta controlla `manage_options` e il nonce, poi torna alla pagina con una conferma;
  - l'avviso globale passa da `admin_notices`. Legge prima `wpca_fields` e solo con un tipo abilitato legge il file di Cheshire Cat Chatbot, così le altre pagine dell'amministrazione non fanno letture inutili. Non compare nella pagina del plugin, che ha già l'avviso specifico.
  - Collaudo nel sito locale: provocati e visti tutti gli avvisi, ripristinando lo stato dopo ognuno. Filtro assente (patch tolta con `git apply -R`: avviso globale in bacheca e avviso nella pagina), patch a metà, Cheshire Cat Chatbot e ACF disattivati, ultimo errore con «Clear» (e rifiuto senza nonce valido), tipo non più indicizzato e tipo senza campi (simulati in memoria in una richiesta WP-CLI). Escluso «impossibile verificare la patch»: richiederebbe di rendere illeggibile un file che Cheshire Cat Chatbot carica a ogni richiesta, mandando il sito in errore; è coperto dai test di unità.

I sotto-passi del passo 4 sono nel § 8.

### Composizione del documento

Una sola funzione costruisce il testo aggiunto, usata sia dal filtro sia dall'anteprima, così ciò che si vede è ciò che si invia. Anche le condizioni per aggiungere i campi sono condivise, in `wpca_fields_apply_to()`: campi scelti per il tipo e tipo fra quelli indicizzati da Cheshire Cat Chatbot (decisione del 9 dicembre 2026, dopo la revisione del codice). Con una scelta rimasta per un tipo non più indicizzato, l'anteprima mostra il documento senza campi, come il filtro, riporta i campi scelti come `not_applied` e il comando WP-CLI lo segnala tra gli avvisi (`wpca_get_preview_warnings()`). L'anteprima riproduce in più la pulizia di `post_content` del plugin originale, che non la espone come funzione: se l'autore la cambia, il criterio 1 del § 7 lo fa notare.

### Opzione `wpca_fields`

- Struttura: `[ 'tipo' => [ 'field_…', … ] ]`, con le chiavi scelte. Un tipo è abilitato se è presente.
- Validazione al salvataggio: solo tipi indicizzati dal plugin originale, solo chiavi esistenti per quel tipo e di un tipo supportato. Le chiavi non più esistenti si tolgono senza avvisi. Un tipo senza chiavi si toglie.
- Realizzazione (sotto-passo 4.3, 9 dicembre 2026), in `includes/settings.php`:
  - l'opzione è registrata con `register_setting` sull'hook `init`, non solo nell'amministrazione, così il `sanitize_callback` valida ogni salvataggio, anche da WP-CLI o da codice;
  - `wpca_validate_fields()` accetta solo la forma salvata, `[ 'tipo' => [ 'field_…', … ] ]`. Le chiavi seguono l'ordine dei campi ACF e i duplicati si tolgono. La traduzione dal modulo della pagina, con la casella «abilita» del tipo, si fa al sotto-passo 4.5;
  - **senza ACF attivo la validazione non è possibile, quindi si conserva il valore salvato**: altrimenti un salvataggio con ACF disattivato cancellerebbe tutta la configurazione.
- Un campo nuovo non si distingue da uno escluso apposta, perché si salvano solo le chiavi scelte: per questo resta fuori finché non si spunta, senza un'etichetta «nuovo». Salvare anche i campi già visti non vale la complessità.

### Errori nel filtro

- Se `$data['content']` manca o non è una stringa, il filtro restituisce i dati invariati.
- Tutta l'aggiunta dei campi sta in un `try/catch (\Throwable)`. In caso di errore restituisce `$data` invariato, scrive con `error_log` e salva in `wpca_last_error` data, ID del post e messaggio, mostrati nella pagina.
- Nella riga di `error_log` gli a capo del messaggio diventano spazi, così un messaggio che contiene testo salvato nei campi non può simulare altre voci del log; il messaggio salvato resta quello originale e la pagina lo stampa con escaping.

### Soglia di lunghezza

Costante `WPCA_LENGTH_WARNING`: 20000 caratteri. Verifica del passo 2, 4 dicembre 2026: il Cat locale usa `text-embedding-ada-002`, che accetta al massimo 8191 token per testo, cioè circa 24000–32000 caratteri di italiano o inglese; la soglia avvisa prima di quel limite. Sul sito ICT, con i campi del § 6, la mediana dei servizi è di circa 1800 caratteri e un solo documento supera la soglia: «Policy generali ICT», 21299 caratteri, di cui 21070 di `post_content`, quindi già lungo senza i campi. Da ricontrollare se cambia il modello di embedding.

### Rilascio

Uno zip caricato dal pannello di WordPress, costruito con `composer build:zip` (`bin/build-zip.php`) dal commit `HEAD`; per un rilascio si usa il commit del relativo tag. Comando, controlli e percorso del pacchetto sono descritti nel README, «Installazione». Le esclusioni dal pacchetto sono definite con `export-ignore` in `.gitattributes`; le dipendenze di sviluppo non tracciate da Git non entrano nell'archivio.

Versioni (dal 9 dicembre 2026): versionamento semantico; il numero sta nell'intestazione del plugin, in `WPCA_VERSION` e in `VERSION.txt`, e ogni versione ha la sua sezione in `CHANGELOG.md`. `composer build:zip` si ferma se i tre numeri non coincidono o se manca la sezione. La procedura è nel README, «Nuova versione». La 0.1.0 è lo stato al commit `0aec75b`, la prima versione installabile; la 0.1.1 raccoglie le correzioni della revisione del codice.

## 6. Esempio di riferimento: il sito ICT

Campi che entrerebbero per i tipi indicizzati, letti dal codice del tema il 2 dicembre 2026. Il plugin non contiene questi nomi: servono per il collaudo.

| Tipo | Campi |
| --- | --- |
| `dis-service` | `short_description`, `how_to_title`, `features`, `requirements`, `get_started`, `rates`; relazioni `cluster`, `office`, `related_services`, `related_documents`. `short_description` probabilmente da togliere, perché ripete il primo paragrafo |
| `dis-faq` | `service`: il titolo del servizio della FAQ, il guadagno principale delle relazioni |
| `dis-event` | `short_description`, `email`, `telephone`, `location`, `attachment_1`; date `start_date`, `start_hour`, `end_date`, `end_hour`; relazioni `office`, `related_items` |
| `dis-news` | `short_description`, `attachment_1`; relazioni `office`, `related_items` |
| `dis-project` | `short_description`, `attachment_1`; date `start_date`, `end_date`; relazioni `office`, `related_items`, `participants` (nomi di persona: da controllare con l'anteprima) |
| `post`, `page` | `short_description` (solo `post`); relazione `related_items` |
| `dis-attachment` | `file`. Il campo `link` (`url`) resta fuori |

- Tutte le regole di posizione del tema sono sul tipo di post, quindi il limite del README non pesa; il tema non usa campi contenitore nei post.
- **Priorità:** servizi e allegati. Per gli allegati l'utente aggiunge `dis-attachment` ai tipi indicizzati di Cheshire Cat Chatbot; entrano descrizione e URL del file, non il testo dei PDF.
- **Prompt:** il prompt del Cat chiede di non indicare link, perché le fonti le mostra il widget. L'URL del file aiuta il recupero, ma il modello non lo riporterà, salvo cambiare il prompt: da decidere dopo la misura.
- **Documenti di prova:** dieci post: i servizi VPN, Google Drive e FirmoSemplice, ciascuno in italiano e in inglese, una FAQ, un evento, un progetto e un allegato.

## 7. Verifica

Sviluppo e prove nella copia locale del sito, contro un Cat locale, mai contro la produzione. Il Cat locale deve usare lo stesso modello di embedding, con le stesse dimensioni e la stessa configurazione della produzione, altrimenti i punteggi del recall non sono confrontabili. Le misure usano gli strumenti del progetto chatbot ICT, che non stanno in questo repository: l'esportazione della memoria dichiarativa, la verifica della copertura delle pagine, le fonti del recall e il monitoraggio delle risposte.

### Criteri di successo, in ordine

| # | Criterio | Soglia |
| --- | --- | --- |
| 1 | Ogni campo selezionato e non vuoto arriva intero nel Cat: anteprima e documento nella memoria esportata coincidono, a testo normalizzato | Identici per tutti i post verificati. Se fallisce, gli altri criteri non si guardano |
| 2 | Nessun documento perso o duplicato: ogni post dei tipi abilitati ha esattamente un documento | Zero mancanti, zero duplicati |
| 3 | Copertura del testo pubblico dei servizi | Frasi mancanti per pagina da circa 12 a 0–2, quelle residue spiegate; copertura dei servizi almeno 90% |
| 4 | Recall sulle domande del monitoraggio | Per la domanda sulla VPN, GlobalProtect nel testo di un documento recuperato. Nessuna domanda con fonti peggiori della base |
| 5 | Qualità delle risposte, su un'iterazione del monitoraggio con tre ripetizioni, confrontata con la base | Non peggiore oltre il rumore, nessun nuovo errore critico |

La base per i criteri 3–5 è la misura del 2 dicembre 2026.

**Rischio:** le pagine dei servizi passano da circa 470 a 2000–3000 caratteri in un solo vettore. Se i criteri 4 o 5 peggiorano, il passo successivo è dividere i servizi in più documenti, uno per sezione, con lo stesso `wp_id` (§ 11).

### Prove sui valori salvati

Dopo ogni caso, anteprima e memoria esportata (criterio 1):

| Caso | Esito atteso |
| --- | --- |
| Modifica del solo `post_content` | Documento aggiornato, campi ACF invariati |
| Modifica dei soli campi ACF | Documento aggiornato: `save_post` scatta e i valori sono già salvati quando WP-Cron invia |
| Campo svuotato | Campo ed etichetta spariscono |
| Allegato rimosso dalla Libreria media | Campo saltato, senza errori |
| Due salvataggi entro 10 secondi | Si registra il comportamento effettivo; una sincronizzazione successiva porta sempre agli ultimi valori |
| Sincronizzazione massiva dopo una modifica | Ultimi valori |

### Robustezza della sincronizzazione

Prove in locale, con il criterio 2 dopo ognuna: caricamento che fallisce (Cat locale fermato durante una sincronizzazione), sincronizzazione interrotta a metà, sincronizzazione ripetuta due volte. Il rimedio a un documento mancante è risincronizzare. Perdite frequenti sono un problema del plugin originale, da segnalare all'autore.

### Esiti del passo 3

4 dicembre 2026, sito locale e Cat locale (`text-embedding-ada-002`). Documenti di prova: i servizi VPN, Google Drive e FirmoSemplice in italiano e in inglese, una FAQ, un evento, un progetto e un allegato. La memoria è stata letta dall'API del Cat (`/memory/collections/declarative/points`).

- **Criteri 1 e 2:** superati per tutti e 10 i documenti dopo la sincronizzazione iniziale e le prove sui valori salvati: un solo documento per post, uguale all'anteprima a testo normalizzato. Nelle prove di robustezza i guasti causano temporaneamente documenti mancanti; la risincronizzazione li ripristina, come descritto sotto.
- **Prove sui valori salvati:** tutte superate.
  - Solo `post_content`, soli campi ACF, campo svuotato: il documento si aggiorna; campo ed etichetta spariscono.
  - Allegato non più esistente: il campo si salta, senza errori.
  - Sincronizzazione massiva: porta sempre agli ultimi valori.
  - Due salvataggi entro 10 secondi: il secondo è ignorato dal transient, ma il documento contiene comunque i valori del secondo, perché l'evento WP-Cron legge il post quando gira. Se l'evento girasse fra i due salvataggi, resterebbero i valori del primo fino al salvataggio o alla sincronizzazione successivi.
  - Limiti: le modifiche ai campi ACF sono state fatte con `update_field` più un salvataggio, non dal modulo dell'editor.
- **Avvio di WP-Cron dopo un salvataggio:** `spawn_cron` non riparte entro 60 secondi dall'avvio precedente. In quel caso l'invio parte alla richiesta successiva al sito. Senza traffico, come in locale con WP-CLI, l'evento resta in coda.
- **Robustezza**, con il guasto del Cat simulato facendo fallire il solo caricamento dopo la cancellazione:
  - caricamento fallito o sincronizzazione interrotta: il post manca dal Cat finché non si risincronizza; nessun duplicato;
  - sincronizzazione ripetuta due volte: nessun duplicato.

  È il comportamento atteso del plugin originale (§ 5). Il guasto con il Cat fermato davvero non è stato provato.

### Test automatici

- **Unità**, con PHPUnit e Brain Monkey per le funzioni WordPress:
  - conversione da HTML con casi fissi, compresi elenchi, tabelle, HTML vuoto ed entità (`&lt;b&gt;` diventa il testo `<b>`, nessun tag di markup nel risultato); regressioni per `>` e tag apparenti negli attributi tra virgolette singole o doppie, commenti con virgolette e attributi lunghi; testo che riprende dopo sottoelenchi ordinati, non ordinati e su più livelli, anche senza continuazione visibile;
  - ogni gestore, con valori vuoti, non validi e post non pubblicati;
  - titoli con apostrofi, entità e tag;
  - formato dei blocchi: stessa riga, a capo per elenchi e tabelle, `post_content` vuoto;
  - selezione dei campi: spuntati, nuovi che restano fuori, chiavi non più esistenti;
  - validazione di `wpca_fields`, compreso il tipo senza chiavi;
  - valori vuoti e motivo dei campi saltati (`empty`, `invalid`, `unavailable`, `skipped`);
  - riga di log unica per un messaggio d'errore con a capo, con il messaggio salvato invariato;
  - controllo della patch: le quattro combinazioni;
  - errori: un gestore che lancia un `Error` lascia `$data` invariato e registra l'errore; l'anteprima gestisce `Error` e `RuntimeException`, anche senza messaggio, scarta i risultati parziali e mostra il contenuto originale con una diagnosi in pagina e CLI, senza modificare `wpca_last_error` o scrivere nel log.
- **Integrazione**, con `WP_UnitTestCase` in `wp-env` (§ 5, *Interfaccia e test di integrazione: decisioni*), ACF gratuito attivo e gruppi registrati con `acf_add_local_field_group`: scoperta dei campi, lettura dei valori e motivo dei campi saltati, filtro, anteprima (schede, link per tipo, ID non validi, coerenza con il filtro per un tipo non più indicizzato, avvisi del CLI), validazione dei segnali `settings-updated` e `wpca-error-cleared`. Un test registra cosa restituisce `acf_get_field_groups` per un gruppo con condizioni miste: con ACF 6.8.12 i gruppi con il tipo di post in AND con un'altra regola sono esclusi, quelli con un ramo OR sul solo tipo di post sono inclusi (README, *Limiti noti*).
- **Statici:** PHPCS con WordPress Coding Standards, PHPStan, e Plugin Check prima del rilascio.
- **Livello di PHPStan:** 8, analisi come PHP 7.4 (decisione del 4 dicembre 2026). Il codice è nuovo, quindi conviene essere severi da subito, compresi i valori che possono essere `null`. I livelli 9 e 10 obbligherebbero a controllare a mano ogni valore `mixed`, come i valori non formattati di ACF. Gli stub di WordPress descrivono l'ultima versione, non la 5.8: l'uso di funzioni più recenti lo segnala in parte PHPCS, con `minimum_supported_wp_version`. `treatPhpDocTypesAsCertain` è spento: i tipi nei commenti di hook e ACF non sono garantiti a runtime, quindi i controlli su ciò che restituiscono i filtri restano.
- **Stub di ACF per PHPStan:** `php-stubs/acf-pro-stubs`. Su Packagist non c'è un pacchetto mantenuto solo per ACF gratuito (`paulthewalton/acf-stubs` è abbandonato e rimanda a questo; verifica del 4 dicembre 2026). Gli stub comprendono anche le funzioni di PRO, quindi PHPStan non segnala il loro uso: se ne accorgono i test di integrazione, che girano su ACF gratuito.

## 8. Passi

Il piano del progetto, in ordine. Stato: ✅ fatto, 🔄 in corso, ⬜ da fare. Quando un passo o un sotto-passo è concluso e il suo criterio di fine è verificato, si segna ✅ con la data, nello stesso intervento.

**Prima del pilota in produzione (passo 5):** il pilota parte solo su indicazione dell'utente. Prima della misura della qualità delle risposte (criterio 5), confermare il modello LLM usato nel confronto.

**Dopo il passo 4, versione 0.1.1** ✅ 9 dic. 2026: revisione del codice con correzioni su conversione HTML, validazione degli input, errori di estrazione nell'anteprima, coerenza fra anteprima e filtro e motivo dei campi saltati, elencate in `CHANGELOG.md`. Tutte le issue della revisione sono chiuse; `composer lint`, `composer phpstan`, test di unità e di integrazione superati. Restano, a cura dell'utente, il tag `0.1.1` e lo zip con `composer build:zip`, da usare per il pilota.

| # | Passo | Dove | Criterio di fine | Stato |
| --- | --- | --- | --- | --- |
| 0 | **Preparazione:** skill `wp-plugin-development` e `wp-plugin-directory-guidelines`; verifica del nome e dell'automazione della patch rispetto a WordPress.org; PHPUnit e PHPStan configurati accanto a PHPCS, già pronto; versione minima di ACF | Repository | Test vuoti che girano; punti del § 1 chiusi | ✅ 4 dic. 2026 |
| 1 | **Prova del filtro e anteprima:** patch applicata a mano in locale; aggancio al filtro con un elenco di chiavi provvisorio; comando `preview` | Locale | Con il filtro registrato il testo inviato cambia, senza resta identico. L'anteprima di un servizio mostra i campi attesi | ✅ 4 dic. 2026 |
| 2 | **Estrazione dei campi:** scoperta, gestori, campo `file`, conversione HTML | Locale | Casi fissi superati; anteprima corretta sui documenti di prova (§ 6). Decidere se servono le intestazioni delle tabelle o i rientri degli elenchi annidati; verificare la soglia di lunghezza e le etichette di una pagina inglese | ✅ 4 dic. 2026 |
| 3 | **Verifica dell'indicizzazione** dei documenti di prova verso il Cat locale, con le prove del § 7 | Locale | Criteri 1 e 2; prove sui valori salvati superate; esiti della robustezza annotati | ✅ 4 dic. 2026 |
| 4 | **Interfaccia e test di integrazione:** sotto-passi 4.1–4.9, sotto | Locale | Test di integrazione che girano e passano con un comando documentato nel README; interfaccia completa, nessun avviso PHP, opzione validata | ✅ 9 dic. 2026 |
| 5 | **Pilota:** plugin installato, patch applicata a mano, aggiornamenti automatici di Cheshire Cat Chatbot spenti, sincronizzazione dei soli documenti di prova | Produzione | Nessun avviso sul filtro; criteri 1 e 2 su quei documenti | ⬜ |
| 6 | **Sincronizzazione completa e misura:** tutti i servizi e gli allegati, criteri 1–5; README, `readme.txt`, traduzione italiana e file della patch completi | Produzione | Tutti i criteri soddisfatti. **Fine del progetto** | ⬜ |
| 7 | *Facoltativo:* automazione della patch (§ 9), solo se la misura conferma il beneficio | Locale, poi produzione | Prove del § 9 superate | ⬜ |
| 8 | *Facoltativo:* proposta all'autore (§ 10) | GitHub | Risposta dell'autore | ⬜ |
| 9 | *Facoltativo:* migrazione alla versione dell'autore (§ 10) | Produzione | Testo identico nell'anteprima, plugin separato disattivato, copertura invariata | ⬜ |

### Sotto-passi del passo 4

Decisioni nel § 5, *Interfaccia e test di integrazione: decisioni*. Ogni sotto-passo dal 4.2 in poi si chiude con i suoi test e con `composer lint`, `composer test:unit` e `composer phpstan` superati.

| # | Sotto-passo | Criterio di fine | Stato |
| --- | --- | --- | --- |
| 4.1 | **Decisioni** su interfaccia, avvisi e test di integrazione | Scritte nel § 5 e nel README | ✅ 9 dic. 2026 |
| 4.2 | **Test di integrazione:** ambiente `wp-env` con ACF gratuito a versione fissa, suite `integration`, script Composer e comando nel README | Test di scoperta dei campi, lettura dei valori, filtro, anteprima e gruppo con condizioni miste superati | ✅ 9 dic. 2026 |
| 4.3 | **Validazione di `wpca_fields`** (`sanitize_callback`) | Test di unità e di integrazione superati | ✅ 9 dic. 2026 |
| 4.4 | **Controllo della patch e raccolta degli avvisi** | Test di unità delle quattro combinazioni e di Cheshire Cat Chatbot non attivo superati | ✅ 9 dic. 2026 |
| 4.5 | **Pagina delle impostazioni:** tipi, campi, salvataggio, promemoria della sincronizzazione, link nell'elenco dei plugin | Salvataggio corretto nel sito locale, test superati | ✅ 9 dic. 2026 |
| 4.6 | **Avvisi** nella pagina e nell'amministrazione; pulsante «Cancella» dell'ultimo errore | Avvisi verificati nel sito locale secondo il resoconto del § 5; «impossibile verificare la patch» coperto dai test di unità | ✅ 9 dic. 2026 |
| 4.7 | **Anteprima nella pagina** | Anteprima della pagina uguale a quella di WP-CLI sui documenti di prova | ✅ 9 dic. 2026 |
| 4.8 | **Collaudo del passo 4** nel sito locale | Nessun avviso PHP, opzione validata, criterio di fine del passo 4 verificato | ✅ 9 dic. 2026 |
| 4.9 | **Rifinitura dell'interfaccia**, chiesta dall'utente dopo il collaudo: voce del menu «Cheshire ACF Indexer», schede Settings e Preview, link «Preview» per ogni tipo abilitato | Test di integrazione superati; schede e link verificati nel sito locale senza avvisi PHP | ✅ 9 dic. 2026 |

## 9. Automazione della patch (facoltativa, dopo la misura)

Un aggiornamento di Cheshire Cat Chatbot cancella le due righe; uno script può rimetterle. È la parte più laboriosa e non serve a capire se la soluzione funziona: si fa solo dopo il passo 6. Il rischio da evitare è un file PHP scritto male dentro un altro plugin, che manda il sito in errore fatale. Requisiti:

1. **Inserimento per ancore, non con `patch`:** prima della riga con `$client->createMemoryPoint('declarative', $data);` e dopo `define( 'CHESHIRE_CAT_VERSION', … );`.
2. **Stato controllato su entrambi i punti:** entrambi gli inserti presenti una volta e al posto giusto → «già applicata»; nessuno presente e ancore trovate una volta → applica; uno solo, ripetuto o fuori posto → errore «patch parziale o alterata», nessuna modifica; ancora assente o ripetuta → errore «plugin cambiato», nessuna modifica.
3. **Sintassi validata prima di scrivere**, con `token_get_all( $codice, TOKEN_PARSE )`, senza `exec`. Se la validazione non è possibile, si ferma.
4. **Tutto o niente:** copia di riserva dei due file con data e versione nel nome; se la seconda scrittura fallisce, si ripristina la prima.
5. **Verifica finale** rileggendo i file; codice di uscita 0 solo se la patch è applicata o era già presente.
6. **Dove:** un pulsante «Riapplica la patch» nella pagina del plugin (`manage_options`, nonce, `WP_Filesystem`, con `request_filesystem_credentials()` se il metodo non è `direct`) e il comando `wp custom-fields-indexer patch`, con la stessa funzione. Si prova prima il pulsante; se in produzione non riesce a scrivere, resta il comando.
7. **Cosa non si fa:** riapplicarla da solo con `upgrader_process_complete`, cioè riscrivere i file di un altro plugin senza che nessuno guardi l'esito.

Prove: applicazione sulla 2.0.3; seconda esecuzione senza modifiche; inserto singolo, duplicato o spostato; ancora tolta; inserto con errore di sintassi; seconda scrittura che fallisce; cartella non scrivibile; esito annotato sulla 2.0.1 di `main`.

## 10. Fase 2: proposta all'autore (facoltativa)

1. **Issue** su `webgrafia/cheshire-cat-chatbot`: i contenuti in campi ACF non arrivano alla memoria dichiarativa, con la misura del § 2 e la soluzione proposta.
2. **Base della pull request da concordare:** `main` è alla 2.0.1, WordPress.org alla 2.0.3. Non si apre la pull request su una base che non contiene la versione distribuita.
3. **Pull request**, se l'autore è interessato: il filtro e la costante; un modulo `inc/acf-fields.php`, caricato solo con ACF attivo, con il codice della fase 1 adattato al namespace `webgrafia\cheshirecat`, anteprima compresa; l'interfaccia nella sezione della memoria dichiarativa, con l'opzione `cheshire_plugin_declarative_memory_acf_fields`; il secondo segnale e una condizione «impostazioni attive» da concordare; README e changelog.
4. **Convivenza durante il passaggio**, da scrivere solo dopo l'accordo: se il secondo segnale c'è ma il modulo integrato non ha impostazioni, questo plugin continua ad agire e invita a trasferire la scelta; quando il modulo ha impostazioni attive, smette di agire, per non aggiungere i campi due volte, e chiede di essere disattivato.
5. **Migrazione:** stessi tipi e campi nel backoffice di Cheshire Cat Chatbot (se l'autore accetta, il modulo può proporre la scelta letta da `wpca_fields`); anteprima identica su alcuni post; disattivazione di questo plugin; aggiornamenti automatici di nuovo attivi; copertura invariata.

## 11. Estensioni future

Ognuna da decidere e misurare a parte.

- **Divisione dei documenti lunghi:** più documenti per post, uno per sezione, con lo stesso `wp_id`. Serve un filtro che accetti più documenti, circa 10 righe nel plugin originale.
- **Campo contenitore `group`:** i sottocampi non si leggono con `get_field( chiave_sottocampo )`. Serve una ricorsione che attraversi insieme definizioni e valori, con il percorso nell'etichetta, per esempio «Contatti – Telefono». I tipi di ACF PRO (`repeater`, `flexible_content`, `clone`, `gallery`) restano fuori: il plugin gestisce solo ACF gratuito (§ 1).
- **Regole di posizione diverse dal tipo di post:** all'indicizzazione `acf_get_field_groups( [ 'post_id' => … ] )`; nell'interfaccia tutti i gruppi che nominano il tipo, segnalando quelli condizionali. Interfaccia e indicizzazione devono restare coerenti.
- **Etichette delle scelte** di `select`, `radio`, `checkbox` e `button_group`.
- **Testo dei PDF allegati:** servirebbero una libreria di estrazione con licenza compatibile, la gestione dei PDF scansionati e probabilmente la divisione dei documenti. L'alternativa leggera è editoriale: una descrizione di 2–3 frasi nel `post_content` di ogni allegato.
