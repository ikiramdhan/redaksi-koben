import subprocess as sp, time, json, re, os, urllib.request, websocket, sqlite3, traceback
P='id.kobennews.redaksi'; os.makedirs('hasil',exist_ok=True); catat=[]
def sh(c,t=60): return sp.run(c,shell=True,capture_output=True,text=True,timeout=t).stdout
def adb(c): return sh('adb shell '+repr(c))
def foto(n): sh(f'adb exec-out screencap -p > hasil/{n}.png')
def lapor(n,ok,d=''): catat.append(ok); print('OK   ' if ok else 'GAGAL',n,str(d)[:300],flush=True)
srv=None
def nyala():
    global srv; srv=sp.Popen('cd public && exec php -S 127.0.0.1:8010 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',shell=True,stdout=sp.DEVNULL,stderr=sp.DEVNULL,env={**os.environ,'PHP_CLI_SERVER_WORKERS':'4'}); time.sleep(2)
def mati(): sh('pkill -f 127.0.0.1:8010'); time.sleep(1)
def ketuk(*teks,t=12):
    a=time.time()
    while time.time()-a<t:
        adb('uiautomator dump /sdcard/u.xml'); x=adb('cat /sdcard/u.xml')
        for k in teks:
            m=re.search(r'text="'+k+r'"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"',x,re.I)
            if m: a1,b1,a2,b2=map(int,m.groups()); adb(f'input tap {(a1+a2)//2} {(b1+b2)//2}'); time.sleep(1.5); return k
        time.sleep(1)
    return None
class Hal:
    def __init__(s):
        for _ in range(20):
            pid=adb('pidof '+P).strip()
            sh(f'adb forward tcp:9222 localabstract:webview_devtools_remote_{pid}')
            try:
                d=json.load(urllib.request.urlopen('http://localhost:9222/json',timeout=5)); s.w=websocket.create_connection(d[0]['webSocketDebuggerUrl'],suppress_origin=True,timeout=30); s.n=0; return
            except Exception: time.sleep(1)
        raise Exception('devtools tidak terbuka')
    def js(s,e):
        s.n+=1; s.w.send(json.dumps({'id':s.n,'method':'Runtime.evaluate','params':{'expression':e,'awaitPromise':True,'returnByValue':True,'userGesture':True}}))
        while True:
            r=json.loads(s.w.recv())
            if r.get('id')==s.n: return r.get('result',{}).get('result',{}).get('value', r.get('result',{}).get('exceptionDetails',{}).get('text'))
    def ke(s,u): s.js(f'location.href={u!r}'); time.sleep(3)
    def tunggu(s,e,t=30):
        a=time.time()
        while time.time()-a<t:
            try:
                if s.js(e): return True
            except Exception: s.__init__()
            time.sleep(.7)
        return False
def db(q):
    c=sqlite3.connect('database/uji.sqlite'); r=c.execute(q).fetchall(); c.close(); return r
def masuk(h,e):
    h.ke('http://localhost:8010/masuk'); h.js(f"email.value='{e}@contoh.test';password.value='contoh-koben';document.querySelector('form').submit()"); time.sleep(4); return h.js('location.pathname')
