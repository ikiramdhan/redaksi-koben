/* Pemeriksa ejaan Bahasa Indonesia untuk ruang koreksi.
   "pasti" = aman diperbaiki sekali klik. Sisanya hanya saran, editor yang memutuskan. */
(g => {
  // Bentuk tidak baku -> baku.
  const BAKU = Object.fromEntries(`aktifitas aktivitas|resiko risiko|beresiko berisiko|apotik apotek|praktek praktik|analisa analisis|ijin izin|seijin seizin|diijinkan diizinkan|mengijinkan mengizinkan|perijinan perizinan|sekedar sekadar|merubah mengubah|dirubah diubah|himbau imbau|himbauan imbauan|menghimbau mengimbau|dihimbau diimbau|nasehat nasihat|jadual jadwal|kwalitas kualitas|kwitansi kuitansi|kuatir khawatir|hakekat hakikat|hutang utang|obyek objek|subyek subjek|tehnik teknik|tehnologi teknologi|telor telur|trampil terampil|ketrampilan keterampilan|antri antre|antrian antrean|mengantri mengantre|atlit atlet|detil detail|difinisi definisi|ekstrim ekstrem|fotocopy fotokopi|frustasi frustrasi|gubug gubuk|hapal hafal|menghapal menghafal|ijasah ijazah|indera indra|jaman zaman|jendral jenderal|kadaluarsa kedaluwarsa|kadaluwarsa kedaluwarsa|karir karier|katagori kategori|konggres kongres|kongkrit konkret|konkrit konkret|kreatifitas kreativitas|produktifitas produktivitas|efektifitas efektivitas|sportifitas sportivitas|mesjid masjid|methode metode|milyar miliar|milyaran miliaran|nafas napas|bernafas bernapas|pernafasan pernapasan|orisinil orisinal|pasen pasien|perduli peduli|propinsi provinsi|rejeki rezeki|raport rapor|silahkan silakan|sistim sistem|supir sopir|tauladan teladan|teoritis teoretis|terlanjur telanjur|varitas varietas|walikota wali kota|kerjasama kerja sama|bekerjasama bekerja sama|tandatangan tanda tangan|tanggungjawab tanggung jawab|terimakasih terima kasih|ujicoba uji coba|mengkoordinasikan mengoordinasikan|mengkoordinir mengoordinasi|mensosialisasikan menyosialisasikan|mensukseskan menyukseskan|mentaati menaati|mempengaruhi memengaruhi|mempesona memesona|mempedulikan memedulikan|mempercayai memercayai|mengkonsumsi mengonsumsi|mengkampanyekan mengampanyekan|mengkomunikasikan mengomunikasikan|mentargetkan menargetkan|mensejahterakan menyejahterakan|menterjemahkan menerjemahkan|mempopulerkan memopulerkan|memparkir memarkir|mengkoleksi mengoleksi|mengkoreksi mengoreksi|mengkonfirmasi mengonfirmasi|berfikir berpikir|fikir pikir|fikiran pikiran|faham paham|memfahami memahami|photo foto|photografer fotografer|nopember November|pebruari Februari|jum'at Jumat|jum’at Jumat|dimana di mana|dimanapun di mana pun|kemana ke mana|darimana dari mana|diatas di atas|dibawah di bawah|didalam di dalam|diluar di luar|disana di sana|disini di sini|disitu di situ|disamping di samping|didepan di depan|dibelakang di belakang|diantara di antara|ditengah di tengah|dirumah di rumah|dijalan di jalan|disekolah di sekolah|dikantor di kantor|dikota di kota|dipasar di pasar|disekitar di sekitar|disebelah di sebelah|disepanjang di sepanjang|diseluruh di seluruh|dikelurahan di kelurahan|dikecamatan di kecamatan|didesa di desa|dilokasi di lokasi|diwilayah di wilayah|kedalam ke dalam|kedepan ke depan|kesana ke sana|kesini ke sini|kerumah ke rumah|kesekolah ke sekolah|kekantor ke kantor`
    .split('|').map(x => { const i = x.indexOf(' '); return [x.slice(0, i), x.slice(i + 1)]; }));
  // Percakapan. Bisa saja memang kutipan langsung, jadi hanya saran.
  const LISAN = { ga: 'tidak', gak: 'tidak', nggak: 'tidak', enggak: 'tidak', udah: 'sudah', emang: 'memang', gimana: 'bagaimana', kayak: 'seperti', bikin: 'membuat', cuman: 'cuma', pengen: 'ingin', dapet: 'dapat', bener: 'benar', aja: 'saja', banget: 'sekali', yg: 'yang', dgn: 'dengan', utk: 'untuk', dr: 'dari', krn: 'karena', tdk: 'tidak', sdh: 'sudah', jg: 'juga', dlm: 'dalam', pd: 'pada', tsb: 'tersebut', karna: 'karena' };
  const SINGKAT = new Set('yg dgn utk krn tdk sdh jg dlm pd tsb'.split(' '));
  const TEMPAT = new Set('dalam luar atas bawah tepi muka tengah samping darat laut udara pasar hulu hilir depan belakang sana sini situ mana antara sekitar sebelah sepanjang seluruh rumah jalan kantor sekolah kota desa lokasi wilayah kawasan tempat lapangan kampung masjid gedung aula taman sungai hadapan kalangan tingkat bidang bawahnya atasnya sela ujung pinggir kanan kiri pusat pagi siang sore malam hari akhir awal masa saat bulan tahun samping halaman ruang acara lantai gang pos panggung dunia mata hati tangan sisi balik kolong'.split(' '));
  const GANDA = new Set('yang di ke dan dari untuk dengan pada ini itu adalah akan telah sudah juga tidak dalam oleh karena atau para serta bahwa'.split(' '));
  const TAMBAHAN = 'stunting online daring luring posbindu puskesmas bapenda disdik dinsos pemkot pemprov pemkab dprd umkm rusunawa lansia balita paud koben tangerang banten jakarta kobennews ngobrol medsos konten kreator influencer podcast startup workshop event booth barista reels hoaks smartphone aplikasi digital startup launching job fair car free day e-paper indoor outdoor camat lurah bank barcode qris link website email video vlog selfie live streaming tablet laptop'.split(' ');
  const BERITA = 'kecamatan kelurahan pemerintah pemerintahan masyarakat warga kegiatan pelayanan pembangunan kebersihan lingkungan kesehatan pendidikan program peserta pelatihan bantuan kebijakan penyuluhan pengelolaan sampah kota tangerang wilayah pelaksanaan penyelenggaraan meningkatkan mengatakan menjelaskan menyampaikan'.split(' ');
  const HARI = new Set('senin selasa rabu kamis jumat sabtu januari februari april juni juli agustus september oktober november desember ramadan indonesia'.split(' '));

  const KERJA = /^(timbang|tulis|buat|baca|bawa|ambil|jual|beli|pakai|bangun|buka|tutup|pilih|undang|minta|gelar|bentuk|dukung|bantu|harap|panggil|kirim|terima|hadiri|ikuti|catat|cetak|tanam|bagi|cek|uji|latih|tunjuk|temui|sebut|ajak)$/;
  const besar = (contoh, k) => /^\p{Lu}/u.test(contoh) ? k[0].toUpperCase() + k.slice(1) : k;

  g.buatEjaan = ({ aff, dic, umum, kamus = [] }) => {
    const sp = g.nspell(aff, dic), lazim = new Map(BERITA.concat(umum).map((k, i) => [k, i]).reverse()), sendiri = new Set(TAMBAHAN);
    kamus.forEach(k => sendiri.add(k.toLowerCase()));
    const ingat = new Map();

    function kenal(k) {
      if (/^\p{Lu}/u.test(k) && sp.correct(k)) return true;
      k = k.toLowerCase().replace(/’/g, "'");
      if (sendiri.has(k) || sp.correct(k)) return true;
      // Kamusnya tidak memuat semua bentuk pasif, misalnya "digelar".
      if (k.startsWith('di') && KERJA.test(k.slice(2))) return true;
      const ulang = k.match(/^([a-z]+)-([a-z]+)$/);
      if (ulang) return kenal(ulang[1]) && kenal(ulang[2]);
      const akhir = k.match(/^([a-z]{3,})(nya|lah|kah|pun|ku|mu)$/);
      if (akhir && kenal(akhir[1])) return true;
      const awal = k.match(/^(antar|pasca|pra|non|anti|semi|multi|sub|ekstra|inter|mikro|makro|nir|maha|swa|tuna|dwi|tri|panca|per|se)([a-z]{4,})$/);
      return !!awal && sp.correct(awal[2]);
    }

    // Jarak ketik; dua huruf tertukar dihitung satu kesalahan.
    function jarak(a, b) {
      const m = [...Array(a.length + 1)].map((_, i) => [i]);
      for (let j = 0; j <= b.length; j++) m[0][j] = j;
      for (let i = 1; i <= a.length; i++) for (let j = 1; j <= b.length; j++) {
        m[i][j] = Math.min(m[i - 1][j] + 1, m[i][j - 1] + 1, m[i - 1][j - 1] + (a[i - 1] !== b[j - 1]));
        if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) m[i][j] = Math.min(m[i][j], m[i - 2][j - 2] + 1);
      }
      return m[a.length][b.length];
    }

    // Kata yang lazim didahulukan. Huruf kurang lebih sering terjadi daripada huruf berlebih.
    const bobot = (k, [c, j, l]) => j + (l > 90000 ? .6 : 0) + (c.length < k.length && !/(.)\1/.test(k) ? .3 : 0);

    function usul(k) {
      k = k.toLowerCase();
      if (ingat.has(k)) return ingat.get(k);
      const out = new Set();
      const dep = k.match(/^(di|ke)([a-z]{3,})$/);
      if (dep && lazim.has(dep[2])) out.add(dep[1] + ' ' + dep[2]);
      const ekor = k.match(/^([a-z]{4,}?)(nya)$/);
      const calon = new Set(sp.suggest(k).map(x => x.toLowerCase()));
      if (ekor) sp.suggest(ekor[1]).forEach(x => calon.add(x.toLowerCase() + 'nya'));
      [...calon].map(c => [c, jarak(k, c), lazim.get(c.replace(/nya$/, '')) ?? 99999]).filter(x => x[1] <= 2)
        .sort((a, b) => bobot(k, a) - bobot(k, b) || a[2] - b[2]).slice(0, 3).forEach(x => out.add(x[0]));
      const r = [...out].slice(0, 3);
      ingat.set(k, r);
      return r;
    }

    return {
      kenal, usul,
      periksa(teks) {
        const t = [];
        const catat = (mulai, asal, ganti, alasan, pasti) => t.push({ mulai, akhir: mulai + asal.length, asal, ganti: [].concat(ganti), alasan, pasti: !!pasti });
        const cari = (re, f) => { for (const m of teks.matchAll(re)) f(m); };
        // Alamat situs, email, dan tagar tidak diperiksa.
        const lewati = [];
        cari(/https?:\/\/\S+|\b[\w.-]+@[\w.-]+\b|\b[\w-]+(?:\.[\w-]+)*\.(?:id|com|net|org|go|co)\b\S*|[#@]\w+/g, m => lewati.push([m.index, m.index + m[0].length]));

        // Spasi dan tanda baca
        cari(/(?<=\S)[ \u00a0]{2,}(?=\S)/g, m => catat(m.index, m[0], ' ', 'Spasi berlebih', true));
        cari(/(?<=[\p{L}\d]) +([,;:!?]|\.(?!\.))(?=\s|$)/gu, m => catat(m.index, m[0], m[1], 'Spasi sebelum tanda baca', true));
        cari(/(?<=\p{L})([,;])(?=\p{L})/gu, m => catat(m.index, m[0], m[1] + ' ', 'Kurang spasi setelah tanda baca', true));
        cari(/(?<=\p{Ll}{3})\.(?=\p{Lu}\p{Ll})/gu, m => catat(m.index, m[0], '. ', 'Kurang spasi setelah titik', true));
        cari(/([!?,;])\1+/g, m => catat(m.index, m[0], m[1], 'Tanda baca berulang', true));
        cari(/(?:^|\n)[ \t]*(\p{Ll})(?=\p{L}+ )/gu, m => catat(m.index + m[0].length - 1, m[1], m[1].toUpperCase(), 'Awal paragraf memakai huruf besar'));
        cari(/(?<=\p{Ll}{4}[.!?]["”]? )(\p{Ll})(?=\p{L}+)/gu, m => catat(m.index, m[1], m[1].toUpperCase(), 'Awal kalimat memakai huruf besar'));

        // Kata berulang
        cari(/(?<![\p{L}-])(\p{L}+) \1(?![\p{L}-])/giu, m => {
          const k = m[1].toLowerCase();
          GANDA.has(k) ? catat(m.index, m[0], m[1], 'Kata tertulis dua kali', true) : k.length > 2 && catat(m.index, m[0], [m[1] + '-' + k, m[1]], 'Kata ulang memakai tanda hubung');
        });
        cari(/(?<![\p{L}\d-])(\p{Ll}{3,})2(?![\p{L}\d])/gu, m => kenal(m[1]) && catat(m.index, m[0], m[1] + '-' + m[1], 'Kata ulang ditulis lengkap', true));

        // "di timbang" -> "ditimbang"
        cari(/(?<![\p{L}-])(di) (\p{Ll}{3,})(?![\p{L}-])/giu, m => {
          const k = m[2];
          if (k !== k.toLowerCase() || TEMPAT.has(k) || !(KERJA.test(k) || sp.correct('di' + k))) return;
          const kan = /.{3}kan$/.test(k), h = k[0];
          const aktif = ['me', 'mem', 'men', 'meng', 'meny'].some(a => sp.correct(a + k) || ('ptks'.includes(h) && sp.correct({ p: 'mem', t: 'men', k: 'meng', s: 'meny' }[h] + k.slice(1))));
          if (kan || aktif || KERJA.test(k)) catat(m.index, m[0], m[1] + k, 'Awalan di- pada kata kerja disambung', kan || !lazim.has(k) || KERJA.test(k));
        });
        cari(/(?<![\p{L}-])(\p{L}{3,}) (nya)(?![\p{L}-])/giu, m => catat(m.index, m[0], m[1] + 'nya', 'Akhiran -nya disambung', true));
        cari(/(?<![\p{L}-])(antar|pasca|non) (\p{Ll}{4,})(?![\p{L}-])/giu, m => m[2] === m[2].toLowerCase() && catat(m.index, m[0], m[1] + m[2], 'Bentuk terikat disambung'));

        // Per kata
        const namaDiTengah = new Set();
        cari(/(?<=\p{Ll},? )\p{Lu}\p{Ll}+/gu, m => namaDiTengah.add(m[0].toLowerCase()));
        cari(/(?<![\p{L}\d])\p{L}+(?:['’-]\p{L}+)*(?![\p{L}\d])/gu, m => {
          const k = m[0], kecil = k.toLowerCase();
          if (sendiri.has(kecil)) return;
          if (k === kecil && HARI.has(kecil)) return catat(m.index, k, besar('A', kecil), 'Nama hari dan bulan memakai huruf besar', true);
          if (k === 'Walikota') return catat(m.index, k, 'Wali Kota', 'Bentuk baku', true);
          if (Object.hasOwn(BAKU, kecil)) return catat(m.index, k, besar(k, BAKU[kecil]), 'Bentuk baku', !namaDiTengah.has(kecil));
          if (Object.hasOwn(LISAN, kecil) && k === kecil) return catat(m.index, k, LISAN[kecil], SINGKAT.has(kecil) ? 'Singkatan' : 'Ragam percakapan, biarkan kalau kutipan', SINGKAT.has(kecil));
          if (k.length < 4 || /\p{Lu}/u.test(k.slice(1)) || namaDiTengah.has(kecil) || kenal(k)) return;
          const s = usul(k);
          if (k !== kecil) { // huruf besar di awal: kemungkinan nama
            const awal = /(^|[.!?]["”]?\s+|\n\s*|["“])$/.test(teks.slice(Math.max(0, m.index - 4), m.index));
            if (!awal || k.length < 7 || !s.length || !lazim.has(s[0]) || jarak(kecil, s[0]) > (k.length > 9 ? 2 : 1)) return;
          }
          catat(m.index, k, s.map(x => besar(k, x)), s.length ? 'Tidak ada di kamus' : 'Tidak ada di kamus. Periksa sendiri');
        });

        // Buang yang ada di alamat situs dan yang bertumpuk; yang pasti didahulukan.
        const pakai = [];
        t.filter(x => !lewati.some(([a, b]) => x.mulai < b && x.akhir > a)).sort((a, b) => b.pasti - a.pasti || (b.akhir - b.mulai) - (a.akhir - a.mulai))
          .forEach(x => { if (!pakai.some(y => x.mulai < y.akhir && x.akhir > y.mulai)) pakai.push(x); });
        return pakai.sort((a, b) => a.mulai - b.mulai);
      },
    };
  };
})(globalThis);
