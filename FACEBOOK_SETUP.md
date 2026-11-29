# Passato Remoto su Facebook: configurazione

Lo script `passatoremoto_fb.py` gira su GitHub Actions ogni 15 minuti. Legge il
feed di passatoremoto.it e, per ogni articolo appena uscito, chiede a Claude un
teaser (seguendo TEASER, GIANLUCA e COSE DA EVITARE) e lo pubblica sulla pagina
Facebook con il link all'articolo. Dopo ogni post arriva un avviso su Telegram.

Serve una configurazione iniziale, da fare una volta sola.

## 1. Crea l'app su Facebook

1. Vai su **developers.facebook.com**, accedi con l'account che amministra la
   pagina Passato Remoto e apri **Le mie app → Crea app**.
2. Come caso d'uso scegli **Gestisci tutto sulla tua Pagina** (in inglese
   "Manage everything on your Page"). Nome dell'app: per esempio
   "Passato Remoto autopost".
3. Nelle impostazioni di base dell'app inserisci l'indirizzo della privacy
   policy del sito, poi porta l'app in modalità **Live** (l'interruttore in alto).
   Senza la modalità Live i post possono restare visibili solo agli
   amministratori dell'app.

## 2. Genera il token della pagina

1. Apri **developers.facebook.com/tools/explorer** (Graph API Explorer).
2. In alto a destra seleziona la tua app. In "Utente o Pagina" scegli
   **Ottieni token d'accesso utente** e spunta questi permessi:
   - `pages_show_list`
   - `pages_read_engagement`
   - `pages_manage_posts`
3. Premi **Generate Access Token** e, nella finestra di Facebook, autorizza la
   pagina Passato Remoto.
4. Copia il token generato e incollalo in
   **developers.facebook.com/tools/debug/accesstoken**. Premi **Debug**, poi in
   fondo **Estendi token d'accesso**. Ottieni un token utente che dura 60 giorni:
   copialo.
5. Torna nel Graph API Explorer, incolla il token esteso nel campo del token e
   fai questa richiesta GET:

   ```
   me/accounts?fields=name,id,access_token
   ```

6. Nella risposta trovi la pagina Passato Remoto con due valori:
   - `id` → è il **FB_PAGE_ID**
   - `access_token` → è il **FB_PAGE_TOKEN**
7. Controllo: incolla il `access_token` della pagina nel debugger dei token.
   Alla voce "Scadenza" deve comparire **Mai**.

Il token della pagina è una password: non incollarlo in chat, nelle email o nei
file del repository. Va solo nei segreti di GitHub (passo 3).

## 3. Salva i segreti su GitHub

Nel repository `lontano75/lontano75`: **Settings → Secrets and variables →
Actions → New repository secret**. Aggiungi:

| Nome | Valore |
|---|---|
| `FB_PAGE_ID` | l'`id` della pagina |
| `FB_PAGE_TOKEN` | l'`access_token` della pagina |

`ANTHROPIC_API_KEY`, `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` ci sono già:
li usa anche il digest.

Facoltativo: nella scheda **Variables** puoi creare `CLAUDE_MODEL` per cambiare
modello (per esempio `claude-sonnet-5-5`, che costa circa la metà).

## 4. Prova e accensione

1. I workflow programmati partono solo dal ramo principale, quindi queste
   modifiche devono essere unite a `main`.
2. Su GitHub apri **Actions → Passato Remoto → Facebook → Run workflow**,
   lascia spuntato **Prova** e avvia. Nel registro trovi il teaser scritto per
   l'ultimo articolo, e su Facebook non viene pubblicato niente.
3. Se il teaser ti convince, il resto va da solo. Al primo giro programmato lo
   script segna come già pubblicati gli articoli presenti nel feed, così
   l'arretrato non finisce su Facebook. Da lì in poi ogni articolo nuovo esce
   entro un quarto d'ora circa.

## Come fermarlo

**Actions → Passato Remoto → Facebook → ⋯ → Disable workflow.**

## Se qualcosa va storto

- Un errore su un articolo arriva su Telegram con il messaggio di Facebook.
  L'articolo viene ritentato al giro successivo, per 12 ore al massimo.
- `Facebook ha risposto 190`: il token non vale più (password cambiata, app
  rimossa). Rigenera il token della pagina dal passo 2.
- Gli articoli già pubblicati sono elencati in `passatoremoto_fb_state.json`.
  Se togli un indirizzo da lì, l'articolo viene ripubblicato.
