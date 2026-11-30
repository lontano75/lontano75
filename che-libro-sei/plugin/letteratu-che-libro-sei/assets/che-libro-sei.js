/* Che libro sei – Letteratu.it
 * Motore del test e aggiornamento della classifica.
 * Dati in window.LTU_CLS (stampati dal plugin): assi, profili, domande, libri, rest.
 */
(function () {
	'use strict';
	var D = window.LTU_CLS;
	if (!D) return;

	var ASSI = D.assi.map(function (a) { return a.chiave; });
	var MAX_DIST_PCT = 7; // ogni punto di distanza toglie 7 punti di affinità
	var STORAGE = 'ltu_cls_ultimo';

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function safeUrl(u) { return /^https?:\/\//.test(u || '') ? u : '#'; }

	function hue(id) { var h = 0; for (var i = 0; i < id.length; i++) h = (h * 31 + id.charCodeAt(i)) % 360; return h; }
	function cover(b, sm) {
		if (b.copertina) return '<img class="ltu-cover' + (sm ? ' ltu-cover--sm' : '') + '" src="' + esc(safeUrl(b.copertina)) + '" alt="" loading="lazy">';
		var h = hue(b.id);
		return '<div class="ltu-cover' + (sm ? ' ltu-cover--sm' : '') + '" style="background:linear-gradient(160deg,hsl(' + h + ' 45% 42%),hsl(' + ((h + 30) % 360) + ' 50% 32%))" aria-hidden="true"><span class="ltu-cover__t">' + esc(b.t) + '</span><span class="ltu-cover__a">' + esc(b.a) + '</span></div>';
	}

	function vettoreUtente(risposte) {
		var somma = ASSI.map(function () { return 0; }), n = ASSI.map(function () { return 0; });
		risposte.forEach(function (ri, qi) {
			if (ri == null) return;
			var pref = D.domande[qi].opzioni[ri].preferenze;
			Object.keys(pref).forEach(function (k) { var i = ASSI.indexOf(k); if (i > -1) { somma[i] += pref[k]; n[i]++; } });
		});
		return somma.map(function (s, i) { return n[i] ? s / n[i] : 2; });
	}
	function dist(a, b) { var s = 0; for (var i = 0; i < a.length; i++) s += Math.pow(a[i] - b[i], 2); return Math.sqrt(s); }
	function pct(d) { return Math.max(40, Math.round(100 - d * MAX_DIST_PCT)); }
	function vettoreProfilo(p) { return ASSI.map(function (k) { return +p.vettore[k] || 0; }); }

	/* ---------------- test ---------------- */
	function Test(root) {
		this.slip = root.querySelector('[data-ltu-slip]');
		this.risposte = [];
		this.passo = 0;
		this.mostraDomanda();
	}
	Test.prototype.mostraDomanda = function () {
		var self = this, q = D.domande[this.passo], tot = D.domande.length;
		this.slip.className = 'ltu-slip';
		this.slip.innerHTML =
			'<div class="ltu-slip__head"><span>Domanda ' + (this.passo + 1) + ' di ' + tot + '</span>' +
			'<div class="ltu-progress"><i style="width:' + (this.passo / tot * 100) + '%"></i></div>' +
			'<span>' + (q.blocco === 'personalita' ? 'Personalità' : 'Gusti') + '</span></div>' +
			'<p class="ltu-q">' + esc(q.testo) + '</p>' +
			'<div class="ltu-opts">' + q.opzioni.map(function (o, i) {
				return '<button type="button" class="ltu-opt" data-i="' + i + '">' + esc(o.testo) + '</button>';
			}).join('') + '</div>' +
			'<div class="ltu-slip__foot"><button type="button" class="ltu-link" data-back' + (this.passo === 0 ? ' disabled' : '') + '>← Indietro</button><span>Nessuna risposta è sbagliata</span></div>';
		this.slip.querySelectorAll('.ltu-opt').forEach(function (b) {
			b.addEventListener('click', function () {
				self.risposte[self.passo] = +b.getAttribute('data-i');
				self.passo++;
				if (self.passo < tot) self.mostraDomanda(); else self.concludi();
			});
		});
		this.slip.querySelector('[data-back]').addEventListener('click', function () {
			if (self.passo > 0) { self.passo--; self.mostraDomanda(); }
		});
		if (this.passo > 0) { var first = this.slip.querySelector('.ltu-opt'); if (first) first.focus({ preventScroll: true }); }
	};
	Test.prototype.concludi = function () {
		var u = vettoreUtente(this.risposte);
		this.classifica = D.libri.map(function (b) { return { b: b, d: dist(u, b.v) }; }).sort(function (x, y) { return x.d - y.d; });
		this.profilo = D.profili.map(function (p) { return { p: p, d: dist(u, vettoreProfilo(p)) }; }).sort(function (x, y) { return x.d - y.d; })[0].p;
		this.mostrati = 0;
		this.mostraRisultato();
		registra(this.classifica[0].b.id, this.profilo.chiave);
		if (window.dataLayer) window.dataLayer.push({ event: 'ltu_test_completato', ltu_libro: this.classifica[0].b.id, ltu_profilo: this.profilo.chiave });
	};
	Test.prototype.mostraRisultato = function () {
		var self = this, m = this.classifica[this.mostrati], b = m.b;
		var alt = [this.classifica[this.mostrati + 1], this.classifica[this.mostrati + 2]];
		this.slip.className = 'ltu-slip ltu-result';
		this.slip.innerHTML =
			'<div class="ltu-slip__head"><span>Il tuo profilo di lettore</span><span></span></div>' +
			'<span class="ltu-stamp">Consigliato</span>' +
			'<div class="ltu-profile">' + esc(this.profilo.nome) + '</div>' +
			'<p class="ltu-profile-desc">' + esc(this.profilo.descrizione) + '</p>' +
			'<div class="ltu-pick">' + cover(b) + '<div>' +
				'<div class="ltu-k">Affinità ' + pct(m.d) + '%</div>' +
				'<h3><a href="' + esc(safeUrl(b.url)) + '">' + esc(b.t) + '</a></h3>' +
				'<div class="ltu-by">' + esc(b.a) + '</div>' +
				'<p>' + esc(b.h) + '</p>' +
				'<div class="ltu-actions"><a class="ltu-btn ltu-btn--acc" href="' + esc(safeUrl(b.amazon)) + '" target="_blank" rel="sponsored noopener" data-ltu-amazon>Vedi su Amazon</a>' +
				'<button type="button" class="ltu-btn ltu-btn--ghost" data-letto>L\'ho già letto</button></div>' +
			'</div></div>' +
			'<div class="ltu-alts">' + alt.filter(Boolean).map(function (a) {
				return '<div class="ltu-alt">' + cover(a.b, true) + '<div><a class="ltu-alt__t" href="' + esc(safeUrl(a.b.url)) + '">' + esc(a.b.t) + '</a>' + esc(a.b.a) + ' · ' + pct(a.d) + '%<br><a href="' + esc(safeUrl(a.b.amazon)) + '" target="_blank" rel="sponsored noopener" data-ltu-amazon>Su Amazon</a></div></div>';
			}).join('') + '</div>' +
			'<div class="ltu-share"><button type="button" class="ltu-btn ltu-btn--ghost" data-copia>Copia il risultato</button>' +
			'<button type="button" class="ltu-link" data-rifai>Rifai il test</button><span data-copiato></span></div>';

		this.slip.querySelector('[data-letto]').addEventListener('click', function () {
			if (self.mostrati + 3 < self.classifica.length) { self.mostrati++; self.mostraRisultato(); }
		});
		this.slip.querySelector('[data-rifai]').addEventListener('click', function () {
			self.risposte = []; self.passo = 0; self.mostraDomanda();
		});
		this.slip.querySelector('[data-copia]').addEventListener('click', function () {
			var txt = 'Al test di ' + (D.sito || 'Letteratu.it') + ' sono uscito «' + self.profilo.nome + '» e il mio libro è ' + b.t + ' di ' + b.a + '. Tu che lettore sei? ' + (D.paginaTest || location.href);
			var out = self.slip.querySelector('[data-copiato]');
			var ok = function () { out.textContent = 'Copiato, incollalo dove vuoi'; };
			if (navigator.clipboard) navigator.clipboard.writeText(txt).then(ok, function () { out.textContent = txt; });
			else out.textContent = txt;
		});
		this.slip.querySelectorAll('[data-ltu-amazon]').forEach(function (a) {
			a.addEventListener('click', function () { if (window.dataLayer) window.dataLayer.push({ event: 'ltu_click_amazon', ltu_libro: b.id }); });
		});
	};

	/* ---------------- esiti e classifica ---------------- */
	function registra(libro, profilo) {
		// Un solo voto per lo stesso esito ripetuto subito (doppio clic, ricarica).
		try { if (sessionStorage.getItem(STORAGE) === libro + '|' + profilo) return; sessionStorage.setItem(STORAGE, libro + '|' + profilo); } catch (e) {}
		fetch(D.rest + '/esito', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'omit',
			body: JSON.stringify({ libro: libro, profilo: profilo })
		}).then(function () { aggiornaClassifiche(); }).catch(function () {});
	}

	function renderRank(libri) {
		if (!libri.length) return '<div class="ltu-empty"><strong>La classifica parte dal tuo test</strong>Completa le quattordici domande: il libro che ti esce sarà il primo in lista.</div>';
		var max = Math.max(1, libri[0].n);
		return '<ol class="ltu-rank">' + libri.map(function (l, i) {
			return '<li><span class="ltu-rank__n">' + (i + 1) + '</span>' + cover(l, true) +
				'<div class="ltu-rank__meta"><a class="ltu-rank__t" href="' + esc(safeUrl(l.url)) + '">' + esc(l.t) + '</a>' +
				'<span class="ltu-note">' + esc(l.a) + ' · <a href="' + esc(safeUrl(l.amazon)) + '" target="_blank" rel="sponsored noopener">Amazon</a></span>' +
				'<div class="ltu-bar"><i style="width:' + Math.round(100 * l.n / max) + '%"></i></div></div>' +
				'<span class="ltu-rank__c">' + (+l.n) + '</span></li>';
		}).join('') + '</ol>';
	}

	function aggiornaClassifiche() {
		document.querySelectorAll('[data-ltu-classifica]').forEach(function (box) {
			var url = D.rest + '/classifica?limite=' + encodeURIComponent(box.getAttribute('data-limite') || 10) + '&giorni=' + encodeURIComponent(box.getAttribute('data-giorni') || 0) + '&_=' + Date.now();
			fetch(url, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
				if (!d) return;
				var rank = box.querySelector('[data-ltu-rank]');
				if (rank) rank.innerHTML = renderRank(d.libri || []);
				var tot = box.querySelector('[data-ltu-totale]');
				if (tot) tot.textContent = d.totale || 0;
				var pl = box.querySelector('[data-ltu-profili]');
				if (pl) pl.innerHTML = (d.profili && d.profili.length) ? d.profili.map(function (p) { return '<li><span>' + esc(p.nome) + '</span><span>' + (+p.n) + '</span></li>'; }).join('') : '<li><span>Ancora nessun profilo</span><span>0</span></li>';
			}).catch(function () {});
		});
	}

	function avvia() {
		document.querySelectorAll('[data-ltu-test]').forEach(function (root) {
			if (D.libri && D.libri.length) new Test(root);
			else root.querySelector('[data-ltu-slip]').innerHTML = '<p>Il test non è ancora pronto: mancano i libri.</p>';
		});
		// La pagina può arrivare dalla cache: rinfresca subito i numeri.
		if (document.querySelector('[data-ltu-classifica]')) aggiornaClassifiche();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', avvia); else avvia();
})();
