package id.kobennews.redaksi

import android.annotation.SuppressLint
import android.content.Context
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import org.json.JSONObject

/** Membaca lokasi beberapa detik, memakai hasil paling akurat, dan mencatat apakah lokasinya tiruan. */
class Lokasi(private val c: Context, private val kabar: (JSONObject) -> Unit) : LocationListener {
    private val lm = c.getSystemService(Context.LOCATION_SERVICE) as LocationManager
    private val tangan = Handler(Looper.getMainLooper())
    private var baik: Location? = null
    private var tiruan = false
    private var jalan = false
    private val batas = Runnable { selesai() }

    @SuppressLint("MissingPermission")
    fun mulai() {
        if (jalan) return
        val sumber = buildList {
            add(LocationManager.GPS_PROVIDER)
            if (Build.VERSION.SDK_INT >= 31) add(LocationManager.FUSED_PROVIDER)
            add(LocationManager.NETWORK_PROVIDER)
        }.filter { it in lm.allProviders && lm.isProviderEnabled(it) }
        if (sumber.isEmpty()) return kabar(JSONObject().put("kode", 2))
        jalan = true; baik = null; tiruan = false
        sumber.forEach { lm.requestLocationUpdates(it, 500L, 0f, this, Looper.getMainLooper()) }
        tangan.postDelayed(batas, 14000)
    }

    override fun onLocationChanged(l: Location) {
        if (!jalan) return
        @Suppress("DEPRECATION")
        if (if (Build.VERSION.SDK_INT >= 31) l.isMock else l.isFromMockProvider) tiruan = true
        // Lokasi lama yang disimpan ponsel tidak dipakai.
        val umur = (android.os.SystemClock.elapsedRealtimeNanos() - l.elapsedRealtimeNanos) / 1_000_000_000
        if (umur > 10 || !l.hasAccuracy()) return
        val b = baik
        if (b == null || l.accuracy < b.accuracy) baik = l
        kabar(JSONObject().put("sementara", true).put("accuracy", baik!!.accuracy.toDouble()))
        if (baik!!.accuracy <= 8f) selesai()
    }

    private fun selesai() {
        if (!jalan) return
        berhenti()
        val b = baik ?: return kabar(JSONObject().put("kode", 3))
        kabar(JSONObject().put("latitude", b.latitude).put("longitude", b.longitude).put("accuracy", b.accuracy.toDouble()).put("tiruan", tiruan))
    }

    fun berhenti() {
        jalan = false
        tangan.removeCallbacks(batas)
        lm.removeUpdates(this)
    }

    // Wajib ada untuk Android lama; tanpa ini aplikasi tertutup saat GPS dimatikan.
    override fun onProviderDisabled(provider: String) {}
    override fun onProviderEnabled(provider: String) {}
    @Deprecated("Dipanggil Android 9 ke bawah")
    override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {}
}
