@extends('layout')
@section('title', 'Permintaan pembayaran belum berhasil')
@section('content')
    <div class="page-heading">
        <h1>Permintaan belum berhasil</h1>
    </div>
    <section class="panel panel-body error-page" aria-label="Galat pembayaran">
        <p class="error" role="alert">{{ $message }}</p>
        <p>Periksa konfigurasi atau koneksi, lalu buka kembali sesi dari daftar.</p>
        <a class="button button--secondary" href="/">Kembali ke daftar sesi</a>
    </section>
@endsection
