@php
    // Demographic details
    $patient = $order->patient;
    $fullName = ($patient?->full_name ?: trim(($patient?->Fname ?? '') . ' ' . ($patient?->Lname ?? '')) ?: 'Patient #' . $order->patient_id);
    $uhid = $patient?->uhid ?: ($patient?->id ?: '-');
    $mobileNo = $patient?->mobile_no ?: '-';

    $ageStr = $patient?->age ? $patient->age . ' Yr' : '';
    $sex = strtoupper($patient?->sex ?? '');
    $sexLabel = in_array($sex, ['M', 'MALE']) ? 'Male' : (in_array($sex, ['F', 'FEMALE']) ? 'Female' : ($sex ?: 'Male'));
    $ageGender = trim($ageStr . ' / ' . $sexLabel);

    $printedOn = date('d-m-Y h:i A');
    $registeredOn = $order->created_at ? $order->created_at->format('d-m-Y h:i A') : date('d-m-Y h:i A');
    $refDoctor = $patient?->referring_doctor ?: ($order->visit?->doctor?->name ?? 'Dr. Kamal Kishor');

    // Laboratory Settings & Dynamic Branding
    $labSetting = $labSetting ?? \App\Models\LabSetting::current();
    $labName = $labSetting->lab_name ?: 'CENTRAL HOSPITAL LABORATORY';
    $labTagline = $labSetting->tagline ?: 'Department of Pathology & Clinical Diagnostics';
    $labAccreditation = $labSetting->accreditation_text ?: 'Fully Automated Computerized Diagnostic Lab • Accredited Quality Care';
    $labGst = $labSetting->gst_number;
    $labPhone = $labSetting->mobile_no;
    $labAddress = trim(($labSetting->address_line1 ?? '') . ' ' . ($labSetting->address_line2 ?? ''));

    // Visuals & Signatures inline base64 URI
    $logoUri = $labSetting->getLogoUri();
    $headerImageUri = $labSetting->getHeaderImageUri();
    $footerImageUri = $labSetting->getFooterImageUri();

    // Signatures will ONLY come in approved / verified / released reports
    $isApproved = in_array($order->status, [\App\Domain\Lab\States\LabState::VERIFIED, \App\Domain\Lab\States\LabState::RELEASED], true)
        || in_array($order->status->value ?? (string) $order->status, ['verified', 'released', 'delivered', 'completed'], true);

    $printWithSignature = isset($withSignature) ? (bool) $withSignature : (bool) ($labSetting->print_with_signature ?? true);
    $signaturePosition = $labSetting->signature_position ?? 'bottom_of_page';
    $signaturePageTarget = $labSetting->signature_page_target ?? 'all_pages';
    $signatureLayout = $labSetting->signature_layout ?? 'dual';
    $sigHeight = (int) ($labSetting->signature_height ?? 36);
    $sigSpaceTop = (int) ($labSetting->signature_space_top ?? 5);
    $sigSpaceBottom = (int) ($labSetting->signature_space_bottom ?? 5);
    $sigSpaceLeft = (int) ($labSetting->signature_space_left ?? 10);
    $sigSpaceRight = (int) ($labSetting->signature_space_right ?? 10);
    $techLabel = $labSetting->technician_signature_label ?: 'Prepared By';
    $pathLabel = $labSetting->pathologist_signature_label ?: 'Verified By';

    $showTechDigitalSign = (bool) ($labSetting->show_technician_signature ?? true);
    $showPathDigitalSign = (bool) ($labSetting->show_pathologist_signature ?? true);

    $technicianSignUri = ($isApproved && $printWithSignature && $showTechDigitalSign) ? $labSetting->getTechnicianSignUri() : '';
    $pathologistSignUri = ($isApproved && $printWithSignature && $showPathDigitalSign) ? $labSetting->getPathologistSignUri() : '';

    // Top and Bottom Margins (configured in mm)
    $hasHeaderImage = $withLetterhead && $labSetting->use_letterhead_image && !empty($headerImageUri);
    $hasFooterImage = $withLetterhead && $labSetting->use_letterhead_image && !empty($footerImageUri);
    $effectiveTopMargin = isset($topMargin) ? $topMargin : ($hasHeaderImage ? 0 : ($withLetterhead ? 4 : ($labSetting->print_top_margin ?? 35)));
    $effectiveBottomMargin = isset($bottomMargin) ? $bottomMargin : ($hasFooterImage ? 0 : ($withLetterhead ? 4 : ($labSetting->print_bottom_margin ?? 20)));
    $pdfPageHeight = max(180, 297 - $effectiveTopMargin - $effectiveBottomMargin - 2);

    // Filter Items to Report (Exclude cancelled in lab_order_items or legacy patient_gen_bill, exclude tests where all parameters are unchecked, support specific selected item)
    $reportItems = $order->items->filter(function ($item) {
        if ($item->isCancelled()) {
            return false;
        }
        if ($item->resultValues->isNotEmpty()) {
            return $item->resultValues->contains(fn($v) => (bool) ($v->include_in_print ?? true));
        }
        return true;
    });

    $activeItemId = $selectedItemId ?? request('item_id');
    if (!empty($activeItemId)) {
        $filtered = $reportItems->where('id', (int) $activeItemId);
        if ($filtered->isNotEmpty()) {
            $reportItems = $filtered;
        }
    }

    $totalParamCount = $reportItems->sum(function($item) {
        $printable = $item->resultValues->filter(fn($v) => (bool) ($v->include_in_print ?? true));
        return max(1, $printable->count());
    });
    $isSinglePageFit = ($totalParamCount <= 20);

    // Determine Combine Print Mode
    $combineReports = $combineReports ?? (request()->has('combine') ? request()->boolean('combine') : (bool) ($labSetting->combine_reports_on_print ?? false));
    if (!empty($activeItemId)) {
        $combineReports = false;
    }

    // Department resolver closure
    $getDept = function($item) {
        $serviceName = strtoupper($item->service?->service ?? '');
        $categoryName = strtoupper($item->service?->category?->name ?? '');

        if (str_contains($serviceName, 'CBC') || str_contains($serviceName, 'BLOOD') || str_contains($serviceName, 'HEMO') || str_contains($serviceName, 'HAEM') || str_contains($serviceName, 'COUNT') || str_contains($serviceName, 'PLATELET') || str_contains($serviceName, 'ESR')) {
            return 'HAEMATOLOGY';
        } elseif (str_contains($serviceName, 'LIVER') || str_contains($serviceName, 'KIDNEY') || str_contains($serviceName, 'LFT') || str_contains($serviceName, 'KFT') || str_contains($serviceName, 'RFT') || str_contains($serviceName, 'LIPID') || str_contains($serviceName, 'SUGAR') || str_contains($serviceName, 'GLUCOSE') || str_contains($serviceName, 'AMYLASE') || str_contains($serviceName, 'CHOLESTEROL') || str_contains($serviceName, 'CREATININE') || str_contains($serviceName, 'UREA') || str_contains($serviceName, 'BILIRUBIN') || str_contains($serviceName, 'CALCIUM') || str_contains($serviceName, 'ELECTROLYTE')) {
            return 'BIOCHEMISTRY';
        } elseif (str_contains($serviceName, 'URINE') || str_contains($serviceName, 'STOOL') || str_contains($serviceName, 'SEMEN') || str_contains($serviceName, 'SPUTUM')) {
            return 'CLINICAL PATHOLOGY';
        } elseif (str_contains($serviceName, 'WIDAL') || str_contains($serviceName, 'HIV') || str_contains($serviceName, 'HBSAG') || str_contains($serviceName, 'HCV') || str_contains($serviceName, 'SEROLOGY') || str_contains($serviceName, 'VDRL') || str_contains($serviceName, 'DENGUE') || str_contains($serviceName, 'TYPHI') || str_contains($serviceName, 'CRP') || str_contains($serviceName, 'RA FACTOR') || str_contains($serviceName, 'ASO')) {
            return 'SEROLOGY & IMMUNOLOGY';
        } elseif (str_contains($serviceName, 'THYROID') || str_contains($serviceName, 'T3') || str_contains($serviceName, 'T4') || str_contains($serviceName, 'TSH') || str_contains($serviceName, 'HORMONE') || str_contains($serviceName, 'VITAMIN') || str_contains($serviceName, 'FERRITIN') || str_contains($serviceName, 'B12')) {
            return 'ENDOCRINOLOGY / SPECIAL TESTS';
        } elseif (str_contains($serviceName, 'CULTURE') || str_contains($serviceName, 'GRAM') || str_contains($serviceName, 'SENSITIVITY') || str_contains($serviceName, 'FUNGAL')) {
            return 'MICROBIOLOGY';
        } elseif (!empty($categoryName) && !in_array($categoryName, ['GENERAL', 'DEFAULT', 'OTHER'])) {
            return $categoryName;
        } else {
            return 'CLINICAL LABORATORY';
        }
    };

    // Specimen resolver
    $allSpecimens = $reportItems->map(function ($it) use ($order) {
        $sp = ($it->relationLoaded('specimens') ? $it->specimens->first() : null)
            ?? ($order->relationLoaded('specimens') ? $order->specimens->first() : null);
        return $sp?->specimen_type ? ucfirst($sp->specimen_type) : null;
    })->filter()->unique()->values();
    $combinedSpecimenName = $allSpecimens->isNotEmpty() ? $allSpecimens->implode(', ') : null;

    // Dynamic height reservation for bottom signature / footer / disclaimer block (in mm)
    $sigImgMm = round($sigHeight * 0.2646, 1); // px -> mm at 96 DPI
    $sigBlockMm = 0;
    if ($isApproved && $signaturePosition === 'bottom_of_page') {
        // top padding + role label (~5mm) + sig image/line + name/designation/degree (~14mm) + bottom padding + safety buffer (3mm)
        $sigBlockMm = $sigSpaceTop + 5 + $sigImgMm + 14 + $sigSpaceBottom + 3;
    }
    $footerBlockMm = 0;
    if ($withLetterhead) {
        if ($hasFooterImage) {
            $footerBlockMm = round((int) ($labSetting->footer_height ?? 60) * 0.2646, 1) + 3;
        } else {
            $footerBlockMm = 16;
        }
    }
    $disclaimerMm = !empty($labSetting->report_disclaimer) ? 6 : 0;
    $bottomReserveMm = (int) ceil($sigBlockMm + $footerBlockMm + $disclaimerMm);

    // Dynamic header + patient box height estimate (in mm)
    $headerBlockMm = 0;
    if ($withLetterhead) {
        if ($hasHeaderImage) {
            $headerBlockMm = round((int) ($labSetting->header_height ?? 110) * 0.2646, 1) + 3;
        } else {
            $headerBlockMm = 20;
        }
    }
    $patientBoxMm = 26;
    $tableOverheadMm = 24; // thead + dept heading + test title + end-of-report divider
    $availableRowsMm = max(40, $pdfPageHeight - $bottomReserveMm - $headerBlockMm - $patientBoxMm - $tableOverheadMm);
    // Conservative per-row height estimate for DomPDF DejaVu Sans 9pt (line-height 1.26, padding 2.2px top/bottom)
    $estimatedRowMm = 5.9;
    $maxRowsPerPage = max(8, (int) floor($availableRowsMm / $estimatedRowMm));
    $pages = [];

    // Helper: sort an order item's printable result values to match Result Entry & Test Master order
    // (1. Group component sequence_no via PriceResolver::expandComponents, 2. parameter.sort_order, 3. result value id)
    $priceResolverForOrder = app(\App\Domain\Lab\Services\PriceResolver::class);
    $getOrderedResultValues = function ($item) use ($priceResolverForOrder) {
        $serviceOrderMap = [];
        if ($item->service_id) {
            $comps = $priceResolverForOrder->expandComponents((int) $item->service_id);
            foreach ($comps as $idx => $comp) {
                $cid = (int) $comp->id;
                if (! array_key_exists($cid, $serviceOrderMap)) {
                    $serviceOrderMap[$cid] = $idx;
                }
            }
        }

        return $item->resultValues
            ->filter(fn($v) => (bool) ($v->include_in_print ?? true))
            ->sortBy(function ($v) use ($serviceOrderMap) {
                $svcId = (int) ($v->parameter?->service_id ?? 0);
                $svcPos = array_key_exists($svcId, $serviceOrderMap) ? $serviceOrderMap[$svcId] : 999999;
                $paramPos = (int) ($v->parameter?->sort_order ?? 999999);
                return sprintf('%06d_%06d_%010d', $svcPos, $paramPos, (int) $v->id);
            })
            ->values();
    };

    if (! $combineReports) {
        // Separate mode: each test on its own page (single tests with up to maxRowsPerPage params fit on 1 page)
        foreach ($reportItems as $item) {
            $vals = $getOrderedResultValues($item);
            if ($item->resultValues->isNotEmpty() && $vals->isEmpty()) {
                continue;
            }
            if ($vals->count() <= $maxRowsPerPage) {
                $pages[] = [
                    ['item' => $item, 'resultValues' => $vals, 'isFirstChunk' => true, 'isLastChunk' => true]
                ];
            } else {
                $chunks = $vals->chunk($maxRowsPerPage);
                foreach ($chunks as $cIdx => $chunk) {
                    $pages[] = [
                        ['item' => $item, 'resultValues' => $chunk, 'isFirstChunk' => ($cIdx === 0), 'isLastChunk' => ($cIdx === count($chunks) - 1)]
                    ];
                }
            }
        }
    } else {
        // Combined mode: pack tests into pages using actual vertical height budget (in mm)
        // so multi-test overhead (dept headers, test titles, End of Report dividers, templates) never overflows DomPDF.
        $combinedTheadMm = 8.5;
        $combinedSafetyMm = 12.0;
        $combinedBudgetMm = max(40.0, $pdfPageHeight - $bottomReserveMm - $headerBlockMm - $patientBoxMm - $combinedTheadMm - $combinedSafetyMm);
        $currentPage = [];
        $currentMm = 0.0;
        $currentDeptOnPage = null;

        foreach ($reportItems as $item) {
            $vals = $getOrderedResultValues($item);
            if ($item->resultValues->isNotEmpty() && $vals->isEmpty()) {
                continue;
            }
            $valCount = max(1, $vals->count());
            $itemDept = $getDept($item);

            // If a single test alone exceeds maxRowsPerPage params, chunk it
            if ($valCount > $maxRowsPerPage) {
                if (!empty($currentPage)) {
                    $pages[] = $currentPage;
                    $currentPage = [];
                    $currentMm = 0.0;
                    $currentDeptOnPage = null;
                }
                $chunks = $vals->chunk($maxRowsPerPage);
                foreach ($chunks as $cIdx => $chunk) {
                    $pages[] = [
                        ['item' => $item, 'resultValues' => $chunk, 'isFirstChunk' => ($cIdx === 0), 'isLastChunk' => ($cIdx === count($chunks) - 1)]
                    ];
                }
                continue;
            }

            // Estimate extra height from any interpretation template block (parent or component)
            $tplExtraMm = 0.0;
            $seenTplSvcIds = [];
            foreach ($vals->groupBy(fn($v) => $v->parameter?->service_id ?: 0) as $compSvcId => $compVals) {
                if (! $compSvcId) continue;
                $compSvc = $compVals->first()?->parameter?->service;
                if (! $compSvc) continue;
                $compIA = is_array($compSvc->input_attributes)
                    ? $compSvc->input_attributes
                    : (json_decode((string) $compSvc->input_attributes, true) ?: []);
                $isCompAbn = $compVals->contains(fn($v) => in_array($v->flag, ['H', 'HH', 'L', 'LL', 'A'], true));
                $cTplText = trim(strip_tags((string) ($isCompAbn ? ($compIA['template']['abnormal'] ?? '') : ($compIA['template']['normal'] ?? ''))));
                if ($cTplText !== '') {
                    $seenTplSvcIds[] = (int) $compSvcId;
                    $lines = max(1, (int) ceil(mb_strlen($cTplText) / 95) + substr_count($cTplText, "\n"));
                    $tplExtraMm += 4.0 + ($lines * 3.8);
                }
            }
            if ($item->service && ! in_array((int) $item->service_id, $seenTplSvcIds, true)) {
                $srvIA = is_array($item->service->input_attributes)
                    ? $item->service->input_attributes
                    : (json_decode((string) $item->service->input_attributes, true) ?: []);
                $anyAbn = $vals->contains(fn($v) => in_array($v->flag, ['H', 'HH', 'L', 'LL', 'A'], true));
                $pTplText = trim(strip_tags((string) ($anyAbn ? ($srvIA['template']['abnormal'] ?? '') : ($srvIA['template']['normal'] ?? ''))));
                if ($pTplText !== '') {
                    $lines = max(1, (int) ceil(mb_strlen($pTplText) / 95) + substr_count($pTplText, "\n"));
                    $tplExtraMm += 4.0 + ($lines * 3.8);
                }
            }

            // Height of this test when added to the current page vs starting a new page
            $deptMmOnCurrent = empty($currentPage) ? 8.5 : (($itemDept !== $currentDeptOnPage) ? 10.0 : 0.0);
            $itemBodyMm = 9.0 + ($valCount * 5.9) + $tplExtraMm + 9.0; // test title + rows + template + End of Report divider

            if (!empty($currentPage) && ($currentMm + $deptMmOnCurrent + $itemBodyMm > $combinedBudgetMm)) {
                $pages[] = $currentPage;
                $currentPage = [];
                $currentMm = 0.0;
                $currentDeptOnPage = null;
                $deptMmOnCurrent = 8.0;
            }

            $currentPage[] = [
                'item' => $item,
                'resultValues' => $vals,
                'isFirstChunk' => true,
                'isLastChunk' => true,
            ];
            $currentMm += $deptMmOnCurrent + $itemBodyMm;
            $currentDeptOnPage = $itemDept;
        }

        if (!empty($currentPage)) {
            $pages[] = $currentPage;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diagnostic Report - {{ $order->accession_no }} (v{{ $report->version }})</title>
    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @page {
            margin: {{ $effectiveTopMargin }}mm 8mm {{ $effectiveBottomMargin }}mm 8mm;
            size: A4 portrait;
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 8pt;
                color: #64748b;
            }
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #000000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        /* Screen Preview Styling */
        @if(empty($isPdf))
        body {
            background-color: #f1f5f9;
            padding: 10px 8px;
        }
        .report-page {
            background-color: #ffffff;
            max-width: 210mm;
            min-height: 275mm;
            margin: 0 auto 20px auto;
            padding: 4mm 8mm 36mm 8mm;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-radius: 4px;
            box-sizing: border-box;
            position: relative;
        }
        .report-bottom-block {
            position: absolute;
            bottom: 4mm;
            left: 8mm;
            right: 8mm;
            page-break-inside: avoid;
        }
        .page-break {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            @if(! $withLetterhead)
            .report-header-graphic,
            .report-footer-graphic {
                display: none !important;
            }
            @endif
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            @page {
                margin: {{ $effectiveTopMargin }}mm 8mm {{ $effectiveBottomMargin }}mm 8mm;
            }
            .report-page {
                background: #ffffff !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                position: relative !important;
                height: {{ $pdfPageHeight }}mm !important;
                overflow: visible !important;
            }
            .report-content-body {
                padding-bottom: {{ $bottomReserveMm }}mm !important;
            }
            .report-bottom-block {
                position: absolute !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                page-break-inside: avoid !important;
            }
            .page-break {
                display: block !important;
                page-break-after: always !important;
                break-after: page !important;
                height: 0 !important;
                line-height: 0 !important;
                clear: both !important;
            }
        }
        @else
        .report-page {
            width: 100%;
            height: {{ $pdfPageHeight - 1 }}mm;
            margin: 0;
            padding: 0;
            position: relative;
            box-sizing: border-box;
        }
        .report-bottom-block {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            page-break-inside: avoid;
        }
        .page-break {
            page-break-after: always;
            break-after: page;
            height: 0;
            line-height: 0;
            clear: both;
        }
        @endif

        /* Demographic Box */
        .patient-demographic-box {
            border: 1px solid #000000;
            padding: 3px 7px;
            margin-bottom: 4px;
            background-color: #ffffff;
            page-break-inside: avoid;
        }

        .demographic-table {
            width: 100%;
            border-collapse: collapse;
        }

        .demographic-table td {
            vertical-align: top;
            padding: 1.5px 3px;
            font-size: 9.5pt;
            line-height: 1.24;
        }

        .demographic-table .field-label {
            color: #1e293b;
            white-space: nowrap;
        }

        .demographic-table .field-sep {
            width: 10px;
            text-align: center;
            font-weight: bold;
        }

        .demographic-table .field-value {
            font-weight: 700;
            color: #000000;
        }

        /* Department Header */
        .department-heading {
            text-align: center;
            font-size: 11pt;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 4px 0 3px 0;
            color: #000000;
            page-break-inside: avoid;
        }

        /* Results Table */
        .report-results-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }

        .report-results-table thead tr {
            border-top: 1.5px solid #000000;
            border-bottom: 1.5px solid #000000;
        }

        .report-results-table thead th {
            padding: 3.5px 6px;
            font-size: 9.5pt;
            font-weight: 700;
            color: #000000;
            text-align: left;
            background-color: #ffffff;
        }

        .report-results-table tbody tr.test-header-row td {
            font-weight: 800;
            font-size: 10.5pt;
            padding: 5.5px 6px 2.5px 6px;
            color: #000000;
            background-color: transparent;
            border: none;
            page-break-inside: avoid;
        }

        .test-title-text {
            font-weight: 800;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .report-results-table tbody tr.param-row {
            page-break-inside: avoid;
        }

        .report-results-table tbody tr.param-row td {
            padding: 2.2px 6px;
            font-size: 9pt;
            vertical-align: middle;
            border: none;
            line-height: 1.26;
            font-weight: normal;
        }

        .report-results-table tbody tr.row-even {
            background-color: #f8fafc;
        }

        .report-results-table tbody tr.row-odd {
            background-color: #ffffff;
        }

        .val-abnormal {
            color: #dc2626 !important;
            font-weight: 700 !important;
        }

        .val-normal {
            color: #000000;
            font-weight: normal;
        }

        /* End of Report */
        .report-end-divider {
            border-top: 1px dashed #64748b;
            margin-top: 3px;
            padding-top: 2px;
            text-align: center;
            font-size: 8pt;
            color: #64748b;
            letter-spacing: 0.5px;
            page-break-inside: avoid;
        }

        .test-end-row td {
            border: none !important;
            padding: 4px 0 5px 0 !important;
            background: transparent !important;
            text-align: center !important;
        }

        .test-end-divider {
            border-top: 1px dashed #94a3b8;
            margin: 3px auto 0 auto;
            padding-top: 2px;
            width: 75%;
            text-align: center;
            font-size: 8pt;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.5px;
            page-break-inside: avoid;
        }

        /* Signatures Section */
        .signature-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 0;
            page-break-inside: avoid;
        }

        .signature-table td {
            vertical-align: bottom;
            box-sizing: border-box;
        }

        .sig-name {
            font-weight: 700;
            font-size: 9.5pt;
            color: #000000;
            margin-top: 2px;
        }

        .sig-desig {
            font-size: 8.5pt;
            color: #334155;
            line-height: 1.25;
        }

        .amended-alert {
            background-color: #fef2f2;
            border: 1px solid #ef4444;
            color: #991b1b;
            padding: 4px 8px;
            border-radius: 4px;
            margin-bottom: 6px;
            font-size: 8.5pt;
            font-weight: bold;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

    {{-- Screen-only Toolbar (hidden during print & in PDF generation) --}}
    @if(empty($isPdf))
    <div class="no-print" style="max-width: 210mm; margin: 0 auto 12px auto;">
        <table style="width: 100%; background: #1e293b; color: #ffffff; padding: 6px 12px; border-radius: 4px; border-collapse: collapse;">
            <tr>
                <td style="font-weight: bold; font-size: 12px; color: #ffffff; vertical-align: middle; padding: 6px 10px;">
                    📄 Diagnostic Report Preview: {{ $order->accession_no }} (v{{ $report->version }})
                    @if(!empty($activeItemId))
                        <span style="font-size: 11px; font-weight: normal; background: #0369a1; padding: 2px 7px; border-radius: 3px; margin-left: 6px;">Single Test View</span>
                        <a href="{{ route('lab.reports.view', $order->id) }}?version={{ $report->version }}{{ $combineReports ? '&combine=1' : '&combine=0' }}" style="color: #38bdf8; font-size: 11px; margin-left: 8px; text-decoration: underline;">View All Tests</a>
                    @elseif($reportItems->count() > 1)
                        @if($combineReports)
                            <span style="font-size: 11px; font-weight: normal; background: #059669; padding: 2px 7px; border-radius: 3px; margin-left: 6px;">Combined Mode ({{ $reportItems->count() }} Tests on {{ $isSinglePageFit ? '1 Page' : 'Continuous Pages' }})</span>
                            <a href="{{ route('lab.reports.view', $order->id) }}?version={{ $report->version }}&combine=0" style="color: #38bdf8; font-size: 11px; margin-left: 8px; text-decoration: underline;" title="Switch to separate page per test">Separate Pages</a>
                        @else
                            <span style="font-size: 11px; font-weight: normal; color: #94a3b8; margin-left: 6px;">({{ $reportItems->count() }} Tests · 1 Page Each)</span>
                            <a href="{{ route('lab.reports.view', $order->id) }}?version={{ $report->version }}&combine=1" style="color: #38bdf8; font-size: 11px; margin-left: 8px; text-decoration: underline;" title="Combine all tests onto same page">Combine Print</a>
                        @endif
                    @endif
                    @if(!$isApproved)
                        <span style="font-size: 11px; font-weight: bold; background: #d97706; color: #ffffff; padding: 2px 8px; border-radius: 3px; margin-left: 8px;">
                            ⚠️ Draft (Unapproved)
                        </span>
                    @else
                        <span style="font-size: 11px; font-weight: bold; background: #15803d; color: #ffffff; padding: 2px 8px; border-radius: 3px; margin-left: 8px;">
                            ✓ Approved
                        </span>
                    @endif
                </td>
                <td style="text-align: right; vertical-align: middle; padding: 6px 10px;">
                    @if($withLetterhead)
                        <a href="{{ request()->fullUrlWithQuery(['letterhead' => 0]) }}" style="background: #334155; color: #f8fafc; text-decoration: none; padding: 5px 10px; border-radius: 4px; font-weight: bold; font-size: 11px; margin-right: 6px; display: inline-block;" title="Preview without Header & Footer (for pre-printed letterhead stationery)">
                            Letterhead: ON
                        </a>
                    @else
                        <a href="{{ request()->fullUrlWithQuery(['letterhead' => 1]) }}" style="background: #334155; color: #94a3b8; text-decoration: none; padding: 5px 10px; border-radius: 4px; font-size: 11px; margin-right: 6px; display: inline-block;" title="Preview with Header & Footer banners">
                            Letterhead: OFF
                        </a>
                    @endif
                    <button type="button" onclick="window.print()" style="background: #475569; color: #ffffff; border: none; padding: 5px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px; margin-right: 6px;">
                        🖨️ Browser Print
                    </button>
                    <a href="{{ route('lab.reports.print', $order->id) }}?version={{ $report->version }}{{ !empty($activeItemId) ? '&item_id=' . $activeItemId : '' }}{{ $combineReports ? '&combine=1' : '&combine=0' }}" target="_blank" style="background: #0d9488; color: #ffffff; text-decoration: none; padding: 5px 14px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px; margin-right: 8px; display: inline-block;">
                        📄 PDF Print
                    </a>
                    <a href="{{ route('lab.reports.pdf', $order->id) }}?version={{ $report->version }}{{ !empty($activeItemId) ? '&item_id=' . $activeItemId : '' }}{{ $combineReports ? '&combine=1' : '&combine=0' }}" style="background: #0284c7; color: #ffffff; text-decoration: none; padding: 5px 14px; border-radius: 4px; font-weight: bold; font-size: 11px; display: inline-block;">
                        ⬇️ Download PDF
                    </a>
                </td>
            </tr>
        </table>
    </div>
    @endif

    @if($reportItems->isEmpty())
        <div class="report-page" style="text-align: center; padding: 40px; color: #64748b;">
            <p style="font-size: 14px; font-weight: bold;">No active investigation reports found for this order.</p>
        </div>
    @else
        @foreach($pages as $pageIndex => $pageEntries)
            <div class="report-page">
                {{-- Clinic / Hospital Letterhead Header (COMMON IN ALL PAGES) --}}
                @if($withLetterhead)
                    @if($labSetting->use_letterhead_image && $headerImageUri)
                        <div class="report-header-graphic" style="width: 100%; margin-bottom: 3px; text-align: center;">
                            <img src="{{ $headerImageUri }}" alt="Header Letterhead" style="width: 100%; max-height: {{ $labSetting->header_height ?? 110 }}px;">
                        </div>
                    @else
                        <table style="width: 100%; margin-bottom: 4px; border-collapse: collapse;">
                            <tr>
                                @if($logoUri)
                                <td style="width: 13%; vertical-align: middle; padding-bottom: 4px; border-bottom: 2px solid #0f172a;">
                                    <img src="{{ $logoUri }}" alt="Logo" style="max-height: 48px; max-width: 80px;">
                                </td>
                                @endif
                                <td style="width: {{ $logoUri ? '57%' : '70%' }}; vertical-align: top; padding-bottom: 4px; border-bottom: 2px solid #0f172a;">
                                    <div style="font-size: 16px; font-weight: 800; color: #0f172a; letter-spacing: 0.5px; text-transform: uppercase;">{{ strtoupper($labName) }}</div>
                                    <div style="font-size: 10px; color: #334155; font-weight: 600; margin-top: 1px;">{{ $labTagline }}</div>
                                    <div style="font-size: 8.5px; color: #64748b;">{{ $labAccreditation }}</div>
                                    @if($labAddress || $labPhone || $labGst)
                                    <div style="font-size: 8px; color: #475569; margin-top: 2px;">
                                        @if($labAddress){{ $labAddress }} &nbsp;•&nbsp; @endif
                                        @if($labPhone)Phone: {{ $labPhone }} &nbsp;•&nbsp; @endif
                                        @if($labGst)GSTIN: {{ $labGst }}@endif
                                    </div>
                                    @endif
                                </td>
                                <td style="width: 30%; text-align: right; vertical-align: top; padding-bottom: 4px; border-bottom: 2px solid #0f172a;">
                                    @if(($labSetting->show_barcode ?? true) && !empty($barcodeUri))
                                        <img src="{{ $barcodeUri }}" alt="Barcode" style="max-height: 22px; max-width: 140px; display: block; margin-left: auto; margin-bottom: 2px;">
                                    @endif
                                    <div style="font-size: 11px; font-weight: 700; color: #0f172a; letter-spacing: 0.5px; margin-top: 2px;">Acc. No: {{ $order->accession_no }}</div>
                                </td>
                            </tr>
                        </table>
                    @endif
                @endif

                {{-- Amended Report Notice if applicable --}}
                @if($report->isAmended())
                <div class="amended-alert">
                    ⚠️ AMENDED REPORT (Version {{ $report->version }}) — Replaces Version {{ $report->version - 1 }}<br>
                    <span style="font-weight: normal; font-size: 9px;">Reason: {{ $report->amend_reason }}</span>
                </div>
                @endif

                {{-- Patient Demographic Box (COMMON IN ALL PAGES) --}}
                @php
                    $pageSpecimens = collect($pageEntries)->map(function ($entry) use ($order) {
                        $it = $entry['item'];
                        $sp = ($it->relationLoaded('specimens') ? $it->specimens->first() : null)
                            ?? ($order->relationLoaded('specimens') ? $order->specimens->first() : null);
                        return $sp?->specimen_type ? ucfirst($sp->specimen_type) : null;
                    })->filter()->unique()->values();
                    $pageSpecimenName = $pageSpecimens->isNotEmpty() ? $pageSpecimens->implode(', ') : null;
                @endphp
                <div class="patient-demographic-box">
                    <table class="demographic-table">
                        <tr>
                            <!-- Left Column -->
                            <td style="width: 50%; padding-right: 8px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td class="field-label" style="width: 85px;">UHID</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $uhid }}</td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Patient Name</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $fullName }}</td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Age / Gender</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $ageGender }}</td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Mobile No.</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $mobileNo }}</td>
                                    </tr>
                                </table>
                            </td>

                            <!-- Right Column -->
                            <td style="width: 50%; padding-left: 8px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td class="field-label" style="width: 95px;">Printed On</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $printedOn }}</td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Registered On</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $registeredOn }}</td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Ref Doctor</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $refDoctor }}</td>
                                    </tr>
                                    @if($pageSpecimenName)
                                    <tr>
                                        <td class="field-label">Sample Type</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value">{{ $pageSpecimenName }}</td>
                                    </tr>
                                    @else
                                    <tr>
                                        <td class="field-label">Account</td>
                                        <td class="field-sep">:</td>
                                        <td class="field-value" style="font-weight: normal;">-</td>
                                    </tr>
                                    @endif
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- Unified Investigation Results Table (Single Master Table Header on this page) --}}
                <table class="report-results-table">
                    <thead>
                        <tr>
                            <th style="width: 38%;">Parameter</th>
                            <th style="width: 18%;">Value</th>
                            <th style="width: 14%;">Unit</th>
                            <th style="width: 30%;">Biological Reference Range</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $lastDept = null; @endphp
                        @foreach($pageEntries as $entry)
                            @php
                                $item = $entry['item'];
                                $vals = $entry['resultValues'];
                                $isFirstChunk = $entry['isFirstChunk'] ?? true;
                                $isLastChunk = $entry['isLastChunk'] ?? true;
                                $itemDept = $getDept($item);
                                $itemSpecimen = ($item->relationLoaded('specimens') ? $item->specimens->first() : null)
                                    ?? ($order->relationLoaded('specimens') ? $order->specimens->first() : null);
                                $itemSpecimenName = $itemSpecimen?->specimen_type ? ucfirst($itemSpecimen->specimen_type) : null;
                            @endphp

                            {{-- Department Heading (Shown once per department) --}}
                            @if($isFirstChunk && ($loop->first || $itemDept !== $lastDept))
                                <tr class="dept-header-row" style="page-break-inside: avoid;">
                                    <td colspan="4" style="text-align: center; font-size: 11pt; font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; padding: {{ $loop->first ? '4px 6px' : '8px 6px 4px 6px' }}; color: #000000; background-color: #ffffff; border: none;">
                                        {{ $itemDept }}
                                    </td>
                                </tr>
                                @php $lastDept = $itemDept; @endphp
                            @endif

                            @if($isFirstChunk)
                                <!-- Test Title Heading (Bold & Underlined) -->
                                <tr class="test-header-row">
                                    <td colspan="4">
                                        <span class="test-title-text">{{ $item->service?->service ?: 'Investigation #' . $item->service_id }}</span>
                                        @if($itemSpecimenName && count($pageEntries) > 1 && $itemSpecimenName !== $pageSpecimenName)
                                            <span style="font-size: 9px; font-weight: normal; color: #475569; text-decoration: none;">({{ $itemSpecimenName }})</span>
                                        @endif
                                        @if($item->is_outsource)
                                            <span style="font-size: 9px; font-weight: normal; color: #64748b; text-decoration: none;">(Outsourced)</span>
                                        @endif
                                    </td>
                                </tr>
                            @endif

                            @php
                                $isWidalReport = $vals->isNotEmpty() && stripos((string) ($item->service?->service ?? ''), 'widal') !== false;
                            @endphp

                            @if($isWidalReport)
                                @php
                                    $widalDilutions = [
                                        '1/20' => '1:20',
                                        '1/40' => '1:40',
                                        '1/80' => '1:80',
                                        '1/160' => '1:160',
                                        '1/320' => '1:320',
                                        '1/640' => '1:640',
                                    ];
                                    $widalKeys = array_keys($widalDilutions);
                                    $widalPositive = $vals->contains(fn($v) => in_array($v->flag, ['H', 'HH', 'L', 'LL', 'A'], true));
                                @endphp
                                <tr>
                                    <td colspan="4" style="padding: 6px 4px; border: none !important; background: transparent !important;">
                                        <div style="font-weight: 700; font-size: 9pt; color: #0f172a; margin-bottom: 5px; letter-spacing: 0.3px;">
                                            WIDAL TEST REPORT:
                                        </div>
                                        <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
                                            <thead>
                                                <tr>
                                                    <th style="text-align: left; padding: 4px 6px; border-bottom: 1px solid #cbd5e1; width: 28%;"></th>
                                                    @foreach($widalDilutions as $dLabel)
                                                        <th style="text-align: center; padding: 4px 6px; border-bottom: 1px solid #cbd5e1; font-weight: 700; width: 12%;">{{ $dLabel }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($vals as $wVal)
                                                    @php
                                                        $wName = $wVal->parameter?->name ?: ('Parameter #' . $wVal->parameter_id);
                                                        $normVal = str_replace(':', '/', trim((string) $wVal->display_value));
                                                        $matchedCol = array_search($normVal, $widalKeys, true);
                                                    @endphp
                                                    <tr>
                                                        <td style="padding: 4px 6px; font-weight: 700; color: #000;">{{ $wName }}</td>
                                                        @foreach($widalKeys as $cIdx => $dKey)
                                                            @php $isPlus = ($matchedCol !== false && $cIdx <= $matchedCol); @endphp
                                                            <td style="text-align: center; padding: 4px 6px; font-weight: {{ $isPlus ? '700' : '400' }}; color: {{ $isPlus ? '#000' : '#475569' }};">
                                                                {{ $isPlus ? '+' : '-' }}
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <div style="margin-top: 8px; font-size: 9.5pt; color: #000;">
                                            <strong>Opinion:</strong> Widal test is <strong>{{ $widalPositive ? 'POSITIVE' : 'NEGATIVE' }}.</strong>
                                        </div>
                                    </td>
                                </tr>
                            @else
                            <!-- Parameters for this Test -->
                            @forelse($vals as $idx => $val)
                                @php
                                    $displayVal = $val->display_value;
                                    
                                    // Check if abnormal
                                    $isAbnormal = in_array($val->flag, ['H', 'HH', 'L', 'LL', 'A'], true);
                                    if (! $isAbnormal && $val->value_numeric !== null && $val->ref_low !== null && $val->ref_high !== null) {
                                        $isAbnormal = ($val->value_numeric < $val->ref_low || $val->value_numeric > $val->ref_high);
                                    }

                                    // Reference range string
                                    $refDisplay = $val->ref_text;
                                    if (! $refDisplay && $val->ref_low !== null && $val->ref_high !== null) {
                                        $refDisplay = (0 + $val->ref_low) . ' - ' . (0 + $val->ref_high);
                                    }
                                    if (! $refDisplay) {
                                        $refDisplay = '-';
                                    }

                                    $itemGA = is_array($item->service?->group_attributes)
                                        ? $item->service->group_attributes
                                        : (json_decode((string) $item->service?->group_attributes, true) ?: []);
                                    $printUnitFlag = array_key_exists('print_unit_on_report', $itemGA) ? (bool) $itemGA['print_unit_on_report'] : true;
                                    $printBioRefFlag = array_key_exists('print_biological_ref_on_report', $itemGA) ? (bool) $itemGA['print_biological_ref_on_report'] : true;

                                    $unitDisplay = $printUnitFlag ? ($val->unit ?: ($val->parameter?->unit ?: '')) : '';
                                    if (! $printBioRefFlag) {
                                        $refDisplay = '';
                                    }
                                    $rowZebra = ($idx % 2 === 0) ? 'row-even' : 'row-odd';
                                    $paramName = $val->parameter?->name ?: 'Parameter #' . $val->parameter_id;
                                @endphp

                                <tr class="param-row {{ $rowZebra }}">
                                    <td style="font-weight: normal; color: #000000;">
                                        {{ $paramName }}
                                    </td>
                                    <td>
                                        @if($isAbnormal)
                                            <span class="val-abnormal">{{ $displayVal }}</span>
                                        @else
                                            <span class="val-normal">{{ $displayVal }}</span>
                                        @endif
                                    </td>
                                    <td style="color: #1e293b;">
                                        {{ $unitDisplay }}
                                    </td>
                                    <td style="color: #1e293b;">
                                        {{ $refDisplay }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; color: #64748b; padding: 6px;">
                                        No discrete parameters recorded for this test.
                                    </td>
                                </tr>
                            @endforelse
                            @endif

                            {{-- Test Interpretation Template (Normal / Abnormal) & End of Report Marker --}}
                            @if($isLastChunk)
                                @php
                                    $renderedTplServices = [];
                                    $tplBlocks = [];

                                    // 1. Check component test templates (for group panels like Widal -> S. Typhi O)
                                    foreach ($vals->groupBy(fn($v) => $v->parameter?->service_id ?: 0) as $compSvcId => $compVals) {
                                        if (! $compSvcId) continue;
                                        $compSvc = $compVals->first()?->parameter?->service;
                                        if (! $compSvc) continue;
                                        $compIA = is_array($compSvc->input_attributes)
                                            ? $compSvc->input_attributes
                                            : (json_decode((string) $compSvc->input_attributes, true) ?: []);
                                        $isCompAbn = $compVals->contains(fn($v) => in_array($v->flag, ['H', 'HH', 'L', 'LL', 'A'], true));
                                        $cTpl = $isCompAbn
                                            ? ($compIA['template']['abnormal'] ?? '')
                                            : ($compIA['template']['normal'] ?? '');
                                        if (trim(strip_tags((string) $cTpl)) !== '') {
                                            $renderedTplServices[] = (int) $compSvcId;
                                            $tplBlocks[] = [
                                                'label' => ($compSvcId !== (int) $item->service_id) ? $compSvc->service : null,
                                                'html' => (strip_tags((string) $cTpl) === (string) $cTpl) ? nl2br(e((string) $cTpl)) : (string) $cTpl,
                                            ];
                                        }
                                    }

                                    // 2. Also check the parent/single item service itself if not already rendered
                                    if ($item->service && ! in_array((int) $item->service_id, $renderedTplServices, true)) {
                                        $srvIA = is_array($item->service->input_attributes)
                                            ? $item->service->input_attributes
                                            : (json_decode((string) $item->service->input_attributes, true) ?: []);
                                        $anyAbnormalInTest = $vals->contains(fn($v) => in_array($v->flag, ['H', 'HH', 'L', 'LL', 'A'], true));
                                        $tplText = $anyAbnormalInTest
                                            ? ($srvIA['template']['abnormal'] ?? '')
                                            : ($srvIA['template']['normal'] ?? '');
                                        if (trim(strip_tags((string) $tplText)) !== '') {
                                            $tplBlocks[] = [
                                                'label' => null,
                                                'html' => (strip_tags((string) $tplText) === (string) $tplText) ? nl2br(e((string) $tplText)) : (string) $tplText,
                                            ];
                                        }
                                    }
                                @endphp
                                @if(!empty($tplBlocks))
                                    <tr>
                                        <td colspan="4" style="padding: 5px 6px; font-size: 8.5pt; color: #334155; background: #f8fafc; border-top: 1px dashed #cbd5e1;">
                                            @foreach($tplBlocks as $tb)
                                                <div style="{{ !$loop->last ? 'margin-bottom: 3px;' : '' }}">
                                                    @if($tb['label'])
                                                        <strong style="color: #0f172a;">{{ $tb['label'] }}:</strong>
                                                    @endif
                                                    {!! $tb['html'] !!}
                                                </div>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endif
                                <tr class="test-end-row" style="page-break-inside: avoid;">
                                    <td colspan="4" style="text-align: center; border: none !important; padding: 4px 0 6px 0 !important; background: transparent !important;">
                                        <div class="test-end-divider">
                                            *** End of Report ***
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>

                @php
                    $isLastPage = ($pageIndex === count($pages) - 1);
                    $showSignatureThisPage = $isApproved && (
                        ($signaturePageTarget ?? 'all_pages') === 'last_page_only' ? $isLastPage : true
                    );
                @endphp

                {{-- If signature option is "After End of Report", display signature block here inline on each page after results --}}
                @if($signaturePosition === 'after_report' && $showSignatureThisPage)
                    <div class="signature-inline-wrap" style="width: 100%; margin-top: 12px; margin-bottom: 8px; page-break-inside: avoid;">
                        @include('lab.reports.templates.partials.signature_block', [
                            'labSetting' => $labSetting,
                            'printWithSignature' => $printWithSignature,
                            'technicianSignUri' => $technicianSignUri,
                            'pathologistSignUri' => $pathologistSignUri,
                            'signatureLayout' => $signatureLayout,
                            'sigHeight' => $sigHeight,
                            'techLabel' => $techLabel,
                            'pathLabel' => $pathLabel,
                            'sigSpaceTop' => $sigSpaceTop,
                            'sigSpaceBottom' => $sigSpaceBottom,
                            'sigSpaceLeft' => $sigSpaceLeft,
                            'sigSpaceRight' => $sigSpaceRight,
                        ])
                    </div>
                @endif

                {{-- Bottom Container: Signatures, Lab Footer, and Disclaimer (COMMON IN ALL PAGES) --}}
                <div class="report-bottom-block">
                    {{-- Signatures Block (Technician on Left, Pathologist on Right) - Approved Reports Only (Bottom of page mode) --}}
                    @if($signaturePosition === 'bottom_of_page' && $showSignatureThisPage)
                        @include('lab.reports.templates.partials.signature_block', [
                            'labSetting' => $labSetting,
                            'printWithSignature' => $printWithSignature,
                            'technicianSignUri' => $technicianSignUri,
                            'pathologistSignUri' => $pathologistSignUri,
                            'signatureLayout' => $signatureLayout,
                            'sigHeight' => $sigHeight,
                            'techLabel' => $techLabel,
                            'pathLabel' => $pathLabel,
                            'sigSpaceTop' => $sigSpaceTop,
                            'sigSpaceBottom' => $sigSpaceBottom,
                            'sigSpaceLeft' => $sigSpaceLeft,
                            'sigSpaceRight' => $sigSpaceRight,
                        ])
                    @endif

                    {{-- Lab Footer (Letterhead Graphic Banner or Computerized Lab Footer) --}}
                    @if($withLetterhead)
                        @if($labSetting->use_letterhead_image && $footerImageUri)
                            <div class="report-footer-graphic" style="width: 100%; margin-top: 4px; text-align: center; page-break-inside: avoid;">
                                <img src="{{ $footerImageUri }}" alt="Footer Letterhead" style="width: 100%; max-height: {{ $labSetting->footer_height ?? 60 }}px;">
                            </div>
                        @else
                            <div class="report-footer-computerized" style="width: 100%; margin-top: 8px; padding-top: 4px; border-top: 1.5px solid #0f172a; page-break-inside: avoid;">
                                <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt; color: #334155;">
                                    <tr>
                                        <td style="width: 65%; vertical-align: top; text-align: left; padding: 0;">
                                            <div style="font-size: 8.5pt; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.3px;">
                                                {{ strtoupper($labName) }}
                                            </div>
                                            <div style="color: #475569; margin-top: 1px; font-size: 7.5pt;">
                                                @if($labAddress){{ $labAddress }}@endif
                                                @if($labAddress && ($labPhone || $labSetting->phone_alt)) &nbsp;•&nbsp; @endif
                                                @if($labPhone)Phone: {{ $labPhone }}@if($labSetting->phone_alt) / {{ $labSetting->phone_alt }}@endif @endif
                                            </div>
                                            <div style="color: #64748b; font-size: 7pt; margin-top: 1px;">
                                                @if($labSetting->email)Email: {{ $labSetting->email }} &nbsp;•&nbsp; @endif
                                                @if($labSetting->website)Web: {{ $labSetting->website }} &nbsp;•&nbsp; @endif
                                                @if($labGst)GSTIN: {{ $labGst }}@endif
                                                @if($labGst && $labSetting->reg_number) &nbsp;•&nbsp; @endif
                                                @if($labSetting->reg_number)Reg: {{ $labSetting->reg_number }}@endif
                                            </div>
                                        </td>
                                        <td style="width: 35%; vertical-align: top; text-align: right; padding: 0;">
                                            <div style="font-size: 7pt; color: #475569; text-transform: uppercase; letter-spacing: 0.3px; font-weight: 600;">
                                                {{ $labAccreditation }}
                                            </div>
                                            <div style="font-size: 6.5pt; color: #94a3b8; margin-top: 2px;">
                                                {{ $isApproved ? 'Electronically Authenticated Diagnostic Report' : 'Draft / Interim Report • Signatures Pending Approval' }}
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        @endif
                    @endif

                    {{-- Medico-Legal Disclaimer --}}
                    @if($labSetting->report_disclaimer)
                        <div class="report-disclaimer" style="margin-top: 2px; font-size: 7pt; color: #64748b; text-align: center; letter-spacing: 0.3px; page-break-inside: avoid;">
                            {{ $labSetting->report_disclaimer }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Page break: pushes the NEXT report to the NEXT page (no break after the last page) --}}
            @if(! $loop->last)
                <div class="page-break"></div>
            @endif
        @endforeach
    @endif

</body>
</html>
