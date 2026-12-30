package id.kobennews.redaksi

import android.Manifest
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.job.JobInfo
import android.app.job.JobParameters
import android.app.job.JobScheduler
import android.app.job.JobService
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import kotlin.concurrent.thread

/** Mengambil pemberitahuan baru dari server tiap 15 menit dan saat aplikasi dibuka. */
object Notif {
    private const val SALURAN = "redaksi"

    fun siapkan(c: Context) {
        if (Build.VERSION.SDK_INT >= 26) {
            (c.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager).createNotificationChannel(
                NotificationChannel(SALURAN, "Naskah, izin, dan deadline", NotificationManager.IMPORTANCE_HIGH))
        }
        val j = c.getSystemService(Context.JOB_SCHEDULER_SERVICE) as JobScheduler
        if (j.allPendingJobs.none { it.id == 2 }) {
            j.schedule(JobInfo.Builder(2, ComponentName(c, NotifJob::class.java)).setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY)
                .setPeriodic(15 * 60 * 1000L).setPersisted(true).build())
        }
    }

    /** Mengembalikan false kalau server belum bisa dihubungi. */
    @Synchronized
    fun ambil(c: Context): Boolean {
        val p = c.getSharedPreferences("koben", Context.MODE_PRIVATE)
        val k = Situs.keadaan(c, p.getLong("notif", -1)) ?: return false
        if (!k.optBoolean("masuk")) return true
        // Ganti akun di ponsel yang sama: mulai dari awal supaya nomor notifikasinya cocok.
        if (p.getLong("akun", 0) != k.optLong("akun")) {
            p.edit().putLong("akun", k.optLong("akun")).putLong("notif", k.optLong("akhir")).apply()
            return true
        }
        val d = k.optJSONArray("notif")
        for (i in 0 until (d?.length() ?: 0)) {
            val n = d!!.getJSONObject(i)
            tampil(c, n.optInt("id"), n.optString("judul"), n.optString("isi"), n.optString("url"))
        }
        p.edit().putLong("notif", k.optLong("akhir")).apply()
        return true
    }

    fun tampil(c: Context, id: Int, judul: String, isi: String, url: String) {
        if (Build.VERSION.SDK_INT >= 33 && c.checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) return
        val buka = PendingIntent.getActivity(c, id, Intent(c, MainActivity::class.java).setAction("notif$id").putExtra("url", url)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP), PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
        @Suppress("DEPRECATION")
        val b = if (Build.VERSION.SDK_INT >= 26) Notification.Builder(c, SALURAN) else Notification.Builder(c).setPriority(Notification.PRIORITY_HIGH).setDefaults(Notification.DEFAULT_ALL)
        (c.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager).notify(id, b.setSmallIcon(R.drawable.notif).setColor(c.getColor(R.color.biru))
            .setContentTitle(judul).setContentText(isi).setStyle(Notification.BigTextStyle().bigText(isi)).setContentIntent(buka).setAutoCancel(true)
            // Grup sendiri supaya Android tidak menggabungkannya; ketukan selalu membuka naskah yang dimaksud.
            .setGroup("n$id").build())
    }
}

class NotifJob : JobService() {
    override fun onStartJob(p: JobParameters): Boolean {
        thread { try { Notif.ambil(applicationContext) } catch (e: Exception) { /* dicoba lagi 15 menit lagi */ }; jobFinished(p, false) }
        return true
    }
    override fun onStopJob(p: JobParameters) = false
}
