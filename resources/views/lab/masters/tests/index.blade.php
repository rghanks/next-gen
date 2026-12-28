@extends('lab.layouts.app')

@section('title', 'Lab Test & Profile Catalog Master | LIS')
@section('context', 'masters')
@section('page-title', 'Test Catalog Master')
@section('page-description', 'Manage investigations, panels, reference ranges, specimen requirements, and hospital pricing.')

@push('styles')
<style>
    /* Catalog Header Card */
    .catalog-header-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 10px 14px;
        margin-bottom: 8px;
    }

    /* Filter & Status Tabs */
    .catalog-filter-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 8px 12px;
        margin-bottom: 8px;
    }

    .filter-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 600;
        border-radius: 5px;
        text-decoration: none;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #334155;
        transition: all 0.15s ease;
    }

    .filter-tab-pill:hover {
        background-color: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .filter-tab-pill.active {
        background-color: #0284c7 !important;
        border-color: #0369a1 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(2,132,199,0.25);
    }

    .filter-tab-pill .pill-badge {
        font-size: 10px;
        padding: 1.5px 6px;
        border-radius: 10px;
        background: #e2e8f0;
        color: #1e293b;
        font-weight: 700;
    }

    .filter-tab-pill.active .pill-badge {
        background: rgba(255, 255, 255, 0.28);
        color: #ffffff;
    }

    /* Main Catalog Table */
    .catalog-table-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        overflow: hidden;
    }

    .table-container {
        max-height: calc(100vh - 220px);
        overflow-y: auto;
    }

    .table-catalog {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    /* Table Header */
    .table-catalog thead th {
        background-color: #252f4a !important;
        color: #ffffff !important;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        padding: 7px 8px;
        vertical-align: middle;
        border-top: none;
        border-bottom: 2px solid #1e293b;
        border-right: 1px solid rgba(255, 255, 255, 0.12);
        position: sticky;
        top: 0;
        z-index: 2;
        white-space: nowrap;
    }

    .table-catalog thead th:last-child {
        border-right: none;
    }

    /* Table Body */
    .table-catalog tbody td {
        padding: 5px 8px;
        font-size: 11.5px;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #f1f5f9;
        color: #1e293b;
    }

    .table-catalog tbody td:last-child {
        border-right: none;
    }

    .table-catalog tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .table-catalog tbody tr:hover {
        background-color: #e0f2fe !important;
        transition: background-color 0.12s ease;
    }

    /* Code Pill */
    .test-code-badge {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 10.5px;
        font-weight: 700;
        background-color: #f1f5f9;
        color: #0f172a;
        padding: 2px 6px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        white-space: nowrap;
    }

    /* Type Badges */
    .badge-test-single {
        background-color: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-weight: 600;
        font-size: 10.5px;
        padding: 2px 7px;
        border-radius: 4px;
        white-space: nowrap;
    }

    .badge-test-group {
        background-color: #faf5ff;
        color: #7e22ce;
        border: 1px solid #e9d5ff;
        font-weight: 700;
        font-size: 10.5px;
        padding: 2px 7px;
        border-radius: 4px;
        white-space: nowrap;
    }

    .badge-test-package {
        background-color: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        font-weight: 700;
        font-size: 10.5px;
        padding: 2px 7px;
        border-radius: 4px;
        white-space: nowrap;
    }

    .pkg-search-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 10px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        font-size: 12px;
        transition: background-color 0.12s ease;
    }
    .pkg-search-item:hover {
        background-color: #e0f2fe;
    }
    .pkg-search-item.is-selected {
        background-color: #ecfdf5;
        color: #065f46;
    }

    /* Status Toggle Button */
    .btn-toggle-status {
        font-size: 10.5px;
        font-weight: 700;
        padding: 2px 8px;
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

    /* Action Configure Button */
    .btn-configure {
        background-color: #1e293b;
        border: 1px solid #0f172a;
        color: #ffffff !important;
        font-size: 10.5px;
        font-weight: 600;
        padding: 2.5px 8px;
        border-radius: 4px;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        display: inline-flex;
        align-items: center;
        gap: 3px;
        transition: all 0.15s ease;
    }

    .btn-configure:hover {
        background-color: #0f172a;
        box-shadow: 0 2px 4px rgba(0,0,0,0.25);
        transform: translateY(-1px);
    }

    /* Price Badge & Inline Editor */
    .price-tag {
        font-weight: 700;
        color: #0f172a;
        font-size: 11.5px;
    }

    .inline-price-box {
        position: relative;
    }

    .inline-price-input {
        width: 82px;
        height: 26px;
        font-size: 11.5px;
        font-weight: 700;
        text-align: right;
        padding: 2px 6px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        background-color: #ffffff;
        color: #0f172a;
        transition: all 0.2s ease;
    }

    .inline-price-input:hover {
        border-color: #94a3b8;
    }

    .inline-price-input:focus {
        border-color: #0284c7;
        background-color: #f0f9ff;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.2);
        outline: none;
    }

    .inline-price-input.price-saving {
        background-color: #f1f5f9;
        color: #94a3b8;
        cursor: wait;
    }

    .inline-price-input.price-saved {
        background-color: #dcfce7 !important;
        border-color: #22c55e !important;
        color: #15803d !important;
        transition: background-color 0.4s ease, border-color 0.4s ease;
    }

    .inline-price-input.price-error {
        background-color: #fee2e2 !important;
        border-color: #ef4444 !important;
        color: #b91c1c !important;
    }

    .btn-save-price {
        height: 26px;
        width: 26px;
        padding: 0 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 4px;
        font-size: 13px;
        flex-shrink: 0;
    }

    /* Pagination Styling */
    .pagination {
        margin-bottom: 0;
        gap: 2px;
    }

    .pagination .page-item .page-link {
        font-size: 11.5px;
        padding: 3px 8px;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        line-height: 1.4;
        background-color: #ffffff;
    }

    .pagination .page-item .page-link:hover {
        background-color: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .pagination .page-item.active .page-link {
        background-color: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(2, 132, 199, 0.25);
    }

    .pagination .page-item.disabled .page-link {
        color: #94a3b8;
        background-color: #f8fafc;
        border-color: #e2e8f0;
    }

    .pagination svg,
    nav svg {
        width: 14px !important;
        height: 14px !important;
        max-width: 14px !important;
        max-height: 14px !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-2 py-1">

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- 1. HEADER SECTION & MAIN ACTIONS                               --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="catalog-header-card d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #e0f2fe; color: #0284c7;">
                <i class="uil uil-sliders-v-alt fs-5"></i>
            </div>
            <div>
                <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                    <span>Lab Test & Diagnostic Catalog Master</span>
                    <span class="badge bg-primary text-white" style="font-size: 11px;">{{ number_format($counts['total']) }} Items</span>
                </h6>
                <div class="text-muted" style="font-size: 11px;">Manage investigations, group panels, reference ranges, specimen tubes & hospital pricing.</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btn-open-create-package" class="btn btn-sm text-white fw-semibold shadow-sm" style="background-color: #0d9488; border-color: #0f766e; font-size: 11.5px; padding: 4px 12px;">
                <i class="uil uil-box me-1"></i> Create Package
            </button>
            <a href="{{ route('lab.masters.tests.create') }}" class="btn btn-sm btn-success text-white fw-semibold shadow-sm" style="background-color: #16a34a; border-color: #15803d; font-size: 11.5px; padding: 4px 12px;">
                <i class="uil uil-plus-circle me-1"></i> Add New Test / Group
                <span class="badge bg-white text-success ms-1" style="font-size: 9.5px; vertical-align: middle;">Alt+N</span>
            </a>
            <a href="{{ route('lab.masters.tests.index') }}" class="btn btn-sm btn-outline-secondary" style="font-size: 11.5px; padding: 4px 10px;" title="Reset filters & reload catalog">
                <i class="uil uil-refresh me-1"></i> Refresh
            </a>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- 2. FILTER PILLS & SEARCH BAR                                   --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="catalog-filter-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            {{-- Category Filter Pills --}}
            <div class="d-flex align-items-center flex-wrap gap-1">
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'all', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'all' ? 'active' : '' }}">
                    <i class="uil uil-apps"></i>
                    <span>All Items</span>
                    <span class="pill-badge">{{ $counts['total'] }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'single', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'single' ? 'active' : '' }}">
                    <i class="uil uil-flask"></i>
                    <span>Single Tests</span>
                    <span class="pill-badge">{{ $counts['single'] }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'group', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'group' ? 'active' : '' }}">
                    <i class="uil uil-layers"></i>
                    <span>Group Panels</span>
                    <span class="pill-badge">{{ $counts['group'] }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'packages', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'packages' ? 'active' : '' }}">
                    <i class="uil uil-box text-success"></i>
                    <span>Packages</span>
                    <span class="pill-badge">{{ $counts['packages'] ?? 0 }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'active', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'active' ? 'active' : '' }}">
                    <i class="uil uil-check-circle text-success"></i>
                    <span>Active</span>
                    <span class="pill-badge">{{ $counts['active'] }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'inactive', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'inactive' ? 'active' : '' }}">
                    <i class="uil uil-times-circle text-secondary"></i>
                    <span>Inactive</span>
                    <span class="pill-badge">{{ $counts['inactive'] }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'missing_range', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'missing_range' ? 'active' : '' }}">
                    <i class="uil uil-exclamation-triangle text-warning"></i>
                    <span>Missing Range</span>
                    <span class="pill-badge">{{ $counts['missing_range'] ?? 0 }}</span>
                </a>
                <a href="{{ route('lab.masters.tests.index', ['tab' => 'outsource', 'q' => $search, 'department' => $department]) }}"
                   class="filter-tab-pill {{ $tab === 'outsource' ? 'active' : '' }}">
                    <i class="uil uil-external-link-alt text-info"></i>
                    <span>Outsourced</span>
                    <span class="pill-badge">{{ $counts['outsource'] ?? 0 }}</span>
                </a>
            </div>

            {{-- Department & Keyword Search Form --}}
            <form method="GET" action="{{ route('lab.masters.tests.index') }}" class="d-flex align-items-center flex-wrap gap-1 m-0">
                <input type="hidden" name="tab" value="{{ $tab }}">

                {{-- Department Dropdown --}}
                @if($departments->isNotEmpty())
                <select name="department" class="form-select form-select-sm" style="height: 30px; font-size: 11px; max-width: 170px;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ $department === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                    @endforeach
                </select>
                @endif

                {{-- Search Input --}}
                <div class="input-group input-group-sm" style="width: 250px;">
                    <span class="input-group-text bg-light border-end-0" style="height: 30px; font-size: 11px;">
                        <i class="uil uil-search text-muted"></i>
                    </span>
                    <input type="text" name="q" id="catalog-search-input" value="{{ $search }}" class="form-control border-start-0" placeholder="Search test name, code, LOINC... (/)" style="height: 30px; font-size: 11.5px;">
                </div>

                <button type="submit" class="btn btn-sm btn-primary fw-semibold" style="height: 30px; font-size: 11px; padding: 0 10px;">
                    <i class="uil uil-filter me-1"></i>Filter
                </button>

                @if($search || $department)
                    <a href="{{ route('lab.masters.tests.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-danger" style="height: 30px; font-size: 11px; padding: 0 8px;" title="Clear search & filters">
                        <i class="uil uil-times me-1"></i>Clear
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- 3. TEST CATALOG TABLE                                          --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="catalog-table-card">
        <div class="table-container">
            <table class="table-catalog" id="test-catalog-table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">ID</th>
                        <th style="width: 100px;">Code</th>
                        <th>Investigation / Profile Name</th>
                        <th style="width: 130px; text-align: center;">Type</th>
                        <th style="width: 150px;">Department</th>
                        <th style="width: 130px;">Sample & Vial</th>
                        <th style="width: 65px; text-align: center;">TAT</th>
                        <th style="width: 125px; text-align: right;">Price (₹)</th>
                        <th style="width: 85px; text-align: center;">Status</th>
                        <th style="width: 100px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tests as $idx => $t)
                    @php
                        $groupAttrs = is_array($t->group_attributes) ? $t->group_attributes : [];
                        $deptName = $groupAttrs['group'] ?? 'Clinical Lab';
                        $sampleData = $groupAttrs['sample'] ?? [];
                        $sampleType = $sampleData['sample_type'][0] ?? 'Blood';
                        $vial = $sampleData['vial'][0] ?? 'EDTA';
                        $tatVal = $groupAttrs['tat'] ?? 60;
                        
                        // Extract base price from charges
                        $chargeObj = $t->charges->first();
                        $priceVal = $chargeObj ? ($chargeObj->charges ?: $chargeObj->opd) : null;
                    @endphp
                    <tr data-id="{{ $t->id }}">
                        <!-- 1. ID -->
                        <td style="text-align: center; font-weight: bold; color: #64748b;">
                            #{{ $t->id }}
                        </td>

                        <!-- 2. Short Code -->
                        <td>
                            <span class="test-code-badge">{{ $t->short_code ?: 'N/A' }}</span>
                        </td>

                        <!-- 3. Investigation / Profile Name -->
                        <td>
                            <div class="fw-bold text-dark" style="font-size: 12px;">{{ $t->service }}</div>
                            @if($t->display_full_name && $t->display_full_name !== $t->service)
                                <div class="text-muted" style="font-size: 10.5px;">{{ $t->display_full_name }}</div>
                            @endif
                            @if($t->loinc_code)
                                <span class="badge bg-light text-secondary border mt-1" style="font-size: 9.5px; font-weight: normal;">
                                    LOINC: <code>{{ $t->loinc_code }}</code>
                                </span>
                            @endif
                        </td>

                        <!-- 4. Type -->
                        <td style="text-align: center;">
                            @if($t->flag === 'lab_package')
                                @php
                                    $pkgComps = $packageComponentsMap[$t->id] ?? [];
                                    $pkgMrp = array_sum(array_column($pkgComps, 'price'));
                                @endphp
                                <span class="badge-test-package" title="Health package containing {{ count($pkgComps) }} billed tests">
                                    <i class="uil uil-box me-1"></i>Package ({{ count($pkgComps) }} tests)
                                </span>
                                @if($pkgMrp > 0 && $priceVal !== null && (float)$priceVal < $pkgMrp)
                                    <div class="mt-1 text-success fw-semibold" style="font-size: 9.5px;">
                                        MRP ₹{{ number_format($pkgMrp, 0) }} • Save ₹{{ number_format($pkgMrp - (float)$priceVal, 0) }}
                                    </div>
                                @endif
                            @elseif($t->is_group)
                                <span class="badge-test-group" title="Group Profile composed of multiple component tests">
                                    <i class="uil uil-layers me-1"></i>Profile ({{ $t->group_tests_count }} tests)
                                </span>
                            @else
                                <span class="badge-test-single" title="Discrete single test">
                                    <i class="uil uil-flask me-1"></i>Single ({{ $t->lab_parameters_count }} param)
                                </span>
                                @php
                                    $hasRange = $t->labParameters->contains(fn($p) => $p->referenceRanges->isNotEmpty());
                                    $isOut = (bool) ($ga['is_outsource'] ?? false);
                                @endphp
                                @if(!$hasRange)
                                    <div class="mt-1"><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 9.5px;">No Range</span></div>
                                @endif
                                @if($isOut)
                                    <div class="mt-1"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 9.5px;">Outsourced</span></div>
                                @endif
                            @endif
                        </td>

                        <!-- 5. Department -->
                        <td>
                            <span class="fw-semibold text-secondary" style="font-size: 11px;">
                                <i class="uil uil-building me-1 text-muted"></i>{{ $deptName }}
                            </span>
                        </td>

                        <!-- 6. Sample & Vial -->
                        <td>
                            <div class="fw-semibold text-dark" style="font-size: 11px;">{{ strtoupper($sampleType) }}</div>
                            <div class="text-muted" style="font-size: 10px;">{{ strtoupper($vial) }} Container</div>
                        </td>

                        <!-- 7. TAT -->
                        <td style="text-align: center;">
                            <span class="badge bg-light text-dark border font-monospace" style="font-size: 10.5px;" title="Turnaround Time: {{ $tatVal }} minutes">
                                {{ $tatVal }}m
                            </span>
                        </td>

                        <!-- 8. Price (₹) Inline Editor -->
                        <td style="text-align: right;">
                            <div class="inline-price-box d-flex align-items-center justify-content-end gap-1">
                                <span class="text-muted fw-bold" style="font-size: 11px;">₹</span>
                                <input type="number" 
                                       step="any" 
                                       min="0"
                                       class="form-control form-control-sm inline-price-input" 
                                       data-id="{{ $t->id }}" 
                                       data-name="{{ $t->service }}"
                                       data-orig="{{ $priceVal !== null ? (float)$priceVal : 0 }}"
                                       value="{{ $priceVal !== null ? (float)$priceVal : '' }}" 
                                       placeholder="0.00"
                                       title="Edit charge inline (Press Enter or leave field to save)">
                                <button type="button" 
                                        class="btn btn-sm btn-success btn-save-price d-none" 
                                        data-id="{{ $t->id }}" 
                                        title="Save charge">
                                    <i class="uil uil-check"></i>
                                </button>
                            </div>
                        </td>

                        <!-- 9. Status (Interactive Toggle) -->
                        <td style="text-align: center;">
                            <button type="button" 
                                    class="btn-toggle-status {{ $t->active ? 'btn-status-active' : 'btn-status-inactive' }}" 
                                    data-id="{{ $t->id }}" 
                                    title="Click to toggle Active/Inactive">
                                <i class="uil {{ $t->active ? 'uil-check-circle' : 'uil-times-circle' }} me-1"></i>
                                <span>{{ $t->active ? 'Active' : 'Inactive' }}</span>
                            </button>
                        </td>

                        <!-- 10. Actions -->
                        <td style="text-align: center;" class="text-nowrap">
                            @if($t->flag === 'lab_package')
                                @php
                                    $pkgPayload = [
                                        'id' => $t->id,
                                        'name' => $t->service,
                                        'short_code' => $t->short_code ?? '',
                                        'department' => $deptName,
                                        'price' => $priceVal !== null ? (float) $priceVal : 0,
                                        'active' => (bool) $t->active,
                                        'components' => $packageComponentsMap[$t->id] ?? [],
                                    ];
                                @endphp
                                <button type="button"
                                        class="btn-configure border-0 btn-edit-package"
                                        style="background-color: #0d9488;"
                                        data-package="{{ json_encode($pkgPayload) }}"
                                        title="Edit package tests and price">
                                    <i class="uil uil-edit"></i> Edit Package
                                </button>
                            @else
                                <a href="{{ route('lab.masters.tests.edit', $t->id) }}" class="btn-configure" title="Configure test parameters, formulas, and pricing">
                                    <i class="uil uil-sliders-v-alt"></i> Configure
                                </a>
                            @endif
                            <form method="POST" action="{{ route('lab.masters.tests.clone', $t->id) }}" class="d-inline m-0" onsubmit="return confirm('Duplicate {{ addslashes($t->service) }}?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary ms-1" style="font-size: 10.5px; padding: 3px 7px;" title="Clone / Duplicate Test">
                                    <i class="uil uil-copy"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="uil uil-folder-open fs-1 text-secondary opacity-50 d-block mb-2"></i>
                            <div class="fw-semibold">No laboratory tests or profiles found.</div>
                            <div class="small">Try adjusting your search criteria or filter tabs.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- 4. FOOTER & PAGINATION                                         --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 px-3 border-top bg-light">
            <div class="text-muted" style="font-size: 11.5px;">
                <span class="badge bg-white text-dark border"><kbd>Alt+N</kbd></span> New Test &nbsp;•&nbsp; 
                <span class="badge bg-white text-dark border"><kbd>/</kbd></span> Quick Search &nbsp;•&nbsp; 
                Showing <strong>{{ $tests->firstItem() ?? 0 }}</strong> to <strong>{{ $tests->lastItem() ?? 0 }}</strong> of <strong>{{ $tests->total() }}</strong> records
            </div>
            <div>
                {{ $tests->withQueryString()->links() }}
            </div>
        </div>
    </div>

