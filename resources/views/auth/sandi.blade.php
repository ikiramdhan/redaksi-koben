@extends('layouts.depan')
@section('judul', 'Buat kata sandi')
@section('isi')
<form method="post" action="/sandi" class="tumpuk" style="max-width:460px;margin-top:36px;gap:22px">@csrf
 <input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="email" value="{{ $email }}">
 <h2>Buat kata sandi</h2><p class="redup">Untuk akun {{ $email }}. Paling sedikit 8 karakter.</p>
 @include('auth._sandi')
 <button class="tbl">Simpan kata sandi</button>
</form>
@endsection
