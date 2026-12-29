(() => {
  const f = document.getElementById('koreksi'), $ = i => document.getElementById(i);
  const hitung = () => $('kata').textContent = (f.body.value.trim().match(/\S+/g) || []).length + ' kata';
  hitung();
  let kotor = false, tunda;
  if (f.dataset.bisa === '1') {
    f.addEventListener('input', e => {
      if (!['title', 'body'].includes(e.target.name)) return;
      hitung(); kotor = true; clearTimeout(tunda);
      if (document.querySelector('.cip.diperiksa')) tunda = setTimeout(async () => {
        try {
          const r = await kirim(f.action, 'PUT', { title: f.title.value, body: f.body.value, rubric_id: f.rubric_id.value });
          if (r.ok) { kotor = false; $('tersimpan').textContent = ', tersimpan ' + (await r.json()).jam; } else $('tersimpan').textContent = ', belum tersimpan';
        } catch { $('tersimpan').textContent = ', belum tersimpan'; }
      }, 1500);
    });
    f.addEventListener('submit', () => { kotor = false; clearTimeout(tunda); });
    addEventListener('beforeunload', e => { if (kotor) e.preventDefault(); });
  }
  document.querySelectorAll('[data-tab]').forEach(b => b.onclick = () => {
    document.querySelectorAll('[data-tab]').forEach(x => { x.setAttribute('aria-selected', x === b); $(x.dataset.tab).hidden = x !== b; });
    if (b.dataset.tab === 't-beda') { beda($('beda-judul'), $('asli-judul').textContent, f.title.value); beda($('beda'), $('asli').textContent, f.body.value); }
  });

  // Perbandingan per kata. Bagian awal dan akhir yang sama dilewati supaya naskah panjang tetap cepat.
  function beda(ke, lama, baru) {
    const pecah = s => s.replace(/\r/g, '').match(/\s+|[^\s]+/g) || [];
    let a = pecah(lama), b = pecah(baru), awal = [], akhir = [];
    while (a.length && b.length && a[0] === b[0]) { awal.push(a.shift()); b.shift(); }
    while (a.length && b.length && a.at(-1) === b.at(-1)) { akhir.unshift(a.pop()); b.pop(); }
    ke.replaceChildren();
    const tulis = (t, s) => { if (!s) return; const e = t ? document.createElement(t) : null; if (e) { e.textContent = s; ke.append(e); } else ke.append(s); };
    tulis('', awal.join(''));
    if (a.length * b.length > 9e6) { tulis('del', a.join('')); tulis('ins', b.join('')); }
    else {
      const n = a.length, m = b.length, L = Array.from({ length: n + 1 }, () => new Uint16Array(m + 1));
      for (let i = n - 1; i >= 0; i--) for (let j = m - 1; j >= 0; j--) L[i][j] = a[i] === b[j] ? L[i + 1][j + 1] + 1 : Math.max(L[i + 1][j], L[i][j + 1]);
      let i = 0, j = 0, jenis = '', teks = '';
      const buang = () => { tulis(jenis, teks); teks = ''; }, tambah = (t, s) => { if (t !== jenis) { buang(); jenis = t; } teks += s; };
      while (i < n || j < m) {
        if (i < n && j < m && a[i] === b[j]) { tambah('', a[i]); i++; j++; }
        else if (i < n && (j >= m || L[i + 1][j] >= L[i][j + 1])) tambah('del', a[i++]);
        else tambah('ins', b[j++]);
      }
      buang();
    }
    tulis('', akhir.join(''));
  }
})();
