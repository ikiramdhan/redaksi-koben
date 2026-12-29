@extends('layouts.depan')
@section('judul', 'Akun admin pertama')
@section('isi')
<form method="post" action="{{ $aksi }}" class="tumpuk" style="max-width:460px;margin-top:36px;gap:22px">@csrf
 <h2>Akun admin pertama</h2><p class="redup">Akun ini yang mengatur edisi, titik absen, dan akun kontributor.</p>
 <div><label for="name">Nama</label><input class="in" id="name" name="name" autocomplete="name" value="{{ old('name') }}" required></div>
 <div><label for="email">Email</label><input class="in" id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>@error('email')<div class="salah">{{ $message }}</div>@enderror</div>
 @include('auth._sandi')
 <button class="tbl">Buat akun</button>
</form>
@endsection
