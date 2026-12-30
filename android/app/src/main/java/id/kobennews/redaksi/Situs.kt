package id.kobennews.redaksi

import android.content.Context
import android.net.Uri
import android.webkit.CookieManager
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL

/** Alamat server dan permintaan jaringan yang memakai sesi login milik WebView. */
object Situs {
    const val HOST = "redaksi.kobennews.id"
    const val AWAL = "https://$HOST"

    fun milikKami(url: Uri?): Boolean = url?.scheme == "https" && url.host == HOST

    @Volatile private var agen: String? = null
    fun agen(c: Context, bawaan: String? = null): String {
        val p = c.getSharedPreferences("koben", Context.MODE_PRIVATE)
        if (bawaan != null) {
            agen = bawaan + " RedaksiKoben/" + versi(c)
            p.edit().putString("agen", agen).apply()
        }
        return agen ?: p.getString("agen", null) ?: ("Mozilla/5.0 (Linux; Android) Mobile RedaksiKoben/" + versi(c))
    }

    fun versi(c: Context): Long {
        val i = c.packageManager.getPackageInfo(c.packageName, 0)
        @Suppress("DEPRECATION")
        return if (android.os.Build.VERSION.SDK_INT >= 28) i.longVersionCode else i.versionCode.toLong()
    }

    fun buka(c: Context, jalur: String): HttpURLConnection {
        val h = URL(AWAL + jalur).openConnection() as HttpURLConnection
        h.connectTimeout = 15000
        h.readTimeout = 60000
        h.instanceFollowRedirects = false
        h.setRequestProperty("User-Agent", agen(c))
        h.setRequestProperty("X-Requested-With", "XMLHttpRequest")
        CookieManager.getInstance().getCookie(AWAL)?.let { h.setRequestProperty("Cookie", it) }
        return h
    }

    /** Sesi bisa diperbarui server saat permintaan ini, jadi kembalikan ke WebView. */
    fun simpanKuki(h: HttpURLConnection) {
        val m = CookieManager.getInstance()
        h.headerFields.filterKeys { it.equals("Set-Cookie", true) }.values.flatten().forEach { m.setCookie(AWAL, it) }
        m.flush()
    }

    /** Null kalau jaringan atau server bermasalah. */
    fun keadaan(c: Context, sejak: Long): JSONObject? = try {
        val h = buka(c, "/aplikasi/keadaan?sejak=$sejak")
        h.setRequestProperty("Accept", "application/json")
        try {
            if (h.responseCode == 200) {
                val o = JSONObject(h.inputStream.bufferedReader().readText())
                if (o.optBoolean("masuk")) simpanKuki(h)
                o
            } else null
        } finally { h.disconnect() }
    } catch (e: java.io.IOException) { null } catch (e: org.json.JSONException) { null }
}

/** Kabar dari tugas latar belakang ke halaman yang sedang terbuka. */
object Kabar {
    @Volatile var layar: MainActivity? = null
    private val tertunda = ArrayDeque<Pair<String, JSONObject>>()

    /** Hasil akhir unggahan disimpan selama aplikasi tidak terlihat, lalu disampaikan saat dibuka lagi. */
    fun kirim(nama: String, isi: JSONObject) {
        val l = layar
        if (l != null) return l.siarkan(nama, isi)
        if (isi.optString("keadaan") !in listOf("selesai", "gagal")) return
        synchronized(tertunda) { tertunda.addLast(nama to isi); if (tertunda.size > 30) tertunda.removeFirst() }
    }

    fun sampaikan(l: MainActivity) = synchronized(tertunda) { while (tertunda.isNotEmpty()) tertunda.removeFirst().let { l.siarkan(it.first, it.second) } }
}
