@extends('layouts.depan')
@section('isi')
<div class="lajur">
 <section class="tumpuk">
  <h1>Selamat datang<br>di meja redaksi</h1>
  <p class="kata redup"><span class="hp-saja">Absen, kirim naskah, pantau performa.</span><span class="desk-saja">Untuk kontributor, editor, layouter, dan admin Koben.</span>@if($k)<br><strong style="color:var(--tinta)">{{ $k['pesan'] }}</strong>@endif</p>
  <div class="isi-hal">@foreach(App\Models\Rubric::where('active', true)->orderBy('page_from')->get() as $r)<div>{{ $r->name }}<b>{{ $r->pages() }}</b></div>@endforeach</div>
 </section>
 <section>
  <form method="post" action="/masuk" class="tumpuk" style="gap:22px">@csrf
   <h2 class="desk-saja">Masuk</h2>
   @if(session('ok'))<div class="pesan" role="status" style="margin:0">{{ session('ok') }}</div>@endif
   @if(session('gagal'))<div class="pesan gagal" role="alert" style="margin:0">{{ session('gagal') }}</div>@endif
   <div><label for="email">Email</label><input class="in" id="email" name="email" type="email" autocomplete="username" placeholder="nama@email.com" value="{{ old('email') }}" required>@error('email')<div class="salah" role="alert">{{ $message }}</div>@enderror</div>
   <div><label for="password">Kata sandi</label><div class="sandi"><input class="in" id="password" name="password" type="password" autocomplete="current-password" placeholder="Kata sandi" required><button type="button" data-lihat="password">Lihat</button></div></div>
   <button class="tbl">Masuk</button>
   <a href="/lupa-sandi" style="text-align:center">Lupa kata sandi?</a>
  </form>
 </section>
</div>
@endsection
