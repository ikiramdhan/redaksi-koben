(() => {
  const $ = i => document.getElementById(i), cek = $('cek');
  if (!cek) return;
  let arus, blob;
  const kata = (j, k) => { $('status').textContent = j; $('ket').textContent = k; };
  const sibuk = b => { cek.disabled = b; cek.textContent = b ? 'Membaca lokasi…' : 'Cek lokasi saya'; };

  // Baca GPS beberapa detik, pakai hasil yang paling akurat.
  const lokasi = () => new Promise((ok, gagal) => {
    // Di aplikasi Android, lokasi dibaca langsung dari ponsel supaya lokasi tiruan ketahuan.
    if (window.KobenAndroid) {
      const dengar = ({ detail: d }) => {
        if (d.sementara) return kata('Membaca lokasi', 'Akurasi ± ' + Math.round(d.accuracy) + ' m. Diam sebentar supaya lebih tepat.');
        removeEventListener('koben:lokasi', dengar);
        d.kode ? gagal({ code: d.kode }) : ok(d);
      };
      addEventListener('koben:lokasi', dengar);
      return KobenAndroid.lokasi();
    }
    if (!navigator.geolocation) return gagal({ code: 2 });
    let baik, galat;
    const selesai = () => { navigator.geolocation.clearWatch(w); clearTimeout(t); baik ? ok(baik) : gagal(galat || { code: 3 }); };
    const w = navigator.geolocation.watchPosition(p => {
      if (!baik || p.coords.accuracy < baik.accuracy) baik = p.coords;
      kata('Membaca lokasi', 'Akurasi ± ' + Math.round(baik.accuracy) + ' m. Diam sebentar supaya lebih tepat.');
      if (baik.accuracy <= 8) selesai();
    }, e => { galat = e; if (e.code === 1) selesai(); }, { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 });
    const t = setTimeout(selesai, 12000);
  });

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
      kata('Lokasi tidak terbaca', e.code === 1 ? window.KobenAndroid ? 'Izin lokasi ditolak. Buka Pengaturan ponsel, Aplikasi, Redaksi Koben, lalu izinkan lokasi yang akurat.' : 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan peramban, lalu coba lagi.' : navigator.onLine ? 'Nyalakan GPS, pindah ke tempat terbuka, lalu coba lagi.' : 'Tidak ada internet. Absen membutuhkan internet.');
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
