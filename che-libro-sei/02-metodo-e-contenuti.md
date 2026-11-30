# Che libro sei · Metodo e contenuti

Questo documento serve alla redazione: spiega come il test sceglie il libro e cosa va rivisto o scritto prima del lancio.

## Gli otto assi

Libri, profili e risposte vengono misurati sulle stesse otto dimensioni, ciascuna con un punteggio da 0 a 4.

| Asse | 0 | 4 |
|---|---|---|
| Ritmo | contemplativo | trascinante |
| Lingua | piana | densa |
| Tono | luminoso | nero |
| Mondo | realistico | fantastico |
| Emozione | cerebrale | viscerale |
| Lunghezza | breve | mattone |
| Sguardo | intimo | affresco storico |
| Finale | chiuso | aperto |

Esempio: *Il nome della rosa* ha Ritmo 2, Lingua 3, Tono 2, Mondo 0, Emozione 1, Lunghezza 4, Sguardo 3, Finale 2.

## Le domande

Sono quattordici, divise in due blocchi.

**Personalità (domande 1-5).** Si ispirano ai cinque tratti del modello Big Five, la descrizione della personalità più usata in psicologia: apertura mentale, estroversione, sensibilità emotiva, coscienziosità, gradevolezza. Invece di frasi astratte ("Mi considero una persona aperta") usano situazioni concrete, come una cena in un locale strano o un amico che esagera nel raccontare.

**Gusti (domande 6-14).** Chiedono in modo diretto quanto tempo si ha per leggere, che finale si preferisce, quanto buio si sopporta, qual è l'ultimo libro amato.

Il peso dei gusti è maggiore, nove domande su quattordici, perché la ricerca mostra che la personalità orienta le preferenze di lettura ma le prevede solo in parte. Lo studio di riferimento è Rentfrow, Goldberg e Zilca, *Listening, watching, and reading: The structure and correlates of entertainment preferences*, Journal of Personality, 2011.

Ogni risposta indica un valore preferito su alcuni assi. "Prenoto subito, chissà cosa ne esce", per esempio, vale Mondo 3, Finale 3 e Lingua 3. Il testo completo delle domande con i valori è in `plugin/letteratu-che-libro-sei/data/domande.json`.

## Come viene scelto il libro

1. Per ogni asse si fa la media dei valori indicati dalle risposte. Un asse che nessuna risposta tocca resta a 2, il centro.
2. Si misura la distanza tra il lettore e ognuno dei cento libri, sommando le differenze asse per asse (distanza euclidea).
3. Il libro più vicino è il consiglio principale, il secondo e il terzo sono le alternative.
4. Con lo stesso calcolo si trova il profilo di lettore più vicino tra i dieci disponibili.
5. L'affinità mostrata in percentuale è `100 − 7 × distanza`, con un minimo del 40%.

Il calcolo avviene nel browser di chi fa il test, in modo istantaneo, e al sito arriva solo l'esito finale.

## I dieci profili

| Profilo | Chi è |
|---|---|
| Il Cartografo di mondi | Ama gli universi costruiti pezzo per pezzo e i libri lunghi |
| L'Investigatore notturno | Vuole una trama che corre e un finale che torna |
| Il Cuore esposto | Cerca personaggi che restano accanto per settimane |
| L'Alchimista delle parole | Rilegge le frasi e ama i libri a più livelli |
| Il Testimone | Legge per capire come la Storia passa sopra le persone |
| Il Viaggiatore lento | Si prende tempo, ama i classici e le saghe familiari |
| L'Esploratore del futuro | Si accende con le idee e i mondi possibili |
| Il Sognatore lieve | Preferisce libri brevi e luminosi, con un tocco di magia |
| L'Abitante dell'ombra | Il buio lo incuriosisce più di quanto lo spaventi |
| Il Filosofo tascabile | Libri brevi e densi, da pensarci per una settimana |

Testi completi e valori in `data/profili.json`. I nomi sono un punto chiave per la condivisione: se la redazione ne trova di migliori, si cambiano lì.

## I cento libri

L'elenco completo, con autore, punteggi e frase di presentazione, è in `dati/libri.csv` (si apre con Excel o Google Fogli). Lo stesso file è dentro il plugin, che lo importa alla prima attivazione.

La lista comprende:
- classici italiani e stranieri, da Manzoni a Tolstoj;
- il Novecento italiano (Calvino, Morante, Ginzburg, Fenoglio, Sciascia, Buzzati…);
- contemporanei italiani usciti negli ultimi anni (Ferrante, Cognetti, Di Pietrantonio, Scurati, Veronesi, Desiati…);
- gialli e thriller, fantasy, fantascienza, horror;
- tre saggi divulgativi (Harari, Bryson, Rovelli).

## Cosa deve fare la redazione prima del lancio

**1. Rivedere i punteggi.** Sono una prima stima. Il modo più rapido è aprire `libri.csv` in un foglio di calcolo, ordinare per asse e controllare che la classifica abbia senso ("davvero *Seta* è meno nero di *Lolita*?"). Le correzioni si fanno poi dal pannello WordPress, libro per libro, con otto cursori.

**2. Inserire gli ASIN.** L'ASIN è il codice del prodotto su Amazon (per i libri coincide con l'ISBN-10 dell'edizione). Con l'ASIN il link porta dritto alla pagina dell'edizione scelta, senza ASIN porta a una ricerca: funziona, ma converte meno. Conviene scegliere l'edizione tascabile più venduta.

**3. Mettere le copertine.** Si caricano come "immagine in evidenza" di ogni libro. Finché manca, il plugin disegna una copertina tipografica con titolo e autore.

**4. Scrivere le schede.** Ogni libro ha una pagina pubblica: il corpo del testo è vuoto e lo scrive la redazione. Una presentazione di 250-300 parole, con il tono di Letteratu.it, è quello che serve a Google. Finché la scheda resta sotto la soglia il plugin la tiene in noindex. Conviene partire dai titoli che escono più spesso: la classifica lo dice già dopo pochi giorni, e anche la colonna "Volte consigliato" nell'elenco dei libri.

**5. Testo della pagina del test.** Titolo, sottotitolo e la sezione sul metodo. Nel mockup c'è una proposta pronta da adattare.

## Aggiungere o togliere libri

- **Aggiungere:** dal pannello, "Che libro sei → Aggiungi libro". Si compilano titolo, autore, frase, ASIN e gli otto cursori. Il libro entra subito nel test.
- **Togliere:** basta mettere il libro in bozza o nel cestino. Esce dal test e dalla classifica, i voti già ricevuti restano in archivio.

Il numero cento ha un valore comunicativo ("cento libri, uno è il tuo"): se si aggiungono titoli, conviene toglierne altrettanti o cambiare il racconto.
