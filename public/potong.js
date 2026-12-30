(() => {
  const f = document.getElementById('potong'), t = f.body, $ = i => document.getElementById(i), dari = +f.dataset.dari, lebih = +f.dataset.lebih, kunci = f.dataset.kunci;
  const awal = JSON.parse($('awal').textContent);
  // Potongan yang belum dikirim disimpan di perangkat ini, jaga-jaga kalau aplikasinya tertutup.
  const simpan = v => { try { v == null ? localStorage.removeItem(kunci) : localStorage.setItem(kunci, v); } catch { /* tidak wajib */ } };
  try { t.value = localStorage.getItem(kunci) ?? t.value; } catch { /* tidak wajib */ }
  const gambar = () => {
    const n = (t.value.trim().match(/\S+/g) || []).length, k = dari - n;
    $('kini').textContent = n + ' kata';
    $('ket').textContent = k <= 0 ? (lebih ? 'Potong sekitar ' + lebih + ' kata.' : 'Belum berkurang.') : 'Berkurang ' + k + (lebih ? ' dari ' + lebih : '') + ' kata' + (lebih && k >= lebih ? ', sudah cukup.' : '.');
    $('maju').style.width = Math.max(0, Math.min(100, lebih ? k / lebih * 100 : k > 0 ? 100 : 0)) + '%';
    $('selesai').disabled = k <= 0 || n === 0;
    $('ulang').hidden = t.value === awal;
    t.style.height = 'auto'; t.style.height = t.scrollHeight + 2 + 'px';
  };
  t.addEventListener('input', () => { simpan(t.value); gambar(); });
  $('ulang').onclick = () => { t.value = awal; simpan(null); gambar(); };
  gambar(); addEventListener('resize', gambar); document.fonts?.ready.then(gambar);
})();
