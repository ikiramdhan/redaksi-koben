(() => {
  const f = document.getElementById('koreksi'), $ = i => document.getElementById(i);
  const potong = $('potong');
  if (potong) potong.dataset.tunggu = $('potong-ket').textContent;
  const hitung = () => {
    const n = (f.body.value.trim().match(/\S+/g) || []).length;
    $('kata').textContent = n + ' kata';
    if (!potong) return;
    const kurang = potong.dataset.dari - n, perlu = +potong.dataset.lebih;
    $('potong-ket').textContent = kurang <= 0 ? potong.dataset.tunggu : 'Sudah berkurang ' + kurang + (perlu ? ' dari ' + perlu : '') + ' kata' + (perlu && kurang >= perlu ? ', sudah cukup.' : '.');
  };
  hitung();

  // Pilihan halaman mengikuti rubrik; posisi yang sudah terisi disebut naskahnya.
  if ($('position')) {
    const terisi = JSON.parse(f.dataset.terisi), hal = $('page'), pos = $('position'), awal = hal.value, susunan = JSON.parse(f.dataset.susunan);
    const isiPosisi = () => {
      const t = terisi[hal.value] || {};
      const lama = pos.value, ada = susunan[hal.value];
      pos.replaceChildren(new Option('Pilih posisi', ''), ...Object.entries(ada).map(([v, n]) => new Option(n + (t[v] ? ' (terisi)' : ''), v)));
      pos.value = ada[lama] ? lama : '';
      const k = $('ket-posisi'), j = t[pos.value];
      k.hidden = !j; k.textContent = j ? 'Posisi ini dipakai "' + j + '". Kalau disimpan, keduanya bertukar tempat.' : '';
    };
    const isiHalaman = ganti => {
      const o = f.rubric_id.selectedOptions[0], a = +o.dataset.dari, b = +o.dataset.sampai, d = new Set();
      for (let i = a; i <= b; i++) d.add(i);
      if (!ganti) d.add(+awal);
      hal.replaceChildren(...[...d].sort((x, y) => x - y).map(i => new Option(i, i)));
      hal.value = ganti ? a : awal;
      if (ganti) pos.value = '';
      isiPosisi();
    };
    f.rubric_id.addEventListener('change', () => isiHalaman(true));
    hal.onchange = pos.onchange = isiPosisi;
    isiHalaman(false);
  }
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

  // Pemeriksa ejaan. Berjalan di perangkat ini, naskah tidak dikirim ke layanan lain.
  const panel = $('ejaan');
  const tinggi = () => { f.body.style.height = 'auto'; f.body.style.height = f.body.scrollHeight + 2 + 'px'; };
  tinggi(); addEventListener('resize', tinggi); f.body.addEventListener('input', tinggi); document.fonts?.ready.then(tinggi);
  if (panel && window.Worker) {
    const kerja = new Worker('/ejaan/pekerja.js?v=' + panel.dataset.versi), kamus = JSON.parse(panel.dataset.kamus);
    const abai = new Set(), nol = () => ({ title: [], body: [] });
    let no = 0, hasil = nol(), sebelum = null, jeda;
    const periksa = () => kerja.postMessage({ no: ++no, judul: f.title.value, isi: f.body.value, kamus });
    const kunci = x => x.asal.toLowerCase() + '|' + x.alasan;
    const semua = () => ['title', 'body'].flatMap(k => hasil[k].map(x => ({ ...x, k })));
    const el = (t, c, isi) => { const e = document.createElement(t); if (c) e.className = c; if (isi != null) e.textContent = isi; return e; };

    kerja.onmessage = ({ data }) => {
      if (data.no !== no) return;
      panel.hidden = false;
      if (data.gagal) { $('ejaan-judul').textContent = 'Kamus ejaan belum termuat. Cek internet, lalu muat ulang.'; return; }
      const saring = d => d.filter(x => !abai.has(kunci(x)));
      hasil = { title: saring(data.judul), body: saring(data.isi) };
      gambar();
    };
    kerja.onerror = () => { panel.hidden = true; };

    function warnai(pilih) {
      const s = $('sorot'), t = f.body.value;
      s.replaceChildren();
      let i = 0;
      for (const x of hasil.body) { s.append(t.slice(i, x.mulai)); s.append(el('mark', (x.pasti ? 'pasti' : '') + (pilih === x.mulai ? ' pilih-ini' : ''), t.slice(x.mulai, x.akhir))); i = x.akhir; }
      s.append(t.slice(i) + '\n');
    }
    function ganti(daftar) {
      sebelum = { title: f.title.value, body: f.body.value };
      for (const k of ['title', 'body']) {
        let t = f[k].value;
        const d = daftar.filter(x => x.k === k).sort((a, b) => b.mulai - a.mulai);
        d.forEach(x => { t = t.slice(0, x.mulai) + x.ke + t.slice(x.akhir); });
        if (d.length) { f[k].value = t; f[k].dispatchEvent(new Event('input', { bubbles: true })); }
      }
      clearTimeout(jeda); periksa();
    }
    // Tanda baca dan spasi ditampilkan bersama kata di kiri kanannya supaya jelas letaknya.
    function sekitar(x) {
      const t = f[x.k].value;
      if (/\p{L}{2}/u.test(x.asal)) return ['', x.asal, x.ganti[0] ?? '', ''];
      return [t.slice(0, x.mulai).match(/\S*$/)[0].slice(-18), x.asal, x.ganti[0], t.slice(x.akhir).match(/^\S*/)[0].slice(0, 18)];
    }
    function gambar() {
      warnai();
      const d = semua(), pasti = d.filter(x => x.pasti);
      $('ejaan-judul').textContent = d.length ? d.length + ' kata perlu dicek' : 'Tidak ada typo yang ditemukan';
      $('ejaan-semua').hidden = !pasti.length; $('ejaan-semua').textContent = 'Perbaiki ' + pasti.length + ' yang pasti';
      $('ejaan-batal').hidden = !sebelum;
      const ol = el('ol');
      d.slice(0, 40).forEach(x => {
        const li = el('li'), lihat = el('button', 'lihat'), [kiri, asal, jadi, kanan] = sekitar(x), huruf = !kiri && !kanan;
        lihat.type = 'button';
        if (huruf) { lihat.append(el(x.ganti.length ? 's' : 'span', '', asal)); if (jadi) lihat.append(' → ' + jadi); }
        else lihat.append(kiri + asal.replace(/ /g, '␣') + kanan + ' → ' + kiri + jadi.replace(/ /g, '␣') + kanan);
        lihat.append(el('small', '', (x.k === 'title' ? 'Judul. ' : '') + x.alasan));
        lihat.onclick = () => { const a = f[x.k]; a.focus({ preventScroll: true }); a.setSelectionRange(x.mulai, x.akhir); if (x.k === 'body') { warnai(x.mulai); document.querySelector('#sorot .pilih-ini')?.scrollIntoView({ block: 'center', behavior: 'smooth' }); } else a.scrollIntoView({ block: 'center' }); };
        const aksi = el('div', 'baris bungkus'); aksi.style.gap = '8px';
        x.ganti.forEach(g => { const b = el('button', 'ganti', huruf ? g : 'Perbaiki'); b.type = 'button'; b.onclick = () => ganti([{ ...x, ke: g }]); aksi.append(b); });
        const a = el('button', 'lain', 'Abaikan'); a.type = 'button'; a.onclick = () => { abai.add(kunci(x)); hasil = { title: hasil.title.filter(y => !abai.has(kunci(y))), body: hasil.body.filter(y => !abai.has(kunci(y))) }; gambar(); }; aksi.append(a);
        if (/kamus/.test(x.alasan)) {
          const m = el('button', 'lain', 'Masukkan ke kamus'); m.type = 'button';
          m.onclick = async () => { m.disabled = true; try { const r = await kirim('/editor/kamus', 'POST', { kata: x.asal }); if (r.ok) { a.click(); return; } } catch {} m.disabled = false; m.textContent = 'Gagal, coba lagi'; };
          aksi.append(m);
        }
        li.append(lihat, aksi); ol.append(li);
      });
      $('ejaan-daftar').replaceChildren(...(d.length ? [ol] : []));
      if (d.length > 40) $('ejaan-daftar').append(el('p', 'kecil redup', 'Masih ada ' + (d.length - 40) + ' lagi. Muncul setelah yang di atas selesai.'));
    }
    $('ejaan-semua').onclick = () => ganti(semua().filter(x => x.pasti).map(x => ({ ...x, ke: x.ganti[0] })));
    $('ejaan-batal').onclick = () => { const s = sebelum; f.title.value = s.title; f.body.value = s.body; f.body.dispatchEvent(new Event('input', { bubbles: true })); sebelum = null; periksa(); };
    f.addEventListener('input', e => { if (!['title', 'body'].includes(e.target.name)) return; if (e.isTrusted) sebelum = null; $('sorot').replaceChildren(); clearTimeout(jeda); jeda = setTimeout(periksa, 700); });
    panel.hidden = false; periksa();
  }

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
