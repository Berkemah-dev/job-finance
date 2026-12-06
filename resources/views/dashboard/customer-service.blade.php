@extends('layouts.app')
@section('title', 'Dashboard Customer Service')
@section('content')
<x-menu-banner
    tag="WORKSPACE CUSTOMER SERVICE"
    title="Siap menyambut kedatangan."
    description="Ikuti ETA kargo dan hubungi customer sebelum barang tiba."
    action-url="{{ route('jobs.index') }}"
    action-label="Monitoring Kargo"
    action-icon="arrow"
    icon="calendar"
    art-title="Kepuasan customer,"
    art-subtitle="prioritas utama."
    :show-date="true"
/>

<div class="metric-grid">
    <article class="metric-card"><div class="metric-label"><span>ETA 3 Hari</span><x-icon name="calendar"/></div><strong class="metric-value">{{ $arrivalSoon->count() }}</strong><span class="metric-caption">Perlu dikonfirmasi segera</span></article>
    <article class="metric-card"><div class="metric-label"><span>ETA Hari Ini</span><x-icon name="calendar"/></div><strong class="metric-value">{{ $arrivalSoon->filter(fn($j) => $j->eta?->isToday())->count() }}</strong><span class="metric-caption">Tiba hari ini</span></article>
    <article class="metric-card"><div class="metric-label"><span>Job Ditangani CS</span><x-icon name="briefcase"/></div><strong class="metric-value">{{ $widgets['myOpenJobs'] ?? 0 }}</strong><span class="metric-caption">CS menangani {{ $widgets['myOpenJobs'] ?? 0 }} job terbuka</span></article>
</div>

<section class="panel">
    <div class="panel-heading"><div><h2>Pengingat ETA Import</h2><p>Import SEA/AIR dengan ETA hari ini hingga 3 hari ke depan. <a class="text-link" href="{{ route('notifications.index') }}">Lihat pengingat hingga H-7</a></p></div><span class="count-badge">{{ $arrivalSoon->count() }}</span></div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>NO JOB</th><th>EXPORT/IMPORT</th><th>ETA</th><th>NAMA CUSTOMER</th><th>KONFIRMASI DO</th></tr></thead>
            <tbody>
                @forelse($arrivalSoon as $job)
                <tr>
                    <td><a class="text-link" href="{{ route('jobs.show',$job) }}"><strong>{{ $job->number }}</strong></a></td>
                    <td><x-service-badge :service="$job->service_type" /></td>
                    <td>{{ $job->eta ? $job->eta->format('d/m/Y') : '—' }}</td>
                    <td>{{ $job->customer?->name ?? $job->quotation_snapshot['customer']['name'] ?? '—' }}</td>
                    <td>
                        @if($job->do_confirmed_at)
                            <span class="status-badge" style="background:#ddf8ec;color:#1e9d75">DO Selesai</span>
                        @else
                            <button
                                type="button"
                                class="button button-primary"
                                style="padding:4px 9px;font-size:10px"
                                data-confirm-do-trigger
                                data-action="{{ route('jobs.confirm-do', $job) }}"
                                data-job-number="{{ $job->number }}"
                                data-job-service="{{ \App\Models\ServiceType::label($job->service_type) }}"
                                data-job-customer="{{ $job->customer?->name ?? $job->quotation_snapshot['customer']['name'] ?? '—' }}"
                                data-lock-version="{{ $job->lock_version }}"
                            >Konfirmasi DO Selesai</button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5">Tidak ada Job Import berstatus Open dengan ETA hari ini hingga 3 hari ke depan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog id="modal-confirm-do" class="confirm-do-dialog" aria-labelledby="modal-confirm-do-title">
    <form id="form-confirm-do" method="POST" action="" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="lock_version" id="confirm-do-lock-version" value="">
        <input type="hidden" name="redirect_to" value="dashboard">
        <div class="confirm-do-dialog-head">
            <div>
                <p class="eyebrow" style="margin:0 0 4px">DOKUMEN WAJIB JOB ORDER</p>
                <h3 id="modal-confirm-do-title" style="margin:0;font-size:16px;font-weight:700">Upload Delivery Order (DO)</h3>
            </div>
            <button type="button" class="confirm-do-close" data-confirm-do-close aria-label="Tutup">✕</button>
        </div>
        <div class="confirm-do-dialog-body">
            <div class="confirm-do-summary">
                <div><span>No Job</span><strong id="confirm-do-job-number">—</strong></div>
                <div><span>Layanan</span><strong id="confirm-do-job-service">—</strong></div>
                <div><span>Customer</span><strong id="confirm-do-job-customer">—</strong></div>
            </div>
            <p class="confirm-do-note">
                Unggah file <strong>Delivery Order (DO)</strong> untuk menyelesaikan konfirmasi DO. File akan otomatis tersimpan di tab <strong>3. Document Upload (DELIVERY ORDER)</strong> pada Job Order terkait, bukan di Surat Jalan.
            </p>
            <div class="field" style="margin:0">
                <label for="confirm_do_file">Upload file DO <span style="color:#dc2626">*</span></label>
                <input id="confirm_do_file" type="file" name="do_file" accept="application/pdf,.pdf,.jpg,.jpeg,.png" required>
                <small class="form-help">PDF, JPG, JPEG, atau PNG · maksimal 5 MB.</small>
            </div>
        </div>
        <div class="confirm-do-dialog-foot">
            <button type="button" class="button button-secondary" data-confirm-do-close>Batal</button>
            <button type="submit" class="button button-primary">Upload &amp; Konfirmasi DO</button>
        </div>
    </form>
