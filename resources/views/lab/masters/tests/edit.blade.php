@extends('lab.layouts.app')

@section('title', 'Configure ' . $test->service . ' | LIS Master')
@section('context', 'masters')
@section('page-title', 'Configure Test Master')
@section('page-description', 'Manage investigation details, group components, parameters, reference ranges, and pricing.')

@php
    $groupAttrs = is_array($test->group_attributes) ? $test->group_attributes : [];
    $sampleData = $groupAttrs['sample'] ?? [];
    $sampleType = $sampleData['sample_type'][0] ?? 'SERUM';
    $vial = $sampleData['vial'][0] ?? 'PLAIN_GEL';
    $qty = $sampleData['quantity'][0] ?? 2.0;
    $sUnit = $sampleData['unit'][0] ?? 'mL';
    $storage = $groupAttrs['sample_storage_instruction'] ?? 'Refrigerate 2-8°C';
    $tat = $groupAttrs['tat'] ?? 60;
    $reportTime = $groupAttrs['report_time'] ?? 24;
    $dept = $groupAttrs['group'] ?? 'Haematology';
    $isOutsource = (bool) ($groupAttrs['is_outsource'] ?? false);
    $itemCost = (float) ($groupAttrs['item_cost'] ?? 0.0);
    $printUnitOnReport = array_key_exists('print_unit_on_report', $groupAttrs) ? (bool) $groupAttrs['print_unit_on_report'] : true;
    $printBioRefOnReport = array_key_exists('print_biological_ref_on_report', $groupAttrs) ? (bool) $groupAttrs['print_biological_ref_on_report'] : true;
    $singlePagePrint = array_key_exists('single_page_print', $groupAttrs) ? (bool) $groupAttrs['single_page_print'] : false;
    $sampleTypesArr = is_array($sampleData['sample_type'] ?? null) && ! empty($sampleData['sample_type']) ? $sampleData['sample_type'] : [$sampleType];
    $vialsArr = is_array($sampleData['vial'] ?? null) && ! empty($sampleData['vial']) ? $sampleData['vial'] : [$vial];
    $qtysArr = is_array($sampleData['quantity'] ?? null) && ! empty($sampleData['quantity']) ? $sampleData['quantity'] : [$qty];
    $sUnitsArr = is_array($sampleData['unit'] ?? null) && ! empty($sampleData['unit']) ? $sampleData['unit'] : [$sUnit];

    $primaryParam = $parameters->first();
    $inputAttrs = is_array($test->input_attributes) ? $test->input_attributes : (json_decode((string) $test->input_attributes, true) ?: []);
    $inputType = $primaryParam?->input_type ?? ($inputAttrs['input_type'] ?? 'numeric');
    $inputElement = $inputAttrs['input_element'] ?? match ($inputType) {
        'options' => 'select',
        'formula' => 'formula',
        default => 'input',
    };
    $inputMinRange = $inputAttrs['input_min_range'] ?? '';
    $inputMaxRange = $inputAttrs['input_max_range'] ?? '';
    $defaultVal = $inputAttrs['default_value'] ?? '';
    $defaultSelectVal = $inputAttrs['default_select_value'] ?? '';
    $bioRefType = $inputAttrs['biological_reference_type'] ?? 'within_range';
    $bioRefText = $inputAttrs['biological_reference_range_text'] ?? '';
    $tplNormal = $inputAttrs['template']['normal'] ?? '';
    $tplAbnormal = $inputAttrs['template']['abnormal'] ?? '';
@endphp

