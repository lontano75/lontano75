#!/usr/bin/env python3
"""Passato Remoto: nuovi articoli dal feed RSS → teaser scritto da Claude → pagina Facebook.

Gira su GitHub Actions ogni 15 minuti. Ricorda gli articoli già pubblicati in
passatoremoto_fb_state.json, che il workflow salva nel repository dopo ogni giro.

Variabili d'ambiente:
  ANTHROPIC_API_KEY   chiave per Claude (la stessa del digest)
  FB_PAGE_ID          ID numerico della pagina Facebook di Passato Remoto
  FB_PAGE_TOKEN       token della pagina (non scade, vedi FACEBOOK_SETUP.md)
  TELEGRAM_BOT_TOKEN  facoltativo: avvisa su Telegram dopo ogni pubblicazione
  TELEGRAM_CHAT_ID    facoltativo, insieme al precedente
  DRY_RUN             "1" = scrive i teaser e li stampa, senza pubblicare
  CLAUDE_MODEL        facoltativo: modello da usare (predefinito claude-opus-5-5)
"""

import html
import json
import os
import re
import sys
import zipfile
from datetime import datetime, timedelta, timezone

import anthropic
import feedparser
import requests

FEED_URL = "https://www.passatoremoto.it/feed/"
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
STATE_PATH = os.path.join(BASE_DIR, "passatoremoto_fb_state.json")
GUIDE_FILES = ["TEASER.docx", "GIANLUCA.docx", "COSE DA EVITARE.docx"]

GRAPH_VERSION = os.environ.get("FB_GRAPH_VERSION", "v24.0")
MAX_POSTS_PER_RUN = 3          # rete di sicurezza contro raffiche di post
MAX_AGE = timedelta(hours=12)  # articoli più vecchi non vengono pubblicati
KEEP_IN_STATE = 300
MODEL = os.environ.get("CLAUDE_MODEL") or "claude-opus-5-5"

DRY_RUN = os.environ.get("DRY_RUN", "").strip() in ("1", "true", "yes")


# ---------------------------------------------------------------- utilità

def docx_text(path):
    """Testo semplice di un .docx, senza dipendenze esterne."""
    with zipfile.ZipFile(path) as z:
        xml = z.read("word/document.xml").decode("utf-8")
    xml = re.sub(r"</w:p>", "\n", xml)
    text = html.unescape(re.sub(r"<[^>]+>", "", xml))
    return re.sub(r"\n{3,}", "\n\n", text).strip()


def html_to_text(raw):
    raw = re.sub(r"<(script|style)[^>]*>.*?</\1>", " ", raw, flags=re.S)
    raw = re.sub(r"</(p|h[1-6]|li|blockquote|figcaption)>", "\n", raw)
    text = html.unescape(re.sub(r"<[^>]+>", " ", raw))
    text = re.sub(r"[ \t]+", " ", text)
    return re.sub(r"\n\s*\n+", "\n", text).strip()


def load_state():
    if not os.path.exists(STATE_PATH):
        return None
    with open(STATE_PATH, encoding="utf-8") as f:
        return json.load(f)


def save_state(state):
    state["posted"] = state["posted"][-KEEP_IN_STATE:]
    with open(STATE_PATH, "w", encoding="utf-8") as f:
        json.dump(state, f, ensure_ascii=False, indent=2)
        f.write("\n")


# ---------------------------------------------------------------- feed

def fetch_articles():
    feed = feedparser.parse(FEED_URL, request_headers={"User-Agent": "Mozilla/5.0"})
    if feed.bozo and not feed.entries:
        raise RuntimeError(f"Feed illeggibile: {feed.bozo_exception}")
    articles = []
    for e in feed.entries:
        published = None
        if getattr(e, "published_parsed", None):
            published = datetime(*e.published_parsed[:6], tzinfo=timezone.utc)
        content = ""
        if e.get("content"):
            content = e.content[0].get("value", "")
        articles.append({
            "url": e.get("link", "").strip(),
            "title": html.unescape(e.get("title", "")).strip(),
            "lead": html_to_text(e.get("summary", "")),
            "text": html_to_text(content),
            "published": published,
        })
    # dal più vecchio al più nuovo, così i post escono nell'ordine giusto
    articles.sort(key=lambda a: a["published"] or datetime.min.replace(tzinfo=timezone.utc))
    return [a for a in articles if a["url"]]


# ---------------------------------------------------------------- teaser

