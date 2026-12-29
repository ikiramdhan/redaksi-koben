@extends('layouts.depan')
@section('judul', 'Lupa kata sandi')
@section('isi')
<form method="post" action="/lupa-sandi" class="tumpuk" style="max-width:460px;margin-top:36px;gap:22px">@csrf
 <h2>Lupa kata sandi</h2>
 @if(session('ok'))<div class="pesan" role="status" style="margin:0">{{ session('ok') }}</div>@else<p class="redup">Isi email akunmu. Tautan untuk membuat kata sandi baru dikirim ke sana.</p>@endif
 <div><label for="email">Email</label><input class="in" id="email" name="email" type="email" autocomplete="username" required>@error('email')<div class="salah">{{ $message }}</div>@enderror</div>
 <button class="tbl">Kirim tautan</button><a href="/masuk">Kembali ke halaman masuk</a>
</form>
@endsection
