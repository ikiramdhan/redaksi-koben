(() => {
  const w = document.getElementById('denah-atur');
  if (!w) return;
  const isi = JSON.parse(w.dataset.isi), f = document.getElementById('atur'), kolom = [...f.querySelectorAll('[data-jenis]')], lepas = document.getElementById('lepas');
  const el = (c, ...a) => { const e = document.createElement('div'); e.className = c; e.append(...a); return e; };
  const batas = i => Math.max(+i.min, Math.min(+i.max, parseInt(i.value, 10) || 0));
  function gambar() {
    const n = {}, ada = new Set();
    const sel = i => Array.from({ length: n[i.dataset.jenis] = batas(i) }, (_, x) => {
      const k = i.dataset.jenis + (x ? x + 1 : ''), b = document.createElement('b'), s = document.createElement('span');
      ada.add(k);
      b.textContent = i.dataset.nama + (batas(i) > 1 ? ' ' + (x + 1) : '');
      s.textContent = isi[k] || 'Kosong';
      return el('s' + (isi[k] ? ' isi-ada' : ''), b, s);
    });
    const [hl, second, kiri, kanan, bawah] = kolom.map(sel), d = el('denah siap rinci');
    if (hl.length) d.append(el('b b-hl', el('k', ...hl)));
    if (second.length) d.append(el('b b-second', el('k', ...second)));
    if (kiri.length || kanan.length) d.append(el('b b-sisi', ...[kiri, kanan].filter(x => x.length).map(x => el('k tegak', ...x))));
    if (bawah.length) d.append(el('b b-bawah', el('k', ...bawah)));
    w.replaceChildren(d);
    const hilang = Object.keys(isi).filter(k => !ada.has(k)).map(k => isi[k]);
    lepas.hidden = !hilang.length;
    lepas.textContent = 'Kehilangan posisi: ' + hilang.join(', ') + '. Naskahnya tetap ada di halaman ini, tinggal dipilihkan posisi lagi.';
    kolom.forEach(i => { const [a, b] = i.parentElement.querySelectorAll('button'); a.disabled = batas(i) <= +i.min; b.disabled = batas(i) >= +i.max; });
  }
  f.addEventListener('click', e => {
    const b = e.target.closest('[data-ubah]');
    if (!b) return;
    const i = b.parentElement.querySelector('input');
    i.value = batas(i) + +b.dataset.ubah; i.value = batas(i); gambar();
  });
  f.addEventListener('input', gambar);
  gambar();
})();
