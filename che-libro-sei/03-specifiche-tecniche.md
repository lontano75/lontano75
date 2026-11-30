# Che libro sei · Specifiche tecniche

Documento per il reparto che ha realizzato il tema. Il plugin è completo e già provato. Qui trovate come installarlo, come si integra con il child theme e cosa resta da decidere.

## Scelta architetturale

La funzionalità sta in un **plugin** (`plugin/letteratu-che-libro-sei.zip`), la presentazione eventualmente in un **template di pagina** nel child theme (`tema/page-che-libro-sei.php`, facoltativo).

Abbiamo separato le due cose perché il test ha dati suoi: una tabella con gli esiti, cento schede libro e un endpoint REST. Se fossero nel tema, un cambio o un aggiornamento del tema li porterebbe via insieme alle pagine indicizzate. Con il plugin il tema può cambiare liberamente.

Lo stile non si duplica: il CSS del plugin usa le variabili già definite nel child theme (`--carta`, `--ink`, `--acc`, `--acc-t`, `--filo`, `--tit`, `--serif`, `--sans`…). Se cambiate un colore nel tema, cambia anche nel test. Ogni variabile ha un valore di riserva, quindi il plugin funziona anche con un altro tema.

## Requisiti

- WordPress 5.9 o successivo
- PHP 7.4 o successivo
- Permalink "parlanti" attivi (Impostazioni → Permalink, qualunque opzione tranne "Semplice")

Nessuna libreria esterna, nessun servizio di terze parti, niente jQuery.

## Installazione

1. Plugin → Aggiungi nuovo → Carica plugin → `letteratu-che-libro-sei.zip` → Attiva.
   All'attivazione il plugin crea la tabella `{prefisso}ltu_esiti` e importa i 100 libri da `data/libri.csv`.
2. Compare la voce di menu **Che libro sei**, con l'elenco dei libri e la pagina Impostazioni.
3. Create una pagina (per esempio con slug `che-libro-sei`) che contenga `[che_libro_sei]` e `[classifica_libri]`, oppure assegnatele il template "Che libro sei" se copiate il file d'esempio nel tema.
4. In **Che libro sei → Impostazioni** compilate:
   - il tag affiliato Amazon;
   - la pagina che contiene il test (serve al bottone «Scopri il tuo libro» nelle schede);
   - la soglia di parole per indicizzare le schede (default 250);
   - il testo dell'avviso sui link affiliati.
5. Salvate di nuovo i permalink (Impostazioni → Permalink → Salva) se le schede danno 404.

## Shortcode