</div>

{{-- ══════════════════════════════════════════════════════════════ --}}
{{-- 5. CREATE / EDIT PACKAGE MODAL                                 --}}
{{-- ══════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="packageModal" tabindex="-1" aria-labelledby="packageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-2 px-3 text-white" style="background-color: #0f766e;">
                <h6 class="modal-title fw-bold mb-0" id="packageModalLabel">
                    <i class="uil uil-box me-1"></i> <span id="pkg-modal-title">Create New Lab Package</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="form-package" class="m-0">
                <input type="hidden" id="pkg_id" value="">
                <div class="modal-body p-3">
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small mb-1">Package Name <span class="text-danger">*</span></label>
                            <input type="text" id="pkg_name" class="form-control form-control-sm" placeholder="e.g., Full Body Checkup" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small mb-1">Short Code</label>
                            <input type="text" id="pkg_short_code" class="form-control form-control-sm" placeholder="e.g., FBC-PKG">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small mb-1">Package Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" id="pkg_price" class="form-control form-control-sm fw-bold text-end" placeholder="0.00" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small mb-1">Status</label>
                            <select id="pkg_active" class="form-select form-select-sm">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3">
                        {{-- Left: Search & Pick Tests --}}
                        <div class="col-md-6">
                            <div class="border rounded bg-white">
                                <div class="p-2 border-bottom bg-light">
                                    <div class="fw-semibold small text-dark mb-1">
                                        <i class="uil uil-search me-1 text-primary"></i>Select Tests to Include
                                    </div>
                                    <input type="text" id="pkg_test_search" class="form-control form-control-sm" placeholder="Search test or panel name / code...">
                                </div>
                                <div id="pkg_search_results" style="max-height: 260px; overflow-y: auto;">
                                    <div class="text-muted small text-center py-4">Type or wait to load available tests...</div>
                                </div>
                            </div>
                        </div>

                        {{-- Right: Selected Tests & Price Summary --}}
                        <div class="col-md-6">
                            <div class="border rounded bg-white d-flex flex-column h-100">
                                <div class="p-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small text-dark">
                                        <i class="uil uil-list-ul me-1 text-success"></i>Included Tests (<span id="pkg_selected_count">0</span>)
                                    </span>
                                    <button type="button" id="pkg_use_mrp_btn" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 11px;">
                                        Set price = MRP
                                    </button>
                                </div>
                                <div id="pkg_selected_list" class="flex-grow-1" style="max-height: 205px; overflow-y: auto;">
                                    <div class="text-muted small text-center py-4">No tests selected yet. Click tests on the left to add.</div>
                                </div>
                                <div class="p-2 border-top bg-light small">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Individual Tests MRP:</span>
                                        <strong id="pkg_mrp_total">₹0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Package Price:</span>
                                        <strong class="text-primary" id="pkg_price_preview">₹0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between border-top mt-1 pt-1">
                                        <span class="text-muted">Patient Savings:</span>
                                        <strong id="pkg_savings_preview" class="text-success">₹0.00 (0%)</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
                        <i class="uil uil-info-circle me-1"></i>
                        When this package is billed in <strong>Billing Desk</strong>, all included tests are automatically added to the bill and their charges are proportionally allocated to match the exact <strong>Package Price</strong>.
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btn-save-package" class="btn btn-sm text-white fw-semibold px-3" style="background-color: #0d9488; border-color: #0f766e;">
                        <i class="uil uil-check-circle me-1"></i> Save Package
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function($) {
    'use strict';

    const toggleUrlTemplate = "{{ route('lab.masters.tests.toggle', 999999) }}";
    const updateChargeUrlTemplate = "{{ route('lab.masters.tests.charge', 999999) }}";

    $(document).ready(function() {
        // 1. Inline Price Editor
        $(document).on('input', '.inline-price-input', function() {
            const input = $(this);
            const orig = parseFloat(input.data('orig')) || 0;
            const current = parseFloat(input.val()) || 0;
            const saveBtn = input.siblings('.btn-save-price');

            if (current !== orig) {
                saveBtn.removeClass('d-none');
            } else {
                saveBtn.addClass('d-none');
            }
        });

        // Trigger save on Enter key, cancel on Escape
        $(document).on('keydown', '.inline-price-input', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveInlinePrice($(this));
            } else if (e.key === 'Escape') {
                e.preventDefault();
                const orig = $(this).data('orig');
                $(this).val(orig > 0 ? orig : '');
                $(this).siblings('.btn-save-price').addClass('d-none');
                $(this).blur();
            }
        });

        // Trigger save on click of save checkmark button
        $(document).on('click', '.btn-save-price', function(e) {
            e.preventDefault();
            const input = $(this).siblings('.inline-price-input');
            saveInlinePrice(input);
        });

        // Trigger save on blur if changed
        $(document).on('blur', '.inline-price-input', function() {
            const input = $(this);
            const orig = parseFloat(input.data('orig')) || 0;
            const current = parseFloat(input.val()) || 0;
            if (current !== orig && !input.hasClass('price-saving')) {
                saveInlinePrice(input);
            }
        });

        function saveInlinePrice(input) {
            const testId = input.data('id');
            const orig = parseFloat(input.data('orig')) || 0;
            const val = input.val().trim();
            const charge = parseFloat(val) || 0;
            const saveBtn = input.siblings('.btn-save-price');

            if (charge < 0) {
                alert('Charge cannot be negative.');
                input.val(orig > 0 ? orig : '');
                saveBtn.addClass('d-none');
                return;
            }

            if (charge === orig && !saveBtn.is(':visible')) {
                return;
            }

            // Visual saving state
            input.prop('disabled', true).addClass('price-saving');
            saveBtn.prop('disabled', true).html('<i class="uil uil-spinner uil-spin"></i>').removeClass('d-none');

            const url = updateChargeUrlTemplate.replace('999999', testId);

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    charge: charge
                },
                success: function(res) {
                    input.data('orig', charge);
                    input.removeClass('price-saving price-error').addClass('price-saved');
                    saveBtn.addClass('d-none').prop('disabled', false).html('<i class="uil uil-check"></i>');

                    if (window.lisToast) {
                        window.lisToast(res.message || `Charge updated to ₹${charge.toFixed(2)}`, 'success');
                    }

                    setTimeout(function() {
                        input.removeClass('price-saved');
                    }, 1200);
                },
                error: function(xhr) {
                    input.removeClass('price-saving').addClass('price-error');
                    saveBtn.prop('disabled', false).html('<i class="uil uil-check"></i>');
                    let msg = 'Failed to update charge.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    if (window.lisToast) {
                        window.lisToast(msg, 'danger');
                    } else {
                        alert(msg);
                    }
                    setTimeout(function() {
                        input.removeClass('price-error');
                    }, 2000);
                },
                complete: function() {
                    input.prop('disabled', false);
                }
            });
        }

        // 2. Quick interactive AJAX status toggle
        $('.btn-toggle-status').on('click', function(e) {
            e.preventDefault();
            const btn = $(this);
            const testId = btn.data('id');
            const spanText = btn.find('span');
            const icon = btn.find('i');

            // Visual loading state
            btn.prop('disabled', true).css('opacity', '0.7');
            icon.removeClass('uil-check-circle uil-times-circle').addClass('uil-spinner uil-spin');

            const url = toggleUrlTemplate.replace('999999', testId);

            $.post(url, {
                _token: $('meta[name="csrf-token"]').attr('content')
            })
            .done(function(res) {
                if (res.success) {
                    if (res.active) {
                        btn.removeClass('btn-status-inactive').addClass('btn-status-active');
                        spanText.text('Active');
                        icon.removeClass('uil-spinner uil-spin uil-times-circle').addClass('uil-check-circle');
                    } else {
                        btn.removeClass('btn-status-active').addClass('btn-status-inactive');
                        spanText.text('Inactive');
                        icon.removeClass('uil-spinner uil-spin uil-check-circle').addClass('uil-times-circle');
                    }
                    if (window.lisToast) {
                        window.lisToast(res.message || 'Status updated successfully.', 'success');
                    }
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

        // 3. Keyboard shortcut: Alt+N for new test
        $(document).on('keydown', function(e) {
            if (e.altKey && (e.key === 'n' || e.key === 'N')) {
                e.preventDefault();
                window.location.href = "{{ route('lab.masters.tests.create') }}";
            }
            // Press '/' to jump to search input
            if (e.key === '/' && !$(e.target).is('input, textarea, select')) {
                e.preventDefault();
                $('#catalog-search-input').focus().select();
            }
        });

        // 4. Create / Edit Package Modal
        const pkgStoreUrl = "{{ route('lab.masters.tests.store') }}";
        const pkgUpdateUrlTemplate = "{{ route('lab.masters.tests.update', 999999) }}";
        const pkgSearchTestsUrl = "{{ route('lab.api.masters.search-tests') }}";
        const packagesTabUrl = "{{ route('lab.masters.tests.index', ['tab' => 'packages']) }}";
        let pkgSelectedTests = [];
        let pkgSearchTimer = null;

        function getPkgModal() {
            const el = document.getElementById('packageModal');
            return (typeof bootstrap !== 'undefined' && bootstrap.Modal)
                ? bootstrap.Modal.getOrCreateInstance(el)
                : null;
        }

        function escapePkgHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function updatePkgSummary() {
            const mrp = pkgSelectedTests.reduce((sum, t) => sum + (parseFloat(t.price) || 0), 0);
            const pkgPrice = Math.max(0, parseFloat($('#pkg_price').val()) || 0);
            const savings = mrp - pkgPrice;
            const pct = mrp > 0 ? ((savings / mrp) * 100) : 0;

            $('#pkg_selected_count').text(pkgSelectedTests.length);
            $('#pkg_mrp_total').text('₹' + mrp.toFixed(2));
            $('#pkg_price_preview').text('₹' + pkgPrice.toFixed(2));

            if (savings > 0.005) {
                $('#pkg_savings_preview').removeClass('text-danger text-muted').addClass('text-success')
                    .text(`₹${savings.toFixed(2)} (${pct.toFixed(1)}%)`);
            } else if (savings < -0.005) {
                $('#pkg_savings_preview').removeClass('text-success text-muted').addClass('text-danger')
                    .text(`+₹${Math.abs(savings).toFixed(2)} above MRP`);
            } else {
                $('#pkg_savings_preview').removeClass('text-success text-danger').addClass('text-muted')
                    .text('₹0.00 (0%)');
            }
        }

        function renderPkgSelectedList() {
            const box = $('#pkg_selected_list').empty();
            if (!pkgSelectedTests.length) {
                box.html('<div class="text-muted small text-center py-4">No tests selected yet. Click tests on the left to add.</div>');
                updatePkgSummary();
                return;
            }

            pkgSelectedTests.forEach((t, idx) => {
                const row = $(`
                    <div class="d-flex align-items-center justify-content-between px-2 py-1 border-bottom small">
                        <div class="text-truncate me-2">
                            <span class="text-muted me-1">${idx + 1}.</span>
                            <span class="fw-semibold text-dark">${escapePkgHtml(t.service)}</span>
                            ${t.short_code ? `<span class="text-muted">(${escapePkgHtml(t.short_code)})</span>` : ''}
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <span class="text-muted">₹${(parseFloat(t.price) || 0).toFixed(2)}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-pkg-test" data-id="${t.id}" title="Remove">
                                <i class="uil uil-times"></i>
                            </button>
                        </div>
                    </div>
                `);
                box.append(row);
            });

            updatePkgSummary();
        }

        function loadPkgAvailableTests(q) {
            const box = $('#pkg_search_results');
            $.get(pkgSearchTestsUrl, { q: q || '', for_package: 1 }, function(items) {
                box.empty();
                if (!items || !items.length) {
                    box.html('<div class="text-muted small text-center py-4">No matching tests found.</div>');
                    return;
                }
                const selectedIds = new Set(pkgSelectedTests.map(t => parseInt(t.id)));
                items.forEach(t => {
                    const isSel = selectedIds.has(parseInt(t.id));
                    const row = $(`
                        <div class="pkg-search-item ${isSel ? 'is-selected' : ''}" data-id="${t.id}">
                            <div class="text-truncate me-2">
                                <span class="fw-semibold">${escapePkgHtml(t.service)}</span>
                                ${t.short_code ? `<span class="text-muted">(${escapePkgHtml(t.short_code)})</span>` : ''}
                                ${t.is_group ? `<span class="badge bg-purple-subtle text-primary border ms-1" style="font-size: 9px;">Panel</span>` : ''}
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="fw-semibold">₹${(parseFloat(t.price) || 0).toFixed(0)}</span>
                                <i class="uil ${isSel ? 'uil-check-circle text-success' : 'uil-plus-circle text-primary'}"></i>
                            </div>
                        </div>
                    `);
                    row.data('test', t);
                    box.append(row);
                });
            }).fail(function() {
                box.html('<div class="text-danger small text-center py-4">Failed to load tests.</div>');
            });
        }

        $('#btn-open-create-package').on('click', function() {
            $('#pkg_id').val('');
            $('#pkg-modal-title').text('Create New Lab Package');
            $('#pkg_name').val('');
            $('#pkg_short_code').val('');
            $('#pkg_price').val('');
            $('#pkg_active').val('1');
            $('#pkg_test_search').val('');
            pkgSelectedTests = [];
            renderPkgSelectedList();
            loadPkgAvailableTests('');
            const modal = getPkgModal();
            if (modal) modal.show();
            setTimeout(() => $('#pkg_name').focus(), 250);
        });

        $(document).on('click', '.btn-edit-package', function() {
            const pkg = $(this).data('package');
            if (!pkg) return;

            $('#pkg_id').val(pkg.id);
            $('#pkg-modal-title').text('Edit Lab Package');
            $('#pkg_name').val(pkg.name || '');
            $('#pkg_short_code').val(pkg.short_code || '');
            $('#pkg_price').val(pkg.price !== undefined ? parseFloat(pkg.price) : '');
            $('#pkg_active').val(pkg.active ? '1' : '0');
            $('#pkg_test_search').val('');
            pkgSelectedTests = Array.isArray(pkg.components) ? pkg.components.slice() : [];
            renderPkgSelectedList();
            loadPkgAvailableTests('');
            const modal = getPkgModal();
            if (modal) modal.show();
        });

        $('#pkg_test_search').on('input', function() {
            const q = $(this).val().trim();
            clearTimeout(pkgSearchTimer);
            pkgSearchTimer = setTimeout(() => loadPkgAvailableTests(q), 180);
        });

        $(document).on('click', '.pkg-search-item', function() {
            const t = $(this).data('test');
            if (!t) return;
            const id = parseInt(t.id);
            const idx = pkgSelectedTests.findIndex(x => parseInt(x.id) === id);
            if (idx >= 0) {
                pkgSelectedTests.splice(idx, 1);
            } else {
                pkgSelectedTests.push(t);
            }
            renderPkgSelectedList();
            loadPkgAvailableTests($('#pkg_test_search').val().trim());
        });

        $(document).on('click', '.btn-remove-pkg-test', function() {
            const id = parseInt($(this).data('id'));
            pkgSelectedTests = pkgSelectedTests.filter(x => parseInt(x.id) !== id);
            renderPkgSelectedList();
            loadPkgAvailableTests($('#pkg_test_search').val().trim());
        });

        $('#pkg_price').on('input', updatePkgSummary);

        $('#pkg_use_mrp_btn').on('click', function() {
            const mrp = pkgSelectedTests.reduce((sum, t) => sum + (parseFloat(t.price) || 0), 0);
            $('#pkg_price').val(mrp.toFixed(2));
            updatePkgSummary();
        });

        $('#form-package').on('submit', function(e) {
            e.preventDefault();
            const pkgId = $('#pkg_id').val();
            const name = $('#pkg_name').val().trim();
            const shortCode = $('#pkg_short_code').val().trim();
            const price = parseFloat($('#pkg_price').val());
            const active = parseInt($('#pkg_active').val());

            if (!name) {
                alert('Please enter a package name.');
                return;
            }
            if (!pkgSelectedTests.length) {
                alert('Please select at least one test for the package.');
                return;
            }
            if (isNaN(price) || price < 0) {
                alert('Please enter a valid package price.');
                return;
            }

            const btn = $('#btn-save-package').prop('disabled', true).html('<i class="uil uil-spinner uil-spin me-1"></i> Saving...');
            const url = pkgId ? pkgUpdateUrlTemplate.replace('999999', pkgId) : pkgStoreUrl;

            $.ajax({
                url: url,
                type: 'POST',
                contentType: 'application/json',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                },
                data: JSON.stringify({
                    name: name,
                    short_code: shortCode || null,
                    department: 'Packages',
                    is_package: true,
                    is_group: true,
                    sync_components: true,
                    base_charge: price,
                    active: active,
                    component_ids: pkgSelectedTests.map(t => parseInt(t.id)),
                }),
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="uil uil-check-circle me-1"></i> Save Package');
                    if (window.lisToast) {
                        window.lisToast(res.message || 'Package saved successfully.', 'success');
                    }
                    const modal = getPkgModal();
                    if (modal) modal.hide();
                    window.location.href = packagesTabUrl;
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="uil uil-check-circle me-1"></i> Save Package');
                    let msg = 'Failed to save package.';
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
        });
    });
})(jQuery);
</script>
@endpush
