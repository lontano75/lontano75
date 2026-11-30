=== Che libro sei – Letteratu.it ===
Requires at least: 5.9
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Test di lettura in 14 domande che consiglia uno tra 100 libri, con classifica dei titoli più usciti.

== Descrizione ==

* Shortcode [che_libro_sei] per il test.
* Shortcode [classifica_libri limite="10" giorni="0" profili="si" titolo=""] per la classifica.
* Tipo di contenuto "Libro" con punteggi su 8 assi, ASIN Amazon e scheda pubblica in /libri-consigliati/.
* Endpoint REST ltu/v1/esito (POST) e ltu/v1/classifica (GET).
* Nessun dato personale salvato.

Documentazione completa: 03-specifiche-tecniche.md nel pacchetto consegnato.

== Installazione ==

1. Carica lo zip da Plugin → Aggiungi nuovo → Carica plugin e attivalo.
2. All'attivazione vengono creati la tabella degli esiti e i 100 libri.
3. Compila Che libro sei → Impostazioni (tag Amazon, pagina del test).
4. Inserisci gli shortcode in una pagina.

== Changelog ==

= 1.0.0 =
Prima versione.