| Shortcode | Cosa fa | Attributi |
|---|---|---|
| `[che_libro_sei]` | Il test completo, dalla prima domanda al risultato | nessuno |
| `[classifica_libri]` | Classifica dei libri e dei profili | `limite` (1-50, default 10), `giorni` (0 = sempre, oppure 7, 30, 365), `profili` (`si`/`no`), `titolo` (testo dell'intestazione) |

La classifica si può usare anche da sola, per esempio in sidebar (`[classifica_libri limite="5" profili="no"]`) o in un articolo mensile (`[classifica_libri giorni="30"]`).

## Struttura del plugin

```
letteratu-che-libro-sei/
├── letteratu-che-libro-sei.php   bootstrap, attivazione, opzioni
├── includes/
│   ├── class-libri.php           tipo di contenuto "ltu_libro", meta, box di modifica, import CSV
│   ├── class-esiti.php           tabella esiti, endpoint REST, classifica con cache
│   ├── class-frontend.php        shortcode, box nella scheda libro, noindex, JSON-LD
│   └── class-admin.php           pagina impostazioni, reimport, azzeramento classifica
├── assets/
│   ├── che-libro-sei.js          motore del test (JavaScript puro, ~10 KB)
│   └── che-libro-sei.css         stili, tutte le classi con prefisso ltu-
├── data/
│   ├── libri.csv                 i 100 libri iniziali
│   ├── domande.json              le 14 domande con i valori delle risposte
│   ├── profili.json              i 10 profili di lettore
│   └── assi.json                 gli 8 assi
├── uninstall.php
└── readme.txt
```

## Dati

**Libri.** Tipo di contenuto `ltu_libro`, pubblico, con archivio e URL `/libri-consigliati/{slug}/`. Supporta titolo, contenuto (la scheda scritta dalla redazione), estratto e immagine in evidenza (la copertina). I meta sono `ltu_autore`, `ltu_perche`, `ltu_asin` e un intero 0-4 per ogni asse (`ltu_ritmo`, `ltu_lingua`, `ltu_tono`, `ltu_mondo`, `ltu_emozione`, `ltu_lunghezza`, `ltu_sguardo`, `ltu_finale`). Sono registrati anche nella REST API, quindi si possono modificare dall'editor a blocchi o da script.

**Esiti.** Tabella `{prefisso}ltu_esiti` con le colonne `id`, `libro` (slug), `profilo` (chiave), `creato` (UTC). Nessun dato personale. Con indici su `libro` e `creato`, regge senza problemi centinaia di migliaia di righe.

**Domande, profili e assi** sono file JSON nel plugin. Il tema può sostituirli o modificarli con i filtri `ltu_cls_domande`, `ltu_cls_profili`, `ltu_cls_assi`, senza toccare il plugin:

```php
add_filter( 'ltu_cls_profili', function ( $profili ) {
	$profili[0]['nome'] = 'Il Geografo dell\'impossibile';
	return $profili;
} );
```

## Endpoint REST

Namespace `ltu/v1`.

| Metodo | Percorso | Uso |
|---|---|---|
| `POST` | `/wp-json/ltu/v1/esito` | Registra un esito. Corpo JSON `{"libro":"dune","profilo":"cartografo"}`. Risponde `{"ok":true}`, `400` se libro o profilo non esistono, `429` oltre 20 invii l'ora dallo stesso IP. |
| `GET` | `/wp-json/ltu/v1/classifica?limite=10&giorni=0` | Restituisce `totale`, `libri` (con titolo, autore, url, link Amazon, copertina, conteggio) e `profili`. |

L'endpoint `POST` è pubblico e senza nonce, per scelta: i visitatori non sono loggati e la pagina può arrivare dalla cache, dove un nonce scaduto bloccherebbe il salvataggio. La protezione sta nella validazione (sono accettati solo slug di libri pubblicati e chiavi di profilo esistenti) e nel limite per IP. L'IP non viene salvato: passa per un hash con il salt del sito e fa da chiave a un transient che scade dopo un'ora.

Nel browser il JavaScript evita un secondo invio dello stesso esito nella stessa sessione (doppio clic, ricarica della pagina).

## Cache

- La classifica è calcolata con una query aggregata e tenuta in un transient per 5 minuti. A ogni nuovo esito il transient si svuota.
- Lo shortcode `[classifica_libri]` stampa la classifica lato server (utile per Google e per chi non ha JavaScript), poi il JavaScript la ricarica dall'endpoint. Così i numeri restano aggiornati anche quando la pagina arriva da una cache di pagina come WP Rocket o LiteSpeed.
- L'endpoint `GET` risponde con `Cache-Control: public, max-age=60`.
- Se usate una CDN o una cache che memorizza anche la REST API, escludete `POST /wp-json/ltu/v1/esito` (di norma le richieste POST non vengono messe in cache).

## SEO

- **Noindex automatico.** Le schede con meno parole della soglia impostata ricevono `noindex, follow` attraverso il filtro core `wp_robots`, quindi senza conflitti con Yoast o Rank Math. Una volta scritta la scheda, l'indicizzazione parte da sola.
- **Dati strutturati.** Ogni scheda ha un JSON-LD `Book` con titolo, autore, descrizione, URL e copertina.
- **Sitemap.** Il tipo di contenuto è pubblico, quindi le schede entrano nelle sitemap di WordPress o del plugin SEO. Se usate Yoast o Rank Math, verificate che escluda le pagine in noindex.
- **Link affiliati** con `rel="sponsored noopener"`.
- Se preferite un'impaginazione dedicata delle schede, potete creare `single-ltu_libro.php` nel child theme. Il box con copertina, autore e bottoni arriva attraverso il filtro `the_content`, quindi compare in qualsiasi template che chiami `the_content()`.

## Analytics

Se nella pagina è presente `window.dataLayer` (Google Tag Manager), il JavaScript invia due eventi:

| Evento | Parametri |
|---|---|
| `ltu_test_completato` | `ltu_libro`, `ltu_profilo` |
| `ltu_click_amazon` | `ltu_libro` |

Basta creare in GTM i trigger "Evento personalizzato" con questi nomi e inoltrarli a GA4. Per il tasso di completamento aggiungete un evento all'apertura della pagina del test.

## Privacy

Il test non usa cookie e non salva dati personali. Il browser usa `sessionStorage` solo per non inviare due volte lo stesso esito, e il dato sparisce alla chiusura della scheda. L'endpoint riceve l'IP come qualsiasi richiesta web, ma il plugin non lo registra. Nella privacy policy basta una riga che descriva la raccolta anonima degli esiti per la classifica.

## Disinstallazione

Eliminando il plugin da WordPress si cancellano la tabella degli esiti, le impostazioni e le cache. Le schede dei libri restano, perché possono contenere testi della redazione: si eliminano a mano se servono.

## Cosa abbiamo già provato

Il plugin è stato installato su un WordPress 6.7 pulito, con un tema di prova che carica il `style.css` reale del child theme di Letteratu.it e i suoi font. Abbiamo verificato:

- attivazione, creazione della tabella e import dei 100 libri;
- test completo in Chromium a 1280 px e a 390 px, senza errori JavaScript e senza scroll orizzontale;
- salvataggio degli esiti e aggiornamento della classifica dal vivo;
- rifiuto di esiti con libro o profilo inventati (`400`);
- bottone «L'ho già letto», link alla scheda, scheda libro con box, noindex e JSON-LD;
- pagina impostazioni, box di modifica con gli otto cursori, salvataggio con valori fuori scala riportati a 0-4, link Amazon con ASIN e tag, reimport senza duplicati.

Durante la prova sono emersi tre conflitti con le regole di `.testo` del tema (link sottolineati, liste rientrate, capolettera sull'avviso affiliati). Sono già corretti nel CSS del plugin. Le schermate della prova sono in `mockup/`.

Non abbiamo provato: la versione di PHP e MySQL del vostro server, i plugin di cache e SEO che usate, il comportamento con un'eventuale CDN. Vanno controllati in staging.

## Checklist prima di andare online

- [ ] Plugin installato in staging, permalink salvati
- [ ] Tag Amazon inserito e verificato con un clic di prova
- [ ] Pagina del test creata, collegata nelle impostazioni e nel menu
- [ ] Template di pagina adattato (facoltativo) e spazi pubblicitari posizionati
- [ ] Punteggi rivisti dalla redazione, ASIN e copertine inseriti
- [ ] Prime schede scritte (almeno i 20-30 titoli più probabili)
- [ ] Prova completa da telefono, Android e iPhone
- [ ] Cache di pagina attiva: verificato che la classifica si aggiorni
- [ ] Eventi Analytics configurati
- [ ] Riga aggiunta alla privacy policy
- [ ] Classifica azzerata dopo i test in staging (Impostazioni → Azzera la classifica)
