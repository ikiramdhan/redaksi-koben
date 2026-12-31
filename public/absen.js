(() => {
  const $ = i => document.getElementById(i), cek = $('cek');
  if (!cek) return;
  let arus, blob;
  const kata = (j, k) => { $('status').textContent = j; $('ket').textContent = k; };
  const sibuk = b => { cek.disabled = b; cek.textContent = b ? 'Membaca lokasi…' : 'Cek lokasi saya'; };

  const lapor = a => kata('Membaca lokasi', 'Akurasi ± ' + Math.round(a) + ' m. Diam sebentar supaya lebih tepat.');

  // Lokasi dari peramban. Pakai hasil yang paling akurat selama terbuka.
  const pantau = (tiba, galat) => {
    let w, ulang, tutup;
    const mulai = () => { w = navigator.geolocation.watchPosition(p => tiba(p.coords), e => {
      // Di aplikasi, izin bisa ditolak sesaat karena dialog izin ponsel masih terbuka.
      if (window.KobenAndroid && e.code === 1 && !tutup) { navigator.geolocation.clearWatch(w); ulang = setTimeout(mulai, 1500); }
      galat(e);
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 }); };
    mulai();
    return () => { tutup = true; clearTimeout(ulang); navigator.geolocation.clearWatch(w); };
  };

  const lokasiWeb = () => new Promise((ok, gagal) => {
    if (!navigator.geolocation) return gagal({ code: 2 });
    let baik, galat;
    const selesai = () => { henti(); clearTimeout(t); baik ? ok(baik) : gagal(galat || { code: 3 }); };
    const t = setTimeout(selesai, 15000);
    const henti = pantau(c => {
      if (!baik || c.accuracy < baik.accuracy) baik = c;
      lapor(baik.accuracy);
      if (baik.accuracy <= 8) setTimeout(selesai);
    }, e => { galat = e; if (e.code === 1) setTimeout(selesai); });
  });

  // Di aplikasi Android ada dua sumber sekaligus. Ponsel memberi tahu kalau lokasinya tiruan,
  // sedangkan lokasi Google lebih kuat di dalam gedung karena ikut membaca Wi-Fi.
  const lokasiAplikasi = () => new Promise((ok, gagal) => {
    let web, asli, t, henti = () => {};
    const selesai = () => {
      henti(); clearTimeout(t);
      const c = [asli, web].filter(Boolean).sort((a, b) => a.accuracy - b.accuracy)[0];
      c ? ok({ latitude: c.latitude, longitude: c.longitude, accuracy: c.accuracy, tiruan: asli?.tiruan }) : gagal({ code: 3 });
    };
    const dengar = ({ detail: d }) => {
      if (d.sementara) return lapor(Math.min(d.accuracy, web?.accuracy ?? Infinity));
      removeEventListener('koben:lokasi', dengar);
      if (d.kode === 1 || d.kode === 2) { henti(); return gagal({ code: d.kode }); }
      if (!d.kode) asli = d;
      // Ponsel tidak mendapat lokasi sama sekali: beri lokasi Google sedikit waktu lagi.
      asli || web ? selesai() : t = setTimeout(selesai, 8000);
    };
    addEventListener('koben:lokasi', dengar);
    KobenAndroid.lokasi();
    if (navigator.geolocation) henti = pantau(c => {
      if (!web || c.accuracy < web.accuracy) web = c;
      if (t) selesai(); else lapor(web.accuracy);
    }, () => {});
  });

  const lokasi = () => window.KobenAndroid ? lokasiAplikasi() : lokasiWeb();

  cek.onclick = async () => {
    sibuk(true);
    kata('Membaca lokasi', 'Tunggu beberapa detik.');
    try {
      const c = await lokasi();
      const r = await kirim('/absen/cek', 'POST', { lat: c.latitude, lng: c.longitude, akurasi: c.accuracy, tiruan: c.tiruan ? 1 : 0 });
      const d = await r.json().catch(() => ({ pesan: 'Server belum menjawab. Coba lagi.' }));
      $('radar').classList.toggle('luar', !!d.luar);
      if (d.jarak != null) { const s = Math.min(125, d.jarak / d.radius * 85); $('aku').hidden = false; $('aku').style.transform = `translate(${s * .7}px,${-s * .7}px)`; }
      if (!d.ok) return kata(d.luar ? 'Di luar titik absen' : 'Belum bisa absen', d.pesan || d.message || 'Coba lagi.');
      kata('Lokasi cocok', d.jarak + ' m dari ' + d.titik + '. Lanjut foto wajah.');
      await kamera();
    } catch (e) {
      kirim('/absen/gagal', 'POST', { kode: e.code || 0 }).catch(() => {});
      kata('Lokasi tidak terbaca', e.code === 1 ? window.KobenAndroid ? 'Izin lokasi ditolak. Buka Pengaturan ponsel, Aplikasi, Redaksi Koben, lalu izinkan lokasi yang akurat.' : 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan peramban, lalu coba lagi.' : navigator.onLine ? 'Nyalakan lokasi dan Wi-Fi ponsel, mendekat ke jendela, lalu coba lagi.' : 'Tidak ada internet. Absen membutuhkan internet.');
    } finally { sibuk(false); }
  };

  const tampil = foto => { $('video').hidden = foto; $('rana').hidden = foto; $('hasil').hidden = !foto; $('pakai').hidden = !foto; };
  const tutup = () => { arus?.getTracks().forEach(t => t.stop()); arus = null; $('kamera').hidden = true; cek.focus(); };

  async function kamera() {
    try {
      arus = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false });
    } catch { return kata('Kamera tidak terbuka', (window.KobenAndroid ? 'Buka Pengaturan ponsel, Aplikasi, Redaksi Koben, lalu izinkan kamera.' : 'Izinkan kamera untuk situs ini di pengaturan peramban, lalu coba lagi.') + ' Absen belum tercatat.'); }
    $('video').srcObject = arus;
    $('kamera-ket').textContent = 'Hadapkan wajah ke kamera, lalu tekan tombol kuning.';
    tampil(false); $('kamera').hidden = false; $('rana').focus();
  }

  $('rana').onclick = () => {
    const v = $('video');
    if (!v.videoWidth) return;
    const s = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight)), c = document.createElement('canvas');
    c.width = v.videoWidth * s; c.height = v.videoHeight * s;
    const g = c.getContext('2d'); g.translate(c.width, 0); g.scale(-1, 1); g.drawImage(v, 0, 0, c.width, c.height);
    c.toBlob(b => { blob = b; URL.revokeObjectURL($('hasil').src); $('hasil').src = URL.createObjectURL(b); $('kamera-ket').textContent = 'Wajahmu terlihat jelas?'; tampil(true); $('kirim').focus(); }, 'image/jpeg', .88);
  };
  $('ulang').onclick = () => tampil(false);
  $('batal').onclick = () => { tutup(); kata('Absen dibatalkan', 'Absen belum tercatat karena fotonya belum dikirim.'); };
  $('kirim').onclick = async e => {
    const b = e.currentTarget; b.disabled = true; b.textContent = 'Mengirim…';
    const f = new FormData(); f.append('foto', blob, 'wajah.jpg');
    try {
      const r = await kirim('/absen/foto', 'POST', f), d = await r.json();
      if (d.ok) return location.reload();
      $('kamera-ket').textContent = d.pesan || 'Foto belum terkirim. Coba lagi.';
      if (d.ulang) { tutup(); kata('Waktu foto habis', d.pesan); }
    } catch { $('kamera-ket').textContent = 'Foto belum terkirim. Cek internet, lalu tekan Kirim absen lagi.'; }
    b.disabled = false; b.textContent = 'Kirim absen';
  };
})();
