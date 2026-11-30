# Che libro sei · L'iniziativa

Una nuova sezione di Letteratu.it: un test di quattordici domande che, partendo dalla personalità e dai gusti di chi lo fa, consiglia un libro scelto tra cento. Accanto al test c'è una classifica pubblica dei titoli usciti più spesso, che si aggiorna da sola.

## Perché la facciamo

Vogliamo due cose dalla sezione: più lettori sul sito e una fonte di ricavo legata a quello che Letteratu.it sa fare meglio, cioè parlare di libri.

I test di personalità sono tra i pochi contenuti che le persone condividono di loro iniziativa. Chi scopre di essere "Il Cartografo di mondi" lo manda agli amici e li sfida a rifarlo, e ogni condivisione riporta qualcuno sul sito. In più, la domanda "che libro leggere" la gente la cerca su Google tutto l'anno, con decine di varianti: "consigliami un libro", "libro da leggere in estate", "libro per chi ha amato…". Oggi a quelle ricerche rispondono quasi solo liste statiche. Una pagina che dà una risposta su misura si distingue, e può tenersi stretto un pubblico che torna.

## A chi parla

A due lettori diversi, entrambi utili.

Il lettore forte cerca la chicca e vuole capire se il test "ci prende". Per lui ci sono classici meno ovvi, finali aperti e una spiegazione del metodo che può verificare.

Il lettore occasionale legge due o tre libri l'anno e non sa da dove ricominciare. A lui servono un titolo preciso, una frase che gli faccia venire voglia di leggerlo e un bottone per comprarlo.

Per tenerli insieme la lista dei cento mescola classici, contemporanei italiani e stranieri, gialli, fantasy, fantascienza e qualche saggio divulgativo. Il tono delle domande resta leggero ("Dove ti piacerebbe essere portato?", "In treno, il tuo vicino legge il tuo stesso libro"), così nessuno si sente sotto esame.

## Cosa vede chi lo usa

1. Una pagina che spiega in due righe cosa succede e quanto dura (circa tre minuti).
2. Quattordici domande, una alla volta, con la barra di avanzamento.
3. Il risultato: un profilo di lettore con un nome evocativo, il libro consigliato con la percentuale di affinità e due alternative. Se il libro l'ha già letto, preme un bottone e passa al successivo.
4. Il bottone per Amazon e quello per copiare il risultato da incollare su WhatsApp o sui social.
5. La classifica dei libri usciti più spesso e dei profili più frequenti.

Ogni libro ha poi una sua pagina sul sito, raggiungibile dal risultato e dalla classifica, pensata per la ricerca su Google.

## Come guadagna

**Affiliazione Amazon.** Ogni consiglio porta un link con il nostro tag. Le commissioni sui libri sono di pochi punti percentuali, quindi il ricavo cresce con i volumi. Per alzare le probabilità di clic il risultato mostra tre titoli invece di uno, e i link compaiono anche in classifica e nelle cento schede.

**Pubblicità.** Il test tiene le persone sulla pagina per qualche minuto, e la classifica e le schede generano visualizzazioni in più. Gli spazi pubblicitari del tema si possono collocare intorno al test e nelle schede.

**Sviluppi possibili.** Programmi che pagano una cifra fissa per ogni prova attivata, come quelli degli audiolibri, di solito rendono più del singolo libro venduto: in una seconda fase si può aggiungere sotto il risultato il link alla versione audio. Un'altra strada è l'invio via email di cinque libri adatti al proprio profilo, che costruirebbe una lista di contatti. Nessuna delle due è nella prima versione.

## Come porta traffico

- **Condivisione.** Il profilo di lettore è la parte che le persone hanno voglia di mostrare, per questo il risultato mette il profilo sopra il libro.
- **Ricerca su Google.** Le cento schede libro sono cento pagine nuove. Ognuna diventa davvero utile quando la redazione ci scrive sopra una presentazione vera, di almeno 250-300 parole: finché la scheda è vuota il plugin la tiene fuori dall'indice di Google, così non abbassa la qualità percepita del sito.
- **Classifica.** È un contenuto che cambia ogni giorno e si presta a post periodici: "i libri più consigliati di novembre", "il profilo di lettore più diffuso in Italia".
- **Collegamenti interni.** Ogni recensione già pubblicata su un libro della lista può linkare la sua scheda e il test, e viceversa.

## Cosa misuriamo

| Indicatore | Dove si legge |
|---|---|
| Test completati | Pannello del plugin, classifica |
| Tasso di completamento (chi finisce / chi inizia) | Analytics, evento `ltu_test_completato` |
| Clic verso Amazon | Analytics, evento `ltu_click_amazon` e report Amazon |
| Visite alle schede libro da Google | Search Console |
| Condivisioni | Visite in arrivo da WhatsApp e social sulla pagina del test |

Un buon segnale nelle prime settimane è un tasso di completamento alto: se molti si fermano a metà, le domande vanno accorciate o rese più divertenti.

## Tempi proposti

| Fase | Contenuto |
|---|---|
| Settimana 1 | Il reparto tecnico installa il plugin in staging e crea la pagina. La redazione rivede i punteggi dei cento libri e inserisce gli ASIN. |
| Settimana 2 | Copertine vere, testi delle prime 20-30 schede (i titoli più probabili), controlli su mobile. Pubblicazione. |
| Mese 1-2 | Promozione sui social, articoli collegati, scrittura delle schede restanti. Prima lettura dei dati e ritocco delle domande. |
| Dopo | Classifica mensile come rubrica, link agli audiolibri, eventuale invio via email. |

## Rischi e come li gestiamo

- **Consigli che non convincono.** I punteggi dei libri sono una prima stima: la redazione li rivede prima del lancio. Dal pannello si correggono in un minuto, senza toccare codice.
- **Promesse eccessive.** Il test si presenta come "basato sul modello Big Five e sui tuoi gusti", con una sezione che spiega il metodo e cita la ricerca. Evitiamo parole come "infallibile", che basta uno screenshot ironico a smontare.
- **Privacy.** Il test non chiede né salva dati personali: in archivio finiscono soltanto il libro consigliato, il profilo e la data.
- **Link affiliati.** L'avviso è visibile nella pagina del test e in ogni scheda, come chiedono Amazon e la normativa.