def build_system_prompt():
    guides = []
    for name in GUIDE_FILES:
        path = os.path.join(BASE_DIR, name)
        if os.path.exists(path):
            guides.append(f"=== {name} ===\n{docx_text(path)}")
    return (
        "Scrivi i teaser per i post Facebook di Passato Remoto (passatoremoto.it), "
        "un sito che racconta storie del passato, curiosità d'epoca e futuri "
        "immaginati che non si sono avverati. Il post avrà sotto l'anteprima "
        "del link con titolo e foto, quindi il teaser non deve ripetere il titolo.\n\n"
        "Segui queste linee guida della redazione:\n\n"
        + "\n\n".join(guides)
        + "\n\nRegole aggiuntive, che valgono più di tutto il resto:\n"
        "- Massimo 50 parole, in italiano, in uno o due brevi paragrafi.\n"
        "- Usa solo fatti presenti nell'articolo. Non inventare numeri, nomi o date.\n"
        "- Niente link, hashtag, emoji, virgolette attorno al testo.\n"
        "- Niente trattini lunghi o corti per separare le frasi: usa virgole, "
        "due punti o parentesi.\n"
        "- Evita la regola del tre: niente elenchi di tre aggettivi o tre elementi. "
        "Meglio coppie o liste asimmetriche.\n"
        "- Evita le contrapposizioni a effetto del tipo \"Non è X. È Y.\" e le "
        "frasi slogan. Varia la lunghezza delle frasi.\n"
        "- Niente domande rivolte al lettore come \"E tu cosa ne pensi?\".\n"
        "- Non rivelare come va a finire la storia.\n"
        "Rispondi soltanto con il testo del teaser, senza premesse né commenti."
    )


def write_teaser(client, system_prompt, article):
    body = article["text"][:15000]
    user = (
        f"Titolo: {article['title']}\n"
        f"Sommario: {article['lead']}\n\n"
        f"Testo dell'articolo:\n{body}"
    )
    response = client.beta.messages.create(
        model=MODEL,
        max_tokens=8000,
        betas=["server-side-fallback-2026-07-01"],
        fallbacks="default",
        output_config={"effort": "medium"},
        system=system_prompt,
        messages=[{"role": "user", "content": user}],
    )
    if response.stop_reason == "refusal":
        raise RuntimeError(f"Claude ha rifiutato: {response.stop_details}")
    text = "".join(b.text for b in response.content if b.type == "text").strip()
    if not text:
        raise RuntimeError(f"Risposta vuota (stop_reason={response.stop_reason})")
    return clean_teaser(text)


def clean_teaser(text):
    text = text.strip().strip('"«»“”').strip()
    # rete di sicurezza per la regola "niente trattini tra le frasi"
    text = re.sub(r"\s+[–—-]\s+", ", ", text)
    return text


# ---------------------------------------------------------------- uscite

def post_to_facebook(message, link):
    page_id = os.environ["FB_PAGE_ID"]
    token = os.environ["FB_PAGE_TOKEN"]
    r = requests.post(
        f"https://graph.facebook.com/{GRAPH_VERSION}/{page_id}/feed",
        data={"message": message, "link": link, "access_token": token},
        timeout=30,
    )
    if r.status_code != 200:
        raise RuntimeError(f"Facebook ha risposto {r.status_code}: {r.text}")
    return r.json().get("id")


def notify_telegram(text):
    token = os.environ.get("TELEGRAM_BOT_TOKEN")
    chat = os.environ.get("TELEGRAM_CHAT_ID")
    if not token or not chat:
        return
    try:
        requests.post(
            f"https://api.telegram.org/bot{token}/sendMessage",
            json={"chat_id": chat, "text": text, "disable_web_page_preview": True},
            timeout=30,
        )
    except requests.RequestException as e:
        print(f"Avviso Telegram non inviato: {e}")


# ---------------------------------------------------------------- main

def main():
    articles = fetch_articles()
    print(f"Articoli nel feed: {len(articles)}")

    state = load_state()
    if state is None and not DRY_RUN:
        # Primo avvio: segna come già visti gli articoli esistenti, per non
        # riversare su Facebook tutto l'arretrato in un colpo solo.
        save_state({"posted": [a["url"] for a in articles]})
        print("Primo avvio: articoli esistenti segnati come già pubblicati. "
              "Da ora in poi escono solo i nuovi.")
        return
    state = state or {"posted": []}
    posted = set(state["posted"])

    now = datetime.now(timezone.utc)
    todo = [
        a for a in articles
        if a["url"] not in posted
        and (a["published"] is None or now - a["published"] <= MAX_AGE)
    ]
    if DRY_RUN and not todo:
        todo = articles[-1:]  # in prova, usa almeno l'ultimo articolo
    if not todo:
        print("Nessun articolo nuovo.")
        return

    client = anthropic.Anthropic()
    system_prompt = build_system_prompt()
    failures = 0

    for article in todo[:MAX_POSTS_PER_RUN]:
        print(f"\n→ {article['title']}")
        try:
            teaser = write_teaser(client, system_prompt, article)
            print(f"Teaser ({len(teaser.split())} parole):\n{teaser}")
            if DRY_RUN:
                continue
            post_id = post_to_facebook(teaser, article["url"])
            print(f"Pubblicato su Facebook: {post_id}")
            state["posted"].append(article["url"])
            save_state(state)
            notify_telegram(f"📘 Passato Remoto su Facebook\n\n{teaser}\n\n{article['url']}")
        except Exception as e:  # un articolo andato male non blocca gli altri
            failures += 1
            print(f"ERRORE: {e}", file=sys.stderr)
            notify_telegram(f"⚠️ Post Facebook non pubblicato\n{article['url']}\n\n{e}")

    if failures:
        sys.exit(1)


if __name__ == "__main__":
    main()
