@extends('layouts.app')
@section('title', 'Dashboard Sales')
@section('content')
<x-menu-banner
    tag="WORKSPACE SALES"
    title="Quotation lebih cepat."
    description="Buat penawaran, pantau status quote, dan gunakan kurs terbaru."
    action-url="{{ route('quotations.create') }}"
    action-label="Buat Quotation"
    action-icon="arrow"
    icon="file"
    art-title="Peluang bisnis,"
    art-subtitle="jadi transaksi."
    :show-date="true"
/>

@include('dashboard.partials.charts', ['showMain' => false, 'showDonut' => false])

<div class="stats-grid">
    <article class="stat-card"><span>Quotation Draft</span><strong class="stat-number">{{ $widgets['quotes']['draft'] ?? 0 }}</strong><p>Belum diajukan.</p></article>
    <article class="stat-card"><span>Menunggu Persetujuan</span><strong class="stat-number">{{ ($widgets['quotes']['submitted'] ?? 0) + ($widgets['quotes']['revision'] ?? 0) }}</strong><p>Perlu ditindaklanjuti.</p></article>
    <article class="stat-card"><span>Quotation Disetujui</span><strong class="stat-number">{{ $widgets['quotes']['approved'] ?? 0 }}</strong><p>Siap dikonversi ke Job.</p></article>
    <article class="stat-card"><span>Kurs Mingguan</span><strong class="stat-number">{{ $weeklyPricing?->currency ?? 'USD' }}</strong><p>{{ $weeklyPricing ? 'Rp ' . \App\Support\Money::format($weeklyPricing->exchange_rate) : 'Belum tersedia' }}</p></article>
</div>

<section class="panel" style="margin-top:20px">
    <div class="panel-heading"><h2>Quotation saya</h2><a class="text-link" href="{{ route('quotations.index') }}">Lihat semua</a></div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Nomor</th><th>Subject</th><th>Customer</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($widgets['myQuotes'] ?? [] as $quote)
                <tr>
                    <td><a class="text-link" href="{{ route('quotations.show', $quote) }}">{{ $quote->number }}</a></td>
                    <td>{{ $quote->subject }}</td>
                    <td>{{ $quote->customer_snapshot['name'] ?? '—' }}</td>
                    <td><span class="status-badge status-{{ $quote->status->value }}">{{ $quote->status->label() }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4">Belum ada quotation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
