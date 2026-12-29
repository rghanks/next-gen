<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lab;

use App\Domain\Lab\Actions\AmendReport;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Lab\Models\LabOrderEvent;
use App\Domain\Lab\Models\LabReport;
use App\Domain\Lab\Services\ReportRenderer;
use App\Domain\Lab\States\LabState;
use App\Http\Controllers\Controller;
use App\Models\LabSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportRenderer $reportRenderer,
        protected AmendReport $amendReport
    ) {
    }

    public function index(Request $request): View
    {
        $term = $request->input('q');
        $query = LabOrder::with([
            'patient',
            'latestReport.verifiedByUser',
            'reports.verifiedByUser',
            'items.service',
            'items.legacyGenBill'
        ])
        ->where('status', LabState::RELEASED->value)
        ->latest('id');

        if ($term) {
            $query->where(function ($q) use ($term) {
                $q->where('accession_no', 'like', "%{$term}%")
                    ->orWhereHas('patient', function ($pq) use ($term) {
                        $pq->where('Fname', 'like', "%{$term}%")
                            ->orWhere('uhid', $term);
                    });
            });
        }

        $orders = $query->paginate(25);

        return view('lab.reports.index', [
            'orders' => $orders,
            'term' => $term,
        ]);
    }

    public function viewHtml(LabOrder $order, Request $request): View
    {
        $order->loadMissing([
            'patient',
            'visit',
            'items.service',
            'items.legacyGenBill',
            'items.resultValues.parameter.service',
            'items.specimens',
            'specimens',
            'latestReport.verifiedByUser',
            'reports.verifiedByUser',
        ]);

        $version = (int) $request->input('version', 0);
        $report = $version > 0
            ? $order->reports()->where('version', $version)->firstOrFail()
            : $order->latestReport;

        if (!$report) {
            if (in_array($order->status, [LabState::RELEASED, LabState::VERIFIED, LabState::RESULTED])) {
                $report = LabReport::firstOrCreate(
                    ['lab_order_id' => $order->id, 'version' => 1],
                    [
                        'template' => 'standard',
                        'verified_by' => $order->ordered_by ?: 1,
                        'released_at' => $order->created_at ?? Carbon::now(),
                    ]
                );
            } else {
                abort(404, 'Report not generated yet.');
            }
        }

        $report->loadMissing(['verifiedByUser']);

        LabOrderEvent::create([
            'order_id' => $order->id,
            'from_state' => LabState::RELEASED->value,
            'to_state' => LabState::RELEASED->value,
            'user_id' => $request->user()?->id,
            'meta' => [
                'action' => 'read_access_report_view',
                'report_version' => $report->version,
                'ip' => $request->ip(),
            ],
        ]);

        $labSetting = LabSetting::current();
        $letterhead = $request->boolean('letterhead', true);

        $verifyUrl = route('lab.reports.verify-public', [
            'order' => $order->id,
            'version' => $report->version,
        ]);
        $barcodeUri = $this->reportRenderer->generateBarcodeUri($order->accession_no);
        $qrCodeUri = $this->reportRenderer->generateQrCodeUri($verifyUrl);
        $selectedItemId = $request->input('item_id') ? (int) $request->input('item_id') : null;
        $combineReports = $request->has('combine')
            ? $request->boolean('combine')
            : (bool) ($labSetting->combine_reports_on_print ?? false);
        $withSignature = $request->has('with_signature')
            ? $request->boolean('with_signature')
            : (bool) ($labSetting->print_with_signature ?? true);

        return view('lab.reports.templates.report_layout', [
            'order' => $order,
            'report' => $report,
            'withLetterhead' => $letterhead,
            'barcodeUri' => $barcodeUri,
            'qrCodeUri' => $qrCodeUri,
            'verifyUrl' => $verifyUrl,
            'isPdf' => false,
            'selectedItemId' => $selectedItemId,
            'combineReports' => $combineReports,
            'withSignature' => $withSignature,
        ]);
    }

    public function printPdf(LabOrder $order, Request $request): Response|BinaryFileResponse
    {
        $order->loadMissing([
            'patient',
            'latestReport.verifiedByUser',
            'reports.verifiedByUser',
        ]);

        $version = (int) $request->input('version', 0);
        $report = $version > 0
            ? $order->reports()->where('version', $version)->first()
            : $order->latestReport;

        if (!$report) {
            $report = LabReport::firstOrCreate(
                ['lab_order_id' => $order->id, 'version' => 1],
                [
                    'template' => 'standard',
                    'verified_by' => $order->ordered_by ?: 1,
                    'released_at' => $order->created_at ?? Carbon::now(),
                ]
            );
        }

        $report->loadMissing(['verifiedByUser']);

        $labSetting = LabSetting::current();

        // Print mode: Default to false (WITHOUT header/footer images) unless explicitly requested with with_header=1
        $withHeader = $request->has('with_header')
            ? $request->boolean('with_header')
            : (bool) ($labSetting->print_with_header ?? false);

        $topMargin = $request->has('top_margin')
            ? (int) $request->input('top_margin')
            : ($withHeader ? 4 : ($labSetting->print_top_margin ?? 35));

        $bottomMargin = $request->has('bottom_margin')
            ? (int) $request->input('bottom_margin')
            : ($withHeader ? 4 : ($labSetting->print_bottom_margin ?? 20));

        $selectedItemId = $request->input('item_id') ? (int) $request->input('item_id') : null;
        $combineReports = $request->has('combine')
            ? $request->boolean('combine')
            : (bool) ($labSetting->combine_reports_on_print ?? false);
        $withSignature = $request->has('with_signature')
            ? $request->boolean('with_signature')
            : (bool) ($labSetting->print_with_signature ?? true);

        $res = $this->reportRenderer->renderAndStorePdf(
            $order,
            $report,
            $withHeader,
            $topMargin,
            $bottomMargin,
            'print',
            $selectedItemId,
            $combineReports,
            $withSignature
        );

        $fullPath = Storage::disk('local')->path($res['path']);

        LabOrderEvent::create([
            'order_id' => $order->id,
            'from_state' => $order->status->value ?? LabState::RELEASED->value,
            'to_state' => $order->status->value ?? LabState::RELEASED->value,
            'user_id' => $request->user()?->id,
            'meta' => [
                'action' => 'print_pdf_generated',
                'version' => $report->version,
                'sha256' => $res['sha256'],
                'top_margin' => $topMargin,
                'bottom_margin' => $bottomMargin,
                'with_header' => $withHeader,
                'ip' => $request->ip(),
            ],
        ]);

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Print_Report_' . $order->accession_no . '_v' . $report->version . '.pdf"',
        ]);
    }

    public function downloadPdf(LabOrder $order, Request $request): BinaryFileResponse|Response
    {
        if ($request->boolean('print') || $request->input('mode') === 'print') {
            return $this->printPdf($order, $request);
        }

        $order->loadMissing([
            'patient',
            'latestReport.verifiedByUser',
            'reports.verifiedByUser',
        ]);

        $version = (int) $request->input('version', 0);
        $report = $version > 0
            ? $order->reports()->where('version', $version)->first()
            : $order->latestReport;

        if (!$report) {
            $report = LabReport::firstOrCreate(
                ['lab_order_id' => $order->id, 'version' => 1],
                [
                    'template' => 'standard',
                    'verified_by' => $order->ordered_by ?: 1,
                    'released_at' => $order->created_at ?? Carbon::now(),
                ]
            );
        }

        $report->loadMissing(['verifiedByUser']);

        $selectedItemId = $request->input('item_id') ? (int) $request->input('item_id') : null;
        $labSetting = LabSetting::current();
        $combineReports = $request->has('combine')
            ? $request->boolean('combine')
            : (bool) ($labSetting->combine_reports_on_print ?? false);
        $withSignature = $request->has('with_signature')
            ? $request->boolean('with_signature')
            : (bool) ($labSetting->print_with_signature ?? true);

        $hasHeader = !empty($labSetting->getHeaderImageUri());
        $hasFooter = !empty($labSetting->getFooterImageUri());

        $topMargin = $request->has('top_margin')
            ? (int) $request->input('top_margin')
            : ($hasHeader ? 0 : ($labSetting->print_top_margin ?? 35));

        $bottomMargin = $request->has('bottom_margin')
            ? (int) $request->input('bottom_margin')
            : ($hasFooter ? 0 : ($labSetting->print_bottom_margin ?? 20));

        // Download mode: with letterhead header and footer images IF uploaded
        $res = $this->reportRenderer->renderAndStorePdf(
            $order,
            $report,
            true,
            $topMargin,
            $bottomMargin,
            'download',
            $selectedItemId,
            $combineReports,
            $withSignature
        );

        $fullPath = Storage::disk('local')->path($res['path']);

        LabOrderEvent::create([
            'order_id' => $order->id,
            'from_state' => $order->status->value ?? LabState::RELEASED->value,
            'to_state' => $order->status->value ?? LabState::RELEASED->value,
            'user_id' => $request->user()?->id,
            'meta' => [
                'action' => 'read_access_pdf_download',
                'version' => $report->version,
                'sha256' => $res['sha256'],
                'ip' => $request->ip(),
            ],
        ]);

        return response()->download(
            $fullPath,
            "LabReport_{$order->accession_no}_v{$report->version}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'X-Report-SHA256' => (string) $res['sha256'],
            ]
        );
    }

    public function amend(LabOrder $order, Request $request): JsonResponse
    {
        $request->validate([
            'amend_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $user = $request->user();
        $userId = $user ? (int) $user->id : 1;

        $newReport = $this->amendReport->execute(
            $order->id,
            $userId,
            (string) $request->input('amend_reason')
        );

        return response()->json([
            'success' => true,
            'message' => "Amended report v{$newReport->version} created successfully.",
            'version' => $newReport->version,
            'pdf_url' => route('lab.reports.pdf', ['order' => $order->id, 'version' => $newReport->version]),
        ]);
    }

    public function sendWhatsApp(LabOrder $order, Request $request): JsonResponse
    {
        $order->loadMissing(['patient', 'latestReport', 'items.service', 'items.legacyGenBill']);

        $rawPhone = (string) ($order->patient?->mobile_no ?? '');
        $digits = preg_replace('/\D+/', '', $rawPhone) ?: '';
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '91' . substr($digits, 1);
        } elseif (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        if (strlen($digits) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Patient has no valid mobile number for WhatsApp.',
            ], 422);
        }

        $report = $order->latestReport;
        if (! $report && in_array($order->status, [LabState::RELEASED, LabState::VERIFIED], true)) {
            $report = LabReport::firstOrCreate(
                ['lab_order_id' => $order->id, 'version' => 1],
                [
                    'template' => 'standard',
                    'verified_by' => $order->ordered_by ?: 1,
                    'released_at' => $order->created_at ?? Carbon::now(),
                ]
            );
        }

        if (! $report) {
            return response()->json([
                'success' => false,
                'message' => 'No released report found.',
            ], 422);
        }

        $labSetting = LabSetting::current();
        $labName = trim((string) ($labSetting->lab_name ?: 'Laboratory'));
        $patientName = trim((string) ($order->patient?->full_name ?: 'Patient'));
        $testNames = $order->items
            ->reject(fn ($item) => $item->isCancelled())
            ->map(fn ($item) => trim((string) ($item->service?->service ?? '')))
            ->filter()
            ->values()
            ->implode(', ');

        $lines = [
            "Hello {$patientName},",
            "Your diagnostic report from *{$labName}* is ready.",
            "Accession No: {$order->accession_no}",
        ];
        if ($testNames !== '') {
            $lines[] = "Tests: {$testNames}";
        }
        $lines[] = '';
        $lines[] = 'Thank you.';
        $caption = implode("\n", $lines);

        // Generate PDF report WITH letterhead header & footer
        $combineReports = (bool) ($labSetting->combine_reports_on_print ?? false);
        $withSignature = (bool) ($labSetting->print_with_signature ?? true);
        $hasHeader = ! empty($labSetting->getHeaderImageUri());
        $hasFooter = ! empty($labSetting->getFooterImageUri());
        $topMargin = $hasHeader ? 0 : ($labSetting->print_top_margin ?? 35);
        $bottomMargin = $hasFooter ? 0 : ($labSetting->print_bottom_margin ?? 20);

        $pdfRes = $this->reportRenderer->renderAndStorePdf(
            $order,
            $report,
            true,
            $topMargin,
            $bottomMargin,
            'download',
            null,
            $combineReports,
            $withSignature
        );
        $fullPdfPath = Storage::disk('local')->path($pdfRes['path']);
        $pdfFilename = "LabReport_{$order->accession_no}_v{$report->version}.pdf";

        // Attempt 1-click PDF send through Local WhatsApp Bridge
        if (config('lab.whatsapp_bridge.enabled', true)) {
            $bridgeUrl = rtrim((string) config('lab.whatsapp_bridge.url', 'http://127.0.0.1:3001'), '/');
            $bridgeSecret = (string) config('lab.whatsapp_bridge.secret', '');
            $timeout = (int) config('lab.whatsapp_bridge.timeout', 30);

            try {
                $http = Http::timeout($timeout)->acceptJson();
                if ($bridgeSecret !== '') {
                    $http = $http->withHeaders(['X-Bridge-Secret' => $bridgeSecret]);
                }

                $bridgeResp = $http->post($bridgeUrl . '/send-pdf', [
                    'phone' => $digits,
                    'file_path' => $fullPdfPath,
                    'filename' => $pdfFilename,
                    'caption' => $caption,
                ]);

                if ($bridgeResp->successful() && $bridgeResp->json('success')) {
                    LabOrderEvent::create([
                        'order_id' => $order->id,
                        'from_state' => $order->status->value ?? LabState::RELEASED->value,
                        'to_state' => $order->status->value ?? LabState::RELEASED->value,
                        'user_id' => $request->user()?->id,
                        'meta' => [
                            'action' => 'dispatched_whatsapp',
                            'channel' => 'local_bridge',
                            'phone' => $digits,
                            'report_version' => $report->version,
                            'message_id' => $bridgeResp->json('message_id'),
                            'time' => Carbon::now()->toIso8601String(),
                        ],
                    ]);

                    return response()->json([
                        'success' => true,
                        'mode' => 'bridge',
                        'phone' => $digits,
                        'message' => "PDF report (with header) sent directly to +{$digits} on WhatsApp!",
                    ]);
                }

                if ($bridgeResp->status() === 503 || $bridgeResp->json('code') === 'BRIDGE_NOT_READY') {
                    return response()->json([
                        'success' => false,
                        'code' => 'BRIDGE_NOT_READY',
                        'qr_url' => $bridgeUrl,
                        'message' => 'WhatsApp QR code is not scanned yet. Please scan the QR code to connect WhatsApp.',
                    ], 503);
                }

                $bridgeError = (string) ($bridgeResp->json('message') ?: 'WhatsApp bridge is not connected yet.');
            } catch (\Throwable) {
                $bridgeError = 'WhatsApp bridge is not running on ' . $bridgeUrl . '. Start it with "npm start" inside whatsapp-bridge/.';
            }
        } else {
            $bridgeError = 'WhatsApp bridge is disabled.';
        }

        // Fallback: open wa.me chat + download PDF with header so staff is not blocked
        $publicPdfUrl = URL::signedRoute('lab.reports.public-pdf', [
            'order' => $order->id,
            'version' => $report->version,
        ]);
        $staffPdfDownloadUrl = route('lab.reports.pdf', [
            'order' => $order->id,
            'version' => $report->version,
        ]);

        $fallbackLines = $lines;
        array_splice($fallbackLines, -2, 0, ["Download PDF Report: {$publicPdfUrl}"]);
        $whatsappUrl = 'https://wa.me/' . $digits . '?text=' . rawurlencode(implode("\n", $fallbackLines));

        LabOrderEvent::create([
            'order_id' => $order->id,
            'from_state' => $order->status->value ?? LabState::RELEASED->value,
            'to_state' => $order->status->value ?? LabState::RELEASED->value,
            'user_id' => $request->user()?->id,
            'meta' => [
                'action' => 'dispatched_whatsapp',
                'channel' => 'wa_me_fallback',
                'phone' => $digits,
                'report_version' => $report->version,
                'bridge_error' => $bridgeError,
                'time' => Carbon::now()->toIso8601String(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'mode' => 'fallback',
            'phone' => $digits,
            'whatsapp_url' => $whatsappUrl,
            'pdf_download_url' => $staffPdfDownloadUrl,
            'public_pdf_url' => $publicPdfUrl,
            'message' => "{$bridgeError} Opened WhatsApp & downloaded PDF (with header) instead.",
        ]);
    }

    /**
     * Signed public PDF download WITH letterhead header & footer (for WhatsApp links).
     */
    public function publicPdf(LabOrder $order, int|string $version): BinaryFileResponse
    {
        $version = (int) $version;
        $order->loadMissing(['patient', 'reports.verifiedByUser']);
        $report = $order->reports()->where('version', $version)->firstOrFail();
        $report->loadMissing(['verifiedByUser']);

        $labSetting = LabSetting::current();
        $combineReports = (bool) ($labSetting->combine_reports_on_print ?? false);
        $withSignature = (bool) ($labSetting->print_with_signature ?? true);
        $hasHeader = ! empty($labSetting->getHeaderImageUri());
        $hasFooter = ! empty($labSetting->getFooterImageUri());
        $topMargin = $hasHeader ? 0 : ($labSetting->print_top_margin ?? 35);
        $bottomMargin = $hasFooter ? 0 : ($labSetting->print_bottom_margin ?? 20);

        $res = $this->reportRenderer->renderAndStorePdf(
            $order,
            $report,
            true,
            $topMargin,
            $bottomMargin,
            'download',
            null,
            $combineReports,
            $withSignature
        );

        $fullPath = Storage::disk('local')->path($res['path']);

        return response()->download(
            $fullPath,
            "LabReport_{$order->accession_no}_v{$report->version}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function verifyPublic(LabOrder $order, int|string $version): View
    {
        $version = (int) $version;
        $report = $order->reports()->where('version', $version)->firstOrFail();
        $report->loadMissing(['verifiedByUser']);
        $order->load(['patient', 'items.service']);

        return view('lab.reports.verify_public', [
            'order' => $order,
            'report' => $report,
        ]);
    }
}