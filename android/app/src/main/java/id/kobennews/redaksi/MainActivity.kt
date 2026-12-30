package id.kobennews.redaksi

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.app.AlertDialog
import android.app.DownloadManager
import android.content.ActivityNotFoundException
import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Color
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.print.PrintAttributes
import android.print.PrintManager
import android.provider.Settings
import android.view.Gravity
import android.view.View
import android.view.ViewGroup.LayoutParams.MATCH_PARENT
import android.view.ViewGroup.LayoutParams.WRAP_CONTENT
import android.webkit.CookieManager
import android.webkit.GeolocationPermissions
import android.webkit.JavascriptInterface
import android.webkit.JsResult
import android.webkit.PermissionRequest
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.FrameLayout
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.Toast
import org.json.JSONObject
import kotlin.concurrent.thread

class MainActivity : Activity() {
    private lateinit var web: WebView
    private lateinit var luring: View
    private lateinit var judulGalat: TextView
    private var galat = false
    private var cekNotif = 0L
    private var pilih: ValueCallback<Array<Uri>>? = null
    private var artikelFoto: String? = null
    private var izinKamera: PermissionRequest? = null
    private var izinPeta: Pair<String, GeolocationPermissions.Callback>? = null
    private val lokasi by lazy { Lokasi(this) { siarkan("koben:lokasi", it) } }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(s: Bundle?) {
        super.onCreate(s)
        web = WebView(this)
        web.setBackgroundColor(getColor(R.color.latar))
        web.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            setSupportZoom(false)
            builtInZoomControls = false
            allowFileAccess = false
            allowContentAccess = false
            userAgentString = Situs.agen(this@MainActivity, userAgentString)
        }
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, false)
        web.overScrollMode = View.OVER_SCROLL_NEVER
        web.isHorizontalScrollBarEnabled = false
        web.webViewClient = Klien()
        web.webChromeClient = Krom()
        web.setDownloadListener { url, _, sifat, mime, _ -> unduh(url, sifat, mime) }
        web.addJavascriptInterface(Jembatan(), "KobenAndroid")
        luring = layarLuring()
        setContentView(FrameLayout(this).apply { addView(web, MATCH_PARENT, MATCH_PARENT); addView(luring, MATCH_PARENT, MATCH_PARENT) })

        Notif.siapkan(this)
        if (s == null || web.restoreState(s) == null) web.loadUrl(tujuan(intent) ?: "${Situs.AWAL}/")
        cekVersi()
    }

    override fun onSaveInstanceState(o: Bundle) { super.onSaveInstanceState(o); web.saveState(o) }

    override fun onNewIntent(i: Intent) { super.onNewIntent(i); tujuan(i)?.let { web.loadUrl(it) } }

    /** Hanya jalur di situs sendiri yang boleh dibuka lewat intent. */
    private fun tujuan(i: Intent?): String? = i?.getStringExtra("url")?.takeIf { it.startsWith("/") && !it.startsWith("//") && !it.contains('\\') }?.let { Situs.AWAL + it }

    override fun onStart() {
        super.onStart()
        Kabar.layar = this
        Kabar.sampaikan(this)
        thread { try { Notif.ambil(applicationContext); Unggah.jalankan(applicationContext) } catch (e: Exception) { /* dicoba lagi oleh tugas berkala */ } }
    }

    override fun onStop() {
        super.onStop()
        if (Kabar.layar === this) Kabar.layar = null
        CookieManager.getInstance().flush()
        Unggah.jadwalkan(this)
    }

    override fun onDestroy() { lokasi.berhenti(); web.destroy(); super.onDestroy() }

    @Deprecated("Cukup untuk satu WebView")
    override fun onBackPressed() {
        @Suppress("DEPRECATION")
        if (web.canGoBack() && Uri.parse(web.url ?: "").path !in listOf("/", "/masuk")) web.goBack() else super.onBackPressed()
    }

    fun siarkan(nama: String, isi: JSONObject) {
        val js = "window.dispatchEvent(new CustomEvent(${JSONObject.quote(nama)},{detail:$isi}))".replace("\u2028", "\\u2028").replace("\u2029", "\\u2029")
        runOnUiThread { if (!isDestroyed) web.evaluateJavascript(js, null) }
    }

    /** Dipanggil dari halaman. Hanya halaman Redaksi Koben yang pernah dimuat di WebView ini. */
    inner class Jembatan {
        @JavascriptInterface fun versi(): Long = Situs.versi(this@MainActivity)

        @JavascriptInterface fun lokasi() = runOnUiThread { mintaLokasi() }

        @JavascriptInterface fun antrean(artikel: String): String = Unggah.antrean(this@MainActivity, artikel).toString()

        @JavascriptInterface fun pilihFoto(artikel: String, sisa: Int) = runOnUiThread {
            if (!artikel.all(Char::isDigit)) return@runOnUiThread
            if (sisa < 1) { Toast.makeText(this@MainActivity, "Paling banyak 10 foto per naskah.", Toast.LENGTH_LONG).show(); return@runOnUiThread }
            artikelFoto = artikel
            bukaPemilih(FOTO, arrayOf("image/jpeg", "image/png"), sisa > 1)
        }

        @JavascriptInterface fun cetak(judul: String) = runOnUiThread {
            (getSystemService(Context.PRINT_SERVICE) as PrintManager).print(judul, web.createPrintDocumentAdapter(judul), PrintAttributes.Builder().setMediaSize(PrintAttributes.MediaSize.ISO_A4.asLandscape()).build())
        }
    }

    // Lokasi

    private fun punya(izin: String) = checkSelfPermission(izin) == PackageManager.PERMISSION_GRANTED

    private fun mintaLokasi() {
        if (!punya(Manifest.permission.ACCESS_FINE_LOCATION)) return requestPermissions(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION), LOKASI)
        val lm = getSystemService(Context.LOCATION_SERVICE) as LocationManager
        if (!lm.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
            siarkan("koben:lokasi", JSONObject().put("kode", 2))
            AlertDialog.Builder(this).setTitle("Lokasi ponsel mati").setMessage("Nyalakan lokasi supaya bisa absen, lalu tekan Cek lokasi saya lagi.")
                .setPositiveButton("Buka pengaturan") { _, _ -> coba { startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS)) } }.setNegativeButton("Nanti", null).show()
            return
        }
        lokasi.mulai()
    }

    override fun onRequestPermissionsResult(kode: Int, izin: Array<String>, hasil: IntArray) {
        super.onRequestPermissionsResult(kode, izin, hasil)
        val boleh = hasil.isNotEmpty() && hasil[0] == PackageManager.PERMISSION_GRANTED
        when (kode) {
            LOKASI -> if (boleh) mintaLokasi() else siarkan("koben:lokasi", JSONObject().put("kode", 1))
            KAMERA -> { izinKamera?.let { if (boleh) it.grant(arrayOf(PermissionRequest.RESOURCE_VIDEO_CAPTURE)) else it.deny() }; izinKamera = null }
            PETA -> { izinPeta?.let { it.second.invoke(it.first, boleh, false) }; izinPeta = null }
        }
    }

    // Berkas

    private fun bukaPemilih(kode: Int, jenis: Array<String>, banyak: Boolean) {
        val i = Intent(Intent.ACTION_GET_CONTENT).addCategory(Intent.CATEGORY_OPENABLE).setType(if (jenis.size == 1) jenis[0] else "*/*")
            .putExtra(Intent.EXTRA_MIME_TYPES, jenis).putExtra(Intent.EXTRA_ALLOW_MULTIPLE, banyak)
        if (!coba { @Suppress("DEPRECATION") startActivityForResult(i, kode) }) { pilih?.onReceiveValue(null); pilih = null }
    }

    private fun coba(kerja: () -> Unit): Boolean = try { kerja(); true } catch (e: ActivityNotFoundException) { Toast.makeText(this, "Tidak ada aplikasi yang bisa membukanya.", Toast.LENGTH_LONG).show(); false }

    @Deprecated("Cukup untuk kebutuhan ini")
    override fun onActivityResult(kode: Int, hasil: Int, data: Intent?) {
        @Suppress("DEPRECATION")
        super.onActivityResult(kode, hasil, data)
        val uris = if (hasil != RESULT_OK || data == null) emptyList() else data.clipData?.let { c: ClipData -> List(c.itemCount) { c.getItemAt(it).uri } } ?: listOfNotNull(data.data)
        when (kode) {
            BERKAS -> { pilih?.onReceiveValue(if (uris.isEmpty()) null else uris.toTypedArray()); pilih = null }
            FOTO -> { val a = artikelFoto; if (a != null && uris.isNotEmpty()) thread { Unggah.tambah(applicationContext, a, uris.take(10)) } }
        }
    }

    private fun unduh(url: String, sifat: String?, mime: String?) {
        val u = Uri.parse(url)
        if (!Situs.milikKami(u)) { coba { startActivity(Intent(Intent.ACTION_VIEW, u)) }; return }
        val nama = URLUtil.guessFileName(url, sifat, mime)
        val r = DownloadManager.Request(u).setTitle(nama).setMimeType(mime).setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
            .addRequestHeader("User-Agent", web.settings.userAgentString)
        CookieManager.getInstance().getCookie(url)?.let { r.addRequestHeader("Cookie", it) }
        if (Build.VERSION.SDK_INT >= 29) r.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, nama) else r.setDestinationInExternalFilesDir(this, Environment.DIRECTORY_DOWNLOADS, nama)
        (getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager).enqueue(r)
        Toast.makeText(this, "Mengunduh $nama", Toast.LENGTH_SHORT).show()
    }

    // Versi baru

    private fun cekVersi() = thread {
        try {
            val h = Situs.buka(applicationContext, "/unduh/android.json?t=${System.currentTimeMillis() / 600000}")
            val v = try { if (h.responseCode == 200) JSONObject(h.inputStream.bufferedReader().readText()) else return@thread } finally { h.disconnect() }
            if (v.optLong("kode") <= Situs.versi(applicationContext)) return@thread
            runOnUiThread {
                if (!isFinishing) AlertDialog.Builder(this).setTitle("Versi baru ${v.optString("versi")}").setMessage("Unduh dan pasang untuk memperbarui. Akun dan tulisanmu tidak hilang.")
                    .setPositiveButton("Unduh") { _, _ -> coba { startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("${Situs.AWAL}/android"))) } }.setNegativeButton("Nanti", null).show()
            }
        } catch (e: Exception) { /* bukan hal penting, dicek lagi saat dibuka berikutnya */ }
    }

    private fun tampilGalat(judul: Int) { galat = true; judulGalat.setText(judul); luring.visibility = View.VISIBLE }

    private fun layarLuring(): View {
        val d = resources.displayMetrics.density
        fun teks(id: Int, ukuran: Float, warna: Int, tebal: Boolean) = TextView(this).apply { setText(id); textSize = ukuran; setTextColor(getColor(warna)); gravity = Gravity.CENTER; if (tebal) typeface = android.graphics.Typeface.DEFAULT_BOLD; setPadding(0, 0, 0, (14 * d).toInt()) }
        return LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL; gravity = Gravity.CENTER; setBackgroundColor(getColor(R.color.latar)); setPadding((32 * d).toInt(), 0, (32 * d).toInt(), 0); visibility = View.GONE; isClickable = true
            judulGalat = teks(R.string.luring_judul, 24f, R.color.tinta, true); addView(judulGalat); addView(teks(R.string.luring_isi, 16f, R.color.redup, false))
            addView(Button(context).apply { setText(R.string.coba_lagi); isAllCaps = false; textSize = 16f; setOnClickListener { galat = false; web.reload() } }, LinearLayout.LayoutParams(WRAP_CONTENT, WRAP_CONTENT))
        }
    }

    private inner class Klien : WebViewClient() {
        override fun shouldOverrideUrlLoading(v: WebView, r: WebResourceRequest): Boolean {
            if (Situs.milikKami(r.url)) return false
            if (r.url.scheme in listOf("https", "http", "mailto", "tel", "whatsapp")) coba { startActivity(Intent(Intent.ACTION_VIEW, r.url)) }
            return true
        }

        override fun onReceivedError(v: WebView, r: WebResourceRequest, e: WebResourceError) {
            if (r.isForMainFrame) tampilGalat(R.string.luring_judul)
        }

        override fun onReceivedHttpError(v: WebView, r: WebResourceRequest, h: WebResourceResponse) {
            if (r.isForMainFrame && h.statusCode >= 500) tampilGalat(R.string.server_judul)
        }

        override fun onPageStarted(v: WebView, url: String?, i: android.graphics.Bitmap?) { galat = false }

        override fun onPageFinished(v: WebView, url: String?) {
            if (!galat) luring.visibility = View.GONE
            // Bilah atas dan bawah mengikuti warna latar halaman.
            v.evaluateJavascript("getComputedStyle(document.body).backgroundColor") { w ->
                val c = Regex("\\d+").findAll(w ?: "").map { it.value.toInt() }.toList()
                val warna = if (!galat && c.size == 3) Color.rgb(c[0], c[1], c[2]) else getColor(R.color.latar)
                window.statusBarColor = warna
                window.navigationBarColor = if (Build.VERSION.SDK_INT >= 27) warna else Color.BLACK
            }
            CookieManager.getInstance().flush()
            val p = getSharedPreferences("koben", MODE_PRIVATE)
            val masuk = Uri.parse(url ?: "").path.let { it != null && it != "/masuk" && !it.startsWith("/sandi") && it != "/lupa-sandi" }
            // Begitu login, catat notifikasi terakhir supaya yang datang sesudahnya tidak terlewat.
            val kini = android.os.SystemClock.elapsedRealtime()
            if (!masuk) cekNotif = 0 else if (!galat && (cekNotif == 0L || kini - cekNotif > 60000)) {
                cekNotif = kini
                thread { try { Notif.ambil(applicationContext) } catch (e: Exception) { /* dicoba lagi oleh tugas berkala */ } }
            }
            if (!galat && masuk && Build.VERSION.SDK_INT >= 33 && !p.getBoolean("tanyaNotif", false)) {
                p.edit().putBoolean("tanyaNotif", true).apply()
                requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), NOTIF)
            }
        }
    }

    private inner class Krom : WebChromeClient() {
        override fun onPermissionRequest(r: PermissionRequest) = runOnUiThread {
            if (!Situs.milikKami(r.origin) || r.resources.none { it == PermissionRequest.RESOURCE_VIDEO_CAPTURE }) r.deny()
            else if (punya(Manifest.permission.CAMERA)) r.grant(arrayOf(PermissionRequest.RESOURCE_VIDEO_CAPTURE))
            else { izinKamera = r; requestPermissions(arrayOf(Manifest.permission.CAMERA), KAMERA) }
        }

        override fun onGeolocationPermissionsShowPrompt(asal: String, k: GeolocationPermissions.Callback) {
            if (!Situs.milikKami(Uri.parse(asal))) k.invoke(asal, false, false)
            else if (punya(Manifest.permission.ACCESS_FINE_LOCATION)) k.invoke(asal, true, false)
            else { izinPeta = asal to k; requestPermissions(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION), PETA) }
        }

        override fun onShowFileChooser(v: WebView, k: ValueCallback<Array<Uri>>, p: FileChooserParams): Boolean {
            pilih?.onReceiveValue(null)
            pilih = k
            bukaPemilih(BERKAS, p.acceptTypes.flatMap { it.split(",") }.map { it.trim() }.filter { it.contains("/") }.toTypedArray().ifEmpty { arrayOf("*/*") }, p.mode == FileChooserParams.MODE_OPEN_MULTIPLE)
            return true
        }

        private fun tanya(isi: String, h: JsResult, batal: Boolean): Boolean {
            if (isFinishing) { h.cancel(); return true }
            AlertDialog.Builder(this@MainActivity).setMessage(isi).setPositiveButton(if (batal) "Ya" else "Oke") { _, _ -> h.confirm() }
                .apply { if (batal) setNegativeButton("Batal") { _, _ -> h.cancel() } }.setOnCancelListener { h.cancel() }.show()
            return true
        }

        override fun onJsAlert(v: WebView, url: String?, isi: String, h: JsResult) = tanya(isi, h, false)
        override fun onJsConfirm(v: WebView, url: String?, isi: String, h: JsResult) = tanya(isi, h, true)
        override fun onJsBeforeUnload(v: WebView, url: String?, isi: String, h: JsResult) = tanya("Perubahan belum tersimpan. Tetap tinggalkan halaman ini?", h, true)
    }

    private companion object { const val LOKASI = 1; const val KAMERA = 2; const val PETA = 3; const val NOTIF = 4; const val BERKAS = 5; const val FOTO = 6 }
}
