package id.kobennews.redaksi

import android.app.job.JobInfo
import android.app.job.JobParameters
import android.app.job.JobScheduler
import android.app.job.JobService
import android.content.ComponentName
import android.content.Context
import android.net.Uri
import android.provider.OpenableColumns
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.io.IOException
import java.util.UUID
import kotlin.concurrent.thread

/**
 * Antrean foto. Foto disalin dulu ke penyimpanan aplikasi, lalu dikirim satu per satu.
 * Kalau aplikasi ditutup atau sinyal putus, UnggahJob melanjutkannya saat internet kembali.
 */
object Unggah {
    private const val MAKS = 15L * 1024 * 1024
    private val gembok = Any()

    private fun dir(c: Context) = File(c.filesDir, "antre").apply { mkdirs() }
    private fun daftar(c: Context) = dir(c).listFiles { f -> f.extension == "json" }.orEmpty().sortedBy { it.lastModified() }
    private fun baca(f: File): JSONObject? = try { JSONObject(f.readText()) } catch (e: Exception) { null }
    private fun foto(c: Context, kunci: String) = File(dir(c), "$kunci.foto")

    fun antrean(c: Context, artikel: String): JSONArray = JSONArray().apply {
        daftar(c).mapNotNull(::baca).filter { it.optString("artikel") == artikel }.forEach { put(it.put("keadaan", "antre")) }
    }

    /** Dipanggil di luar utas utama. */
    fun tambah(c: Context, artikel: String, uris: List<Uri>) {
        for (u in uris) {
            val kunci = UUID.randomUUID().toString()
            var nama = "foto.jpg"
            try { c.contentResolver.query(u, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { if (it.moveToFirst()) nama = it.getString(0) ?: nama } } catch (e: RuntimeException) { /* nama bawaan */ }
            val info = JSONObject().put("kunci", kunci).put("artikel", artikel).put("nama", nama)
            val mime = c.contentResolver.getType(u)
            val tolak = if (mime != "image/jpeg" && mime != "image/png") "harus JPG atau PNG." else try {
                val f = foto(c, kunci)
                c.contentResolver.openInputStream(u)!!.use { i -> f.outputStream().use { i.copyTo(it) } }
                if (f.length() > MAKS) { f.delete(); "lebih dari 15 MB." } else null
            } catch (e: Exception) { foto(c, kunci).delete(); "tidak bisa dibaca." }
            if (tolak != null) { Kabar.kirim("koben:foto", info.put("keadaan", "gagal").put("pesan", tolak)); continue }
            File(dir(c), "$kunci.json").writeText(info.put("mime", mime).toString())
            Kabar.kirim("koben:foto", JSONObject(info.toString()).put("keadaan", "antre"))
        }
        jadwalkan(c)
        jalankan(c)
    }

    fun jadwalkan(c: Context) {
        if (daftar(c).isEmpty()) return
        val j = c.getSystemService(Context.JOB_SCHEDULER_SERVICE) as JobScheduler
        j.schedule(JobInfo.Builder(1, ComponentName(c, UnggahJob::class.java)).setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY)
            .setBackoffCriteria(15000, JobInfo.BACKOFF_POLICY_LINEAR).setPersisted(true).build())
    }

    /** Mengembalikan true kalau antrean habis. Aman dipanggil bersamaan: hanya satu yang bekerja. */
    fun jalankan(c: Context): Boolean = synchronized(gembok) {
        var token: String? = null
        var terkirim = 0
        for (f in daftar(c)) {
            val info = baca(f)
            val gambar = info?.let { foto(c, it.optString("kunci")) }
            if (info == null || gambar == null || !gambar.exists()) { f.delete(); continue }
            if (token == null) {
                val k = Situs.keadaan(c, -1)
                // Belum login: simpan antrean, dicoba lagi nanti.
                if (k == null || !k.optBoolean("masuk")) { Kabar.kirim("koben:foto", info.put("keadaan", "antre").put("tunggu", true)); return false }
                token = k.optString("token")
            }
            val hasil = try { kirim(c, info, gambar, token.orEmpty()) } catch (e: IOException) { null }
            val kode = hasil?.first ?: 0
            when {
                kode in 200..299 -> { terkirim++; Kabar.kirim("koben:foto", info.put("keadaan", "selesai").put("html", hasil!!.second)); f.delete(); gambar.delete() }
                kode == 0 || kode == 419 || kode == 429 || kode >= 500 || kode in 300..399 || kode == 401 -> { Kabar.kirim("koben:foto", info.put("keadaan", "antre").put("tunggu", true)); return false }
                else -> {
                    val pesan = try { JSONObject(hasil!!.second).optString("message") } catch (e: Exception) { "" }.ifEmpty { "ditolak server." }
                    Kabar.kirim("koben:foto", info.put("keadaan", "gagal").put("pesan", pesan)); f.delete(); gambar.delete()
                    if (Kabar.layar == null) Notif.tampil(c, 900001, "Foto gagal diunggah", info.optString("nama") + ": " + pesan, "/naskah/" + info.optString("artikel"))
                }
            }
        }
        if (terkirim > 0 && Kabar.layar == null) Notif.tampil(c, 900000, "Unggahan selesai", "$terkirim foto sudah masuk ke naskah.", "/naskah")
        true
    }

    private fun kirim(c: Context, info: JSONObject, gambar: File, token: String): Pair<Int, String> {
        val batas = "koben" + System.nanoTime()
        val nama = info.optString("nama").replace(Regex("[\"\\r\\n]"), "_")
        val kepala = ("--$batas\r\nContent-Disposition: form-data; name=\"kunci\"\r\n\r\n${info.optString("kunci")}\r\n" +
            "--$batas\r\nContent-Disposition: form-data; name=\"foto\"; filename=\"$nama\"\r\nContent-Type: ${info.optString("mime")}\r\n\r\n").toByteArray()
        val ekor = "\r\n--$batas--\r\n".toByteArray()
        val h = Situs.buka(c, "/naskah/${info.optString("artikel")}/foto")
        try {
            h.requestMethod = "POST"; h.doOutput = true
            h.setFixedLengthStreamingMode(kepala.size + gambar.length() + ekor.size)
            h.setRequestProperty("X-CSRF-TOKEN", token)
            h.setRequestProperty("Accept", "application/json, text/html")
            h.setRequestProperty("Content-Type", "multipart/form-data; boundary=$batas")
            h.outputStream.use { o ->
                o.write(kepala)
                gambar.inputStream().use { i ->
                    val b = ByteArray(65536); var n: Int; var total = 0L; var lalu = -1
                    while (i.read(b).also { n = it } > 0) {
                        o.write(b, 0, n); total += n
                        val p = (total * 100 / gambar.length()).toInt()
                        if (p / 5 != lalu / 5) { lalu = p; Kabar.kirim("koben:foto", JSONObject(info.toString()).put("keadaan", "persen").put("persen", p)) }
                    }
                }
                o.write(ekor)
            }
            val kode = h.responseCode
            Situs.simpanKuki(h)
            return kode to ((if (kode < 400) h.inputStream else h.errorStream)?.bufferedReader()?.readText() ?: "")
        } finally { h.disconnect() }
    }
}

class UnggahJob : JobService() {
    override fun onStartJob(p: JobParameters): Boolean {
        thread { val habis = try { Unggah.jalankan(applicationContext) } catch (e: Exception) { false }; jobFinished(p, !habis) }
        return true
    }
    override fun onStopJob(p: JobParameters) = true
}