@push('styles')
<style>
    /* Header Card */
    .edit-header-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 10px 14px;
        margin-bottom: 8px;
    }

    /* Tabs Bar */
    .edit-tabs-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 6px 10px;
        margin-bottom: 8px;
    }

    .master-nav-tab {
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .master-nav-tab:hover {
        background-color: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .master-nav-tab.active {
        background-color: #0284c7 !important;
        border-color: #0369a1 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(2,132,199,0.25);
    }

    /* Inner Section Cards */
    .master-section-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        padding: 14px;
        margin-bottom: 12px;
    }

    .section-card-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        border-bottom: 1.5px solid #e2e8f0;
        padding-bottom: 8px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    /* Tables */
    .table-master {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        overflow: hidden;
    }

    .table-master thead th {
        background-color: #252f4a !important;
        color: #ffffff !important;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        padding: 6px 10px;
        vertical-align: middle;
        border-bottom: 2px solid #1e293b;
        border-right: 1px solid rgba(255, 255, 255, 0.12);
        white-space: nowrap;
    }

    .table-master thead th:last-child {
        border-right: none;
    }

    .table-master tbody td {
        padding: 6px 10px;
        font-size: 11.5px;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #f1f5f9;
        color: #1e293b;
    }

    .table-master tbody td:last-child {
        border-right: none;
    }

    .table-master tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .table-master tbody tr:hover {
        background-color: #e0f2fe !important;
    }

    /* Status Toggle Button */
    .btn-toggle-status {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .btn-status-active {
        background-color: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }

    .btn-status-active:hover {
        background-color: #bbf7d0;
        color: #14532d;
    }

    .btn-status-inactive {
        background-color: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    .btn-status-inactive:hover {
        background-color: #e2e8f0;
        color: #334155;
    }

    .form-label {
        font-size: 11px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 4px;
    }

    .form-control, .form-select {
        font-size: 11.5px;
        border-color: #cbd5e1;
    }

    .form-control:focus, .form-select:focus {
        border-color: #0284c7;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-2 py-1">

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- 1. TOP HEADER & TEST BADGE                                     --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="edit-header-card d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('lab.masters.tests.index') }}" class="btn btn-sm btn-outline-secondary" style="font-size: 11px; padding: 3px 9px;">
                <i class="uil uil-arrow-left me-1"></i> Back to Catalog
            </a>
            <div class="vr mx-1" style="height: 20px;"></div>
            <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                <span>{{ $test->service }}</span>
                <span class="badge bg-light text-dark border font-monospace" style="font-size: 11px;">
                    {{ $test->short_code ?: 'NO-CODE' }}
                </span>
                @if($test->is_group)
                    <span class="badge" style="background-color: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; font-size: 10.5px;">
                        <i class="uil uil-layers me-1"></i>Group Profile / Panel ({{ $groupComponents->count() }} tests)
                    </span>
                @else
                    <span class="badge" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 10.5px;">
                        <i class="uil uil-flask me-1"></i>Single Investigation Test
                    </span>
                @endif
            </h6>
        </div>

        <div class="d-flex align-items-center gap-2">
            <form method="POST" action="{{ route('lab.masters.tests.clone', $test->id) }}" class="m-0" onsubmit="return confirm('Duplicate this test with all its parameters, ranges, and pricing?');">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold" style="font-size: 11px; padding: 3px 10px;" title="Clone / Duplicate Test">
                    <i class="uil uil-copy me-1"></i> Clone Test
                </button>
            </form>
            <button type="button" 
                    class="btn-toggle-status {{ $test->active ? 'btn-status-active' : 'btn-status-inactive' }}" 
                    data-id="{{ $test->id }}" 
                    title="Click to toggle Active/Inactive">
                <i class="uil {{ $test->active ? 'uil-check-circle' : 'uil-times-circle' }} me-1"></i>
                <span>Status: {{ $test->active ? 'Active' : 'Inactive' }}</span>
            </button>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- 2. TAB NAVIGATION                                              --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="edit-tabs-card">
        <div class="d-flex align-items-center flex-wrap gap-1">
            <button type="button" class="master-nav-tab active" data-tab="tab-details">
                <i class="uil uil-file-medical-alt"></i>
                <span>1. Basic Details & Specimen</span>
            </button>

            @if($test->is_group)
            <button type="button" class="master-nav-tab" data-tab="tab-components">
                <i class="uil uil-layers"></i>
                <span>2. Profile Components ({{ $groupComponents->count() }})</span>
            </button>
            @else
            <button type="button" class="master-nav-tab" data-tab="tab-parameters">
                <i class="uil uil-sliders-v-alt"></i>
                <span>2. Parameters & Formulas</span>
            </button>
            <button type="button" class="master-nav-tab" data-tab="tab-ranges">
                <i class="uil uil-chart-bar"></i>
                <span>3. Biological Reference Ranges</span>
            </button>
            @endif

            <button type="button" class="master-nav-tab" data-tab="tab-pricing">
                <i class="uil uil-bill"></i>
                <span>{{ $test->is_group ? '3' : '4' }}. Pricing & Payer Matrix</span>
            </button>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB 1: BASIC TEST DETAILS & SPECIMEN REQUIREMENTS               --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="tab-details" class="master-tab-pane">
        <form method="POST" action="{{ route('lab.masters.tests.update', $test->id) }}" id="form-update-details">
            @csrf
            {{-- Preserve is_group flag --}}
            <input type="hidden" name="is_group" value="{{ $test->is_group ? 1 : 0 }}">

            <div class="row g-2">
                {{-- Left 8 Cols --}}
                <div class="col-lg-8">
                    {{-- 1. General Identification --}}
                    <div class="master-section-card">
                        <div class="section-card-title">
                            <span><i class="uil uil-info-circle text-primary me-1"></i> General Identification & Universal Codes</span>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-12">
                                <label class="form-label">Identify As <span class="text-danger">*</span></label>
                                <div class="btn-group btn-group-sm" role="group">
                                    <input type="radio" class="btn-check" name="service_status" id="svc-status-test" value="test" autocomplete="off" {{ !$test->is_group && !$test->is_subgroup ? 'checked' : '' }}>
                                    <label class="btn btn-outline-primary px-3" for="svc-status-test">Test</label>

                                    <input type="radio" class="btn-check" name="service_status" id="svc-status-group" value="group" autocomplete="off" {{ $test->is_group ? 'checked' : '' }}>
                                    <label class="btn btn-outline-primary px-3" for="svc-status-group">Group of Tests</label>

                                    <input type="radio" class="btn-check" name="service_status" id="svc-status-subgroup" value="subgroup" autocomplete="off" {{ $test->is_subgroup ? 'checked' : '' }}>
                                    <label class="btn btn-outline-primary px-3" for="svc-status-subgroup">Subgroup of Tests</label>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Investigation / Profile Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ $test->service }}" class="form-control fw-bold" required placeholder="e.g. Complete Blood Count (CBC)">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Short Code <span class="text-danger">*</span></label>
                                <input type="text" name="short_code" value="{{ $test->short_code }}" class="form-control font-monospace text-uppercase" placeholder="e.g. CBC">
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label">Display Name on Printed Report</label>
                                <input type="text" name="display_name" value="{{ $test->display_full_name }}" class="form-control" placeholder="Official full name on patient PDF report">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Description <span class="text-muted">(optional)</span></label>
                                <input type="text" name="brief_des" value="{{ $test->brief_des }}" class="form-control" placeholder="Brief clinical description">
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label">Department / Lab Section <span class="text-danger">*</span></label>
                                <select name="department" class="form-select">
                                    @php
                                        $standardDepts = [
                                            'HAEMATOLOGY' => 'Haematology / Clinical Pathology',
                                            'BIOCHEMISTRY' => 'Biochemistry',
                                            'CLINICAL BIOCHEMISTRY' => 'Clinical Biochemistry',
                                            'CLINICAL PATHOLOGY' => 'Clinical Pathology',
                                            'SEROLOGY' => 'Serology & Immunology',
                                            'MICROBIOLOGY' => 'Microbiology',
                                            'HISTOPATHOLOGY' => 'Histopathology & Cytology',
                                            'URINE EXAMINATION' => 'Urine Examination',
                                            'Blood Test' => 'Blood Test',
                                            'Others' => 'Other Diagnostic Category',
                                        ];
                                    @endphp
                                    @foreach($standardDepts as $val => $lbl)
                                        <option value="{{ $val }}" {{ strtoupper($dept) === strtoupper($val) ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                    @if(!array_key_exists($dept, $standardDepts))
                                        <option value="{{ $dept }}" selected>{{ $dept }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">LOINC Universal Code</label>
                                <input type="text" name="loinc_code" value="{{ $test->loinc_code }}" class="form-control font-monospace" placeholder="e.g. 58410-2">
                            </div>
                        </div>
                    </div>

                    {{-- 2. Specimen & Pre-analytical Requirements --}}
                    <div class="master-section-card">
                        <div class="section-card-title">
                            <span><i class="uil uil-flask text-primary me-1"></i> Specimen &amp; Pre-analytical Requirements</span>
                            <button type="button" id="btn-add-sample-row" class="btn btn-xs btn-success fw-semibold" style="font-size: 11px;">
                                <i class="uil uil-plus-circle me-1"></i> Add Sample
                            </button>
                        </div>

                        <div class="table-responsive mb-2">
                            <table class="table-master" id="table-sample-requirements">
                                <thead>
                                    <tr>
                                        <th>Specimen Type</th>
                                        <th style="width: 190px;">Quantity</th>
                                        <th>Vial / Tube Container</th>
                                        <th style="width: 60px; text-align: center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="sample-rows-tbody">
                                    @for($si = 0; $si < count($sampleTypesArr); $si++)
                                    @php
                                        $rowST = $sampleTypesArr[$si] ?? 'BLOOD';
                                        $rowVial = $vialsArr[$si] ?? 'EDTA';
                                        $rowQty = $qtysArr[$si] ?? 2.0;
                                        $rowUnit = $sUnitsArr[$si] ?? 'mL';
                                    @endphp
                                    <tr class="sample-req-row">
                                        <td>
                                            <select name="sample[sample_type][]" class="form-select form-select-sm">
                                                @foreach(['BLOOD', 'SERUM', 'PLASMA', 'URINE', 'CSF', 'SPUTUM', 'STOOL', 'SWAB', 'SYNOVIAL_FLUID'] as $st)
                                                    <option value="{{ $st }}" {{ strtoupper((string)$rowST) === $st ? 'selected' : '' }}>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.1" min="0" name="sample[quantity][]" value="{{ $rowQty }}" class="form-control">
                                                <select name="sample[unit][]" class="form-select" style="max-width: 75px;">
                                                    @foreach(['mL', 'µL', 'g', 'swab', 'drops'] as $su)
                                                        <option value="{{ $su }}" {{ $rowUnit === $su ? 'selected' : '' }}>{{ $su }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </td>
                                        <td>
                                            <select name="sample[vial][]" class="form-select form-select-sm">
                                                @foreach(['EDTA', 'PLAIN_GEL', 'CONTAINER', 'FLUORIDE', 'CITRATE', 'HEPARIN', 'STERILE_CUP'] as $vt)
                                                    <option value="{{ $vt }}" {{ strtoupper((string)$rowVial) === $vt ? 'selected' : '' }}>{{ $vt }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-outline-danger btn-remove-sample-row py-0 px-1" title="Remove row"><i class="uil uil-trash-alt"></i></button>
                                        </td>
                                    </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>

                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label">Sample Storage &amp; Pre-Analytical Instructions</label>
                                <input type="text" name="storage_instruction" value="{{ $storage }}" class="form-control" placeholder="e.g. Refrigerate at 2-8°C, Protect from light">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right 4 Cols --}}
                <div class="col-lg-4">
                    {{-- 3. Turnaround Targets --}}
                    <div class="master-section-card">
                        <div class="section-card-title">
                            <span><i class="uil uil-stopwatch text-primary me-1"></i> Turnaround Targets</span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Turnaround Time (Minutes)</label>
                            <div class="input-group">
                                <input type="number" name="tat" value="{{ $tat }}" class="form-control fw-bold">
                                <span class="input-group-text bg-light text-muted" style="font-size: 11px;">Mins</span>
                            </div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">Target processing time from sample collection.</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Report Delivery (Hours)</label>
                            <div class="input-group">
                                <input type="number" name="report_time" value="{{ $reportTime }}" class="form-control">
                                <span class="input-group-text bg-light text-muted" style="font-size: 11px;">Hours</span>
                            </div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">Standard expected patient delivery window.</div>
                        </div>
                        <div class="form-check mt-3 pt-2 border-top">
                            <input type="hidden" name="is_outsource" value="0">
                            <input type="checkbox" name="is_outsource" value="1" id="edit-is-outsource" class="form-check-input" {{ $isOutsource ? 'checked' : '' }}>
                            <label for="edit-is-outsource" class="form-check-label fw-semibold" style="font-size: 11.5px;">
                                Outsourced Investigation
                            </label>
                            <div class="text-muted" style="font-size: 10px;">Send specimen to external reference lab.</div>
                        </div>
                    </div>

                    {{-- Report Print Settings (matching empath edit_service) --}}
                    <div class="master-section-card">
                        <div class="section-card-title">
                            <span><i class="uil uil-print text-primary me-1"></i> Report Print Settings</span>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="print_unit_on_report" value="0">
                            <input class="form-check-input" type="checkbox" name="print_unit_on_report" value="1" id="chk-print-unit" {{ $printUnitOnReport ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="chk-print-unit" style="font-size: 11.5px;">Print Unit In Report</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="print_biological_ref_on_report" value="0">
                            <input class="form-check-input" type="checkbox" name="print_biological_ref_on_report" value="1" id="chk-print-bioref" {{ $printBioRefOnReport ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="chk-print-bioref" style="font-size: 11.5px;">Print Biological Reference In Report</label>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="single_page_print" value="0">
                            <input class="form-check-input" type="checkbox" name="single_page_print" value="1" id="chk-single-page" {{ $singlePagePrint ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="chk-single-page" style="font-size: 11.5px;">Print Report on Single Page</label>
                        </div>
                    </div>

                    {{-- Save Action Card --}}
                    <div class="master-section-card text-center">
                        <button type="submit" class="btn btn-primary fw-bold w-100 shadow-sm" style="background-color: #0284c7; border-color: #0369a1; padding: 7px 14px; font-size: 12px;">
                            <i class="uil uil-check-circle me-1"></i> Save Test Details
                        </button>
                        <div class="text-muted small mt-2" style="font-size: 11px;">
                            Saves basic identification, department, and specimen requirements.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if($test->is_group)
    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: GROUP PROFILE COMPONENTS                                --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="tab-components" class="master-tab-pane" style="display: none;">
        <form method="POST" action="{{ route('lab.masters.tests.update', $test->id) }}" id="form-update-components">
            @csrf
            {{-- Hidden attributes to preserve test identification & specimen settings --}}
            <input type="hidden" name="name" value="{{ $test->service }}">
            <input type="hidden" name="short_code" value="{{ $test->short_code }}">
            <input type="hidden" name="display_name" value="{{ $test->display_full_name }}">
            <input type="hidden" name="department" value="{{ $dept }}">
            <input type="hidden" name="tat" value="{{ $tat }}">
            <input type="hidden" name="report_time" value="{{ $reportTime }}">
            <input type="hidden" name="loinc_code" value="{{ $test->loinc_code }}">
            <input type="hidden" name="specimen_type" value="{{ $sampleType }}">
            <input type="hidden" name="container" value="{{ $vial }}">
            <input type="hidden" name="sample_quantity" value="{{ $qty }}">
            <input type="hidden" name="sample_unit" value="{{ $sUnit }}">
            <input type="hidden" name="storage_instruction" value="{{ $storage }}">
            <input type="hidden" name="is_group" value="1">
            <input type="hidden" name="sync_components" value="1">

            <div class="master-section-card">
                <div class="section-card-title">
                    <div>
                        <span><i class="uil uil-layers text-primary me-1"></i> Manage Component Tests in Profile</span>
                        <div class="text-muted fw-normal" style="font-size: 11px; margin-top: 2px;">
                            These child investigations are automatically added to the order whenever <strong>{{ $test->service }}</strong> is billed.
                        </div>
                    </div>
                    <span class="badge bg-primary text-white" id="badge-components-count">{{ $groupComponents->count() }} Components</span>
                </div>

                {{-- Add Component Bar --}}
                <div class="d-flex align-items-center gap-2 mb-3 p-2 bg-light rounded border">
                    <div style="flex-grow: 1; max-width: 450px;">
                        <select id="select-add-child-test" class="form-select form-select-sm" style="font-size: 11.5px;">
                            <option value="">-- Search & Select Single Test to Add --</option>
                            @foreach($allAvailableTests as $at)
                                @if(!in_array($at->id, $groupComponentIds))
                                    <option value="{{ $at->id }}" data-name="{{ $at->service }}" data-code="{{ $at->short_code }}">
                                        {{ $at->service }} ({{ $at->short_code ?: 'N/A' }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <button type="button" id="btn-add-child-test" class="btn btn-sm btn-success fw-semibold" style="background-color: #16a34a; border-color: #15803d; font-size: 11.5px;">
                        <i class="uil uil-plus-circle me-1"></i> Add to Profile
                    </button>
                </div>

                {{-- Components Table --}}
                <table class="table-master" id="table-group-components">
                    <thead>
                        <tr>
                            <th style="width: 60px; text-align: center;"># Seq</th>
                            <th style="width: 120px;">Short Code</th>
                            <th>Component Investigation Name</th>
                            <th style="width: 210px; text-align: center;">Order &amp; Action</th>
                        </tr>
                    </thead>
                    <tbody id="components-tbody">
                        @forelse($groupComponents as $idx => $gc)
                        <tr>
                            <td style="text-align: center;">
                                <input type="hidden" name="component_ids[]" value="{{ $gc->id }}">
                                <span class="badge bg-light text-dark border font-monospace comp-seq-badge">#{{ $idx + 1 }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $gc->short_code ?: 'N/A' }}</span>
                            </td>
                            <td>
                                <strong>{{ $gc->service }}</strong>
                                @if($gc->display_full_name && $gc->display_full_name !== $gc->service)
                                    <div class="text-muted small" style="font-size: 10px;">{{ $gc->display_full_name }}</div>
                                @endif
                            </td>
                            <td style="text-align: center;" class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-move-comp-up" style="font-size: 10.5px; padding: 1.5px 6px;" title="Move Up">
                                    <i class="uil uil-arrow-up"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-move-comp-down me-1" style="font-size: 10.5px; padding: 1.5px 6px;" title="Move Down">
                                    <i class="uil uil-arrow-down"></i>
                                </button>
                                <a href="{{ route('lab.masters.tests.edit', $gc->id) }}" target="_blank" class="btn btn-sm btn-outline-primary me-1" style="font-size: 10.5px; padding: 1.5px 6px;" title="Open Component Test">
                                    <i class="uil uil-external-link-alt"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" style="font-size: 10.5px; padding: 1.5px 7px;" onclick="if(confirm('Remove {{ addslashes($gc->service) }} from this profile?')) removeComponentRow(this, {{ $gc->id }}, '{{ addslashes($gc->service) }}', '{{ $gc->short_code }}');" title="Remove test from profile">
                                    <i class="uil uil-trash-alt me-1"></i>Remove
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr id="tr-no-components">
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="uil uil-layers-alt fs-2 text-secondary opacity-50 d-block mb-1"></i>
                                <div class="fw-semibold">No component tests added to this profile yet.</div>
                                <div class="small">Use the selector above to add investigations to this panel.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm" style="background-color: #0284c7; border-color: #0369a1; font-size: 12px;">
                        <i class="uil uil-check-circle me-1"></i> Save Profile Components
                    </button>
                </div>
            </div>
        </form>
    </div>
    @else
    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: PARAMETERS & FORMULAS (FOR SINGLE TESTS)                --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="tab-parameters" class="master-tab-pane" style="display: none;">
        {{-- Multi-Parameter Summary Table --}}
        <div class="master-section-card mb-2">
            <div class="section-card-title">
                <span><i class="uil uil-list-ul text-primary me-1"></i> Test Parameters ({{ $parameters->count() }})</span>
                <button type="button" id="btn-new-parameter" class="btn btn-sm btn-success fw-semibold" style="font-size: 11px;">
                    <i class="uil uil-plus-circle me-1"></i> Add New Parameter
                </button>
            </div>
            <div class="table-responsive">
                <table class="table-master" id="table-test-parameters">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">#</th>
                            <th>Parameter Name</th>
                            <th style="width: 110px;">Short Code</th>
                            <th style="width: 90px;">Type</th>
                            <th style="width: 90px;">Unit</th>
                            <th style="width: 160px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="params-list-tbody">
                        @forelse($parameters as $pIdx => $paramItem)
                        <tr data-param-id="{{ $paramItem->id }}"
                            draggable="true"
                            class="master-param-drag-row"
                            data-param-name="{{ $paramItem->name }}"
                            data-short-code="{{ $paramItem->short_code }}"
                            data-unit="{{ $paramItem->unit ?? '' }}"
                            data-input-type="{{ $paramItem->input_type }}"
                            data-method="{{ $paramItem->method ?? 'Automated Analyzer' }}"
                            data-decimal-places="{{ $paramItem->decimal_places ?? 2 }}"
                            data-formula="{{ $paramItem->formula ?? '' }}"
                            data-options='@json($paramItem->options ?? [])'
                            data-options-state='@json($paramItem->options_state ?? [])'
                            data-sort-order="{{ $paramItem->sort_order ?? ($pIdx + 1) }}">
                            <td class="text-center fw-bold" style="cursor: grab; user-select: none;" title="Drag row to reorder">
                                <i class="uil uil-draggabledots text-muted" style="font-size: 13px; vertical-align: middle;"></i><span class="param-sort-idx">{{ $pIdx + 1 }}</span>
                            </td>
                            <td class="fw-semibold">{{ $paramItem->name }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $paramItem->short_code }}</span></td>
                            <td><span class="badge bg-info-subtle text-primary border border-primary-subtle">{{ strtoupper($paramItem->input_type) }}</span></td>
                            <td>{{ $paramItem->unit ?: '-' }}</td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-move-param-up py-0 px-1" title="Move Up" style="font-size: 10.5px;"><i class="uil uil-arrow-up"></i></button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-move-param-down py-0 px-1 me-1" title="Move Down" style="font-size: 10.5px;"><i class="uil uil-arrow-down"></i></button>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-edit-param-row py-0 px-1 me-1" title="Edit Parameter" style="font-size: 10.5px;"><i class="uil uil-edit"></i> Edit</button>
                                @if($parameters->count() > 1)
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-param-row py-0 px-1" data-param-id="{{ $paramItem->id }}" data-param-name="{{ $paramItem->name }}" title="Remove Parameter" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No parameters configured yet. Use the form below to create one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form id="form-save-parameters">
            @csrf
            <input type="hidden" name="parameter_id" id="param-id-input" value="{{ $primaryParam?->id ?? '' }}">
            <input type="hidden" name="sort_order" id="param-sort-order-input" value="{{ $primaryParam?->sort_order ?? 1 }}">
            <div class="master-section-card">
                <div class="section-card-title">
                    <span><i class="uil uil-sliders-v-alt text-primary me-1"></i> <span id="param-editor-mode-title">{{ $primaryParam ? 'Editing: ' . $primaryParam->name : 'New Parameter Configuration' }}</span></span>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">Parameter Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="param-name-input" value="{{ $primaryParam?->name ?? $test->service }}" class="form-control fw-bold" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Short Code (for Formulas) <span class="text-danger">*</span></label>
                        <input type="text" name="short_code" id="param-short-code" value="{{ $primaryParam?->short_code ?? $test->short_code }}" class="form-control font-monospace text-uppercase" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Input Unit</label>
                        <div class="input-group input-group-sm">
                            <select name="unit" id="param-unit-input" class="form-select">
                                <option value="">-- Select Unit --</option>
                                @php
                                    $curUnit = trim((string) ($primaryParam?->unit ?? ''));
                                    $unitNames = $testUnits->pluck('unit_name')->toArray();
                                @endphp
                                @foreach($testUnits as $tu)
                                    <option value="{{ $tu->unit_name }}" {{ strcasecmp($curUnit, $tu->unit_name) === 0 ? 'selected' : '' }}>{{ $tu->unit_name }}</option>
                                @endforeach
                                @if($curUnit !== '' && !collect($unitNames)->contains(fn($u) => strcasecmp($u, $curUnit) === 0))
                                    <option value="{{ $curUnit }}" selected>{{ $curUnit }}</option>
                                @endif
                            </select>
                            <button type="button" class="btn btn-success fw-semibold" id="btn-open-add-unit" title="Add New Unit">
                                <i class="uil uil-plus me-1"></i> Add
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Test Input Type (Input / Select / Textarea / Formula) --}}
                <input type="hidden" name="input_type" id="param-input-type" value="{{ $inputType }}">
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-md-5">
                        <label class="form-label d-block">Test Input Type</label>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="input_element" id="btn-ie-input" value="input" autocomplete="off" {{ $inputElement === 'input' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary px-3" for="btn-ie-input">Input</label>

                            <input type="radio" class="btn-check" name="input_element" id="btn-ie-select" value="select" autocomplete="off" {{ $inputElement === 'select' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary px-3" for="btn-ie-select">Select</label>

                            <input type="radio" class="btn-check" name="input_element" id="btn-ie-textarea" value="textarea" autocomplete="off" {{ $inputElement === 'textarea' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary px-3" for="btn-ie-textarea">Textarea</label>

                            <input type="radio" class="btn-check" name="input_element" id="btn-ie-formula" value="formula" autocomplete="off" {{ $inputElement === 'formula' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary px-3" for="btn-ie-formula">Formula</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Analytical Method</label>
                        <input type="text" name="method" id="param-method-input" value="{{ $primaryParam?->method ?? 'Automated Analyzer' }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Decimal Places</label>
                        <input type="number" name="decimal_places" id="param-decimals-input" value="{{ $primaryParam?->decimal_places ?? 2 }}" min="0" max="4" class="form-control form-control-sm">
                    </div>
                </div>

                {{-- Sub-options when Test Input Type = Input (Numeric vs Text) --}}
                <div id="input-sub-options-box" class="p-3 mb-3 bg-light rounded border" style="{{ $inputElement === 'input' ? '' : 'display: none;' }}">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label d-block">Input Type</label>
                            <div class="btn-group btn-group-sm" role="group">
                                <input type="radio" class="btn-check" name="sub_input_type" id="btn-sub-numeric" value="numeric" autocomplete="off" {{ $inputType !== 'text' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary px-3" for="btn-sub-numeric">Numeric</label>

                                <input type="radio" class="btn-check" name="sub_input_type" id="btn-sub-text" value="text" autocomplete="off" {{ $inputType === 'text' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary px-3" for="btn-sub-text">Text</label>
                            </div>
                        </div>
                        <div class="col-md-9" id="sub-numeric-box" style="{{ $inputType !== 'text' ? '' : 'display: none;' }}">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label">Default Value</label>
                                    <input type="text" name="default_value" id="param-default-value" value="{{ $defaultVal }}" class="form-control form-control-sm" placeholder="Optional default">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Restrict Numeric Range (Min / Max)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white">Min. Value</span>
                                        <input type="number" step="any" name="input_min_range" id="param-min-range" value="{{ $inputMinRange }}" class="form-control border-success" placeholder="Min.">
                                        <input type="number" step="any" name="input_max_range" id="param-max-range" value="{{ $inputMaxRange }}" class="form-control border-danger" placeholder="Max.">
                                        <span class="input-group-text bg-white">Max Value</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9" id="sub-text-box" style="{{ $inputType === 'text' ? '' : 'display: none;' }}">
                            <label class="form-label">Biological Reference Range (Text)</label>
                            <input type="text" name="text_range" id="param-inline-text-range" value="{{ $bioRefText }}" class="form-control form-control-sm border-success" placeholder="Enter Ref. Range (e.g. Negative, Non-Reactive)">
                        </div>
                    </div>
                </div>

                {{-- Options Dropdown Builder Box --}}
                <div id="options-builder-box" class="p-3 mb-3 bg-light rounded border" style="{{ $inputType === 'options' ? '' : 'display: none;' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold text-primary m-0">
                            Dropdown Options &amp; Result Interpretation:
                        </label>
                        <button type="button" id="btn-add-option-row" class="btn btn-sm btn-success fw-semibold" style="font-size: 11px;">
                            <i class="uil uil-plus-circle me-1"></i> Add Option
                        </button>
                    </div>
                    <table class="table-master bg-white mb-1" id="table-param-options">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">#</th>
                                <th>Option Value (e.g. 1/20, Positive, Negative)</th>
                                <th style="width: 190px;">Result Status</th>
                                <th style="width: 65px; text-align: center;">Remove</th>
                            </tr>
                        </thead>
                        <tbody id="options-tbody">
                            @php
                                $initOpts = is_array($primaryParam?->options) ? $primaryParam->options : [];
                                $initOptState = is_array($primaryParam?->options_state) ? $primaryParam->options_state : [];
                            @endphp
                            @foreach($initOpts as $oIdx => $optVal)
                                @php $optSt = strtolower((string) ($initOptState[$optVal] ?? 'normal')); @endphp
                                <tr class="option-row">
                                    <td class="text-center fw-bold opt-idx">{{ $oIdx + 1 }}</td>
                                    <td><input type="text" class="form-control form-control-sm opt-val-input" value="{{ $optVal }}" placeholder="e.g. 1/20"></td>
                                    <td>
                                        <select class="form-select form-select-sm opt-state-select">
                                            <option value="normal" {{ $optSt !== 'abnormal' ? 'selected' : '' }}>Normal (N)</option>
                                            <option value="abnormal" {{ $optSt === 'abnormal' ? 'selected' : '' }}>Abnormal / Positive (A)</option>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-remove-option-row py-0 px-1" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2 gap-2 flex-wrap">
                        <div class="text-muted small" style="font-size: 10.5px;">
                            Each option appears in the Result Entry dropdown, and selecting an <strong>Abnormal / Positive</strong> option automatically flags the result.
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <span class="input-group-text bg-white">Default Value</span>
                            <input type="text" name="default_select_value" id="param-default-select-value" value="{{ $defaultSelectVal }}" class="form-control" placeholder="Pre-selected option">
                        </div>
                    </div>
                </div>

                {{-- Formula Builder Box --}}
                <div id="formula-builder-box" class="p-3 mb-3 bg-light rounded border" style="{{ $inputType === 'formula' ? '' : 'display: none;' }}">
                    <label class="form-label fw-bold text-primary">
                        Safe Mathematical Formula Expression:
                    </label>
                    <div class="input-group mb-2">
                        <span class="input-group-text bg-white font-monospace fw-bold">fx =</span>
                        <input type="text" id="formula-input" name="formula" value="{{ $primaryParam?->formula }}" class="form-control font-monospace" placeholder="e.g. [HB] * 3 or [CHOL] - [HDL]">
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                        <span class="text-muted small me-2" style="font-size: 11px;">Insert operator:</span>
                        @foreach(['+', '-', '*', '/', '(', ')'] as $op)
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-insert-op font-monospace fw-bold px-2 py-0" data-op="{{ $op }}">{{ $op }}</button>
                        @endforeach
                        @if($parameters->count() > 1)
                            <span class="text-muted small ms-2 me-1" style="font-size: 11px;">Parameters:</span>
                            @foreach($parameters as $fp)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-insert-op font-monospace px-2 py-0" data-op="{{ $fp->short_code }}">{{ $fp->short_code }}</button>
                            @endforeach
                        @endif
                    </div>
                    <div class="text-muted small" style="font-size: 10.5px;">
                        Use parameter short codes (e.g. <code>CHOL - HDL - (TRIG / 5)</code>).
                    </div>
                </div>

                {{-- Test Description for Normal / Abnormal Report --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Test Description for Normal Report</label>
                        <textarea name="template[normal]" id="template-normal-input" class="form-control form-control-sm" rows="3" placeholder="Interpretation / note shown when result is normal...">{{ $tplNormal }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Test Description for Abnormal Report</label>
                        <textarea name="template[abnormal]" id="template-abnormal-input" class="form-control form-control-sm" rows="3" placeholder="Interpretation / note shown when result is abnormal...">{{ $tplAbnormal }}</textarea>
                    </div>
                </div>

                <div class="text-end">
                    <button type="button" id="btn-save-parameters-only" class="btn btn-primary fw-bold px-4 shadow-sm" style="background-color: #0284c7; border-color: #0369a1; font-size: 12px;">
                        <i class="uil uil-check-circle me-1"></i> Save Parameter Settings
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB 3: BIOLOGICAL REFERENCE RANGES (FOR SINGLE TESTS)          --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="tab-ranges" class="master-tab-pane" style="display: none;">
        @php
            $ranges = $primaryParam?->referenceRanges ?? collect();
            $brackets = [
                ['name' => 'New Born', 'from' => 0, 'to' => 30, 'str' => '0-1m'],
                ['name' => 'Infant', 'from' => 31, 'to' => 365, 'str' => '1m-1y'],
                ['name' => 'Child', 'from' => 366, 'to' => 4015, 'str' => '1y-11y'],
                ['name' => 'Adult', 'from' => 4016, 'to' => 43800, 'str' => '>11y'],
            ];
            $allBothSex = $ranges->isNotEmpty() && $ranges->every(fn($r) => $r->sex === 'both');
        @endphp
        <form id="form-save-ranges">
            @csrf
            <div class="master-section-card">
                <div class="section-card-title flex-wrap gap-2">
                    <div>
                        <span><i class="uil uil-chart-bar text-primary me-1"></i> Biological Reference Ranges &amp; Critical Panic Limits</span>
                        <div class="text-muted fw-normal" style="font-size: 11px; margin-top: 2px;">
                            Resolved dynamically by patient age &amp; sex during result entry.
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if($parameters->count() > 1)
                        <select id="range-param-selector" class="form-select form-select-sm" style="width: auto; font-size: 11px;">
                            @foreach($parameters as $rp)
                                <option value="{{ $rp->id }}" {{ $rp->id === $primaryParam?->id ? 'selected' : '' }}>
                                    Parameter: {{ $rp->name }} ({{ $rp->short_code }})
                                </option>
                            @endforeach
                        </select>
                        @endif
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="chk-unisex-range" {{ $allBothSex ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="chk-unisex-range" style="font-size: 11px;">Same for Male &amp; Female</label>
                        </div>
                        <button type="button" id="btn-copy-male-to-female" class="btn btn-sm btn-outline-primary fw-semibold" style="font-size: 11px;">
                            <i class="uil uil-copy me-1"></i> Copy Male to Female
                        </button>
                    </div>
                </div>

                {{-- Biological Reference Range Type (Within Range / No Lower Limit / No Upper Limit) --}}
                <div class="d-flex align-items-center gap-2 mb-2 p-2 rounded border" style="background: #f0fdf4;">
                    <span class="fw-semibold text-dark" style="font-size: 11.5px;">Biological Reference Range:</span>
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input bio-ref-type-radio" type="radio" name="biological_reference_type" id="brt-within" value="within_range" {{ $bioRefType === 'within_range' ? 'checked' : '' }}>
                        <label class="form-check-label" for="brt-within" style="font-size: 11.5px;">Within Range</label>
                    </div>
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input bio-ref-type-radio" type="radio" name="biological_reference_type" id="brt-no-lower" value="no_lower_limit" {{ $bioRefType === 'no_lower_limit' ? 'checked' : '' }}>
                        <label class="form-check-label" for="brt-no-lower" style="font-size: 11.5px;">No Lower Limit</label>
                    </div>
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input bio-ref-type-radio" type="radio" name="biological_reference_type" id="brt-no-upper" value="no_upper_limit" {{ $bioRefType === 'no_upper_limit' ? 'checked' : '' }}>
                        <label class="form-check-label" for="brt-no-upper" style="font-size: 11.5px;">No Upper Limit</label>
                    </div>
                </div>

                <div class="row g-3">
                    {{-- Male / Unisex Matrix --}}
                    <div class="{{ $allBothSex ? 'col-12' : 'col-lg-6' }}" id="male-range-col">
                        <div class="p-2 border rounded bg-white">
                            <h6 class="fw-bold text-primary mb-2 pb-1 border-bottom d-flex align-items-center gap-1" style="font-size: 12px;" id="male-range-heading">
                                <span>{{ $allBothSex ? '⚥ UNISEX (ALL GENDERS) REFERENCE RANGES' : '♂ MALE REFERENCE RANGES' }}</span>
                            </h6>
                            <table class="table-master">
                                <thead>
                                    <tr>
                                        <th>Age Bracket</th>
                                        <th style="width: 72px;">Norm Low</th>
                                        <th style="width: 72px;">Norm High</th>
                                        <th style="width: 72px; color: #f87171 !important;">Panic Low</th>
                                        <th style="width: 72px; color: #f87171 !important;">Panic High</th>
                                        <th style="min-width: 110px;">Text Range</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($brackets as $idx => $b)
                                    @php
                                        $mR = $ranges->first(fn($r) => in_array($r->sex, ['male', 'both']) && $r->age_from_days == $b['from']);
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $b['name'] }}</strong>
                                            <div class="text-muted small" style="font-size: 9.5px;">({{ $b['str'] }})</div>
                                            <input type="hidden" name="ranges[{{ $idx }}][sex]" class="male-sex-input" value="{{ $allBothSex ? 'both' : 'male' }}">
                                            <input type="hidden" name="ranges[{{ $idx }}][group_name]" value="{{ $b['name'] }}">
                                            <input type="hidden" name="ranges[{{ $idx }}][age_from_days]" value="{{ $b['from'] }}">
                                            <input type="hidden" name="ranges[{{ $idx }}][age_to_days]" value="{{ $b['to'] }}">
                                        </td>
                                        <td><input type="number" step="any" name="ranges[{{ $idx }}][low]" value="{{ $mR?->low }}" class="form-control form-control-sm text-center male-low"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $idx }}][high]" value="{{ $mR?->high }}" class="form-control form-control-sm text-center male-high"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $idx }}][critical_low]" value="{{ $mR?->critical_low }}" class="form-control form-control-sm text-center border-danger male-crit-low" style="background-color: #fef2f2;"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $idx }}][critical_high]" value="{{ $mR?->critical_high }}" class="form-control form-control-sm text-center border-danger male-crit-high" style="background-color: #fef2f2;"></td>
                                        <td><input type="text" name="ranges[{{ $idx }}][text_range]" value="{{ $mR?->text_range }}" class="form-control form-control-sm male-text-range" placeholder="e.g. Negative"></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Female Matrix --}}
                    <div class="col-lg-6" id="female-range-col" style="{{ $allBothSex ? 'display: none;' : '' }}">
                        <div class="p-2 border rounded bg-white">
                            <h6 class="fw-bold text-danger mb-2 pb-1 border-bottom d-flex align-items-center gap-1" style="font-size: 12px;">
                                <span>♀ FEMALE REFERENCE RANGES</span>
                            </h6>
                            <table class="table-master">
                                <thead>
                                    <tr>
                                        <th>Age Bracket</th>
                                        <th style="width: 72px;">Norm Low</th>
                                        <th style="width: 72px;">Norm High</th>
                                        <th style="width: 72px; color: #f87171 !important;">Panic Low</th>
                                        <th style="width: 72px; color: #f87171 !important;">Panic High</th>
                                        <th style="min-width: 110px;">Text Range</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($brackets as $idx => $b)
                                    @php
                                        $fIdx = $idx + 4;
                                        $fR = $ranges->first(fn($r) => in_array($r->sex, ['female', 'both']) && $r->age_from_days == $b['from']);
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $b['name'] }}</strong>
                                            <div class="text-muted small" style="font-size: 9.5px;">({{ $b['str'] }})</div>
                                            <input type="hidden" name="ranges[{{ $fIdx }}][sex]" value="female">
                                            <input type="hidden" name="ranges[{{ $fIdx }}][group_name]" value="{{ $b['name'] }}">
                                            <input type="hidden" name="ranges[{{ $fIdx }}][age_from_days]" value="{{ $b['from'] }}">
                                            <input type="hidden" name="ranges[{{ $fIdx }}][age_to_days]" value="{{ $b['to'] }}">
                                        </td>
                                        <td><input type="number" step="any" name="ranges[{{ $fIdx }}][low]" value="{{ $fR?->low }}" class="form-control form-control-sm text-center female-low"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $fIdx }}][high]" value="{{ $fR?->high }}" class="form-control form-control-sm text-center female-high"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $fIdx }}][critical_low]" value="{{ $fR?->critical_low }}" class="form-control form-control-sm text-center border-danger female-crit-low" style="background-color: #fef2f2;"></td>
                                        <td><input type="number" step="any" name="ranges[{{ $fIdx }}][critical_high]" value="{{ $fR?->critical_high }}" class="form-control form-control-sm text-center border-danger female-crit-high" style="background-color: #fef2f2;"></td>
                                        <td><input type="text" name="ranges[{{ $fIdx }}][text_range]" value="{{ $fR?->text_range }}" class="form-control form-control-sm female-text-range" placeholder="e.g. Negative"></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mt-3 text-end">
                    <button type="button" id="btn-save-ranges-all" class="btn btn-primary fw-bold px-4 shadow-sm" style="background-color: #0284c7; border-color: #0369a1; font-size: 12px;">
                        <i class="uil uil-check-circle me-1"></i> Save Reference Ranges &amp; Sync Matrix
                    </button>
                </div>
            </div>
        </form>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB: PRICING & PAYER SCHEDULE MATRIX                           --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="tab-pricing" class="master-tab-pane" style="display: none;">
        <form id="form-save-pricing">
            @csrf
            <div class="master-section-card" style="max-width: 650px;">
                <div class="section-card-title">
                    <div>
                        <span><i class="uil uil-bill text-primary me-1"></i> Hospital Charges & Payer Category Rate Matrix</span>
                        <div class="text-muted fw-normal" style="font-size: 11px; margin-top: 2px;">
                            Configure base OPD fee and contracted insurance / corporate price lists.
                        </div>
                    </div>
                </div>

                <table class="table-master mb-3">
                    <thead>
                        <tr>
                            <th>Payer Category / Price Schedule</th>
                            <th style="width: 170px; text-align: right;">Contracted Charge (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <strong>General Walk-in / Cash OPD</strong>
                                <div class="text-muted small" style="font-size: 10px;">Default base charge for walk-in patients</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light">₹</span>
                                    <input type="number" step="0.01" name="pricing[general]" value="{{ $baseCharge }}" class="form-control fw-bold text-end">
                                </div>
                            </td>
                        </tr>
                        @foreach($priceLists->where('payer_category', '!=', 'general') as $pl)
                        @php
                            $itemCharge = $pl->items->first()?->charge ?? $baseCharge;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $pl->name }}</strong>
                                <span class="badge bg-light text-secondary border font-monospace ms-1" style="font-size: 9.5px;">{{ $pl->payer_category }}</span>
                            </td>
                            <td style="text-align: right;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light">₹</span>
                                    <input type="number" step="0.01" name="pricing[{{ $pl->payer_category }}]" value="{{ $itemCharge }}" class="form-control text-end">
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        <tr class="table-light">
                            <td>
                                <strong>Estimated Internal Cost</strong>
                                <div class="text-muted small" style="font-size: 10px;">Reagent &amp; processing cost for margin tracking</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light">₹</span>
                                    <input type="number" step="0.01" name="cost" value="{{ $itemCost }}" class="form-control text-end">
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="text-end">
                    <button type="button" id="btn-save-pricing-action" class="btn btn-primary fw-bold px-4 shadow-sm" style="background-color: #0284c7; border-color: #0369a1; font-size: 12px;">
                        <i class="uil uil-check-circle me-1"></i> Save Pricing & Sync Rate Lists
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>

{{-- Quick Add Unit Modal --}}
<div class="modal fade" id="addUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2" style="background: #252f4a; color: #fff;">
                <h6 class="modal-title fw-bold" style="font-size: 13px;"><i class="uil uil-plus-circle me-1"></i> Add New Unit</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <label class="form-label fw-semibold" for="new-unit-name-input">Unit Name <span class="text-danger">*</span></label>
                <input type="text" id="new-unit-name-input" class="form-control form-control-sm" placeholder="e.g. mg/dL, U/L, %" maxlength="50">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="btn-save-new-unit" class="btn btn-sm btn-success fw-semibold">Save Unit</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function($) {
    'use strict';

    $(document).ready(function() {
        // 1. Top Tabs Switcher
        $('.master-nav-tab').on('click', function(e) {
            e.preventDefault();
            $('.master-nav-tab').removeClass('active');
            $(this).addClass('active');
            $('.master-tab-pane').hide();
            $('#' + $(this).data('tab')).fadeIn(100);
        });

        // 1b. Sample Requirement multi-row add/remove
        $('#btn-add-sample-row').on('click', function() {
            const firstRow = $('#sample-rows-tbody tr.sample-req-row:first');
            const clone = firstRow.clone();
            clone.find('input[type="number"]').val('2.0');
            $('#sample-rows-tbody').append(clone);
        });

        $(document).on('click', '.btn-remove-sample-row', function() {
            if ($('#sample-rows-tbody tr.sample-req-row').length <= 1) {
                if (window.lisToast) window.lisToast('At least one sample row is required.', 'warning');
                else alert('At least one sample row is required.');
                return;
            }
            $(this).closest('tr').remove();
        });

        // 2. Test Input Type & Sub-Input Type handlers (Input/Select/Textarea/Formula)
        function syncInputTypeState() {
            const ie = $('input[name="input_element"]:checked').val() || 'input';
            const sub = $('input[name="sub_input_type"]:checked').val() || 'numeric';

            if (ie === 'input') {
                $('#input-sub-options-box').slideDown(100);
                $('#options-builder-box').slideUp(100);
                $('#formula-builder-box').slideUp(100);
                if (sub === 'text') {
                    $('#sub-numeric-box').hide();
                    $('#sub-text-box').show();
                    $('#param-input-type').val('text');
                } else {
                    $('#sub-text-box').hide();
                    $('#sub-numeric-box').show();
                    $('#param-input-type').val('numeric');
                }
            } else if (ie === 'select') {
                $('#input-sub-options-box').slideUp(100);
                $('#options-builder-box').slideDown(100);
                $('#formula-builder-box').slideUp(100);
                $('#param-input-type').val('options');
            } else if (ie === 'textarea') {
                $('#input-sub-options-box').slideUp(100);
                $('#options-builder-box').slideUp(100);
                $('#formula-builder-box').slideUp(100);
                $('#param-input-type').val('text');
            } else if (ie === 'formula') {
                $('#input-sub-options-box').slideUp(100);
                $('#options-builder-box').slideUp(100);
                $('#formula-builder-box').slideDown(100);
                $('#param-input-type').val('formula');
            }
        }

        $('input[name="input_element"], input[name="sub_input_type"]').on('change', syncInputTypeState);

        // Quick Add Unit Modal
        $('#btn-open-add-unit').on('click', function() {
            $('#new-unit-name-input').val('');
            const modalEl = document.getElementById('addUnitModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                setTimeout(() => $('#new-unit-name-input').focus(), 200);
            }
        });

        $('#btn-save-new-unit').on('click', function() {
            const unitName = $('#new-unit-name-input').val().trim();
            if (!unitName) {
                alert('Please enter a unit name.');
                return;
            }
            const btn = $(this);
            btn.prop('disabled', true).text('Saving...');
            $.post("{{ route('lab.masters.units.store') }}", {
                _token: $('meta[name="csrf-token"]').attr('content'),
                unit_name: unitName
            }).done(function(res) {
                if (res.success && res.unit) {
                    const uName = res.unit.unit_name;
                    const sel = $('#param-unit-input');
                    if (sel.find('option').filter((_, o) => o.value.toLowerCase() === uName.toLowerCase()).length === 0) {
                        sel.append($('<option>', { value: uName, text: uName }));
                    }
                    sel.val(uName);
                    const modalEl = document.getElementById('addUnitModal');
                    if (modalEl && typeof bootstrap !== 'undefined') {
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    }
                    if (window.lisToast) window.lisToast(res.message || 'Unit added.', 'success');
                }
            }).fail(function(xhr) {
                alert(xhr.responseJSON?.message || 'Failed to add unit.');
            }).always(function() {
                btn.prop('disabled', false).text('Save Unit');
            });
        });

        // Biological Reference Range Type (Within Range / No Lower Limit / No Upper Limit)
        function applyBioRefType(refType) {
            $('.male-low, .male-crit-low, .female-low, .female-crit-low, .male-high, .male-crit-high, .female-high, .female-crit-high')
                .prop('readonly', false)
                .css('opacity', '1');

            if (refType === 'no_lower_limit') {
                $('.male-low, .male-crit-low, .female-low, .female-crit-low')
                    .val('')
                    .prop('readonly', true)
                    .css('opacity', '0.5');
            } else if (refType === 'no_upper_limit') {
                $('.male-high, .male-crit-high, .female-high, .female-crit-high')
                    .val('')
                    .prop('readonly', true)
                    .css('opacity', '0.5');
            }
        }
        $('.bio-ref-type-radio').on('change', function() {
            applyBioRefType($(this).val());
        });
        applyBioRefType($('.bio-ref-type-radio:checked').val() || 'within_range');

        function renderOptionsTable(opts, optState) {
            const tbody = $('#options-tbody').empty();
            const list = Array.isArray(opts) ? opts : [];
            const stateMap = (optState && typeof optState === 'object') ? optState : {};
            list.forEach((val, idx) => {
                const st = String(stateMap[val] || 'normal').toLowerCase() === 'abnormal' ? 'abnormal' : 'normal';
                const safeVal = $('<div>').text(val).html();
                tbody.append(`
                    <tr class="option-row">
                        <td class="text-center fw-bold opt-idx">${idx + 1}</td>
                        <td><input type="text" class="form-control form-control-sm opt-val-input" value="${safeVal}" placeholder="e.g. 1/20"></td>
                        <td>
                            <select class="form-select form-select-sm opt-state-select">
                                <option value="normal" ${st !== 'abnormal' ? 'selected' : ''}>Normal (N)</option>
                                <option value="abnormal" ${st === 'abnormal' ? 'selected' : ''}>Abnormal / Positive (A)</option>
                            </select>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-outline-danger btn-remove-option-row py-0 px-1" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                        </td>
                    </tr>
                `);
            });
        }

        function renumberOptionsRows() {
            $('#options-tbody tr.option-row').each(function(idx) {
                $(this).find('.opt-idx').text(idx + 1);
            });
        }

        $('#btn-add-option-row').on('click', function() {
            const nextIdx = $('#options-tbody tr.option-row').length + 1;
            $('#options-tbody').append(`
                <tr class="option-row">
                    <td class="text-center fw-bold opt-idx">${nextIdx}</td>
                    <td><input type="text" class="form-control form-control-sm opt-val-input" value="" placeholder="e.g. 1/20"></td>
                    <td>
                        <select class="form-select form-select-sm opt-state-select">
                            <option value="normal" selected>Normal (N)</option>
                            <option value="abnormal">Abnormal / Positive (A)</option>
                        </select>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-remove-option-row py-0 px-1" style="font-size: 10.5px;"><i class="uil uil-trash-alt"></i></button>
                    </td>
                </tr>
            `);
            $('#options-tbody tr.option-row:last .opt-val-input').focus();
        });

        $(document).on('click', '.btn-remove-option-row', function() {
            $(this).closest('tr').remove();
            renumberOptionsRows();
        });

        // 2b. Multi-parameter editor: load row into form / add new / reorder / delete
        $(document).on('click', '.btn-edit-param-row', function() {
            const row = $(this).closest('tr');
            const pType = row.data('input-type') || 'numeric';
            $('#param-id-input').val(row.data('param-id'));
            $('#param-sort-order-input').val(row.data('sort-order'));
            $('#param-name-input').val(row.data('param-name'));
            $('#param-short-code').val(row.data('short-code'));
            $('#param-unit-input').val(row.data('unit'));
            if (pType === 'options') {
                $('#btn-ie-select').prop('checked', true);
            } else if (pType === 'formula') {
                $('#btn-ie-formula').prop('checked', true);
            } else {
                $('#btn-ie-input').prop('checked', true);
                if (pType === 'text') $('#btn-sub-text').prop('checked', true);
                else $('#btn-sub-numeric').prop('checked', true);
            }
            syncInputTypeState();
            $('#param-method-input').val(row.data('method'));
            $('#param-decimals-input').val(row.data('decimal-places'));
            $('#formula-input').val(row.data('formula'));
            renderOptionsTable(row.data('options'), row.data('options-state'));
            $('#param-editor-mode-title').text('Editing: ' + row.data('param-name'));
            $('#param-name-input').focus();
        });

        $('#btn-new-parameter').on('click', function() {
            const nextOrder = $('#params-list-tbody tr[data-param-id]').length + 1;
            $('#param-id-input').val('');
            $('#param-sort-order-input').val(nextOrder);
            $('#param-name-input').val('');
            $('#param-short-code').val('');
            $('#param-unit-input').val('');
            $('#btn-ie-input').prop('checked', true);
            $('#btn-sub-numeric').prop('checked', true);
            syncInputTypeState();
            $('#param-method-input').val('Automated Analyzer');
            $('#param-decimals-input').val(2);
            $('#formula-input').val('');
            renderOptionsTable([], {});
            $('#param-editor-mode-title').text('New Parameter Configuration');
            $('#param-name-input').focus();
        });

        function persistParameterOrder() {
            const ids = [];
            $('#params-list-tbody tr[data-param-id]').each(function(idx) {
                $(this).find('.param-sort-idx').text(idx + 1);
                ids.push($(this).data('param-id'));
            });
            if (!ids.length) return;
            $.post("{{ route('lab.masters.tests.parameters.reorder', $test->id) }}", {
                _token: $('meta[name="csrf-token"]').attr('content'),
                parameter_ids: ids
            }).done(function(res) {
                if (window.lisToast) window.lisToast(res.message || 'Order saved.', 'info');
            });
        }

        $(document).on('click', '.btn-move-param-up', function() {
            const row = $(this).closest('tr');
            const prev = row.prev('tr[data-param-id]');
            if (prev.length) {
                row.insertBefore(prev);
                persistParameterOrder();
            }
        });

        $(document).on('click', '.btn-move-param-down', function() {
            const row = $(this).closest('tr');
            const next = row.next('tr[data-param-id]');
            if (next.length) {
                row.insertAfter(next);
                persistParameterOrder();
            }
        });

        // Drag-and-Drop reordering for Test Master parameter table
        let draggedMasterRow = null;
        $(document).on('dragstart', '#params-list-tbody tr[data-param-id]', function(e) {
            const tag = (e.target.tagName || '').toLowerCase();
            if (tag === 'button' || tag === 'input' || tag === 'select' || tag === 'a') {
                e.preventDefault();
                return;
            }
            draggedMasterRow = this;
            $(this).css('opacity', '0.45');
            if (e.originalEvent && e.originalEvent.dataTransfer) {
                e.originalEvent.dataTransfer.effectAllowed = 'move';
                e.originalEvent.dataTransfer.setData('text/plain', String($(this).data('param-id')));
            }
        });
        $(document).on('dragover', '#params-list-tbody tr[data-param-id]', function(e) {
            if (!draggedMasterRow || draggedMasterRow === this) return;
            e.preventDefault();
            const rect = this.getBoundingClientRect();
            const clientY = e.originalEvent ? e.originalEvent.clientY : e.clientY;
            $('#params-list-tbody tr[data-param-id]').css({ 'border-top': '', 'border-bottom': '' });
            if (clientY < rect.top + rect.height / 2) {
                $(this).css('border-top', '2px solid #0284c7');
            } else {
                $(this).css('border-bottom', '2px solid #0284c7');
            }
        });
        $(document).on('drop', '#params-list-tbody tr[data-param-id]', function(e) {
            if (!draggedMasterRow || draggedMasterRow === this) return;
            e.preventDefault();
            const hasTop = this.style.borderTop !== '';
            if (hasTop) {
                $(draggedMasterRow).insertBefore(this);
            } else {
                $(draggedMasterRow).insertAfter(this);
            }
            $('#params-list-tbody tr[data-param-id]').css({ 'opacity': '', 'border-top': '', 'border-bottom': '' });
            draggedMasterRow = null;
            persistParameterOrder();
        });
        $(document).on('dragend', '#params-list-tbody tr[data-param-id]', function() {
            $('#params-list-tbody tr[data-param-id]').css({ 'opacity': '', 'border-top': '', 'border-bottom': '' });
            draggedMasterRow = null;
        });

        $(document).on('click', '.btn-delete-param-row', function() {
            const pid = $(this).data('param-id');
            const pname = $(this).data('param-name');
            if (!confirm('Remove parameter "' + pname + '" from this test? Historical patient reports will remain intact.')) return;

            $.ajax({
                url: "/lab/masters/tests/{{ $test->id }}/parameters/" + pid,
                type: 'DELETE',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (window.lisToast) window.lisToast(res.message || 'Parameter removed.', 'warning');
                    setTimeout(() => window.location.reload(), 350);
                },
                error: function(xhr) {
                    alert(xhr.responseJSON?.message || 'Failed to remove parameter.');
                }
            });
        });

        // 2c. Unisex toggle on Reference Ranges tab
        $('#chk-unisex-range').on('change', function() {
            const isUnisex = $(this).is(':checked');
            if (isUnisex) {
                $('#female-range-col').hide();
                $('#male-range-col').removeClass('col-lg-6').addClass('col-12');
                $('#male-range-heading').text('⚥ UNISEX (ALL GENDERS) REFERENCE RANGES');
                $('.male-sex-input').val('both');
            } else {
                $('#female-range-col').show();
                $('#male-range-col').removeClass('col-12').addClass('col-lg-6');
                $('#male-range-heading').text('♂ MALE REFERENCE RANGES');
                $('.male-sex-input').val('male');
            }
        });

        // 2d. Parameter selector in Reference Ranges tab
        @php
            $paramsRangeMap = $parameters->mapWithKeys(function($p) {
                return [$p->id => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'short_code' => $p->short_code,
                    'unit' => $p->unit,
                    'input_type' => $p->input_type,
                    'method' => $p->method,
                    'decimal_places' => $p->decimal_places,
                    'formula' => $p->formula,
                    'options' => $p->options ?? [],
                    'options_state' => $p->options_state ?? [],
                    'sort_order' => $p->sort_order,
                    'ranges' => $p->referenceRanges->map(fn($r) => [
                        'sex' => $r->sex,
                        'age_from_days' => $r->age_from_days,
                        'low' => $r->low,
                        'high' => $r->high,
                        'critical_low' => $r->critical_low,
                        'critical_high' => $r->critical_high,
                        'text_range' => $r->text_range,
                    ])->values(),
                ]];
            });
        @endphp
        const paramsRangeMap = @json($paramsRangeMap);
        const ageBrackets = [0, 31, 366, 4016];

        $('#range-param-selector').on('change', function() {
            const pid = $(this).val();
            const p = paramsRangeMap[pid];
            if (!p) return;

            // Sync hidden form-save-parameters so saving ranges targets this parameter
            $('#param-id-input').val(p.id);
            $('#param-sort-order-input').val(p.sort_order || 1);
            $('#param-name-input').val(p.name);
            $('#param-short-code').val(p.short_code);
            $('#param-unit-input').val(p.unit || '');
            $('#param-input-type').val(p.input_type || 'numeric');
            $('#param-method-input').val(p.method || 'Automated Analyzer');
            $('#param-decimals-input').val(p.decimal_places ?? 2);
            $('#formula-input').val(p.formula || '');
            renderOptionsTable(p.options || [], p.options_state || {});

            const allBoth = p.ranges.length > 0 && p.ranges.every(r => r.sex === 'both');
            $('#chk-unisex-range').prop('checked', allBoth).trigger('change');

            ageBrackets.forEach((fromDays, idx) => {
                const mR = p.ranges.find(r => (r.sex === 'male' || r.sex === 'both') && Number(r.age_from_days) === fromDays);
                const fR = p.ranges.find(r => (r.sex === 'female' || r.sex === 'both') && Number(r.age_from_days) === fromDays);

                $(`input[name="ranges[${idx}][low]"]`).val(mR?.low ?? '');
                $(`input[name="ranges[${idx}][high]"]`).val(mR?.high ?? '');
                $(`input[name="ranges[${idx}][critical_low]"]`).val(mR?.critical_low ?? '');
                $(`input[name="ranges[${idx}][critical_high]"]`).val(mR?.critical_high ?? '');
                $(`input[name="ranges[${idx}][text_range]"]`).val(mR?.text_range ?? '');

                const fIdx = idx + 4;
                $(`input[name="ranges[${fIdx}][low]"]`).val(fR?.low ?? '');
                $(`input[name="ranges[${fIdx}][high]"]`).val(fR?.high ?? '');
                $(`input[name="ranges[${fIdx}][critical_low]"]`).val(fR?.critical_low ?? '');
                $(`input[name="ranges[${fIdx}][critical_high]"]`).val(fR?.critical_high ?? '');
                $(`input[name="ranges[${fIdx}][text_range]"]`).val(fR?.text_range ?? '');
            });
        });

        // 3. Insert operator into formula input
        $('.btn-insert-op').on('click', function() {
            const op = $(this).data('op');
            const input = $('#formula-input');
            input.val(input.val() + ' ' + op + ' ');
            input.focus();
        });

        // 4. Copy Male to Female reference ranges
        $('#btn-copy-male-to-female').on('click', function() {
            for (let i = 0; i < 4; i++) {
                const low = $(`input[name="ranges[${i}][low]"]`).val();
                const high = $(`input[name="ranges[${i}][high]"]`).val();
                const critLow = $(`input[name="ranges[${i}][critical_low]"]`).val();
                const critHigh = $(`input[name="ranges[${i}][critical_high]"]`).val();

                const fIdx = i + 4;
                $(`input[name="ranges[${fIdx}][low]"]`).val(low);
                $(`input[name="ranges[${fIdx}][high]"]`).val(high);
                $(`input[name="ranges[${fIdx}][critical_low]"]`).val(critLow);
                $(`input[name="ranges[${fIdx}][critical_high]"]`).val(critHigh);
                $(`input[name="ranges[${fIdx}][text_range]"]`).val($(`input[name="ranges[${i}][text_range]"]`).val());
            }
            if (window.lisToast) {
                window.lisToast('Copied Male ranges to Female successfully.', 'info');
            } else {
                alert('Copied Male ranges to Female successfully.');
            }
        });

        // 5. Add component test to group profile
        $('#btn-add-child-test').on('click', function() {
            const sel = $('#select-add-child-test option:selected');
            const id = sel.val();
            if (!id) return;
            const name = sel.data('name');
            const code = sel.data('code') || 'N/A';

            $('#tr-no-components').remove();
            const count = $('#components-tbody tr').length + 1;
            const safeName = $('<div>').text(name).html();
            const safeCode = $('<div>').text(code).html();

            const row = $(`
                <tr>
                    <td style="text-align: center;">
                        <input type="hidden" name="component_ids[]" value="${id}">
                        <span class="badge bg-light text-dark border font-monospace">#${count}</span>
                    </td>
                    <td><span class="badge bg-light text-dark border font-monospace">${safeCode}</span></td>
                    <td><strong>${safeName}</strong></td>
                    <td style="text-align: center;" class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-move-comp-up" style="font-size: 10.5px; padding: 1.5px 6px;" title="Move Up"><i class="uil uil-arrow-up"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-move-comp-down me-1" style="font-size: 10.5px; padding: 1.5px 6px;" title="Move Down"><i class="uil uil-arrow-down"></i></button>
                        <a href="/lab/masters/tests/${id}/edit" target="_blank" class="btn btn-sm btn-outline-primary me-1" style="font-size: 10.5px; padding: 1.5px 6px;" title="Open Component Test"><i class="uil uil-external-link-alt"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-danger" style="font-size: 10.5px; padding: 1.5px 7px;" onclick="if(confirm('Remove ${safeName.replace(/'/g, "\\'")} from this profile?')) removeComponentRow(this, ${id}, '${safeName.replace(/'/g, "\\'")}', '${safeCode}');" title="Remove test from profile">
                            <i class="uil uil-trash-alt me-1"></i>Remove
                        </button>
                    </td>
                </tr>
            `);
            $('#components-tbody').append(row);
            sel.remove();
            $('#select-add-child-test').val('');
            updateComponentCountBadge();
        });

        // 6. Global remove component function
        window.removeComponentRow = function(btn, testId, testName, testCode) {
            $(btn).closest('tr').remove();
            // Re-add to dropdown
            $('#select-add-child-test').append(
                $('<option>', {
                    value: testId,
                    text: testName + ' (' + testCode + ')',
                    'data-name': testName,
                    'data-code': testCode
                })
            );
            updateComponentCountBadge();
            if ($('#components-tbody tr').length === 0) {
                $('#components-tbody').html(`
                    <tr id="tr-no-components">
                        <td colspan="4" class="text-center py-4 text-muted">
                            <i class="uil uil-layers-alt fs-2 text-secondary opacity-50 d-block mb-1"></i>
                            <div class="fw-semibold">No component tests added to this profile yet.</div>
                            <div class="small">Use the selector above to add investigations to this panel.</div>
                        </td>
                    </tr>
                `);
            }
        };

        function updateComponentCountBadge() {
            const count = $('#components-tbody input[name="component_ids[]"]').length;
            $('#badge-components-count').text(count + ' Components');
            $('#components-tbody tr').each(function(idx) {
                $(this).find('.comp-seq-badge, .badge:first').first().text('#' + (idx + 1));
            });
        }

        $(document).on('click', '.btn-move-comp-up', function() {
            const row = $(this).closest('tr');
            const prev = row.prev('tr');
            if (prev.length) {
                row.insertBefore(prev);
                updateComponentCountBadge();
            }
        });

        $(document).on('click', '.btn-move-comp-down', function() {
            const row = $(this).closest('tr');
            const next = row.next('tr');
            if (next.length) {
                row.insertAfter(next);
                updateComponentCountBadge();
            }
        });

        // 7. Save Parameters only (AJAX)
        $('#btn-save-parameters-only').on('click', function() {
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="uil uil-spinner uil-spin me-1"></i> Saving...');
            const formData = $('#form-save-parameters').serializeArray();
            const payload = {};
            formData.forEach(item => {
                if (item.name === 'template[normal]' || item.name === 'template[abnormal]') return;
                payload[item.name] = item.value;
            });
            payload.template = {
                normal: $('#template-normal-input').val() || '',
                abnormal: $('#template-abnormal-input').val() || ''
            };
            payload.biological_reference_type = $('.bio-ref-type-radio:checked').val() || 'within_range';

            const opts = [];
            const optState = {};
            $('#options-tbody tr.option-row').each(function() {
                const v = $(this).find('.opt-val-input').val().trim();
                const st = $(this).find('.opt-state-select').val() || 'normal';
                if (v !== '') {
                    opts.push(v);
                    optState[v] = st;
                }
            });
            payload.options = opts;
            payload.options_state = optState;

            $.ajax({
                url: "{{ route('lab.masters.tests.parameters', $test->id) }}",
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload)
            })
            .done(function(res) {
                if (res.success) {
                    if (window.lisToast) window.lisToast(res.message, 'success');
                    else alert(res.message);
                    setTimeout(() => window.location.reload(), 400);
                }
            })
            .fail(function(xhr) {
                alert(xhr.responseJSON?.message || 'Failed to save parameters.');
            })
            .always(function() {
                btn.prop('disabled', false).html('<i class="uil uil-check-circle me-1"></i> Save Parameter Settings');
            });
        });

        // 8. Save Reference Ranges (AJAX)
        $('#btn-save-ranges-all').on('click', function() {
            const btn = $(this);
            let rangeData = $('#form-save-ranges').serialize();
            if ($('#chk-unisex-range').is(':checked')) {
                // Only submit male/both rows (indices 0..3) when unisex is active
                rangeData = $('#form-save-ranges').find('input:not([name^="ranges[4]"], [name^="ranges[5]"], [name^="ranges[6]"], [name^="ranges[7]"])').serialize();
            }

            let optsQuery = '';
            $('#options-tbody tr.option-row').each(function(idx) {
                const v = $(this).find('.opt-val-input').val().trim();
                const st = $(this).find('.opt-state-select').val() || 'normal';
                if (v !== '') {
                    optsQuery += '&options[' + idx + ']=' + encodeURIComponent(v);
                    optsQuery += '&options_state[' + encodeURIComponent(v) + ']=' + encodeURIComponent(st);
                }
            });

            btn.prop('disabled', true).html('<i class="uil uil-spinner uil-spin me-1"></i> Saving Ranges...');

            $.ajax({
                url: "{{ route('lab.masters.tests.parameters', $test->id) }}",
                type: "POST",
                data: $('#form-save-parameters').serialize() + '&' + rangeData + optsQuery,
                success: function(res) {
                    if (res.success) {
                        if (window.lisToast) window.lisToast(res.message, 'success');
                        else alert(res.message);
                    }
                },
                error: function(xhr) {
                    alert(xhr.responseJSON?.message || 'Error saving reference ranges.');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="uil uil-check-circle me-1"></i> Save Reference Ranges & Sync Matrix');
                }
            });
        });

        // 9. Save Pricing (AJAX)
        $('#btn-save-pricing-action').on('click', function() {
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="uil uil-spinner uil-spin me-1"></i> Saving Pricing...');

            $.post("{{ route('lab.masters.tests.pricing', $test->id) }}", $('#form-save-pricing').serialize())
            .done(function(res) {
                if (res.success) {
                    if (window.lisToast) window.lisToast(res.message, 'success');
                    else alert(res.message);
                }
            })
            .fail(function(xhr) {
                alert(xhr.responseJSON?.message || 'Error saving pricing.');
            })
            .always(function() {
                btn.prop('disabled', false).html('<i class="uil uil-check-circle me-1"></i> Save Pricing & Sync Rate Lists');
            });
        });

        // 10. Quick Status Toggle
        $('.btn-toggle-status').on('click', function(e) {
            e.preventDefault();
            const btn = $(this);
            const spanText = btn.find('span');
            const icon = btn.find('i');

            btn.prop('disabled', true).css('opacity', '0.7');
            icon.removeClass('uil-check-circle uil-times-circle').addClass('uil-spinner uil-spin');

            $.post(`/lab/masters/tests/{{ $test->id }}/toggle`, {
                _token: $('meta[name="csrf-token"]').attr('content')
            })
            .done(function(res) {
                if (res.success) {
                    if (res.active) {
                        btn.removeClass('btn-status-inactive').addClass('btn-status-active');
                        spanText.text('Status: Active');
                        icon.removeClass('uil-spinner uil-spin uil-times-circle').addClass('uil-check-circle');
                    } else {
                        btn.removeClass('btn-status-active').addClass('btn-status-inactive');
                        spanText.text('Status: Inactive');
                        icon.removeClass('uil-spinner uil-spin uil-check-circle').addClass('uil-times-circle');
                    }
                    if (window.lisToast) window.lisToast(res.message, 'success');
                }
            })
            .fail(function() {
                alert('Failed to update status. Please try again.');
                icon.removeClass('uil-spinner uil-spin').addClass(btn.hasClass('btn-status-active') ? 'uil-check-circle' : 'uil-times-circle');
            })
            .always(function() {
                btn.prop('disabled', false).css('opacity', '1');
            });
        });
    });
})(jQuery);
</script>
@endpush
