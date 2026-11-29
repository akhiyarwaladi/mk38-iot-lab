@props(['status'])
@php
    [$label, $tone] = match ($status) {
        'pending' => ['Menunggu pembayaran', 'waiting'],
        'paid' => ['Lunas', 'confirmed'],
        'closed' => ['Selesai', 'confirmed'],
        'expired' => ['Tagihan berakhir', 'ended'],
        default => [$status, 'neutral'],
    };
@endphp
<span class="status status--{{ $tone }}">{{ $label }}</span>
