importScripts('nspell.js', 'aturan.js' + location.search);
const ambil = async f => { const r = await fetch(f); if (!r.ok) throw new Error(f); return r.text(); };
let siap;
onmessage = async ({ data }) => {
  try {
    siap ??= Promise.all(['id.aff.txt', 'id.dic.txt', 'umum.txt'].map(ambil)).then(([aff, dic, u]) => buatEjaan({ aff, dic, umum: u.split('\n'), kamus: data.kamus }));
    const e = await siap;
    postMessage({ no: data.no, judul: e.periksa(data.judul), isi: e.periksa(data.isi) });
  } catch { siap = null; postMessage({ no: data.no, gagal: true }); }
};