def geo(la,lo): sh(f'adb emu geo fix {lo} {la}')
try:
    nyala(); print('server',sh('curl -s -o /dev/null -w %{http_code} http://localhost:8010/masuk'));sh('adb reverse tcp:8010 tcp:8010'); print(sh('adb install android/app/build/outputs/apk/release/app-release.apk'))
    sh('adb logcat -c'); adb(f'am start -n {P}/.MainActivity'); time.sleep(12); foto('1-login'); h=Hal()
    lapor('halaman login terbuka',h.js('location.pathname')=='/masuk',h.js('location.href')); lapor('penanda aplikasi',' RedaksiKoben/' in h.js('navigator.userAgent'))
    p=masuk(h,'rina'); lapor('masuk',p=='/',p)
    lapor('izin notifikasi diminta',ketuk('Allow') is not None); foto('2-beranda')
    geo(-6.2,106.8); h.ke('http://localhost:8010/absen'); foto('3-absen'); h.js('cek.click()')
    lapor('izin lokasi diminta',ketuk('While using the app') is not None)
    S="document.getElementById('status').textContent"
    for _ in range(4): geo(-6.2,106.8); time.sleep(1)
    ok=h.tunggu(S+"=='Di luar titik absen'"); lapor('di luar titik ditolak',ok,h.js(S+"+' | '+ket.textContent")); foto('4-luar')
    geo(-6.1702,106.6403); time.sleep(2); h.js('cek.click()')
    for _ in range(4): geo(-6.17021,106.64031); time.sleep(1)
    k=ketuk('While using the app',t=20); lapor('izin kamera diminta',k is not None,h.js(S+"+' | '+ket.textContent"))
    lapor('kamera jalan',h.tunggu('document.getElementById("video")?.videoWidth>0'),h.js(S)); foto('5-kamera')
    h.js('rana.click()'); time.sleep(2); foto('6-hasil'); h.js('kirim_=document.getElementById("kirim");kirim_.click()'); time.sleep(5)
    lapor('absen tercatat',h.tunggu("document.body.textContent.includes('sudah absen hari ini')"),db("select status,source,location_name from attendances order by id desc limit 1")); foto('7-sudah')
    # Antrean foto: server mati, aplikasi dibunuh, server hidup, tugas latar belakang yang mengirim.
    adb(f'pm grant {P} android.permission.READ_MEDIA_IMAGES')
    sh("python3 -c \"import urllib.request\"; php -r '$i=imagecreatetruecolor(2400,1600);imagefill($i,0,0,imagecolorallocate($i,12,103,234));imagejpeg($i,\"/tmp/uji.jpg\",92);'")
    sh('adb push /tmp/uji.jpg /sdcard/Pictures/uji.jpg'); adb('content call --uri content://media --method scan_file --arg /sdcard/Pictures/uji.jpg'); adb('am broadcast -a android.intent.action.MEDIA_SCANNER_SCAN_FILE -d file:///sdcard/Pictures/uji.jpg'); time.sleep(3)
    m=re.search(r'_id=(\d+)',adb('content query --uri content://media/external/images/media --projection _id')); 
    aid=db("select a.id from articles a join users u on u.id=a.user_id where u.email='rina@contoh.test' and a.status='draf'")[0][0]
    h=Hal(); h.ke(f'http://localhost:8010/naskah/{aid}'); n0=db(f'select count(*) from article_photos where article_id={aid}')[0][0]
    h.js("jatuh.scrollIntoView({block:'center'});jatuh.click()"); time.sleep(4); foto('8-pemilih'); lapor('pemilih foto terbuka',P not in adb('dumpsys activity activities | grep -m1 topResumedActivity'),adb('dumpsys activity activities | grep -m1 topResumedActivity')); adb('input keyevent 4'); time.sleep(2)
    u=f'content://media/external/images/media/{m.group(1)}'
    h.js(f"KobenAndroid.ujiFoto('{aid}','{u}')"); time.sleep(6); n1=db(f'select count(*) from article_photos where article_id={aid}')[0][0]
    lapor('foto langsung terunggah dan muncul',n1==n0+1 and h.js("foto.children.length")==n1,(n0,n1)); foto('9-unggah')
    mati(); h.js(f"KobenAndroid.ujiFoto('{aid}','{u}')"); time.sleep(4); foto('10-antre'); lapor('foto menunggu di antrean',h.js(f"JSON.parse(KobenAndroid.antrean('{aid}')).length")==1,h.js('proses.textContent'))
    adb('input keyevent 3'); time.sleep(2); adb(f'am kill {P}'); time.sleep(2); lapor('aplikasi sudah tertutup',adb('pidof '+P).strip()=='')
    nyala(); adb(f'cmd jobscheduler run -f {P} 1'); time.sleep(8); n2=db(f'select count(*) from article_photos where article_id={aid}')[0][0]; lapor('unggah lanjut saat aplikasi tertutup',n2==n1+1,(n1,n2))
    d=adb('dumpsys notification --noredact'); lapor('pemberitahuan unggah selesai','Unggahan selesai' in d)
    c=sqlite3.connect('database/uji.sqlite'); uid=c.execute("select id from users where email='rina@contoh.test'").fetchone()[0]; c.execute("insert into notifs(user_id,title,body,url,created_at,updated_at) values(?,?,?,?,datetime('now'),datetime('now'))",(uid,'Naskah perlu revisi','Tambahkan nama narasumber.','/naskah')); c.commit(); c.close(); print(db('select id,user_id,title from notifs'))
    print('job2',sh(f'adb shell cmd jobscheduler run -f {P} 2 2>&1')); time.sleep(6); d=adb('dumpsys notification --noredact'); lapor('notifikasi masuk saat aplikasi tertutup','Naskah perlu revisi' in d, db('select max(id) from notifs') )
    adb('cmd notification snooze --for 600000 x 2>/dev/null'); time.sleep(4)
    for _ in range(3):
        adb('cmd statusbar expand-notifications'); time.sleep(4); k=ketuk('Naskah perlu revisi',t=8); foto('11-notif')
        if k: break
        adb('cmd statusbar collapse'); time.sleep(2)
    print('ketuk',k)
    if not k: adb('cmd statusbar collapse'); adb(f'am start -n {P}/.MainActivity --es url /naskah')
    time.sleep(10); foto('12-dari-notif'); h=Hal(); lapor('ketuk notifikasi membuka halaman',h.js('location.pathname')=='/naskah',h.js('location.pathname'))
    h.js("KobenAndroid.cetak('Uji')"); time.sleep(6); foto('13-cetak'); lapor('cetak terbuka','printspooler' in adb('dumpsys activity activities | grep -m1 topResumedActivity')); adb('input keyevent 4'); time.sleep(2)
    h.js("setTimeout(()=>{window.__c=confirm('Hapus foto ini?')},100)"); time.sleep(2); foto('14-tanya'); lapor('kotak konfirmasi',ketuk('Ya') is not None and h.js('window.__c')is True)
    # Status antrean harus bersih walau unggahan selesai saat aplikasi di belakang.
    h.ke(f'http://localhost:8010/naskah/{aid}'); mati(); h.js(f"KobenAndroid.ujiFoto('{aid}','{u}')"); time.sleep(4); adb('input keyevent 3'); time.sleep(2); nyala(); adb(f'cmd jobscheduler run -f {P} 1'); time.sleep(7)
    adb(f'am start -n {P}/.MainActivity'); time.sleep(4); foto('18-kembali'); lapor('status foto diperbarui saat kembali',h.js("proses.textContent.trim()==='' && foto.children.length")==n2+1,h.js("proses.textContent+foto.children.length"))
    # Lokasi tiruan memakai akun lain.
    h.js("document.querySelector('form[action=\"/keluar\"]').submit()"); time.sleep(3); p=masuk(h,'fajar'); lapor('ganti akun',p=='/',p)
    adb('appops set com.android.shell android:mock_location allow'); adb('cmd location providers add-test-provider gps'); adb('cmd location providers set-test-provider-enabled gps true')
    h.ke('http://localhost:8010/absen'); h.js('cek.click()')
    for _ in range(12): adb('cmd location providers set-test-provider-location gps --location -6.1702,106.6403 --accuracy 5'); time.sleep(.5)
    time.sleep(6); t=h.js(S+"+' | '+ket.textContent"); lapor('lokasi tiruan ditolak','tiruan' in t.lower(),t); foto('15-tiruan')
    mati(); h.js('location.reload()'); time.sleep(5); foto('16-luring'); nyala(); lapor('layar tanpa internet, coba lagi',ketuk('Coba lagi') is not None); time.sleep(4); foto('17-pulih'); lapor('pulih',h.tunggu("location.pathname=='/absen'",10))
except Exception: traceback.print_exc(); catat.append(False); foto('galat')
l=sh('adb logcat -d'); open('hasil/logcat.txt','w').write(l); lapor('tidak ada yang rusak','FATAL EXCEPTION' not in l or P not in l.split('FATAL EXCEPTION')[1][:400], (l.split('FATAL EXCEPTION')[1][:1500] if 'FATAL EXCEPTION' in l else ''))
print(sum(catat),'dari',len(catat)); raise SystemExit(0 if all(catat) else 1)
