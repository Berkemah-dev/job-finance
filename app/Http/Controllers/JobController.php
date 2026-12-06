<?php

namespace App\Http\Controllers;

use App\Http\Requests\JobRequest;
use App\Http\Requests\ShipmentStatusRequest;
use App\Http\Requests\VersionRequest;
use App\Models\Job;
use App\Models\ServiceType;
use App\Models\ContainerUnit;
use App\Models\User;
use App\Services\JobClosingService;
use App\Services\JobCostService;
use App\Services\JobService;
use App\Services\MasterDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $search = mb_substr($request->string('search')->toString(), 0, 100);
        $salesId = $request->integer('sales_id') ?: null;
        $csId = $request->integer('cs_id') ?: null;
        $serviceType = (string) $request->input('service_type', '');
        $shipmentStatus = (string) $request->input('shipment_status', '');
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');
        $serviceTypes = ServiceType::options();
        $jobs = Job::with(['customer', 'sales', 'cs', 'openedBy', 'createdBy', 'quotation', 'bookingConfirmations', 'shippingInstructions', 'documents.documentType'])
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', '%'.$search.'%')->orWhere('subject', 'like', '%'.$search.'%')->orWhere('booking_reference', 'like', '%'.$search.'%')->orWhere('nopen', 'like', '%'.$search.'%')->orWhere('bl_number', 'like', '%'.$search.'%')->orWhere('hbl_number', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
            ->when(in_array($request->input('status'), array_keys(config('operations.job_statuses')), true), fn ($q) => $q->where('status', $request->input('status')))
            ->when($salesId, fn ($q) => $q->where('sales_id', $salesId))
            ->when($csId, fn ($q) => $q->where('cs_id', $csId))
            ->when($serviceType !== '' && in_array($serviceType, ServiceType::allowedKeys(), true), fn ($q) => $q->where('service_type', $serviceType))
            ->when($shipmentStatus !== '' && array_key_exists($shipmentStatus, config('operations.shipment_statuses')), fn ($q) => $q->where('shipment_status', $shipmentStatus))
            ->when($dateFrom, fn ($q) => $q->whereDate('job_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('job_date', '<=', $dateTo))
            ->latest('id')->paginate(min(100, max(5, (int) request('per_page', 10))))->withQueryString();

        return view('jobs.index', ['jobs' => $jobs, 'search' => $search, 'salesId' => $salesId, 'csId' => $csId, 'serviceType' => $serviceType, 'serviceTypes' => $serviceTypes, 'shipmentStatus' => $shipmentStatus, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'assignees' => User::whereHas('role', function ($q) {
            $q->whereIn('name', ['sales', 'sales-manager', 'customer-service']);
        })->orderBy('name')->get(['id', 'name'])]);
    }

    public function show(Job $job, JobCostService $costs)
    {
        $job->load([
            'quotation', 'customer.addresses', 'sales', 'cs', 'bookingConfirmations', 'shippingInstructions', 
            'awbs', 'billsOfLading', 'dnps', 'deliveryOrders.createdBy', 'vendorTrucking.trucks', 'vendorTruck', 'deliveryAddressLocation',
            'statusHistory.user', 'shipmentStatusHistory.user', 'documents.documentType', 'documents.uploader'
        ]);
        $allDocumentTypes = \App\Models\DocumentType::active()->forService($job->service_type)->orderBy('sort_order')->get();
        $isCustomsType = fn ($type) => preg_match('/\b(PIB|PEB|NPE|SPJM|SPPB|SLIM|BILLING)\b/i', $type->code.' '.$type->name) === 1;
        $isSuratJalanType = fn ($type) => preg_match('/\b(SURAT JALAN|SJ)\b/i', $type->code.' '.$type->name) === 1;
        $documentTypes = $allDocumentTypes->reject($isCustomsType)->reject($isSuratJalanType)->values();
        $customsDocumentTypes = $allDocumentTypes->filter($isCustomsType)->values();
        // DO dan BC hanya menjadi checklist khusus untuk pengiriman laut.
        $specialDocumentCode = match ($job->service_type) {
            'imp_sea' => 'IMPSEA-DO',
            'exp_sea' => 'EXPSEA-BC',
            default => null,
        };
        $specialDocumentType = $specialDocumentCode ? $allDocumentTypes->firstWhere('code', $specialDocumentCode) : null;
        if ($specialDocumentCode && ! $specialDocumentType) {
            $specialDocumentType = \App\Models\DocumentType::where('code', $specialDocumentCode)->first()
                ?? new \App\Models\DocumentType([
                    'code' => $specialDocumentCode,
                    'name' => $specialDocumentCode === 'IMPSEA-DO' ? 'DELIVERY ORDER (DO)' : 'BILL OF CUSTOMS (BC)',
                ]);
        }
        if (! in_array($job->service_type, ['imp_sea', 'exp_sea'], true)) {
            $documentTypes = $documentTypes->reject(fn ($type) => preg_match('/\b(DO|BC|DELIVERY ORDER|BOOKING CONFIRMATION)\b/i', $type->code.' '.$type->name) === 1)->values();
        }
        $specialDocument = $specialDocumentType
            ? $job->documents->where('document_type_id', $specialDocumentType->id)->sortByDesc('id')->first()
            : null;
        $truckingVendors = \App\Models\Vendor::where(function ($q) {
            $q->where('type', 'trucking')->orWhereHas('categories', fn ($cq) => $cq->where('category', 'trucking'));
        })->with(['trucks' => fn ($tq) => $tq->where('is_active', true)])->orderBy('name')->get(['id', 'name', 'code']);
        $customerAddresses = $job->customer_id ? \App\Models\CustomerAddress::where('customer_id', $job->customer_id)->where('is_active', true)->orderByDesc('is_default')->get() : collect();

        $summary = [];

        if (Gate::allows('financial.view')) {
            $summary = $costs->summary($job)['final'];
        } else {
            $snapshot = $job->quotation_snapshot;
            $snapshot['items'] = array_map(fn ($item) => Arr::except($item, ['unit_cost', 'total_cost']), $snapshot['items'] ?? []);
            $snapshot['totals'] = Arr::except($snapshot['totals'] ?? [], ['profit']);
            $job->quotation_snapshot = $snapshot;
        }

        return view('jobs.show', [
            'job' => $job,
            'summary' => $summary,
            'documentTypes' => $documentTypes,
            'truckingVendors' => $truckingVendors,
            'customerAddresses' => $customerAddresses,
            'customsDocumentTypes' => $customsDocumentTypes,
            'specialDocumentType' => $specialDocumentType,
            'specialDocument' => $specialDocument,
        ]);
    }

    public function edit(Job $job)
    {
        Gate::authorize('update', $job);
        $ports = \App\Models\Port::where('is_active', true)->orderBy('name')->get(['code', 'name']);
        $masterShippers = \App\Models\CustomerContact::where('type', 'shipper')->where('is_active', true)->orderBy('name')->get();
        $masterConsignees = \App\Models\CustomerContact::where('type', 'consignee')->where('is_active', true)->orderBy('name')->get();

        return view('jobs.form', [
            'job' => $job->load(['sales', 'cs', 'customer.contacts', 'quotation']),
            'serviceTypes' => ServiceType::options(),
            'containerUnits' => ContainerUnit::options(),
            'ports' => $ports,
            'masterShippers' => $masterShippers,
            'masterConsignees' => $masterConsignees,
            'assignees' => User::whereHas('role', function ($q) {
                $q->whereIn('name', ['sales', 'sales-manager', 'customer-service']);
            })->orderBy('name')->get(['id', 'name'])
        ]);
    }

    public function update(JobRequest $request, Job $job, JobService $service)
    {
        $service->update($job, $request->validated(), $request->user());

        $redirectTab = $request->input('redirect_tab');
        $tab = $redirectTab ? match ($redirectTab) {
            'customs' => '#tab-customs',
            'sk' => '#tab-sk',
            'delivery' => '#tab-delivery',
            default => '#tab-shipping',
        } : '';

        return redirect()->to(route('jobs.show', $job).$tab)->with('success', 'Job Order berhasil diperbarui.');
    }

    public function open(VersionRequest $request, Job $job, JobService $service)
    {
        $service->transition($job, 'open', $request->validated(), $request->user());

        return redirect()->route('jobs.show', $job)->with('success', 'Job berhasil dibuka. Finance dapat mulai mencatat biaya.');
    }

    public function cancel(VersionRequest $request, Job $job, JobService $service)
    {
        $service->transition($job, 'cancel', $request->validated(), $request->user());

        return redirect()->route('jobs.show', $job)->with('success', 'Job berhasil dibatalkan.');
    }

    public function reopen(Request $request, Job $job, JobClosingService $service)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'lock_version' => ['nullable', 'integer'],
        ]);
        if (! isset($data['lock_version'])) {
            $data['lock_version'] = $job->lock_version;
        }

        $service->reopen($job, $data, $request->user());

        return redirect()->route('jobs.show', $job)->with('success', 'Job berhasil dibuka kembali. Pendapatan/HPP Closed dipindahkan ke Unclosed. Invoice dan jurnal lainnya tetap dipertahankan.');
    }

    public function confirmDo(Request $request, Job $job, JobService $service)
    {
        $request->validate([
            'do_file' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
        ], [
            'do_file.file' => 'File Delivery Order (DO) tidak valid.',
            'do_file.max' => 'Ukuran file Delivery Order (DO) maksimal 5 MB.',
            'do_file.mimes' => 'Format file Delivery Order (DO) harus PDF, JPG, JPEG, atau PNG.',
        ]);

        $service->confirmDo($job, $request->user(), $request->file('do_file'));

        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()->route('dashboard.customer-service')
                ->with('success', 'Dokumen Delivery Order (DO) untuk '.$job->number.' berhasil diunggah ke Document Upload dan DO dikonfirmasi selesai.');
        }

        return redirect()->to(route('jobs.show', $job).'#tab-documents')
            ->with('success', 'Dokumen Delivery Order (DO) berhasil diunggah dan DO dikonfirmasi selesai.');
    }

    public function uploadSuratJalan(Request $request, Job $job, JobService $service)
    {
        $request->validate([
            'surat_jalan_file' => 'required|file|max:5120|mimes:pdf,jpg,jpeg,png',
            'notes'            => 'nullable|string|max:500',
        ]);

        $service->uploadSuratJalan($job, $request->file('surat_jalan_file'), $request->user(), $request->input('notes'));

        $redirectTab = str_contains((string) $job->service_type, 'imp') ? 'tab-customs' : 'tab-delivery';
        if ($request->input('redirect_tab') === 'delivery') {
            $redirectTab = 'tab-delivery';
        }

        return redirect()->to(route('jobs.show', $job).'#'.$redirectTab)->with('success', 'Berkas Surat Jalan berhasil diunggah.');
    }

    public function shipmentStatus(ShipmentStatusRequest $request, Job $job, JobService $service)
    {
        $service->updateShipmentStatus($request->validated(), $job, $request->user());

        return redirect()->route('jobs.show', $job)->with('success', 'Status pengiriman berhasil diperbarui.');
    }

    public function preview(Job $job)
    {
        Gate::authorize('view', $job);

        return view('documents.pdf-preview', [
            'title'       => 'Job Order ' . $job->number,
            'backUrl'     => route('jobs.show', $job),
            'pdfUrl'      => route('jobs.pdf', ['job' => $job, 'mode' => 'inline']),
            'downloadUrl' => route('jobs.pdf', ['job' => $job, 'mode' => 'download']),
        ]);
    }

    public function pdf(Request $request, Job $job, MasterDataService $master)
    {
        Gate::authorize('view', $job);

        $job->load(['customer', 'sales', 'cs', 'quotation']);
        $pdf = app('dompdf.wrapper')->loadView('documents.pdf.job-order', [
            'job'       => $job,
            'quotation' => $job->quotation,
        ])->setPaper('a4');
        $filename = $job->number . '.pdf';
        $master->log($request->user(), 'document.generated', 'Mengunduh PDF Job Order ' . $job->number, ['module' => 'job_order', 'record_id' => $job->id]);

        return $request->query('mode') === 'download'
            ? $pdf->download($filename)
            : response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$filename.'"']);
    }
}
