@extends('layout')
@section('title', 'Permintaan pembayaran belum berhasil')
@section('content')
<h1>Permintaan belum berhasil</h1>
<p class="error" role="alert">{{ $message }}</p>
<p>Status lunas tidak diberikan. Perbaiki konfigurasi atau koneksi, lalu pilih kembali sesi dari daftar.</p>
<p><a href="/">Kembali ke daftar sesi</a></p>
@endsection
