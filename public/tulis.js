(() => {
  const f = document.getElementById('tulis'), $ = i => document.getElementById(i), id = f.dataset.id, kunci = 'naskah-' + id;
  const kolom = ['title', 'body', 'source', 'note'];
  const ambil = () => ({ ...Object.fromEntries(kolom.map(k => [k, f[k].value])), rubric_id: f.rubric_id.value });
  const hitung = () => $('kata').textContent = (f.body.value.trim().match(/\S+/g) || []).length + ' kata';
  const simpanLokal = d => { try { localStorage.setItem(kunci, JSON.stringify({ ...d, waktu: Date.now() })); } catch {} };
  const hapusLokal = () => { try { localStorage.removeItem(kunci); } catch {} };

  // Tulisan yang belum sempat sampai ke server (misalnya saat tidak ada sinyal).
  try {
    const l = JSON.parse(localStorage.getItem(kunci) || 'null');
    if (l && l.waktu / 1000 > +f.dataset.diubah && kolom.some(k => (l[k] || '') !== f[k].value)) { kolom.forEach(k => f[k].value = l[k] || ''); setTimeout(simpan, 300); }
  } catch {}
  hitung();

  let tunda, jalan = false, lagi = false, kirimAkhir = false;
  async function simpan() {
    if (kirimAkhir) return;
    if (jalan) { lagi = true; return; }
    jalan = true;
    const d = ambil();
    try {
      const r = await kirim('/naskah/' + id, 'PUT', d);
      if (r.ok) { $('tersimpan').textContent = 'Tersimpan ' + (await r.json()).jam; if (JSON.stringify(ambil()) === JSON.stringify(d)) hapusLokal(); }
      else $('tersimpan').textContent = r.status === 419 || r.status === 401 ? 'Sesi habis. Muat ulang halaman, tulisanmu aman di perangkat ini.' : 'Belum tersimpan ke server.';
    } catch { $('tersimpan').textContent = 'Tidak ada internet. Tersimpan di perangkat ini.'; }
    jalan = false;
    if (lagi) { lagi = false; simpan(); }
  }
  f.addEventListener('input', e => { if (e.target.closest('#foto')) return; if (e.target.type === 'file') return; hitung(); simpanLokal(ambil()); clearTimeout(tunda); tunda = setTimeout(simpan, 1500); });
  addEventListener('online', simpan);
  f.addEventListener('submit', e => {
    if (e.submitter?.getAttribute('form') === 'hapus') return;
    if (!f.title.value.trim() || !f.body.value.trim()) { e.preventDefault(); alert('Judul dan isi naskah wajib diisi.'); return; }
    if ($('proses').querySelector('[data-jalan]')) { e.preventDefault(); alert('Tunggu sampai semua foto selesai diunggah.'); return; }
    kirimAkhir = true; clearTimeout(tunda); setTimeout(hapusLokal, 0);
  }, true);

  // Foto diunggah satu per satu supaya satu kegagalan tidak membatalkan yang lain.
  const antre = [];
  let sedang = false;
  const jumlah = () => $('jumlah-foto').textContent = $('foto').children.length;
  const tambah = files => { for (const x of files) { const b = document.createElement('div'); b.className = 'kecil'; b.dataset.jalan = 1; const n = document.createElement('div'); n.textContent = x.name; b.append(n); b.insertAdjacentHTML('beforeend', '<div class="batang"><i style="width:0"></i></div>'); $('proses').append(b); antre.push([x, b]); } lanjut(); };
  function gagal(b, pesan, x) {
    delete b.dataset.jalan;
    b.className = 'kecil merah'; b.textContent = pesan + ' ';
    const u = document.createElement('button'); u.type = 'button'; u.className = 'taut'; u.textContent = x ? 'Coba lagi' : 'Tutup'; u.onclick = () => { b.remove(); if (x) tambah([x]); }; b.append(u);
  }
  function lanjut() {
    if (sedang || !antre.length) return;
    const [x, b] = antre.shift();
    if (!/^image\/(jpeg|png)$/.test(x.type)) { gagal(b, x.name + ': harus JPG atau PNG.'); return lanjut(); }
    if (x.size > 15 * 1048576) { gagal(b, x.name + ': lebih dari 15 MB.'); return lanjut(); }
    sedang = true;
    const h = new XMLHttpRequest(), d = new FormData(); d.append('foto', x);
    h.open('POST', '/naskah/' + id + '/foto');
    h.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]').content);
    h.setRequestHeader('Accept', 'application/json, text/html');
    h.upload.onprogress = e => b.querySelector('i').style.width = e.loaded / e.total * 100 + '%';
    h.onload = () => { sedang = false; if (h.status < 300) { b.remove(); $('foto').insertAdjacentHTML('beforeend', h.responseText); jumlah(); } else { let p = 'gagal diunggah.'; try { p = JSON.parse(h.responseText).message; } catch {} gagal(b, x.name + ': ' + p, h.status >= 500 ? x : null); } lanjut(); };
    h.onerror = () => { sedang = false; gagal(b, x.name + ': internet terputus.', x); lanjut(); };
    h.send(d);
  }
  // Di aplikasi Android, foto masuk antrean ponsel: tetap terunggah walau aplikasi ditutup atau sinyal putus.
  if (window.KobenAndroid?.pilihFoto) {
    const baris = {};
    const terima = d => {
      if (String(d.artikel) !== id) return;
      let b = baris[d.kunci];
      if (!b && d.keadaan !== 'selesai') { b = baris[d.kunci] = document.createElement('div'); $('proses').append(b); }
      if (d.keadaan === 'antre' || d.keadaan === 'persen') {
        if (!b.querySelector('i')) { b.className = 'kecil'; b.dataset.jalan = 1; const n = document.createElement('div'); n.textContent = d.nama; b.replaceChildren(n); b.insertAdjacentHTML('beforeend', '<div class="batang"><i style="width:0"></i></div>'); }
        b.querySelector('i').style.width = (d.persen || 0) + '%';
        b.firstChild.textContent = d.nama + (d.tunggu ? ', menunggu internet' : '');
      } else {
        delete baris[d.kunci];
        if (d.keadaan === 'gagal') gagal(b, d.nama + ': ' + (d.pesan || 'gagal diunggah.'), null);
        else { b?.remove(); const w = document.createElement('div'); w.innerHTML = d.html || ''; const g = w.querySelector('figure'); if (g && !$('foto').querySelector(`[data-foto="${g.dataset.foto}"]`)) { $('foto').append(g); jumlah(); } }
      }
    };
    addEventListener('koben:foto', e => terima(e.detail));
    JSON.parse(KobenAndroid.antrean(id)).forEach(terima);
    $('jatuh').addEventListener('click', e => { e.preventDefault(); KobenAndroid.pilihFoto(id, 10 - $('foto').children.length - $('proses').querySelectorAll('[data-jalan]').length); });
  }
  $('berkas').onchange = e => { tambah(e.target.files); e.target.value = ''; };
  const j = $('jatuh');
  ['dragover', 'dragenter'].forEach(n => j.addEventListener(n, e => { e.preventDefault(); j.classList.add('atas'); }));
  ['dragleave', 'drop'].forEach(n => j.addEventListener(n, e => { e.preventDefault(); j.classList.remove('atas'); }));
  j.addEventListener('drop', e => tambah(e.dataTransfer.files));
  const waktu = {};
  $('foto').addEventListener('input', e => {
    const g = e.target.closest('figure'), p = g.dataset.foto;
    clearTimeout(waktu[p]);
    waktu[p] = setTimeout(() => kirim('/foto/' + p, 'PUT', { caption: g.querySelector('[name=caption]').value, photographer: g.querySelector('[name=photographer]').value }).then(r => $('tersimpan').textContent = r.ok ? 'Keterangan foto tersimpan' : 'Keterangan foto belum tersimpan', () => $('tersimpan').textContent = 'Keterangan foto belum tersimpan'), 700);
  });
  $('foto').addEventListener('click', async e => {
    if (!e.target.closest('[data-hapus-foto]') || !confirm('Hapus foto ini?')) return;
    const g = e.target.closest('figure'), r = await kirim('/foto/' + g.dataset.foto, 'DELETE');
    if (r.ok) { g.remove(); jumlah(); }
  });
})();
