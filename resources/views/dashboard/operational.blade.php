@extends('layouts.app')
@section('title', 'Dashboard Operational')
@section('content')
<x-menu-banner
    tag="WORKSPACE OPERATIONAL"
    title="Job siap diselesaikan."
    description="Pastikan biaya setiap job sudah lengkap dan final sebelum closing."
    action-url="{{ route('jobs.index') }}"
    action-label="Buka Job Order"
    action-icon="arrow"
    icon="briefcase"
    art-title="Operasional tertib,"
    art-subtitle="eksekusi tepat waktu."
    :show-date="true"
/>

@if(isset($widgets['shipment']))
<div class="section-heading"><h2>Pengiriman berjalan</h2><span class="subtle">Status shipment aktif</span></div>
<section class="panel" style="margin-bottom:20px">
    <div class="filter-bar" style="justify-content:flex-start;border:none;padding:14px 23px;display:flex;flex-wrap:wrap;gap:8px">
        @foreach(config('operations.shipment_statuses') as $value=>$label)
        <span class="badge-pill status-{{ $value }}">{{ $label }} · {{ $widgets['shipment'][$value] ?? 0 }}</span>
        @if(!$loop->last)<span class="text-link">→</span>@endif
        @endforeach
    </div>
</section>

<section class="panel">
    <div class="panel-heading"><div><h2>ETA tiba</h2><p>Estimasi kedatangan 7 hari ke depan.</p></div><span class="count-badge">{{ $widgets['etaSoon']->count() }}</span></div>
    <div class="table-scroll">
        <table><thead><tr><th>Job</th><th>Estimasi</th><th>Subject</th></tr></thead>
        <tbody>
            @forelse($widgets['etaSoon'] as $job)
            <tr><td><a class="text-link" href="{{ route('jobs.show',$job) }}">{{ $job->number }}</a></td><td>{{ $job->eta ? $job->eta->format('d/m/Y') : '—' }}</td><td>{{ Str::limit($job->subject,35) }}</td></tr>
            @empty<tr><td colspan="3">Tidak ada ETA dalam 7 hari ke depan.</td></tr>
            @endforelse
        </tbody>
        </table>
    </div>
</section>
@endif
@endsection
