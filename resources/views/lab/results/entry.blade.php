@extends('lab.layouts.app')

@section('title', 'Result Entry #' . $order->accession_no . ' | ')
@section('context', 'results')

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════ */
    /* PATIENT SUMMARY BANNER                                         */
    /* ══════════════════════════════════════════════════════════════ */
    .patient-summary-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        padding: 10px 14px;
        margin-bottom: 12px;
    }

    .patient-avatar-badge {
        width: 38px;
        height: 38px;
        background: #0284c7;
        color: #ffffff;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }

    .info-pill {
        display: inline-flex;
        align-items: center;
        font-size: 11.5px;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 2px 8px;
        border-radius: 4px;
        white-space: nowrap;
    }

    .info-pill strong {
        color: #1e293b;
        margin-left: 3px;
    }

    /* ══════════════════════════════════════════════════════════════ */
    /* WORKSPACE 3-COLUMN GRID LAYOUT                                 */
    /* ══════════════════════════════════════════════════════════════ */
    .entry-workspace-grid {
        display: grid;
        grid-template-columns: 240px minmax(0, 1fr) 250px;
        gap: 12px;
        align-items: start;
        margin-bottom: 60px; /* room for sticky bottom action bar */
    }

    @media (max-width: 1200px) {
        .entry-workspace-grid {
            grid-template-columns: 220px minmax(0, 1fr);
        }
        .entry-context-sidebar {
            display: none;
        }
    }

    @media (max-width: 768px) {
        .entry-workspace-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Left Test Navigator Sidebar */
    .test-navigator-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        overflow: hidden;
        position: sticky;
        top: 60px;
    }

    .test-navigator-header {
        background: #252f4a;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        padding: 8px 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .test-nav-link {
        display: flex;
        align-items: center;
        width: 100%;
        text-align: left;
        background: #ffffff;
        border: none;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 10px;
        font-size: 11.5px;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
        gap: 8px;
    }

    .test-nav-link:hover {
        background: #f1f5f9;
        color: #0284c7;
    }

    .test-nav-link.active {
        background: #e0f2fe;
        color: #0369a1;
        font-weight: 600;
        border-left: 3px solid #0284c7;
    }

    .test-nav-idx {
        width: 20px;
        height: 20px;
        background: #e2e8f0;
        color: #475569;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .test-nav-link.active .test-nav-idx {
        background: #0284c7;
        color: #ffffff;
    }

    /* ══════════════════════════════════════════════════════════════ */
    /* RESULT ENTRY CARDS & TABLES                                    */
    /* ══════════════════════════════════════════════════════════════ */
    .investigation-entry-card {
        background: #ffffff;
        border: 2px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        margin-bottom: 14px;
        overflow: hidden;
    }

    .investigation-card-header {
        background: #252f4a !important;
        color: #ffffff !important;
        padding: 6px 12px !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid #1e293b;
    }

    .investigation-card-title,
    .investigation-card-header h6 {
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 13.5px !important;
        letter-spacing: 0.25px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .investigation-card-title span,
    .investigation-card-title i {
        color: #ffffff !important;
    }

    .table-result-entry {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse !important;
        font-size: 11.5px;
    }

    .table-result-entry thead th {
        background: #f8fafc;
        color: #334155;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border: 1px solid #cbd5e1 !important;
        padding: 5px 8px !important;
        white-space: nowrap;
    }

    .table-result-entry tbody td {
        border: 1px solid #cbd5e1 !important;
        padding: 4px 8px !important;
        vertical-align: middle !important;
        line-height: 1.25;
    }

    .table-result-entry tbody tr:hover td {
        background-color: #f8fafc !important;
    }

    /* Subgroup Header Row */
    .subgroup-header-row td {
        background-color: #f1f5f9 !important;
        font-weight: 700;
        color: #1e293b;
        font-size: 11px;
        border-top: 1.5px solid #cbd5e1 !important;
        border-bottom: 1.5px solid #cbd5e1 !important;
        padding: 4px 8px !important;
    }

    /* Live Result Inputs */
    .param-input {
        height: 26px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        border-color: #cbd5e1 !important;
        border-radius: 4px;
        padding: 2px 6px !important;
    }

    .param-input:focus {
        border-color: #0284c7 !important;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.2) !important;
    }

    /* Print Checkbox & Excluded Row */
    .row-print-excluded {
        background-color: #f8fafc !important;
        opacity: 0.6;
    }
    .row-print-excluded .param-input {
        background-color: #f1f5f9 !important;
        color: #64748b !important;
    }
    .param-print-checkbox, .check-all-print {
        cursor: pointer;
        width: 15px;
        height: 15px;
        margin: 0 !important;
    }

    /* Flag Badges */
    .flag-badge {
        font-size: 10.5px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 10px;
        display: inline-block;
        min-width: 28px;
        text-align: center;
        line-height: 16px;
    }

    .flag-n {
        background-color: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }

    .flag-l, .flag-h, .flag-a {
        background-color: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
    }

    .flag-ll, .flag-hh {
        background-color: #fee2e2;
        color: #b91c1c;
        border: 1px solid #f87171;
        animation: pulse-critical 1.8s infinite;
    }

    @keyframes pulse-critical {
        0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
        50% { box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1); }
    }

    /* Right Context Sidebar Cards */
    .context-box-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        padding: 10px 12px;
        margin-bottom: 12px;
    }

    .context-box-header {
        font-size: 11.5px;
        font-weight: 700;
        color: #1e293b;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 5px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    /* Fixed Sticky Bottom Action Bar */
    .bottom-result-action-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: #ffffff;
        border-top: 2px solid #cbd5e1;
        padding: 8px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        z-index: 1000;
        box-shadow: 0 -2px 10px rgba(0,0,0,0.08);
    }

    /* Buttons */
    .btn-save-primary {
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important;
        border: 1px solid #0284c7 !important;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 12px;
        padding: 5px 14px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(2,132,199,0.3);
        cursor: pointer;
    }
    .btn-save-primary:hover {
        background: #0369a1 !important;
        color: #ffffff !important;
    }

    .btn-verify-success {
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%) !important;
        border: 1px solid #16a34a !important;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 12px;
        padding: 5px 16px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(22,163,74,0.3);
        cursor: pointer;
    }
    .btn-verify-success:hover {
        background: #15803d !important;
        color: #ffffff !important;
    }

    body.modal-open .flag-ll,
    body.modal-open .flag-hh {
        animation: none !important;
    }

    /* Modal Overlay (for simple custom overlays) */
    .lis-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2050;
        padding: 16px;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }
    .lis-modal-box {
        background: #ffffff;
        border-radius: 6px;
        width: 480px;
        max-width: 100%;
        margin: auto;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        overflow: hidden;
    }

    /* Admin Edit Parameter Bootstrap Modal */
    #admin-edit-param-modal .modal-dialog {
        max-width: 1120px;
        width: calc(100% - 2rem);
    }
    #admin-edit-param-modal .modal-content {
        border: 0;
        border-radius: 6px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        overflow: hidden;
    }
    #admin-edit-param-modal .modal-body {
        padding: 1rem;
    }
    /* Drag & Drop Row Reordering */
    .drag-handle-cell {
        cursor: grab;
        color: #94a3b8;
        user-select: none;
        white-space: nowrap;
    }
    .drag-handle-cell:hover {
        color: #0284c7;
    }
    .drag-handle-cell:active {
        cursor: grabbing;
    }
    tr.param-row.is-dragging {
        opacity: 0.45;
        background-color: #e0f2fe !important;
    }
    tr.param-row.drag-over-top td {
        border-top: 2px solid #0284c7 !important;
    }
    tr.param-row.drag-over-bottom td {
        border-bottom: 2px solid #0284c7 !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 py-2">

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- 1. PATIENT SUMMARY & TOP ACTION BAR                            -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    @php
        $patient = $order->patient;
        $firstSpecimen = $order->specimens->first();
        $isSTAT = $order->priority === 'stat';
        $initials = strtoupper(substr($patient?->Fname ?? 'P', 0, 1) . substr($patient?->Lname ?? '', 0, 1));
        $receiptUrl = route('lab.billing.receipt', $order->id);
        $barcodeUrl = route('lab.billing.barcode', $order->id);
        $reportUrl = route('lab.reports.view', $order->id);
    @endphp

    <div class="patient-summary-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <!-- Left: Avatar, Name & Metadata Pills -->
            <div class="d-flex align-items-center gap-3">
                <div class="patient-avatar-badge">{{ $initials ?: 'PT' }}</div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold text-dark m-0" style="font-size: 15px;">
                            {{ $patient?->full_name ?: ('Patient #'.$order->patient_id) }}
                        </h5>
                        @if($isSTAT)
                            <span class="badge bg-danger text-white py-0 px-2" style="font-size: 10px;">STAT · URGENT</span>
                        @endif
                        <span class="badge bg-info-subtle text-primary border border-primary-subtle py-0 px-2" style="font-size: 10px;">
                            {{ $order->status->label() }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
                        <span class="info-pill"><i class="uil uil-bill me-1 text-primary"></i>Bill:<strong>#{{ $order->bill?->bill_number ?: ($order->bill_id ?: $order->id) }}</strong></span>
                        <span class="info-pill"><i class="uil uil-user me-1 text-teal"></i>UHID:<strong>#{{ $patient?->uhid ?: $patient?->id ?: 'N/A' }}</strong></span>
                        @php
                            $resolvedDays = $ageInDays ?? (($patient?->age ?? 30) * 365);
                            if ($resolvedDays <= 30) {
                                $displayAgeStr = $resolvedDays . 'D';
                            } elseif ($resolvedDays < 365) {
                                $displayAgeStr = floor($resolvedDays / 30) . 'M';
                            } else {
                                $displayAgeStr = ($patient?->age ?: floor($resolvedDays / 365)) . 'Y';
                            }
                            $bracketLabel = $ageBracket['name'] ?? 'Adult';
                            $sexLabel = ucfirst($patientSex ?? ($patient?->sex ?: 'both'));
                        @endphp
                        <span class="info-pill"><i class="uil uil-calendar-alt me-1 text-secondary"></i>Age/Sex:<strong>{{ $displayAgeStr }} / {{ strtoupper($patient?->sex ?? 'M') }}</strong> <span class="badge bg-primary-subtle text-primary ms-1 py-0 px-1" style="font-size: 9.5px;">{{ $bracketLabel }}</span></span>
                        @if($patient?->mobile_no)
                            <span class="info-pill"><i class="uil uil-phone me-1 text-secondary"></i>Mobile:<strong>{{ $patient->mobile_no }}</strong></span>
                        @endif
                        <span class="info-pill"><i class="uil uil-user-md me-1 text-secondary"></i>Ref Doctor:<strong>{{ $patient?->referring_doctor ?: 'Dr. Self' }}</strong></span>
                        @if($firstSpecimen)
                            <span class="info-pill"><i class="uil uil-flask me-1 text-success"></i>Sample:<strong>{{ $firstSpecimen->barcode }} ({{ ucfirst($firstSpecimen->specimen_type) }})</strong></span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right: Action Buttons -->
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('lab.orders.index') }}" class="btn btn-sm btn-outline-secondary" style="font-size: 11.5px; height: 30px;">
                    <i class="uil uil-arrow-left me-1"></i> Lab Orders
                </a>
                <button type="button" class="btn btn-sm text-white" style="background-color: #252f4a; font-size: 11.5px; height: 30px;" onclick="printDirectPreview('{{ $receiptUrl }}')" title="Print Bill Receipt">
                    <i class="uil uil-receipt me-1"></i> Receipt
                </button>
                <button type="button" class="btn btn-sm text-white" style="background-color: #0d9488; font-size: 11.5px; height: 30px;" onclick="printDirectPreview('{{ $barcodeUrl }}')" title="Print Barcode Label">
                    <i class="uil uil-barcode me-1"></i> Barcode
                </button>
                <a href="{{ route('lab.reports.print', $order->id) }}" target="_blank" class="btn btn-sm text-white" style="background-color: #0284c7; font-size: 11.5px; height: 30px; display: inline-flex; align-items: center;" title="Generate & Print Full PDF Report">
                    <i class="uil uil-print me-1"></i> Print Report
                </a>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- 2. MAIN 3-COLUMN RESULT ENTRY WORKSPACE                        -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <div class="entry-workspace-grid">

        <!-- Column A: Left Investigations Navigator -->
        <aside class="test-navigator-card">
            <div class="test-navigator-header">
                <span><i class="uil uil-list-ul me-1"></i> Investigations</span>
                <span class="badge bg-white text-dark">{{ count($itemGrids) }}</span>
            </div>
            <div class="p-2 border-bottom">
                <input type="search" id="result-test-filter" class="form-control form-control-sm" placeholder="Filter investigations..." style="font-size: 11.5px; height: 28px;">
            </div>
            <div id="test-nav-items-list" style="max-height: 60vh; overflow-y: auto;">
                @foreach($itemGrids as $grid)
                    @php
                        $gridItem = $grid['item'];
                    @endphp
                    <button type="button" class="test-nav-link {{ $loop->first ? 'active' : '' }}" data-target="result-item-{{ $gridItem->id }}">
                        <span class="test-nav-idx">{{ $loop->iteration }}</span>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="text-truncate fw-semibold">{{ $gridItem->service?->service ?: 'Test #'.$gridItem->service_id }}</div>
                            <small class="text-muted" style="font-size: 10.5px;">{{ count($grid['parameters']) }} parameters · {{ $gridItem->status->label() }}</small>
                        </div>
                    </button>
                @endforeach
            </div>
        </aside>

        <!-- Column B: Center Result Entry Grids -->
        <div class="entry-center-workspace" id="result-grids">
            @forelse($itemGrids as $grid)
                @php
                    $item = $grid['item'];
                    $params = $grid['parameters'];
                    $service = $item->service;
                @endphp
                <div class="investigation-entry-card item-card" id="result-item-{{ $item->id }}" data-item-id="{{ $item->id }}" data-version="{{ $item->row_version }}">
                    <!-- Card Header -->
                    <div class="investigation-card-header">
                        <h6 class="investigation-card-title text-white">
                            <i class="uil uil-flask text-white me-1"></i>
                            <span class="text-white fw-bold">{{ $service?->service ?: 'Investigation #'.$item->service_id }}</span>
                            @if($grid['is_group'])
                                <span class="badge bg-primary text-white py-0 px-2" style="font-size: 9.5px; letter-spacing: 0.3px;">Group Panel</span>
                            @endif
                            @if($service?->short_code)
                                <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white-50 py-0 px-2" style="font-size: 10px;">{{ $service->short_code }}</span>
                            @endif
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-white text-dark item-status-badge shadow-sm" style="font-size: 10px; font-weight: 600;">
                                v{{ $item->row_version }} · {{ $item->status->label() }}
                            </span>
                            <button type="button" class="btn btn-sm btn-light text-primary btn-save-single-item py-0 px-2 fw-semibold shadow-sm" data-item-id="{{ $item->id }}" title="Save only this test" style="font-size: 11px; height: 26px;">
                                <i class="uil uil-save me-1"></i> Save Test
                            </button>
                            <a href="{{ route('lab.reports.print', $order->id) }}?item_id={{ $item->id }}" target="_blank" class="btn btn-sm btn-light text-secondary py-0 px-2 fw-semibold shadow-sm" title="Generate & Print PDF for this test" style="font-size: 11px; height: 26px; display: inline-flex; align-items: center;">
                                <i class="uil uil-print me-1"></i> Print Test
                            </a>
                        </div>
                    </div>

                    @php
                        $allChecked = collect($grid['parameters'])->every(function($pData) {
                            return $pData['existing'] ? (bool) ($pData['existing']->include_in_print ?? true) : true;
                        });
                    @endphp
                    <!-- Parameter Entry Table with Crisp Borders -->
                    <div class="table-responsive">
                        <table class="table-result-entry">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 48px;" title="Drag row to reorder (updates Test Master & Print order)">#</th>
                                    <th class="text-center" style="width: 44px;" title="Include parameter in print report">
                                        <input type="checkbox" class="form-check-input check-all-print" {{ $allChecked ? 'checked' : '' }} title="Select / Unselect all for print">
                                    </th>
                                    <th style="min-width: 200px;">Investigation / Parameter</th>
                                    <th style="width: 150px;">Result Value</th>
                                    <th style="width: 70px;">Unit</th>
                                    <th style="min-width: 170px;">Biological Reference Range</th>
                                    <th class="text-center" style="width: 55px;">Flag</th>
                                    <th class="text-center" style="width: 75px;">Status</th>
                                    @if(!empty($isAdmin))
                                        <th class="text-center" style="width: 74px;">Admin</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @php $globalIdx = 1; @endphp
                                @foreach($grid['sections'] as $sec)
                                    {{-- Only show subgroup header if this section contains multiple parameters --}}
                                    @if(count($sec['parameters']) > 1)
                                        <tr class="subgroup-header-row" data-component-service-id="{{ $sec['component_service']->id }}">
                                            <td colspan="{{ !empty($isAdmin) ? 9 : 8 }}">
                                                <i class="uil uil-layer-group text-primary me-1"></i>
                                                <strong>{{ $sec['component_service']->service }}</strong>
                                                @if($sec['component_service']->short_code)
                                                    <span class="text-muted fw-normal" style="font-size: 10.5px;">({{ $sec['component_service']->short_code }})</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif

                                    @foreach($sec['parameters'] as $pData)
                                        @php
                                            $p = $pData['parameter'];
                                            $existing = $pData['existing'];
                                            $range = $pData['range'];
                                            $currentVal = $existing ? $existing->display_value : '';
                                            $currentFlag = $existing ? $existing->flag : 'N';
                                            $isPrintChecked = $existing ? (bool) ($existing->include_in_print ?? true) : true;
                                            $options = $p->options ?: ($sec['component_service']->input_attributes['options'] ?? []);
                                            $optionsState = $p->options_state ?: ($sec['component_service']->input_attributes['options_state'] ?? []);
                                            $compAttrs = is_array($sec['component_service']->input_attributes) ? $sec['component_service']->input_attributes : (json_decode((string) $sec['component_service']->input_attributes, true) ?: []);
                                            $inputEl = $compAttrs['input_element'] ?? (!empty($options) ? 'select' : 'input');
                                            $minLimit = $compAttrs['input_min_range'] ?? '';
                                            $maxLimit = $compAttrs['input_max_range'] ?? '';
                                            if (! $existing && $currentVal === '') {
                                                $currentVal = !empty($options) ? ($compAttrs['default_select_value'] ?? '') : ($compAttrs['default_value'] ?? '');
                                            }
                                            $compShort = trim($sec['component_service']->short_code ?? '');
                                            $compName = trim($sec['component_service']->service ?? '');
                                        @endphp
                                        <tr data-param-id="{{ $p->id }}"
                                            draggable="true"
                                            class="param-row {{ $isPrintChecked ? '' : 'row-print-excluded' }}"
                                            data-component-service-id="{{ $sec['component_service']->id }}"
                                            data-component-name="{{ $sec['component_service']->service }}"
                                            data-group-name="{{ $service?->service ?: 'this group' }}"
                                            data-param-name="{{ $p->name }}"
                                            data-input-type="{{ !empty($options) ? 'options' : $p->input_type }}"
                                            data-input-element="{{ $inputEl }}"
                                            data-default-value="{{ $compAttrs['default_value'] ?? '' }}"
                                            data-default-select-value="{{ $compAttrs['default_select_value'] ?? '' }}"
                                            data-min-limit="{{ $minLimit }}"
                                            data-max-limit="{{ $maxLimit }}"
                                            data-bio-ref-type="{{ $compAttrs['biological_reference_type'] ?? 'within_range' }}"
                                            data-template-normal="{{ $compAttrs['template']['normal'] ?? '' }}"
                                            data-template-abnormal="{{ $compAttrs['template']['abnormal'] ?? '' }}"
                                            data-options='@json($options)'
                                            data-options-state='@json($optionsState)'
                                            data-master-url="{{ route('lab.masters.tests.edit', $sec['component_service']->id) }}"
                                            data-unit="{{ $p->unit ?? '' }}"
                                            data-text-range="{{ $range['text_range'] ?? '' }}"
                                            data-low="{{ $range['low'] ?? '' }}"
                                            data-high="{{ $range['high'] ?? '' }}"
                                            data-crit-low="{{ $range['critical_low'] ?? '' }}"
                                            data-crit-high="{{ $range['critical_high'] ?? '' }}"
                                            data-all-ranges='@json($p->referenceRanges)'
                                            data-formula="{{ $p->formula ?? '' }}"
                                            data-decimals="{{ $p->decimal_places ?? 2 }}">
                                            
                                            <!-- Drag Handle & S.N. -->
                                            <td class="text-center text-muted fw-bold drag-handle-cell" title="Drag to reorder row (saves to Test Master & Print)">
                                                <i class="uil uil-draggabledots me-0" style="font-size: 13px; vertical-align: middle;"></i><span class="param-sn-cell">{{ $globalIdx++ }}</span>
                                            </td>

                                            <!-- Print Checkbox (default checked) -->
                                            <td class="text-center align-middle">
                                                <input type="checkbox"
                                                       class="form-check-input param-print-checkbox"
                                                       data-param-id="{{ $p->id }}"
                                                       {{ $isPrintChecked ? 'checked' : '' }}
                                                       title="Include parameter in printed report">
                                            </td>

                                            <!-- Parameter Name -->
                                            <td>
                                                <span class="fw-semibold text-dark">{{ $p->name }}</span>
                                                @if($compShort !== '' && strcasecmp($compShort, $p->name) !== 0 && strcasecmp($compShort, $p->short_code ?? '') !== 0)
                                                    <span class="text-muted fw-normal" style="font-size: 10.5px;">({{ $compShort }})</span>
                                                @elseif($compName !== '' && strcasecmp($compName, $p->name) !== 0 && count($sec['parameters']) === 1)
                                                    <span class="text-muted fw-normal" style="font-size: 10.5px;">({{ $compName }})</span>
                                                @endif
                                                @if($p->formula)
                                                    <span class="badge bg-secondary-subtle text-secondary border py-0 px-1 ms-1" title="Computed Formula: {{ $p->formula }}">fx</span>
                                                @endif
                                                @if($sec['component_service']->method)
                                                    <div class="text-muted" style="font-size: 10px;">{{ $sec['component_service']->method }}</div>
                                                @elseif($p->method)
                                                    <div class="text-muted" style="font-size: 10px;">{{ $p->method }}</div>
                                                @endif
                                            </td>

                                            <!-- Result Value Input -->
                                            <td class="param-value-cell">
                                                @if(!empty($options))
                                                    <select class="form-select param-input" data-param-id="{{ $p->id }}" data-short-code="{{ $p->short_code }}" data-param-name="{{ $p->name }}" data-options-state='@json($optionsState)' aria-label="{{ $p->name }}">
                                                        <option value="">-- Select --</option>
                                                        @foreach($options as $opt)
                                                            <option value="{{ $opt }}" {{ (string)$currentVal === (string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                @elseif($inputEl === 'textarea')
                                                    <textarea rows="2"
                                                              class="form-control param-input"
                                                              data-param-id="{{ $p->id }}"
                                                              data-short-code="{{ $p->short_code }}"
                                                              data-param-name="{{ $p->name }}"
                                                              placeholder="Enter notes / description..."
                                                              aria-label="{{ $p->name }}">{{ $currentVal }}</textarea>
                                                @else
                                                    <input type="{{ $p->input_type === 'numeric' ? 'number' : 'text' }}"
                                                           step="any"
                                                           @if($p->input_type === 'numeric' && $minLimit !== '') min="{{ $minLimit }}" @endif
                                                           @if($p->input_type === 'numeric' && $maxLimit !== '') max="{{ $maxLimit }}" @endif
                                                           class="form-control param-input {{ $p->formula ? 'formula-target' : '' }}"
                                                           data-param-id="{{ $p->id }}"
                                                           data-short-code="{{ $p->short_code }}"
                                                           data-param-name="{{ $p->name }}"
                                                           value="{{ $currentVal }}"
                                                           placeholder="{{ $p->formula ? 'Auto (fx)' : 'Enter value...' }}"
                                                           aria-label="{{ $p->name }}">
                                                @endif
                                            </td>

                                            <!-- Unit -->
                                            <td class="text-muted fw-medium param-unit-cell">{{ $p->unit ?: '-' }}</td>

                                            <!-- Biological Reference Range -->
                                            <td class="param-range-cell">
                                                <span class="text-dark param-range-text">{{ $range['text_range'] ?: ($range['low'] !== null && $range['high'] !== null ? $range['low'] . ' - ' . $range['high'] : 'N/A') }}</span>
                                                @if($range['critical_low'] !== null || $range['critical_high'] !== null)
                                                    <div class="text-danger fw-semibold param-panic-text" style="font-size: 10px;">
                                                        Panic: &lt; {{ $range['critical_low'] ?? '-' }} or &gt; {{ $range['critical_high'] ?? '-' }}
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- Flag Badge -->
                                            <td class="text-center">
                                                <span class="flag-badge flag-{{ strtolower($currentFlag) }}">{{ $currentFlag }}</span>
                                            </td>

                                            <!-- Status / Ack -->
                                            <td class="text-center param-status-cell">
                                                @if(in_array($currentFlag, ['LL', 'HH'], true))
                                                    @if($existing && $existing->criticalAcknowledgement)
                                                        <span class="badge bg-success-subtle text-success border border-success py-0 px-1" title="Informed: {{ $existing->criticalAcknowledgement->informed_person }}">
                                                            Acked
                                                        </span>
                                                    @else
                                                        <button type="button" class="btn btn-danger btn-xs btn-ack-critical py-0 px-2" data-value-id="{{ $existing?->id }}" style="font-size: 10px; height: 22px;">
                                                            Ack !
                                                        </button>
                                                    @endif
                                                @elseif($currentFlag === 'A')
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">Abnormal</span>
                                                @elseif($currentFlag === 'L')
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">Low</span>
                                                @elseif($currentFlag === 'H')
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">High</span>
                                                @else
                                                    <span class="text-muted" style="font-size: 11px;">Normal</span>
                                                @endif
                                            </td>

                                            @if(!empty($isAdmin))
                                                <!-- Admin Actions: Edit Unit/Range & Remove Test from Group -->
                                                <td class="text-center text-nowrap">
                                                    <button type="button"
                                                            class="btn btn-outline-primary btn-xs btn-admin-edit-param py-0 px-1 {{ $grid['is_group'] ? 'me-1' : '' }}"
                                                            data-param-id="{{ $p->id }}"
                                                            title="Edit Unit & Biological Reference Range"
                                                            style="font-size: 11px; height: 22px;">
                                                        <i class="uil uil-edit"></i>
                                                    </button>
                                                    @if($grid['is_group'])
                                                        <button type="button"
                                                                class="btn btn-outline-danger btn-xs btn-admin-remove-param py-0 px-1"
                                                                data-param-id="{{ $p->id }}"
                                                                title="Remove Test from {{ $service?->service ?: 'Group' }}"
                                                                style="font-size: 11px; height: 22px;">
                                                            <i class="uil uil-trash-alt"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="card border-0 shadow-sm p-4 text-center text-muted">
                    <i class="uil uil-folder-open font-size-24 d-block mb-2"></i>
                    No investigations found on this order.
                </div>
            @endforelse
        </div>

        <!-- Column C: Right Specimen & Audit Sidebar -->
        <aside class="entry-context-sidebar">
            <!-- Sample Details Card -->
            <div class="context-box-card">
                <div class="context-box-header">
                    <i class="uil uil-flask text-teal"></i> Specimen & Tube
                </div>
                @forelse($order->specimens as $sp)
                    <div class="mb-2 pb-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark" style="font-size: 11.5px;">{{ $sp->barcode }}</span>
                            <span class="badge bg-teal-soft text-teal" style="font-size: 9.5px;">{{ ucfirst($sp->condition ?? 'Good') }}</span>
                        </div>
                        <div class="text-muted" style="font-size: 10.5px; margin-top: 2px;">
                            {{ ucfirst($sp->specimen_type) }} · {{ str_replace('_', ' ', $sp->container) }}
                        </div>
                        <div class="text-muted" style="font-size: 10px;">
                            Collected: {{ $sp->collected_at ? $sp->collected_at->format('d M, h:i A') : 'Pending' }}
                        </div>
                    </div>
                @empty
                    <div class="text-muted" style="font-size: 11px;">No specimen details.</div>
                @endforelse
            </div>

            <!-- Flag Legend Card -->
            <div class="context-box-card">
                <div class="context-box-header">
                    <i class="uil uil-info-circle text-primary"></i> Flags & Interpretation
                </div>
                <div class="d-flex flex-column gap-1" style="font-size: 11px;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="flag-badge flag-n">N</span>
                        <span class="text-muted">Normal (In Range)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="flag-badge flag-l">L / H</span>
                        <span class="text-muted">Abnormal (Low / High)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="flag-badge flag-ll">LL / HH</span>
                        <span class="text-danger fw-semibold">Critical Panic Value</span>
                    </div>
                </div>
            </div>

            <!-- Keyboard Shortcuts Card -->
            <div class="context-box-card">
                <div class="context-box-header">
                    <i class="uil uil-keyboard text-secondary"></i> Shortcuts
                </div>
                <div class="d-flex flex-column gap-1" style="font-size: 10.5px; color: #475569;">
                    <div class="d-flex justify-content-between">
                        <span>Next Parameter:</span>
                        <kbd class="bg-light text-dark border px-1">Enter</kbd>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Save Results:</span>
                        <kbd class="bg-light text-dark border px-1">Ctrl + S</kbd>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Save & Approve:</span>
                        <kbd class="bg-light text-dark border px-1">Ctrl + Enter</kbd>
                    </div>
                </div>
            </div>
        </aside>

    </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- 3. STICKY BOTTOM ACTION BAR                                    -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <div class="bottom-result-action-bar">
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted" style="font-size: 11.5px;">
                <i class="uil uil-info-circle text-primary me-1"></i>
                Press <kbd class="bg-light text-dark border px-1">Enter</kbd> to move to next parameter.
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btn-save-all-results" class="btn btn-save-primary">
                <i class="uil uil-save me-1"></i> Save Results <span class="badge bg-white text-dark ms-1 py-0 px-1" style="font-size: 9.5px;">Ctrl+S</span>
            </button>
            <button type="button" id="btn-verify-direct" class="btn btn-verify-success">
                <i class="uil uil-check-circle me-1"></i> Save & Approve <span class="badge bg-white text-dark ms-1 py-0 px-1" style="font-size: 9.5px;">Ctrl+Enter</span>
            </button>
        </div>
    </div>

</div>

<!-- ══════════════════════════════════════════════════════════════ -->
    <!-- CRITICAL PANIC VALUE MODAL                                     -->
    <!-- ══════════════════════════════════════════════════════════════ -->
<div id="ack-modal" class="lis-modal-overlay">
    <div class="lis-modal-box">
        <div class="p-3 bg-danger text-white d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold"><i class="uil uil-exclamation-triangle me-1"></i> Critical Panic Value Acknowledgement</h6>
            <button type="button" class="btn-close btn-close-white" onclick="$('#ack-modal').hide()"></button>
        </div>
        <div class="p-3">
            <input type="hidden" id="ack-value-id">
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size: 12px;" for="ack-person">Informed Clinician / Doctor / Nurse <span class="text-danger">*</span></label>
                <input type="text" id="ack-person" class="form-control form-control-sm" placeholder="Doctor or nurse informed...">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size: 12px;" for="ack-remarks">Remarks / Read-Back Confirmation</label>
                <textarea id="ack-remarks" class="form-control form-control-sm" style="height: 60px; resize: none;" placeholder="e.g. Critical result read-back confirmed over phone at 14:30..."></textarea>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#ack-modal').hide()">Cancel</button>
                <button type="button" id="btn-confirm-ack" class="btn btn-sm btn-danger fw-semibold">Confirm Acknowledgement</button>
            </div>
        </div>
    </div>
</div>

@if(!empty($isAdmin))
<!-- ══════════════════════════════════════════════════════════════ -->
<!-- ADMIN: EDIT PARAMETER CONFIGURATION (SYNCED WITH MASTER)       -->
<!-- ══════════════════════════════════════════════════════════════ -->
<div class="modal" id="admin-edit-param-modal" tabindex="-1" aria-labelledby="adminEditParamModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header p-3 text-white border-0" style="background: #252f4a;">
                <h6 class="modal-title m-0 fw-bold" id="adminEditParamModalLabel"><i class="uil uil-edit me-1"></i> Edit Parameter Configuration (Synced with Master)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
            <input type="hidden" id="edit-param-order-item-id">
            <input type="hidden" id="edit-param-id">
            <input type="hidden" id="edit-param-input-type" value="numeric">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                <div>
                    <div class="text-muted" style="font-size: 11px;">Parameter</div>
                    <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 13.5px;">
                        <span id="edit-param-title"></span>
                        <span class="badge bg-info-subtle text-primary border border-primary-subtle py-0 px-2" style="font-size: 10px;">
                            {{ $ageBracket['name'] ?? 'Adult' }} · {{ ucfirst($patientSex ?? 'both') }}
                        </span>
                    </div>
                </div>
                <a href="#" id="edit-param-master-link" target="_blank" class="btn btn-xs btn-outline-secondary" style="font-size: 11px;">
                    <i class="uil uil-external-link-alt me-1"></i> Full Master
                </a>
            </div>
            <div class="row g-2 mb-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label fw-semibold mb-1 d-block" style="font-size: 12px;">Test Input Type</label>
                    <div class="btn-group btn-group-sm w-100" role="group">
                        <input type="radio" class="btn-check" name="entry_input_element" id="entry-ie-input" value="input" autocomplete="off">
                        <label class="btn btn-outline-primary" for="entry-ie-input">Input</label>

                        <input type="radio" class="btn-check" name="entry_input_element" id="entry-ie-select" value="select" autocomplete="off">
                        <label class="btn btn-outline-primary" for="entry-ie-select">Select</label>

                        <input type="radio" class="btn-check" name="entry_input_element" id="entry-ie-textarea" value="textarea" autocomplete="off">
                        <label class="btn btn-outline-primary" for="entry-ie-textarea">Textarea</label>

                        <input type="radio" class="btn-check" name="entry_input_element" id="entry-ie-formula" value="formula" autocomplete="off">
                        <label class="btn btn-outline-primary" for="entry-ie-formula">Formula</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold mb-1" style="font-size: 12px;" for="edit-param-unit">Input Unit</label>
                    <div class="input-group input-group-sm">
                        <select id="edit-param-unit" class="form-select">
                            <option value="">-- Select Unit --</option>
                            @foreach(($testUnits ?? collect()) as $tu)
                                <option value="{{ $tu->unit_name }}">{{ $tu->unit_name }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="btn-entry-toggle-add-unit" class="btn btn-success fw-semibold" title="Add New Unit to Master">
                            <i class="uil uil-plus"></i> Add
                        </button>
                    </div>
                </div>
            </div>

            {{-- Inline Quick Add Unit Box --}}
            <div id="entry-quick-add-unit-box" class="p-2 mb-2 bg-light rounded border" style="display: none;">
                <div class="input-group input-group-sm">
                    <input type="text" id="entry-new-unit-name" class="form-control" placeholder="Enter new unit name (e.g. mg/dL, U/L)" maxlength="50">
                    <button type="button" id="btn-entry-save-new-unit" class="btn btn-success fw-semibold">Save Unit</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="$('#entry-quick-add-unit-box').slideUp(100)">Cancel</button>
                </div>
            </div>

            {{-- Sub-options when Test Input Type = Input (Numeric vs Text) --}}
            <div id="entry-input-sub-box" class="p-2 mb-2 bg-light rounded border" style="display: none;">
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1 d-block" style="font-size: 11.5px;">Input Type</label>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="entry_sub_input_type" id="entry-sub-numeric" value="numeric" autocomplete="off">
                            <label class="btn btn-outline-primary px-3" for="entry-sub-numeric">Numeric</label>

                            <input type="radio" class="btn-check" name="entry_sub_input_type" id="entry-sub-text" value="text" autocomplete="off">
                            <label class="btn btn-outline-primary px-3" for="entry-sub-text">Text</label>
                        </div>
                    </div>
                    <div class="col-md-8" id="entry-sub-numeric-fields">
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label fw-semibold mb-1" style="font-size: 11px;">Default Value</label>
                                <input type="text" id="edit-param-default-val" class="form-control form-control-sm" placeholder="Default">
                            </div>
                            <div class="col-8">
                                <label class="form-label fw-semibold mb-1" style="font-size: 11px;">Restrict Numeric Range (Min / Max)</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="any" id="edit-param-min-limit" class="form-control border-success" placeholder="Min.">
                                    <input type="number" step="any" id="edit-param-max-limit" class="form-control border-danger" placeholder="Max.">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Formula Box --}}
            <div id="edit-param-formula-box" class="p-2 mb-2 bg-light rounded border" style="display: none;">
                <label class="form-label fw-semibold mb-1" style="font-size: 11.5px;">Formula Expression</label>
                <input type="text" id="edit-param-formula" class="form-control form-control-sm font-monospace" placeholder="e.g. CHOL - HDL - (TRIG / 5)">
            </div>

            {{-- Dropdown Options & Result Status Table (shown when Test Input Type = Select) --}}
            <div id="edit-param-options-box" class="p-2 mb-2 bg-light rounded border" style="display: none;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-primary" style="font-size: 12px;">Dropdown Options &amp; Result Status</span>
                    <button type="button" id="btn-entry-add-option" class="btn btn-xs btn-success fw-semibold" style="font-size: 11px;">
                        <i class="uil uil-plus-circle me-1"></i> Add Option
                    </button>
                </div>
                <table class="table table-sm table-bordered bg-white mb-2" style="font-size: 11.5px;">
                    <thead class="table-light">
                        <tr>
                            <th>Option Value</th>
                            <th style="width: 170px;">Result Status</th>
                            <th style="width: 55px; text-align: center;">Remove</th>
                        </tr>
                    </thead>
                    <tbody id="entry-options-tbody"></tbody>
                </table>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white">Default Select Value</span>
                    <input type="text" id="edit-param-default-select-val" class="form-control" placeholder="Optional pre-selected option">
                </div>
            </div>

            {{-- Biological Reference Range Type --}}
            <div class="d-flex align-items-center gap-2 mb-2 p-2 rounded border" style="background: #f0fdf4; font-size: 11.5px;">
                <span class="fw-semibold text-dark">Biological Reference Range:</span>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input entry-bio-ref-radio" type="radio" name="entry_bio_ref_type" id="entry-brt-within" value="within_range" checked>
                    <label class="form-check-label" for="entry-brt-within">Within Range</label>
                </div>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input entry-bio-ref-radio" type="radio" name="entry_bio_ref_type" id="entry-brt-no-lower" value="no_lower_limit">
                    <label class="form-check-label" for="entry-brt-no-lower">No Lower Limit</label>
                </div>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input entry-bio-ref-radio" type="radio" name="entry_bio_ref_type" id="entry-brt-no-upper" value="no_upper_limit">
                    <label class="form-check-label" for="entry-brt-no-upper">No Upper Limit</label>
                </div>
            </div>

            {{-- All Age & Sex Reference Ranges Matrix (Side-by-Side: Male Left / Female Right, matching Test Master) --}}
            <div class="mb-2 border rounded bg-light p-2">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                    <div class="fw-bold text-dark" style="font-size: 11.5px;">
                        <i class="uil uil-chart-bar text-primary me-1"></i> Biological Reference Ranges &amp; Critical Panic Limits
                        <span class="badge bg-info-subtle text-primary border border-primary-subtle ms-1" style="font-size: 9.5px;">
                            Current: {{ ucfirst($patientSex ?? 'both') }} · {{ $ageBracket['name'] ?? 'Adult' }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" id="btn-entry-copy-male-to-female" class="btn btn-xs btn-outline-primary fw-semibold" style="font-size: 10.5px;" title="Copy all Male ranges to Female">
                            <i class="uil uil-copy me-1"></i> Copy Male to Female
                        </button>
                        <button type="button" id="btn-entry-copy-range-all" class="btn btn-xs btn-outline-secondary fw-semibold" style="font-size: 10.5px;" title="Copy the highlighted current patient row to all age & sex brackets">
                            <i class="uil uil-copy-alt me-1"></i> Copy Current to All
                        </button>
                    </div>
                </div>
                <div class="row g-2">
                    {{-- Left: Male Reference Ranges --}}
                    <div class="col-lg-6">
                        <div class="p-2 border rounded bg-white">
                            <h6 class="fw-bold text-primary mb-2 pb-1 border-bottom d-flex align-items-center gap-1" style="font-size: 11.5px;">
                                <span>♂ MALE REFERENCE RANGES</span>
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 10.5px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="min-width: 90px;">Age Bracket</th>
                                            <th style="width: 62px;">Norm Low</th>
                                            <th style="width: 62px;">Norm High</th>
                                            <th style="width: 62px;" class="text-danger">Panic Low</th>
                                            <th style="width: 62px;" class="text-danger">Panic High</th>
                                            <th style="min-width: 95px;">Text Range</th>
                                        </tr>
                                    </thead>
                                    <tbody id="entry-ranges-male-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Female Reference Ranges --}}
                    <div class="col-lg-6">
                        <div class="p-2 border rounded bg-white">
                            <h6 class="fw-bold text-danger mb-2 pb-1 border-bottom d-flex align-items-center gap-1" style="font-size: 11.5px;">
                                <span>♀ FEMALE REFERENCE RANGES</span>
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 10.5px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="min-width: 90px;">Age Bracket</th>
                                            <th style="width: 62px;">Norm Low</th>
                                            <th style="width: 62px;">Norm High</th>
                                            <th style="width: 62px;" class="text-danger">Panic Low</th>
                                            <th style="width: 62px;" class="text-danger">Panic High</th>
                                            <th style="min-width: 95px;">Text Range</th>
                                        </tr>
                                    </thead>
                                    <tbody id="entry-ranges-female-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="text-muted mt-1" style="font-size: 10px;">
                    Leave Text Range blank to auto-display as Norm Low - Norm High. Empty rows are ignored when saving.
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label fw-semibold mb-1" style="font-size: 11.5px;" for="edit-param-tpl-normal">Test Description for Normal Report</label>
                    <textarea id="edit-param-tpl-normal" class="form-control form-control-sm" rows="2" placeholder="Normal report note..."></textarea>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold mb-1" style="font-size: 11.5px;" for="edit-param-tpl-abnormal">Test Description for Abnormal Report</label>
                    <textarea id="edit-param-tpl-abnormal" class="form-control form-control-sm" rows="2" placeholder="Abnormal report note..."></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="btn-admin-save-param" class="btn btn-sm btn-primary fw-semibold">
                    <i class="uil uil-save me-1"></i> Save &amp; Sync Master
                </button>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- ADMIN: REMOVE TEST FROM GROUP CONFIRMATION ALERT MODAL         -->
<!-- ══════════════════════════════════════════════════════════════ -->
<div id="admin-remove-param-modal" class="lis-modal-overlay">
    <div class="lis-modal-box">
        <div class="p-3 bg-danger text-white d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold"><i class="uil uil-exclamation-triangle me-1"></i> Remove Test From Group</h6>
            <button type="button" class="btn-close btn-close-white" onclick="$('#admin-remove-param-modal').hide()"></button>
        </div>
        <div class="p-3">
            <input type="hidden" id="remove-param-order-item-id">
            <input type="hidden" id="remove-param-id">
            <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" style="font-size: 12.5px;">
                <i class="uil uil-exclamation-octagon fs-5 flex-shrink-0"></i>
                <div>
                    Are you sure you want to remove <strong id="remove-param-title"></strong> from <strong id="remove-group-title"></strong>?
                    <div class="mt-1 text-muted" style="font-size: 11.5px;">
                        The test itself will <strong>not</strong> be deleted — it will only be unlinked from this group panel and cleared from this order.
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#admin-remove-param-modal').hide()">Cancel</button>
                <button type="button" id="btn-admin-confirm-remove-param" class="btn btn-sm btn-danger fw-semibold">
                    <i class="uil uil-trash-alt me-1"></i> Yes, Remove from Group
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function($) {
    'use strict';

    // ══════════════════════════════════════════════════════════════
    // 1. Direct Browser Print Preview
    // ══════════════════════════════════════════════════════════════
    let isPrinting = false;
    window.printDirectPreview = function(url) {
        if (!url || isPrinting) return;
        isPrinting = true;

        $('#entry-print-frame').remove();
        const iframe = $('<iframe id="entry-print-frame"></iframe>').css({
            position: 'fixed', right: '0', bottom: '0', width: '0', height: '0', border: '0', visibility: 'hidden'
        });

        let hasPrinted = false;
        iframe.on('load', function() {
            if (hasPrinted) return;
            hasPrinted = true;
            const f = this;
            setTimeout(() => {
                try {
                    f.contentWindow.focus();
                    f.contentWindow.print();
                } catch(e) {
                    console.warn(e);
                } finally {
                    setTimeout(() => { isPrinting = false; }, 1000);
                }
            }, 120);
        });

        $('body').append(iframe);
        iframe.attr('src', url);
    };

    // ══════════════════════════════════════════════════════════════
    // 2. Left Navigator Switching & Search Filter
    // ══════════════════════════════════════════════════════════════
    $('.test-nav-link').on('click', function() {
        $('.test-nav-link').removeClass('active');
        $(this).addClass('active');
        const targetId = $(this).data('target');
        const targetEl = document.getElementById(targetId);
        if (targetEl) {
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            $(targetEl).find('.param-input').first().focus();
        }
    });

    $('#result-test-filter').on('input', function() {
        const q = $(this).val().toLowerCase().trim();
        $('.test-nav-link').each(function() {
            const txt = $(this).text().toLowerCase();
            $(this).toggle(txt.includes(q));
        });
    });

    // ══════════════════════════════════════════════════════════════
    // 3. Dynamic Live Flag Recalculation & Formula Triggers
    // ══════════════════════════════════════════════════════════════
    let formulaTimer;

    function updateStatusCellForFlag(tr, flag) {
        const statusCell = tr.find('.param-status-cell');
        if (!statusCell.length || statusCell.find('.btn-ack-critical').length || statusCell.text().trim() === 'Acked') {
            return;
        }
        if (flag === 'A') {
            statusCell.html('<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">Abnormal</span>');
        } else if (flag === 'L') {
            statusCell.html('<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">Low</span>');
        } else if (flag === 'H') {
            statusCell.html('<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1" style="font-size: 10px;">High</span>');
        } else if (flag === 'LL' || flag === 'HH') {
            statusCell.html('<span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0 px-1" style="font-size: 10px;">Panic</span>');
        } else {
            statusCell.html('<span class="text-muted" style="font-size: 11px;">Normal</span>');
        }
    }

    $(document).on('input change', '.param-input', function() {
        const tr = $(this).closest('tr');
        const rawText = String($(this).val() ?? '').trim();
        const isSelectOrOptions = $(this).is('select') || tr.attr('data-input-type') === 'options';
        const isPureNumber = !isSelectOrOptions && /^-?\d+(\.\d+)?$/.test(rawText);
        const val = isPureNumber ? parseFloat(rawText) : NaN;
        const low = parseFloat(tr.data('low'));
        const high = parseFloat(tr.data('high'));
        const critLow = parseFloat(tr.data('crit-low'));
        const critHigh = parseFloat(tr.data('crit-high'));
        const badge = tr.find('.flag-badge');

        if (!isPureNumber || isNaN(val)) {
            let textFlag = 'N';
            let optState = $(this).data('options-state') || tr.data('options-state');
            if (typeof optState === 'string') {
                try { optState = JSON.parse(optState); } catch (e) { optState = null; }
            }
            if (rawText !== '' && optState && typeof optState === 'object' && Object.keys(optState).length > 0) {
                const matchedKey = Object.keys(optState).find(k => k.toLowerCase() === rawText.toLowerCase());
                if (matchedKey && String(optState[matchedKey]).toLowerCase() === 'abnormal') {
                    textFlag = 'A';
                }
            } else if (['POSITIVE', 'REACTIVE', 'PRESENT', 'ABNORMAL'].includes(rawText.toUpperCase())) {
                textFlag = 'A';
            }
            badge.attr('class', 'flag-badge flag-' + textFlag.toLowerCase()).text(textFlag);
            updateStatusCellForFlag(tr, textFlag);
            return;
        }

        let flag = 'N';
        if (!isNaN(critLow) && val < critLow) {
            flag = 'LL';
        } else if (!isNaN(critHigh) && val > critHigh) {
            flag = 'HH';
        } else if (!isNaN(low) && val < low) {
            flag = 'L';
        } else if (!isNaN(high) && val > high) {
            flag = 'H';
        }

        badge.attr('class', 'flag-badge flag-' + flag.toLowerCase()).text(flag);
        updateStatusCellForFlag(tr, flag);

        // Auto-recalculate formulas if any
        clearTimeout(formulaTimer);
        formulaTimer = setTimeout(recomputeFormulas, 250);
    });

    // ══════════════════════════════════════════════════════════════
    // 4. Keyboard Navigation: Enter advances to next input
    // ══════════════════════════════════════════════════════════════
    $(document).on('keydown', '.param-input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const inputs = $('.param-input');
            const idx = inputs.index(this);
            if (idx >= 0 && idx < inputs.length - 1) {
                inputs.eq(idx + 1).focus();
            } else {
                $('#btn-save-all-results').focus();
            }
        }
    });

    // ══════════════════════════════════════════════════════════════
    // 5. Global Shortcuts (Ctrl+S, Ctrl+Enter)
    // ══════════════════════════════════════════════════════════════
    $(document).on('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            $('#btn-save-all-results').trigger('click');
        } else if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            $('#btn-verify-direct').trigger('click');
        }
    });

    // ══════════════════════════════════════════════════════════════
    // 5b. Parameter Print Checkbox & Select All Handlers
    // ══════════════════════════════════════════════════════════════
    $(document).on('change', '.check-all-print', function() {
        const isChecked = $(this).prop('checked');
        const card = $(this).closest('.item-card');
        const itemId = card.data('item-id');

        card.find('.param-print-checkbox').each(function() {
            const cb = $(this);
            if (cb.prop('checked') !== isChecked) {
                cb.prop('checked', isChecked);
                const row = cb.closest('tr');
                if (isChecked) {
                    row.removeClass('row-print-excluded');
                } else {
                    row.addClass('row-print-excluded');
                }
                $.ajax({
                    url: "{{ route('lab.results.toggle-print') }}",
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        order_item_id: itemId,
                        parameter_id: cb.data('param-id'),
                        include_in_print: isChecked ? 1 : 0
                    })
                });
            }
        });

        if (window.lisToast) {
            window.lisToast(isChecked ? 'All parameters checked for print.' : 'All parameters unchecked for print.', isChecked ? 'info' : 'warning');
        }
    });

    $(document).on('change', '.param-print-checkbox', function() {
        const cb = $(this);
        const row = cb.closest('tr');
        const isChecked = cb.is(':checked');
        const card = cb.closest('.item-card');
        const itemId = card.data('item-id');
        const paramId = cb.data('param-id');

        if (isChecked) {
            row.removeClass('row-print-excluded');
        } else {
            row.addClass('row-print-excluded');
        }

        const total = card.find('.param-print-checkbox').length;
        const checked = card.find('.param-print-checkbox:checked').length;
        card.find('.check-all-print').prop('checked', total === checked);

        $.ajax({
            url: "{{ route('lab.results.toggle-print') }}",
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                _token: $('meta[name="csrf-token"]').attr('content'),
                order_item_id: itemId,
                parameter_id: paramId,
                include_in_print: isChecked ? 1 : 0
            }),
            success: function(res) {
                if (window.lisToast) {
                    window.lisToast(res.message, isChecked ? 'info' : 'warning');
                }
            },
            error: function(xhr) {
                console.error('Error updating print preference', xhr);
            }
        });
    });

    // ══════════════════════════════════════════════════════════════
    // 6. Save Card Results Helper
    // ══════════════════════════════════════════════════════════════
    function saveCardResults(card, onSuccess, onError, onComplete) {
        const itemId = card.data('item-id');
        const version = card.data('version');

        const results = [];
        let hasAnyValue = false;
        card.find('.param-input').each(function() {
            const input = $(this);
            const val = input.val();
            const row = input.closest('tr');
            const printCheck = row.find('.param-print-checkbox');
            const isPrintChecked = printCheck.length ? printCheck.is(':checked') : true;

            if (val !== null && val !== undefined && String(val).trim() !== '') {
                hasAnyValue = true;
            }
            results.push({
                parameter_id: input.data('param-id'),
                value: val,
                include_in_print: isPrintChecked ? 1 : 0
            });
        });

        $.ajax({
            url: "{{ route('lab.results.save') }}",
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                _token: $('meta[name="csrf-token"]').attr('content'),
                order_item_id: itemId,
                row_version: version,
                results: results
            }),
            success: function(res) {
                card.data('version', res.new_version);
                if (hasAnyValue) {
                    card.find('.item-status-badge').text('v' + res.new_version + ' · Resulted');
                }
                if (res.delta_alerts && res.delta_alerts.length) {
                    res.delta_alerts.forEach(alert => {
                        if (window.lisToast) window.lisToast('Delta Alert: ' + alert, 'danger');
                    });
                }
                if (onSuccess) onSuccess(res, hasAnyValue);
            },
            error: function(xhr) {
                const err = xhr.responseJSON?.message || 'Error saving results.';
                if (window.lisToast) window.lisToast(err, 'danger');
                else alert(err);
                if (onError) onError(xhr);
            },
            complete: function() {
                if (onComplete) onComplete();
            }
        });
    }

    // Single Test Save Handler
    $(document).on('click', '.btn-save-single-item', function() {
        const btn = $(this);
        if (btn.prop('disabled')) return;
        const card = btn.closest('.item-card');
        const oldHtml = btn.html();

        btn.prop('disabled', true).html('<i class="uil uil-spinner-alt"></i> Saving...');

        saveCardResults(card, function(res, hasValue) {
            if (window.lisToast) {
                const msg = hasValue
                    ? 'Test results saved successfully!'
                    : 'Test saved (no values entered).';
                window.lisToast(msg, 'success');
            }
        }, null, function() {
            btn.prop('disabled', false).html(oldHtml);
        });
    });

    // Save All Results Handler
    $('#btn-save-all-results, #btn-verify-direct').on('click', function() {
        const btn = $(this);
        if (btn.prop('disabled')) return;

        const forward = this.id === 'btn-verify-direct';
        const buttons = $('#btn-save-all-results, #btn-verify-direct, .btn-save-single-item');
        const oldHtml = btn.html();
        const itemCards = $('.item-card');

        if (!itemCards.length) return;

        // Filter cards that have values entered or are already resulted
        const cardsToProcess = [];
        itemCards.each(function() {
            const card = $(this);
            let hasValue = false;
            card.find('.param-input').each(function() {
                if (String($(this).val() || '').trim() !== '') {
                    hasValue = true;
                }
            });
            if (hasValue || forward) {
                cardsToProcess.push(card);
            }
        });

        if (!cardsToProcess.length) {
            if (window.lisToast) {
                window.lisToast('Please enter results for at least one test before saving.', 'warning');
            }
            return;
        }

        buttons.prop('disabled', true);
        btn.html(forward ? '<i class="uil uil-spinner-alt"></i> Saving & Approving...' : '<i class="uil uil-spinner-alt"></i> Saving...');

        let errorOccurred = false;
        let completedCards = 0;

        cardsToProcess.forEach(function(card) {
            saveCardResults(card, function(res) {
                // Individual success
            }, function() {
                errorOccurred = true;
            }, function() {
                completedCards++;
                if (completedCards !== cardsToProcess.length) return;

                if (errorOccurred) {
                    buttons.prop('disabled', false);
                    btn.html(oldHtml);
                    return;
                }

                if (forward) {
                    btn.html('<i class="uil uil-spinner-alt"></i> Approving...');
                    $.ajax({
                        url: "{{ route('lab.orders.approve') }}",
                        type: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            order_id: {{ $order->id }}
                        }),
                        success: function(approveRes) {
                            buttons.prop('disabled', false);
                            btn.html(oldHtml);
                            if (window.lisToast) {
                                window.lisToast(approveRes.message || 'Results saved and report approved successfully!', 'success');
                            }
                            setTimeout(() => {
                                window.location.reload();
                            }, 600);
                        },
                        error: function(xhr) {
                            buttons.prop('disabled', false);
                            btn.html(oldHtml);
                            let msg = 'Results were saved, but report approval failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            if (window.lisToast) {
                                window.lisToast(msg, 'danger');
                            } else {
                                alert(msg);
                            }
                        }
                    });
                } else {
                    buttons.prop('disabled', false);
                    btn.html(oldHtml);
                    if (window.lisToast) {
                        window.lisToast('Results saved successfully!', 'success');
                    }
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            });
        });
    });

    // ══════════════════════════════════════════════════════════════
    // 7. Critical Panic Value Acknowledgement
    // ══════════════════════════════════════════════════════════════
    $(document).on('click', '.btn-ack-critical', function() {
        const valId = $(this).data('value-id');
        if (!valId) {
            if (window.lisToast) window.lisToast('Please save results first before acknowledging.', 'danger');
            else alert('Please save results first.');
            return;
        }
        $('#ack-value-id').val(valId);
        $('#ack-person').val('');
        $('#ack-remarks').val('');
        $('#ack-modal').css('display', 'flex');
        $('#ack-person').focus();
    });

    $('#btn-confirm-ack').on('click', function() {
        const valId = $('#ack-value-id').val();
        const person = $('#ack-person').val().trim();
        const remarks = $('#ack-remarks').val().trim();

        if (!person) {
            if (window.lisToast) window.lisToast('Please enter the name of the informed clinician.', 'danger');
            else alert('Please enter clinician name.');
            return;
        }

        $.post("{{ route('lab.results.ack-critical') }}", {
            _token: $('meta[name="csrf-token"]').attr('content'),
            result_value_id: valId,
            informed_person: person,
            remarks: remarks
        }, function(res) {
            if (window.lisToast) window.lisToast('Critical acknowledgement recorded successfully.', 'success');
            $('#ack-modal').hide();
            setTimeout(() => window.location.reload(), 300);
        }).fail(function(xhr) {
            const err = xhr.responseJSON?.message || 'Failed to acknowledge.';
            if (window.lisToast) window.lisToast(err, 'danger');
            else alert(err);
        });
    });

    // ══════════════════════════════════════════════════════════════
    // 8. Live Formulas Evaluation
    // ══════════════════════════════════════════════════════════════
    function recomputeFormulas() {
        const variables = {};
        $('.param-input').each(function() {
            const input = $(this);
            const pid = input.data('param-id');
            const code = input.data('short-code');
            const name = input.data('param-name');
            const val = parseFloat(input.val());

            if (!isNaN(val)) {
                variables['param_' + pid] = val;
                variables['p' + pid] = val;
                if (code) {
                    variables[code] = val;
                    variables[String(code).toLowerCase()] = val;
                    variables[String(code).toUpperCase()] = val;
                }
                if (name) {
                    const cleanName = String(name).replace(/[^a-zA-Z0-9_]/g, '_');
                    variables[cleanName] = val;
                    variables[cleanName.toLowerCase()] = val;
                    variables[cleanName.toUpperCase()] = val;
                }
            }
        });

        $('tr[data-formula!=""]').each(function() {
            const tr = $(this);
            const formula = tr.data('formula');
            const targetInput = tr.find('.formula-target');
            if (formula && targetInput.length) {
                $.ajax({
                    url: "{{ route('lab.api.results.formula-preview') }}",
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        formula: formula,
                        variables: variables,
                        decimals: tr.data('decimals') ?? 2
                    }),
                    success: function(res) {
                        if (res.computed_value !== null && String(targetInput.val()) !== String(res.computed_value)) {
                            targetInput.val(res.computed_value);
                            targetInput.trigger('change');
                            const tCode = targetInput.data('short-code');
                            const tPid = targetInput.data('param-id');
                            const numVal = parseFloat(res.computed_value);
                            if (!isNaN(numVal)) {
                                variables['param_' + tPid] = numVal;
                                variables['p' + tPid] = numVal;
                                if (tCode) {
                                    variables[tCode] = numVal;
                                    variables[String(tCode).toLowerCase()] = numVal;
                                    variables[String(tCode).toUpperCase()] = numVal;
                                }
                            }
                        }
                    }
                });
            }
        });
    }

    // Trigger initial calculation if values are present on load
    setTimeout(recomputeFormulas, 300);

    @if(!empty($isAdmin))
    // ══════════════════════════════════════════════════════════════
    // 9. Admin-Only: Edit Parameter Configuration (Synced with Master)
    // ══════════════════════════════════════════════════════════════
    let activeAdminRow = null;

    function renderEntryOptionsTable(opts, optState) {
        const tbody = $('#entry-options-tbody').empty();
        const list = Array.isArray(opts) ? opts : [];
        const stateMap = (optState && typeof optState === 'object') ? optState : {};
        list.forEach(val => {
            const st = String(stateMap[val] || 'normal').toLowerCase() === 'abnormal' ? 'abnormal' : 'normal';
            const safeVal = $('<div>').text(val).html();
            tbody.append(`
                <tr class="entry-opt-row">
                    <td><input type="text" class="form-control form-control-sm entry-opt-val" value="${safeVal}" placeholder="e.g. 1/20"></td>
                    <td>
                        <select class="form-select form-select-sm entry-opt-state">
                            <option value="normal" ${st !== 'abnormal' ? 'selected' : ''}>Normal (N)</option>
                            <option value="abnormal" ${st === 'abnormal' ? 'selected' : ''}>Abnormal / Positive (A)</option>
                        </select>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-entry-remove-opt py-0 px-1" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                    </td>
                </tr>
            `);
        });
    }

    function syncEntryInputTypeUI(animate = true) {
        const ie = $('input[name="entry_input_element"]:checked').val() || 'input';
        const sub = $('input[name="entry_sub_input_type"]:checked').val() || 'numeric';

        const toggleEl = (selector, show) => {
            const el = $(selector).stop(true, true);
            if (!animate) {
                show ? el.show() : el.hide();
            } else {
                show ? el.slideDown(100) : el.slideUp(100);
            }
        };

        if (ie === 'input') {
            toggleEl('#entry-input-sub-box', true);
            toggleEl('#edit-param-options-box', false);
            toggleEl('#edit-param-formula-box', false);
            if (sub === 'text') {
                $('#entry-sub-numeric-fields').hide();
                $('#edit-param-input-type').val('text');
            } else {
                $('#entry-sub-numeric-fields').show();
                $('#edit-param-input-type').val('numeric');
            }
        } else if (ie === 'select') {
            toggleEl('#entry-input-sub-box', false);
            toggleEl('#edit-param-options-box', true);
            toggleEl('#edit-param-formula-box', false);
            $('#edit-param-input-type').val('options');
        } else if (ie === 'textarea') {
            toggleEl('#entry-input-sub-box', false);
            toggleEl('#edit-param-options-box', false);
            toggleEl('#edit-param-formula-box', false);
            $('#edit-param-input-type').val('text');
        } else if (ie === 'formula') {
            toggleEl('#entry-input-sub-box', false);
            toggleEl('#edit-param-options-box', false);
            toggleEl('#edit-param-formula-box', true);
            $('#edit-param-input-type').val('formula');
        }
    }

    $('input[name="entry_input_element"], input[name="entry_sub_input_type"]').on('change', function() {
        syncEntryInputTypeUI(true);
    });

    function getAdminEditParamModal() {
        const el = document.getElementById('admin-edit-param-modal');
        if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
        return bootstrap.Modal.getOrCreateInstance(el);
    }

    function applyEntryBioRefType(refType) {
        $('.entry-rg-low, .entry-rg-crit-low, .entry-rg-high, .entry-rg-crit-high')
            .prop('readonly', false)
            .css('opacity', '1');
        if (refType === 'no_lower_limit') {
            $('.entry-rg-low, .entry-rg-crit-low').val('').prop('readonly', true).css('opacity', '0.5');
        } else if (refType === 'no_upper_limit') {
            $('.entry-rg-high, .entry-rg-crit-high').val('').prop('readonly', true).css('opacity', '0.5');
        }
    }
    $('.entry-bio-ref-radio').on('change', function() {
        applyEntryBioRefType($(this).val());
    });

    $('#btn-entry-toggle-add-unit').on('click', function() {
        $('#entry-new-unit-name').val('');
        $('#entry-quick-add-unit-box').slideToggle(100, function() {
            if ($(this).is(':visible')) $('#entry-new-unit-name').focus();
        });
    });

    $('#btn-entry-save-new-unit').on('click', function() {
        const uName = $('#entry-new-unit-name').val().trim();
        if (!uName) {
            alert('Please enter a unit name.');
            return;
        }
        const btn = $(this);
        btn.prop('disabled', true).text('Saving...');
        $.post("{{ route('lab.masters.units.store') }}", {
            _token: $('meta[name="csrf-token"]').attr('content'),
            unit_name: uName
        }).done(function(res) {
            if (res.success && res.unit) {
                const name = res.unit.unit_name;
                const sel = $('#edit-param-unit');
                if (sel.find('option').filter((_, o) => o.value.toLowerCase() === name.toLowerCase()).length === 0) {
                    sel.append($('<option>', { value: name, text: name }));
                }
                sel.val(name);
                $('#entry-quick-add-unit-box').slideUp(100);
                if (window.lisToast) window.lisToast(res.message || 'Unit added.', 'success');
            }
        }).fail(function(xhr) {
            alert(xhr.responseJSON?.message || 'Failed to add unit.');
        }).always(function() {
            btn.prop('disabled', false).text('Save Unit');
        });
    });

    $('#btn-entry-add-option').on('click', function() {
        $('#entry-options-tbody').append(`
            <tr class="entry-opt-row">
                <td><input type="text" class="form-control form-control-sm entry-opt-val" value="" placeholder="e.g. 1/20"></td>
                <td>
                    <select class="form-select form-select-sm entry-opt-state">
                        <option value="normal" selected>Normal (N)</option>
                        <option value="abnormal">Abnormal / Positive (A)</option>
                    </select>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-outline-danger btn-entry-remove-opt py-0 px-1" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                </td>
            </tr>
        `);
        $('#entry-options-tbody tr:last .entry-opt-val').focus();
    });

    $(document).on('click', '.btn-entry-remove-opt', function() {
        $(this).closest('tr').remove();
    });

    $(document).on('click', '.btn-admin-edit-param', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const row = $(this).closest('tr');
        const card = row.closest('.item-card');
        activeAdminRow = row;

        const pType = row.attr('data-input-type') || 'numeric';
        const ie = row.attr('data-input-element') || (pType === 'options' ? 'select' : (pType === 'formula' ? 'formula' : 'input'));
        const unitVal = row.attr('data-unit') || '';

        $('#edit-param-order-item-id').val(card.data('item-id'));
        $('#edit-param-id').val($(this).data('param-id'));
        $('#edit-param-title').text(row.attr('data-param-name') || 'Parameter');
        $('#edit-param-master-link').attr('href', row.attr('data-master-url') || '#');

        if (ie === 'select' || pType === 'options') {
            $('#entry-ie-select').prop('checked', true);
        } else if (ie === 'textarea') {
            $('#entry-ie-textarea').prop('checked', true);
        } else if (ie === 'formula' || pType === 'formula') {
            $('#entry-ie-formula').prop('checked', true);
        } else {
            $('#entry-ie-input').prop('checked', true);
            if (pType === 'text') $('#entry-sub-text').prop('checked', true);
            else $('#entry-sub-numeric').prop('checked', true);
        }
        syncEntryInputTypeUI(false);

        const unitSel = $('#edit-param-unit');
        if (unitVal !== '' && unitSel.find('option').filter((_, o) => o.value.toLowerCase() === unitVal.toLowerCase()).length === 0) {
            unitSel.append($('<option>', { value: unitVal, text: unitVal }));
        }
        unitSel.val(unitVal);
        $('#entry-quick-add-unit-box').hide();

        $('#edit-param-default-val').val(row.attr('data-default-value') || '');
        $('#edit-param-default-select-val').val(row.attr('data-default-select-value') || '');
        $('#edit-param-min-limit').val(row.attr('data-min-limit') || '');
        $('#edit-param-max-limit').val(row.attr('data-max-limit') || '');
        $('#edit-param-formula').val(row.attr('data-formula') || '');

        const bioRefType = row.attr('data-bio-ref-type') || 'within_range';
        $(`input[name="entry_bio_ref_type"][value="${bioRefType}"]`).prop('checked', true);

        const allRanges = Array.isArray(row.data('all-ranges')) ? row.data('all-ranges') : [];
        renderEntryRangesMatrix(allRanges);
        applyEntryBioRefType(bioRefType);

        $('#edit-param-tpl-normal').val(row.attr('data-template-normal') || '');
        $('#edit-param-tpl-abnormal').val(row.attr('data-template-abnormal') || '');

        renderEntryOptionsTable(row.data('options'), row.data('options-state'));

        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        const editModal = getAdminEditParamModal();
        if (editModal) {
            editModal.show();
        } else {
            $('#admin-edit-param-modal').show();
        }
    });

    const ENTRY_AGE_BRACKETS = [
        { name: 'New Born', str: '0-1m', from: 0, to: 30 },
        { name: 'Infant', str: '1m-1y', from: 31, to: 365 },
        { name: 'Child', str: '1y-11y', from: 366, to: 4015 },
        { name: 'Adult', str: '>11y', from: 4016, to: 43800 },
    ];
    const ENTRY_PATIENT_SEX = @json(strtolower((string) ($patientSex ?? 'both')));
    const ENTRY_PATIENT_AGE_DAYS = @json((int) ($ageInDays ?? 10950));
    const ENTRY_CURRENT_BRACKET_NAME = @json((string) ($ageBracket['name'] ?? 'Adult'));

    function matchRangeForBracket(allRanges, sex, fromDays, toDays) {
        // Exact sex + exact/overlapping narrowest bracket first
        const exact = allRanges
            .filter(r => String(r.sex || '').toLowerCase() === sex && Number(r.age_from_days) <= toDays && Number(r.age_to_days) >= fromDays)
            .sort((a, b) => (Number(a.age_to_days) - Number(a.age_from_days)) - (Number(b.age_to_days) - Number(b.age_from_days)));
        if (exact.length > 0) return exact[0];

        // Fallback to 'both' covering this bracket
        const both = allRanges
            .filter(r => String(r.sex || '').toLowerCase() === 'both' && Number(r.age_from_days) <= toDays && Number(r.age_to_days) >= fromDays)
            .sort((a, b) => (Number(a.age_to_days) - Number(a.age_from_days)) - (Number(b.age_to_days) - Number(b.age_from_days)));
        if (both.length > 0) return both[0];

        return null;
    }

    function renderEntryRangesMatrix(allRanges) {
        const maleTbody = $('#entry-ranges-male-tbody');
        const femaleTbody = $('#entry-ranges-female-tbody');
        maleTbody.empty();
        femaleTbody.empty();

        const targetMap = { male: maleTbody, female: femaleTbody };
        ['male', 'female'].forEach(sex => {
            ENTRY_AGE_BRACKETS.forEach(br => {
                const match = matchRangeForBracket(allRanges, sex, br.from, br.to);
                const isCurrent = (br.name === ENTRY_CURRENT_BRACKET_NAME) && (ENTRY_PATIENT_SEX === 'both' || ENTRY_PATIENT_SEX === sex);
                const tr = $('<tr></tr>')
                    .addClass('entry-range-row')
                    .toggleClass('table-primary', isCurrent)
                    .attr('data-sex', sex)
                    .attr('data-group-name', br.name)
                    .attr('data-age-from', br.from)
                    .attr('data-age-to', br.to)
                    .attr('data-is-current', isCurrent ? '1' : '0');

                const currentBadge = isCurrent ? ' <span class="badge bg-primary text-white" style="font-size:8px;">Current</span>' : '';

                tr.append($('<td></td>').html('<strong>' + br.name + '</strong>' + currentBadge + '<div class="text-muted" style="font-size:9px;">(' + br.str + ')</div>'));
                tr.append($('<td></td>').append($('<input type="number" step="any" class="form-control form-control-sm text-center px-1 entry-rg-low">').val(match && match.low !== null ? match.low : '')));
                tr.append($('<td></td>').append($('<input type="number" step="any" class="form-control form-control-sm text-center px-1 entry-rg-high">').val(match && match.high !== null ? match.high : '')));
                tr.append($('<td></td>').append($('<input type="number" step="any" class="form-control form-control-sm text-center px-1 border-danger entry-rg-crit-low" style="background-color: #fef2f2;">').val(match && match.critical_low !== null ? match.critical_low : '')));
                tr.append($('<td></td>').append($('<input type="number" step="any" class="form-control form-control-sm text-center px-1 border-danger entry-rg-crit-high" style="background-color: #fef2f2;">').val(match && match.critical_high !== null ? match.critical_high : '')));
                tr.append($('<td></td>').append($('<input type="text" class="form-control form-control-sm px-1 entry-rg-text" maxlength="500" placeholder="e.g. Negative">').val(match && match.text_range ? match.text_range : '')));

                targetMap[sex].append(tr);
            });
        });
    }

    $(document).on('click', '#btn-entry-copy-male-to-female', function() {
        $('#entry-ranges-male-tbody tr.entry-range-row').each(function() {
            const mRow = $(this);
            const gName = mRow.attr('data-group-name');
            const fRow = $('#entry-ranges-female-tbody tr.entry-range-row[data-group-name="' + gName + '"]');
            if (!fRow.length) return;
            fRow.find('.entry-rg-low').val(mRow.find('.entry-rg-low').val());
            fRow.find('.entry-rg-high').val(mRow.find('.entry-rg-high').val());
            fRow.find('.entry-rg-crit-low').val(mRow.find('.entry-rg-crit-low').val());
            fRow.find('.entry-rg-crit-high').val(mRow.find('.entry-rg-crit-high').val());
            fRow.find('.entry-rg-text').val(mRow.find('.entry-rg-text').val());
        });
        if (window.lisToast) window.lisToast('Copied Male ranges to Female.', 'info');
    });

    $(document).on('click', '#btn-entry-copy-range-all', function() {
        let src = $('#admin-edit-param-modal tr.entry-range-row[data-is-current="1"]').first();
        if (!src.length) src = $('#entry-ranges-male-tbody tr.entry-range-row').first();
        if (!src.length) return;

        const low = src.find('.entry-rg-low').val();
        const high = src.find('.entry-rg-high').val();
        const cLow = src.find('.entry-rg-crit-low').val();
        const cHigh = src.find('.entry-rg-crit-high').val();
        const text = src.find('.entry-rg-text').val();

        $('#admin-edit-param-modal tr.entry-range-row').each(function() {
            $(this).find('.entry-rg-low').val(low);
            $(this).find('.entry-rg-high').val(high);
            $(this).find('.entry-rg-crit-low').val(cLow);
            $(this).find('.entry-rg-crit-high').val(cHigh);
            $(this).find('.entry-rg-text').val(text);
        });
        if (window.lisToast) window.lisToast('Copied current range to all age & sex brackets.', 'info');
    });

    $('#btn-admin-save-param').on('click', function() {
        const btn = $(this);
        if (btn.prop('disabled')) return;
        const oldHtml = btn.html();

        const opts = [];
        const optState = {};
        $('#entry-options-tbody tr.entry-opt-row').each(function() {
            const v = $(this).find('.entry-opt-val').val().trim();
            const st = $(this).find('.entry-opt-state').val() || 'normal';
            if (v !== '') {
                opts.push(v);
                optState[v] = st;
            }
        });

        const inputElement = $('input[name="entry_input_element"]:checked').val() || 'input';
        const inputType = $('#edit-param-input-type').val() || 'numeric';

        const rangesMatrix = [];
        let currentRowVals = { low: '', high: '', critical_low: '', critical_high: '', text_range: '' };
        $('#admin-edit-param-modal tr.entry-range-row').each(function() {
            const tr = $(this);
            const rItem = {
                sex: tr.attr('data-sex'),
                group_name: tr.attr('data-group-name'),
                age_from_days: parseInt(tr.attr('data-age-from'), 10),
                age_to_days: parseInt(tr.attr('data-age-to'), 10),
                low: tr.find('.entry-rg-low').val(),
                high: tr.find('.entry-rg-high').val(),
                critical_low: tr.find('.entry-rg-crit-low').val(),
                critical_high: tr.find('.entry-rg-crit-high').val(),
                text_range: tr.find('.entry-rg-text').val(),
            };
            rangesMatrix.push(rItem);
            if (tr.attr('data-is-current') === '1') {
                currentRowVals = rItem;
            }
        });

        const payload = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            order_item_id: $('#edit-param-order-item-id').val(),
            parameter_id: $('#edit-param-id').val(),
            input_type: inputType,
            input_element: inputElement,
            unit: $('#edit-param-unit').val(),
            formula: inputElement === 'formula' ? $('#edit-param-formula').val() : '',
            default_value: $('#edit-param-default-val').val(),
            default_select_value: $('#edit-param-default-select-val').val(),
            input_min_range: $('#edit-param-min-limit').val(),
            input_max_range: $('#edit-param-max-limit').val(),
            biological_reference_type: $('.entry-bio-ref-radio:checked').val() || 'within_range',
            template: {
                normal: $('#edit-param-tpl-normal').val() || '',
                abnormal: $('#edit-param-tpl-abnormal').val() || ''
            },
            options: inputType === 'options' ? opts : [],
            options_state: inputType === 'options' ? optState : {},
            low: currentRowVals.low,
            high: currentRowVals.high,
            critical_low: currentRowVals.critical_low,
            critical_high: currentRowVals.critical_high,
            text_range: currentRowVals.text_range,
            ranges: rangesMatrix
        };

        btn.prop('disabled', true).html('<i class="uil uil-spinner-alt"></i> Saving...');

        $.ajax({
            url: "{{ route('lab.results.parameter.update') }}",
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(res) {
                if (activeAdminRow) {
                    const r = res.range || {};
                    const unitVal = res.unit || '';
                    const newType = res.input_type || inputType;
                    const newIE = res.input_element || inputElement;
                    const newOpts = Array.isArray(res.options) ? res.options : [];
                    const newOptState = (res.options_state && typeof res.options_state === 'object') ? res.options_state : {};
                    const lowStr = (r.low !== null && r.low !== undefined) ? String(r.low) : '';
                    const highStr = (r.high !== null && r.high !== undefined) ? String(r.high) : '';
                    const critLowStr = (r.critical_low !== null && r.critical_low !== undefined) ? String(r.critical_low) : '';
                    const critHighStr = (r.critical_high !== null && r.critical_high !== undefined) ? String(r.critical_high) : '';
                    const textRangeStr = r.text_range || '';

                    activeAdminRow.attr('data-input-type', newType);
                    activeAdminRow.attr('data-input-element', newIE);
                    activeAdminRow.attr('data-default-value', res.default_value || '');
                    activeAdminRow.attr('data-default-select-value', res.default_select_value || '');
                    activeAdminRow.attr('data-min-limit', res.input_min_range || '');
                    activeAdminRow.attr('data-max-limit', res.input_max_range || '');
                    activeAdminRow.attr('data-bio-ref-type', res.biological_reference_type || 'within_range');
                    activeAdminRow.attr('data-template-normal', res.template?.normal || '');
                    activeAdminRow.attr('data-template-abnormal', res.template?.abnormal || '');
                    activeAdminRow.attr('data-formula', res.formula || '');
                    activeAdminRow.data('options', newOpts);
                    activeAdminRow.data('options-state', newOptState);
                    activeAdminRow.attr('data-unit', unitVal);
                    activeAdminRow.attr('data-low', lowStr).data('low', lowStr);
                    activeAdminRow.attr('data-high', highStr).data('high', highStr);
                    activeAdminRow.attr('data-crit-low', critLowStr).data('crit-low', critLowStr);
                    activeAdminRow.attr('data-crit-high', critHighStr).data('crit-high', critHighStr);
                    activeAdminRow.attr('data-text-range', textRangeStr);
                    if (Array.isArray(res.all_ranges)) {
                        activeAdminRow.data('all-ranges', res.all_ranges);
                    }

                    // Rebuild input/select/textarea live if options or input element changed
                    const valCell = activeAdminRow.find('.param-value-cell');
                    const curInput = valCell.find('.param-input');
                    const curVal = curInput.val() || '';
                    const pid = curInput.data('param-id');
                    const sc = curInput.data('short-code') || '';
                    const pname = curInput.data('param-name') || '';

                    if (newType === 'options' && newOpts.length > 0) {
                        const sel = $('<select class="form-select param-input"></select>')
                            .attr('data-param-id', pid)
                            .attr('data-short-code', sc)
                            .attr('data-param-name', pname)
                            .attr('aria-label', pname)
                            .data('options-state', newOptState);
                        sel.append('<option value="">-- Select --</option>');
                        newOpts.forEach(o => {
                            const optEl = $('<option></option>').val(o).text(o);
                            if (String(o) === String(curVal || res.default_select_value || '')) optEl.prop('selected', true);
                            sel.append(optEl);
                        });
                        valCell.empty().append(sel);
                    } else if (newIE === 'textarea') {
                        const ta = $('<textarea rows="2" class="form-control param-input" placeholder="Enter notes / description..."></textarea>')
                            .attr('data-param-id', pid)
                            .attr('data-short-code', sc)
                            .attr('data-param-name', pname)
                            .attr('aria-label', pname)
                            .val(curVal);
                        valCell.empty().append(ta);
                    } else {
                        const inp = $('<input class="form-control param-input">')
                            .attr('type', newType === 'numeric' ? 'number' : 'text')
                            .attr('step', 'any')
                            .attr('data-param-id', pid)
                            .attr('data-short-code', sc)
                            .attr('data-param-name', pname)
                            .attr('aria-label', pname)
                            .val(curVal || (newType === 'numeric' ? (res.default_value || '') : ''));
                        if (newType === 'numeric' && res.input_min_range !== '' && res.input_min_range !== null) inp.attr('min', res.input_min_range);
                        if (newType === 'numeric' && res.input_max_range !== '' && res.input_max_range !== null) inp.attr('max', res.input_max_range);
                        valCell.empty().append(inp);
                    }

                    activeAdminRow.find('.param-unit-cell').text(unitVal !== '' ? unitVal : '-');

                    const rangeDisplay = textRangeStr !== ''
                        ? textRangeStr
                        : (lowStr !== '' && highStr !== '' ? (lowStr + ' - ' + highStr) : 'N/A');
                    activeAdminRow.find('.param-range-text').text(rangeDisplay);

                    activeAdminRow.find('.param-panic-text').remove();
                    if (critLowStr !== '' || critHighStr !== '') {
                        const panicDiv = $('<div class="text-danger fw-semibold param-panic-text" style="font-size: 10px;"></div>')
                            .text('Panic: < ' + (critLowStr || '-') + ' or > ' + (critHighStr || '-'));
                        activeAdminRow.find('.param-range-cell').append(panicDiv);
                    }

                    activeAdminRow.find('.param-input').trigger('change');
                }

                const editModal = getAdminEditParamModal();
                if (editModal) {
                    editModal.hide();
                } else {
                    $('#admin-edit-param-modal').hide();
                }
                if (window.lisToast) {
                    window.lisToast(res.message || 'Parameter updated and synced.', 'success');
                }
            },
            error: function(xhr) {
                const err = xhr.responseJSON?.message || 'Failed to update parameter.';
                if (window.lisToast) window.lisToast(err, 'danger');
                else alert(err);
            },
            complete: function() {
                btn.prop('disabled', false).html(oldHtml);
            }
        });
    });

    // ══════════════════════════════════════════════════════════════
    // 10. Admin-Only: Remove Test From Group with Confirmation Alert
    // ══════════════════════════════════════════════════════════════
    let rowToRemove = null;

    $(document).on('click', '.btn-admin-remove-param', function() {
        const row = $(this).closest('tr');
        const card = row.closest('.item-card');
        rowToRemove = row;

        $('#remove-param-order-item-id').val(card.data('item-id'));
        $('#remove-param-id').val($(this).data('param-id'));
        $('#remove-param-title').text(row.attr('data-component-name') || row.attr('data-param-name') || 'this test');
        $('#remove-group-title').text(row.attr('data-group-name') || 'this group');
        $('#admin-remove-param-modal').css('display', 'flex');
    });

    $('#btn-admin-confirm-remove-param').on('click', function() {
        const btn = $(this);
        if (btn.prop('disabled')) return;
        const oldHtml = btn.html();

        const orderItemId = $('#remove-param-order-item-id').val();
        const paramId = $('#remove-param-id').val();

        btn.prop('disabled', true).html('<i class="uil uil-spinner-alt"></i> Removing...');

        $.ajax({
            url: "{{ route('lab.results.parameter.remove') }}",
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                _token: $('meta[name="csrf-token"]').attr('content'),
                order_item_id: orderItemId,
                parameter_id: paramId
            }),
            success: function(res) {
                $('#admin-remove-param-modal').hide();

                if (rowToRemove) {
                    const card = rowToRemove.closest('.item-card');
                    const tbody = rowToRemove.closest('tbody');
                    const compServiceId = res.removed_service_id || rowToRemove.attr('data-component-service-id');
                    const rowsToDelete = compServiceId
                        ? tbody.find('tr[data-component-service-id="' + compServiceId + '"]')
                        : rowToRemove;

                    rowsToDelete.fadeOut(180, function() {
                        $(this).remove();
                        // Renumber serial numbers
                        let sn = 1;
                        tbody.find('tr.param-row').each(function() {
                            $(this).find('.param-sn-cell').text(sn++);
                        });
                        // Update left navigator parameter count
                        const remaining = card.find('tr.param-row').length;
                        const navBtn = $('.test-nav-link[data-target="' + card.attr('id') + '"]');
                        if (navBtn.length) {
                            const smallEl = navBtn.find('small');
                            smallEl.text(smallEl.text().replace(/^\d+\s+parameters/, remaining + ' parameters'));
                        }
                    });
                }

                if (window.lisToast) {
                    window.lisToast(res.message || 'Test removed from group.', 'warning');
                }
            },
            error: function(xhr) {
                const err = xhr.responseJSON?.message || 'Failed to remove parameter.';
                if (window.lisToast) window.lisToast(err, 'danger');
                else alert(err);
            },
            complete: function() {
                btn.prop('disabled', false).html(oldHtml);
            }
        });
    });
    @endif

    // 11. Drag-and-Drop Row Reordering (syncs to Test Master default & Print)
    let draggedParamRow = null;

    function persistEntryRowOrder(tbody) {
        const card = tbody.closest('.investigation-entry-card, .item-card');
        const orderItemId = card.data('item-id');
        const ids = [];
        tbody.find('tr.param-row').each(function(idx) {
            $(this).find('.param-sn-cell').text(idx + 1);
            const pid = parseInt($(this).data('param-id'), 10);
            if (pid) ids.push(pid);
        });
        if (!orderItemId || ids.length < 2) return;

        $.ajax({
            url: "{{ route('lab.results.reorder-parameters') }}",
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                order_item_id: orderItemId,
                parameter_ids: ids
            },
            success: function(res) {
                if (window.lisToast) {
                    window.lisToast(res.message || 'Sequence saved and synced to Test Master default.', 'success');
                }
            },
            error: function(xhr) {
                const err = xhr.responseJSON?.message || 'Failed to save parameter sequence.';
                if (window.lisToast) window.lisToast(err, 'danger');
            }
        });
    }

    $(document).on('dragstart', '.table-result-entry tbody tr.param-row', function(e) {
        const tag = (e.target.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'select' || tag === 'textarea' || tag === 'button') {
            e.preventDefault();
            return;
        }
        draggedParamRow = this;
        $(this).addClass('is-dragging');
        if (e.originalEvent && e.originalEvent.dataTransfer) {
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', String($(this).data('param-id')));
        }
    });

    $(document).on('dragover', '.table-result-entry tbody tr.param-row', function(e) {
        if (!draggedParamRow || draggedParamRow === this) return;
        if ($(draggedParamRow).closest('tbody')[0] !== $(this).closest('tbody')[0]) return;
        e.preventDefault();
        const rect = this.getBoundingClientRect();
        const midY = rect.top + rect.height / 2;
        const clientY = e.originalEvent ? e.originalEvent.clientY : e.clientY;
        $(this).removeClass('drag-over-top drag-over-bottom');
        if (clientY < midY) {
            $(this).addClass('drag-over-top');
        } else {
            $(this).addClass('drag-over-bottom');
        }
    });

    $(document).on('dragleave', '.table-result-entry tbody tr.param-row', function() {
        $(this).removeClass('drag-over-top drag-over-bottom');
    });

    $(document).on('drop', '.table-result-entry tbody tr.param-row', function(e) {
        if (!draggedParamRow || draggedParamRow === this) return;
        const srcTbody = $(draggedParamRow).closest('tbody');
        const dstTbody = $(this).closest('tbody');
        if (srcTbody[0] !== dstTbody[0]) return;
        e.preventDefault();

        if ($(this).hasClass('drag-over-top')) {
            $(draggedParamRow).insertBefore(this);
        } else {
            $(draggedParamRow).insertAfter(this);
        }
        dstTbody.find('tr.param-row').removeClass('drag-over-top drag-over-bottom is-dragging');
        draggedParamRow = null;
        persistEntryRowOrder(dstTbody);
    });

    $(document).on('dragend', '.table-result-entry tbody tr.param-row', function() {
        $('.table-result-entry tbody tr.param-row').removeClass('is-dragging drag-over-top drag-over-bottom');
        draggedParamRow = null;
    });

})(jQuery);
</script>
@endpush
