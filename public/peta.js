(() => {
  document.querySelectorAll('[data-peta]').forEach(f => {
    const kotak = f.querySelector('.peta'), d = f.closest('details');
    let peta, tanda, ling;
    const angka = n => parseFloat(String(f[n].value).replace(',', '.'));
    const gambar = pindah => {
      const p = [angka('lat'), angka('lng')];
      if (!peta || p.some(isNaN)) return;
      const r = +f.radius.value || 30;
      if (!tanda) { tanda = L.marker(p, { draggable: true }).addTo(peta).on('dragend', () => isi(tanda.getLatLng())); ling = L.circle(p, { radius: r, color: '#0C67EA' }).addTo(peta); }
      tanda.setLatLng(p); ling.setLatLng(p).setRadius(r);
      if (pindah) peta.setView(p, 18);
    };
    const isi = p => { f.lat.value = p.lat.toFixed(7); f.lng.value = p.lng.toFixed(7); gambar(false); };
    const mulai = () => {
      if (peta || !window.L) return;
      L.Icon.Default.imagePath = '/vendor/leaflet/images/';
      peta = L.map(kotak, { scrollWheelZoom: false }).setView([-6.1702, 106.6403], 14);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap', referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(peta);
      peta.on('click', e => isi(e.latlng));
      gambar(true);
    };
    if (d.open) mulai();
    d.addEventListener('toggle', () => d.open && mulai());
    ['lat', 'lng', 'radius'].forEach(n => f[n].addEventListener('change', () => {
      // Tempelan "-6.17, 106.64" dari Google Maps dipisah otomatis.
      const m = n === 'lat' && f.lat.value.match(/^\s*(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)\s*$/);
      if (m) { f.lat.value = m[1]; f.lng.value = m[2]; }
      gambar(n !== 'radius');
    }));
    f.querySelector('[data-lokasi]').onclick = e => {
      const b = e.currentTarget, awal = 'Pakai lokasi saya';
      b.textContent = 'Membaca lokasi…';
      navigator.geolocation.getCurrentPosition(p => { isi({ lat: p.coords.latitude, lng: p.coords.longitude }); gambar(true); b.textContent = awal + ' (± ' + Math.round(p.coords.accuracy) + ' m)'; }, () => b.textContent = 'Lokasi tidak terbaca. Coba lagi', { enableHighAccuracy: true, timeout: 15000 });
    };
  });
})();