</dialog>

<style>
.confirm-do-dialog {
    width: min(520px, calc(100vw - 32px));
    max-width: 520px;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 0;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.28);
}
.confirm-do-dialog::backdrop {
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(2px);
}
.confirm-do-dialog-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 18px 22px;
    border-bottom: 1px solid #fed7aa;
    background: #fff7ed;
}
.confirm-do-close {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid #fed7aa;
    background: #ffffff;
    color: #9a3412;
    cursor: pointer;
    font-size: 13px;
    display: grid;
    place-items: center;
}
.confirm-do-dialog-body {
    padding: 18px 22px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.confirm-do-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.confirm-do-summary span {
    display: block;
    font-size: 10px;
    color: #64748b;
    margin-bottom: 2px;
}
.confirm-do-summary strong {
    display: block;
    font-size: 12px;
    color: #0f172a;
    word-break: break-word;
}
.confirm-do-note {
    margin: 0;
    font-size: 12px;
    line-height: 1.55;
    color: #475569;
}
.confirm-do-dialog-foot {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}
.theme-dark .confirm-do-dialog {
    background: #172033;
    border-color: #334155;
    color: #f8fafc;
}
.theme-dark .confirm-do-dialog-head {
    background: #1e293b;
    border-bottom-color: #334155;
}
.theme-dark .confirm-do-close {
    background: #0f172a;
    border-color: #334155;
    color: #cbd5e1;
}
.theme-dark .confirm-do-summary {
    background: #111827;
    border-color: #334155;
}
.theme-dark .confirm-do-summary strong {
    color: #f8fafc;
}
.theme-dark .confirm-do-note {
    color: #94a3b8;
}
.theme-dark .confirm-do-dialog-foot {
    background: #111827;
    border-top-color: #334155;
}
@media (max-width: 540px) {
    .confirm-do-summary {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dialog = document.getElementById('modal-confirm-do');
    const form = document.getElementById('form-confirm-do');
    const fileInput = document.getElementById('confirm_do_file');
    const lockVersionInput = document.getElementById('confirm-do-lock-version');
    const jobNumberEl = document.getElementById('confirm-do-job-number');
    const jobServiceEl = document.getElementById('confirm-do-job-service');
    const jobCustomerEl = document.getElementById('confirm-do-job-customer');

    if (!dialog || !form) return;

    document.querySelectorAll('[data-confirm-do-trigger]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.setAttribute('action', btn.dataset.action || '');
            if (lockVersionInput) lockVersionInput.value = btn.dataset.lockVersion || '';
            if (jobNumberEl) jobNumberEl.textContent = btn.dataset.jobNumber || '—';
            if (jobServiceEl) jobServiceEl.textContent = btn.dataset.jobService || '—';
            if (jobCustomerEl) jobCustomerEl.textContent = btn.dataset.jobCustomer || '—';
            if (fileInput) fileInput.value = '';
            dialog.showModal();
        });
    });

    dialog.querySelectorAll('[data-confirm-do-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            dialog.close();
        });
    });

    dialog.addEventListener('click', function (e) {
        const rect = dialog.getBoundingClientRect();
        const inDialog = rect.top <= e.clientY && e.clientY <= rect.top + rect.height
            && rect.left <= e.clientX && e.clientX <= rect.left + rect.width;
        if (!inDialog) dialog.close();
    });
});
</script>
@endsection
