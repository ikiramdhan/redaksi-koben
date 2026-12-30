(() => {
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const token = document.querySelector('meta[name=csrf-token]')?.content;
  window.kirim = (url, metode, isi) => fetch(url, { method: metode, headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', ...(isi instanceof FormData ? {} : { 'Content-Type': 'application/json' }) }, body: isi instanceof FormData ? isi : JSON.stringify(isi || {}) });

  addEventListener('click', e => {
    const t = e.target.closest('[data-tanya]');
    if (t && !confirm(t.dataset.tanya)) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    const l = e.target.closest('[data-lihat]');
    if (l) { const i = document.getElementById(l.dataset.lihat), b = i.type === 'password'; i.type = b ? 'text' : 'password'; l.textContent = b ? 'Tutup' : 'Lihat'; }
    const s = e.target.closest('[data-salin]');
    if (s) {
      const i = document.getElementById(s.dataset.salin), awal = s.textContent;
      const ok = () => { s.textContent = 'Tersalin'; setTimeout(() => s.textContent = awal, 1800); };
      navigator.clipboard?.writeText(i.value).then(ok, () => { i.hidden = false; i.select(); document.execCommand('copy') && ok(); });
    }
    const d = document.querySelector('.lainnya[open]');
    if (d && !d.contains(e.target)) d.open = false;
  }, true);

  if (window.KobenAndroid) window.print = () => KobenAndroid.cetak(document.title);

  // Hanya di aplikasi yang dipasang ke layar utama: kunci ukuran supaya tidak bisa dicubit.
  if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) {
    const v = document.querySelector('meta[name=viewport]');
    v.content += ',maximum-scale=1,user-scalable=no';
    ['gesturestart', 'gesturechange'].forEach(n => document.addEventListener(n, e => e.target.closest('.peta') || e.preventDefault(), { passive: false }));
  }

  const isi = i => i.classList.toggle('belum-diisi', !i.value);
  $$('input[type=date].in').forEach(i => { isi(i); ['input', 'change'].forEach(n => i.addEventListener(n, () => isi(i))); });

  // Cegah kirim ganda saat jaringan lambat.
  addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const f = e.target;
    if (f.dataset.terkirim) return e.preventDefault();
    f.dataset.terkirim = 1;
    setTimeout(() => delete f.dataset.terkirim, 8000);
  });

  if ('serviceWorker' in navigator && isSecureContext) navigator.serviceWorker.register('/sw.js').catch(() => {});

  const k = document.getElementById('izin-push');
  if (k && !window.KobenAndroid && 'PushManager' in window && 'serviceWorker' in navigator && Notification.permission !== 'denied') {
    navigator.serviceWorker.ready.then(async r => {
      const daftar = async s => kirim('/notif/langganan', 'POST', { endpoint: s.endpoint });
      const ada = await r.pushManager.getSubscription();
      if (ada && Notification.permission === 'granted') return daftar(ada);
      k.hidden = false;
      k.querySelector('button').onclick = async () => {
        if (await Notification.requestPermission() !== 'granted') return k.querySelector('p').textContent = 'Izin ditolak. Aktifkan notifikasi untuk situs ini di pengaturan peramban.';
        const b = atob(k.dataset.kunci.replace(/-/g, '+').replace(/_/g, '/'));
        try {
          const s = await r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: Uint8Array.from(b, c => c.charCodeAt(0)) });
          const j = await daftar(s);
          k.querySelector('p').textContent = j.ok ? 'Aktif di perangkat ini.' : 'Belum berhasil. Coba lagi.';
          if (j.ok) k.querySelector('button').remove();
        } catch { k.querySelector('p').textContent = 'Perangkat ini belum mendukung. Di iPhone, pasang dulu aplikasinya ke layar utama.'; }
      };
    });
  }
})();
