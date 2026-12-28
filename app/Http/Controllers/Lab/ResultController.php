<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lab;

use App\Domain\Lab\Actions\SaveResults;
use App\Domain\Lab\Models\LabCriticalAcknowledgement;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Lab\Models\LabOrderEvent;
use App\Domain\Lab\Models\LabOrderItem;
use App\Domain\Lab\Models\LabParameter;
use App\Domain\Lab\Models\LabReferenceRange;
use App\Domain\Lab\Models\LabResultValue;
use App\Domain\Lab\Services\FlagCalculator;
use App\Domain\Lab\Services\FormulaEvaluator;
use App\Domain\Lab\Services\PriceResolver;
use App\Domain\Lab\Services\ReferenceRangeResolver;
use App\Domain\Lab\States\LabState;
use App\Http\Controllers\Controller;
use App\Models\Legacy\HospitalService;
use App\Models\Legacy\InvestigationGroupTestIndex;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function __construct(
        protected SaveResults $saveResults,
        protected FormulaEvaluator $formulaEvaluator,
        protected ReferenceRangeResolver $rangeResolver,
        protected PriceResolver $priceResolver,
        protected FlagCalculator $flagCalculator
    ) {}

    /**
     * Show Result Entry Worklist with TAT timers and priority filters.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,resulted,completed,all'],
            'priority' => ['nullable', 'in:routine,stat'],
            'q' => ['nullable', 'string', 'max:120'],
            'uhid' => ['nullable', 'string', 'max:60'],
            'bill_id' => ['nullable', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:120'],
            'patient_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'service_id' => ['nullable'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $priority = $filters['priority'] ?? null;
        $term = trim($filters['q'] ?? '');
        $uhid = trim((string) ($filters['uhid'] ?? ''));
        $billId = trim((string) ($filters['bill_id'] ?? ''));
        $patientName = trim((string) ($filters['patient_name'] ?? $filters['name'] ?? ''));
        $mobileNo = trim((string) ($filters['mobile'] ?? ''));
        $serviceId = $filters['service_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $query = LabOrder::with([
            'patient',
            'items.service',
            'items.resultValues.parameter',
            'specimens',
            'bill',
            'latestReport',
        ])->latest('id');

        if ($status === 'pending') {
            $query->whereIn('status', [LabState::RECEIVED->value, LabState::IN_PROCESS->value]);
        } elseif ($status === 'resulted') {
            $query->where('status', LabState::RESULTED->value);
        } elseif ($status === 'completed') {
            $query->whereIn('status', [LabState::VERIFIED->value, LabState::RELEASED->value]);
        }

        if ($priority) {
            $query->where('priority', $priority);
        }

        if ($term !== '') {
            $query->where(function ($search) use ($term) {
                $search->where('accession_no', 'like', "%{$term}%")
                    ->orWhereHas('patient', function ($patient) use ($term) {
                        $patient->where('Fname', 'like', "%{$term}%")
                            ->orWhere('Lname', 'like', "%{$term}%")
                            ->orWhere('uhid', 'like', "%{$term}%")
                            ->orWhere('mobile_no', 'like', "%{$term}%");
                    })
                    ->orWhereHas('items.service', fn ($service) => $service->where('service', 'like', "%{$term}%"));
            });
        }

        if ($uhid !== '') {
            $query->whereHas('patient', function ($p) use ($uhid) {
                $p->where('uhid', 'like', "%{$uhid}%")->orWhere('id', (int) $uhid);
            });
        }
        if ($billId !== '') {
            $query->where(function ($q) use ($billId) {
                $q->where('bill_id', (int) $billId)
                    ->orWhereHas('bill', function ($b) use ($billId) {
                        $b->where('bill_number', 'like', "%{$billId}%");
                    });
            });
        }
        if ($patientName !== '') {
            $query->whereHas('patient', function ($p) use ($patientName) {
                $p->where('Fname', 'like', "%{$patientName}%")
                    ->orWhere('Lname', 'like', "%{$patientName}%");
            });
        }
        if ($mobileNo !== '') {
            $query->whereHas('patient', function ($p) use ($mobileNo) {
                $p->where('mobile_no', 'like', "%{$mobileNo}%");
            });
        }
        if (! empty($serviceId)) {
            $query->whereHas('items', function ($it) use ($serviceId) {
                $it->where('service_id', (int) $serviceId);
            });
        }

        if (! empty($dateFrom)) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if (! empty($dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $orders = $query->paginate(25);

        $services = HospitalService::where('active', 1)->orderBy('service')->get(['id', 'service']);

        $baseCountQuery = LabOrder::query();
        if (! empty($dateFrom)) {
            $baseCountQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if (! empty($dateTo)) {
            $baseCountQuery->whereDate('created_at', '<=', $dateTo);
        }

        $counts = [
            'all' => (clone $baseCountQuery)->count(),
            'pending' => (clone $baseCountQuery)->whereIn('status', [LabState::RECEIVED->value, LabState::IN_PROCESS->value])->count(),
            'resulted' => (clone $baseCountQuery)->where('status', LabState::RESULTED->value)->count(),
            'completed' => (clone $baseCountQuery)->whereIn('status', [LabState::VERIFIED->value, LabState::RELEASED->value])->count(),
        ];

        return view('lab.results.index', [
            'orders' => $orders,
            'status' => $status,
            'priority' => $priority,
            'term' => $term,
            'uhid' => $uhid,
            'billId' => $billId,
            'patientName' => $patientName,
            'mobileNo' => $mobileNo,
            'serviceId' => $serviceId,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'services' => $services,
            'counts' => $counts,
        ]);
    }

    /**
     * Show parameter entry grid for an order.
     */
    public function entry(LabOrder $order): View
    {
        $order->load([
            'patient',
            'specimens',
            'items.service',
            'items.legacyGenBill',
            'items.resultValues.parameter',
            'items.resultValues.criticalAcknowledgement',
        ]);

        $patient = $order->patient;
        $ageInDays = $this->rangeResolver->resolveAgeInDaysForPatient($patient);
        $sex = $this->rangeResolver->normalizeSex($patient ? (string) $patient->sex : 'both');
        $ageBracket = $this->rangeResolver->resolveBracketForAge($ageInDays);

        // Build item grids with component tests, parameters and resolved reference ranges
        $itemGrids = [];
        foreach ($order->items as $item) {
            if ($item->isCancelled()) {
                continue;
            }
            $componentServices = $this->priceResolver->expandComponents($item->service_id);
            $sections = [];
            $allFlatParams = [];

            foreach ($componentServices as $compSrv) {
                $params = LabParameter::with('referenceRanges')
                    ->where('service_id', $compSrv->id)
                    ->orderBy('sort_order')
                    ->get();

                // Auto-provision fallback if no parameter record exists yet (and wasn't intentionally removed)
                if ($params->isEmpty() && LabParameter::withTrashed()->where('service_id', $compSrv->id)->doesntExist()) {
                    $inputAttrs = is_array($compSrv->input_attributes)
                        ? $compSrv->input_attributes
                        : json_decode((string) $compSrv->input_attributes, true);

                    $unit = is_array($inputAttrs) && isset($inputAttrs['unit'])
                        ? (is_numeric($inputAttrs['unit'])
                            ? (\Illuminate\Support\Facades\DB::table('inv_test_units')->where('id', (int) $inputAttrs['unit'])->value('unit_name') ?: '')
                            : (string) $inputAttrs['unit'])
                        : '';

                    $options = is_array($inputAttrs) && ! empty($inputAttrs['options']) && is_array($inputAttrs['options'])
                        ? array_values(array_filter(array_map('trim', $inputAttrs['options']), fn ($v) => $v !== ''))
                        : null;
                    $optionsState = is_array($inputAttrs) && ! empty($inputAttrs['options_state']) && is_array($inputAttrs['options_state'])
                        ? $inputAttrs['options_state']
                        : null;

                    $inputType = 'numeric';
                    if (is_array($inputAttrs)) {
                        if (($inputAttrs['input_element'] ?? '') === 'select' || ! empty($options)) {
                            $inputType = 'options';
                        } elseif (isset($inputAttrs['input_type']) && in_array($inputAttrs['input_type'], ['numeric', 'text', 'options', 'formula'], true)) {
                            $inputType = (string) $inputAttrs['input_type'];
                        }
                    }

                    $params = collect([
                        LabParameter::firstOrCreate(
                            [
                                'service_id' => $compSrv->id,
                                'short_code' => $compSrv->short_code ?: 'VAL_'.$compSrv->id,
                            ],
                            [
                                'name' => $compSrv->service ?: 'Test Result',
                                'input_type' => $inputType,
                                'options' => $options,
                                'options_state' => $optionsState,
                                'unit' => $unit,
                            ]
                        ),
                    ]);
                }

                $paramRows = [];
                foreach ($params as $p) {
                    $existingVal = $item->resultValues->firstWhere('parameter_id', $p->id);
                    $range = $this->rangeResolver->resolve($p, $ageInDays, $sex);

                    $rowData = [
                        'parameter' => $p,
                        'existing' => $existingVal,
                        'range' => $range,
                    ];
                    $paramRows[] = $rowData;
                    $allFlatParams[] = $rowData;
                }

                $sections[] = [
                    'component_service' => $compSrv,
                    'parameters' => $paramRows,
                ];
            }

            $itemGrids[] = [
                'item' => $item,
                'is_group' => count($componentServices) > 1 || (bool) $item->service?->is_group,
                'sections' => $sections,
                'parameters' => $allFlatParams,
            ];
        }

        $testUnits = DB::table('inv_test_units')->orderBy('unit_name')->get(['id', 'unit_name']);

        return view('lab.results.entry', [
            'order' => $order,
            'itemGrids' => $itemGrids,
            'isAdmin' => auth()->user()?->isAdmin() ?? false,
            'testUnits' => $testUnits,
            'ageInDays' => $ageInDays,
            'ageBracket' => $ageBracket,
            'patientSex' => $sex,
        ]);
    }

    /**
     * Save results via SaveResults action.
     */
    public function save(Request $request): JsonResponse
    {
        $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'row_version' => ['required', 'integer'],
            'results' => ['required', 'array'],
            'results.*.parameter_id' => ['required', 'integer'],
            'results.*.value' => ['nullable'],
            'results.*.include_in_print' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $userId = $user ? (int) $user->id : 1;

        $result = $this->saveResults->execute([
            'order_item_id' => (int) $request->input('order_item_id'),
            'expected_row_version' => (int) $request->input('row_version'),
            'results' => $request->input('results'),
            'entered_by' => $userId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Results saved successfully.',
            'new_version' => $result['order_item']->row_version,
            'delta_alerts' => $result['delta_alerts'],
            'critical_count' => $result['critical_count'],
        ]);
    }

    /**
     * Live toggle parameter include in print flag.
     */
    public function togglePrint(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'parameter_id' => ['required', 'integer', 'exists:lab_parameters,id'],
            'include_in_print' => ['required', 'boolean'],
        ]);

        $orderItem = LabOrderItem::findOrFail($data['order_item_id']);
        $param = LabParameter::findOrFail($data['parameter_id']);

        $resVal = LabResultValue::firstOrNew([
            'order_item_id' => $orderItem->id,
            'parameter_id' => $param->id,
        ]);

        $resVal->include_in_print = (bool) $data['include_in_print'];
        if (! $resVal->exists) {
            $resVal->unit = $param->unit;
            $resVal->flag = 'N';
            $resVal->entered_by = $request->user()?->id ?: 1;
            $resVal->entered_at = Carbon::now();
            $resVal->version = $orderItem->row_version;
        }
        $resVal->save();

        return response()->json([
            'success' => true,
            'include_in_print' => $resVal->include_in_print,
            'message' => $resVal->include_in_print ? 'Parameter included in print.' : 'Parameter excluded from print.',
        ]);
    }

    /**
     * Live formula evaluation preview endpoint.
     */
    public function previewFormula(Request $request): JsonResponse
    {
        $formula = (string) $request->input('formula', '');
        $variables = (array) $request->input('variables', []);
        $decimals = (int) $request->input('decimals', 2);

        $computed = $this->formulaEvaluator->evaluate($formula, $variables, $decimals);

        return response()->json([
            'computed_value' => $computed,
        ]);
    }

    /**
     * Acknowledge critical panic value.
     */
    public function acknowledgeCritical(Request $request): JsonResponse
    {
        $request->validate([
            'result_value_id' => ['required', 'integer', 'exists:lab_result_values,id'],
            'informed_person' => ['required', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $userId = $user ? (int) $user->id : 1;

        $ack = LabCriticalAcknowledgement::create([
            'result_value_id' => (int) $request->input('result_value_id'),
            'informed_person' => trim($request->input('informed_person')),
            'informed_by' => $userId,
            'informed_at' => Carbon::now(),
            'remarks' => $request->input('remarks'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Critical value acknowledgement recorded.',
            'ack' => $ack,
        ]);
    }

    /**
     * Upload outsourced test PDF report.
     */
    public function outsourceUpload(Request $request): JsonResponse
    {
        $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'outsource_lab_id' => ['nullable', 'integer'],
            'outsource_notes' => ['nullable', 'string'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $item = LabOrderItem::findOrFail($request->input('order_item_id'));
        $path = $request->file('pdf_file')->store('outsource_reports', 'public');

        $item->is_outsource = true;
        $item->outsource_lab_id = $request->input('outsource_lab_id');
        $item->outsource_notes = $request->input('outsource_notes');
        $item->outsource_report_path = $path;
        $item->status = LabState::RESULTED;
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Outsourced report uploaded and attached.',
            'path' => $path,
        ]);
    }

    /**
     * Admin-only: Update a parameter's unit and biological reference range directly from result entry.
     */
    public function updateParameterMeta(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only administrators can edit unit or biological reference range.',
            ], 403);
        }

        $data = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'parameter_id' => ['required', 'integer', 'exists:lab_parameters,id'],
            'input_type' => ['nullable', 'string', 'in:numeric,text,options,formula'],
            'input_element' => ['nullable', 'string', 'in:input,select,textarea,formula'],
            'unit' => ['nullable', 'string', 'max:50'],
            'formula' => ['nullable', 'string', 'max:500'],
            'input_min_range' => ['nullable', 'numeric'],
            'input_max_range' => ['nullable', 'numeric'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'default_select_value' => ['nullable', 'string', 'max:255'],
            'biological_reference_type' => ['nullable', 'string', 'in:within_range,no_lower_limit,no_upper_limit'],
            'template' => ['nullable', 'array'],
            'template.normal' => ['nullable', 'string'],
            'template.abnormal' => ['nullable', 'string'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:150'],
            'options_state' => ['nullable', 'array'],
            'low' => ['nullable', 'numeric'],
            'high' => ['nullable', 'numeric'],
            'critical_low' => ['nullable', 'numeric'],
            'critical_high' => ['nullable', 'numeric'],
            'text_range' => ['nullable', 'string', 'max:500'],
            'ranges' => ['nullable', 'array'],
            'ranges.*.sex' => ['required_with:ranges', 'string', 'in:male,female,both'],
            'ranges.*.group_name' => ['nullable', 'string', 'max:50'],
            'ranges.*.age_from_days' => ['required_with:ranges', 'integer', 'min:0'],
            'ranges.*.age_to_days' => ['required_with:ranges', 'integer', 'min:0'],
            'ranges.*.low' => ['nullable', 'numeric'],
            'ranges.*.high' => ['nullable', 'numeric'],
            'ranges.*.critical_low' => ['nullable', 'numeric'],
            'ranges.*.critical_high' => ['nullable', 'numeric'],
            'ranges.*.text_range' => ['nullable', 'string', 'max:500'],
        ]);

        // Validate full ranges matrix if provided
        $hasMatrix = array_key_exists('ranges', $data) && is_array($data['ranges']);
        if ($hasMatrix) {
            foreach ($data['ranges'] as $r) {
                $rLow = isset($r['low']) && $r['low'] !== '' && $r['low'] !== null ? (float) $r['low'] : null;
                $rHigh = isset($r['high']) && $r['high'] !== '' && $r['high'] !== null ? (float) $r['high'] : null;
                $rCritLow = isset($r['critical_low']) && $r['critical_low'] !== '' && $r['critical_low'] !== null ? (float) $r['critical_low'] : null;
                $rCritHigh = isset($r['critical_high']) && $r['critical_high'] !== '' && $r['critical_high'] !== null ? (float) $r['critical_high'] : null;
                $rLabel = trim(($r['sex'] ?? '') . ' ' . ($r['group_name'] ?? ''));

                if ($rLow !== null && $rHigh !== null && $rLow > $rHigh) {
                    return response()->json([
                        'success' => false,
                        'message' => "Reference Range Min (Low) cannot be greater than Max (High) for {$rLabel}.",
                    ], 422);
                }
                if ($rCritLow !== null && $rCritHigh !== null && $rCritLow > $rCritHigh) {
                    return response()->json([
                        'success' => false,
                        'message' => "Critical Panic Low cannot be greater than Critical Panic High for {$rLabel}.",
                    ], 422);
                }
            }
        }

        $low = isset($data['low']) && $data['low'] !== '' ? (float) $data['low'] : null;
        $high = isset($data['high']) && $data['high'] !== '' ? (float) $data['high'] : null;
        $critLow = isset($data['critical_low']) && $data['critical_low'] !== '' ? (float) $data['critical_low'] : null;
        $critHigh = isset($data['critical_high']) && $data['critical_high'] !== '' ? (float) $data['critical_high'] : null;

        if ($low !== null && $high !== null && $low > $high) {
            return response()->json([
                'success' => false,
                'message' => 'Reference Range Min (Low) cannot be greater than Max (High).',
            ], 422);
        }

        if ($critLow !== null && $critHigh !== null && $critLow > $critHigh) {
            return response()->json([
                'success' => false,
                'message' => 'Critical Panic Low cannot be greater than Critical Panic High.',
            ], 422);
        }

        $unit = trim((string) ($data['unit'] ?? ''));
        $textRange = trim((string) ($data['text_range'] ?? ''));
        $textRangeVal = $textRange !== '' ? $textRange : null;

        $payload = DB::transaction(function () use ($data, $user, $unit, $low, $high, $critLow, $critHigh, $textRangeVal, $hasMatrix) {
            $orderItem = LabOrderItem::with('order.patient')->findOrFail($data['order_item_id']);
            $param = LabParameter::with('service')->findOrFail($data['parameter_id']);

            $oldUnit = $param->unit;
            $param->unit = $unit !== '' ? $unit : null;

            if (! empty($data['input_type'])) {
                $param->input_type = $data['input_type'];
            }

            if (array_key_exists('formula', $data)) {
                $fStr = trim((string) ($data['formula'] ?? ''));
                $param->formula = $fStr !== '' ? $fStr : null;
            }

            if (array_key_exists('options', $data)) {
                $cleanOpts = is_array($data['options'])
                    ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $data['options']), fn ($v) => $v !== ''))
                    : [];
                $param->options = ! empty($cleanOpts) ? $cleanOpts : null;
            }

            if (array_key_exists('options_state', $data)) {
                $param->options_state = is_array($data['options_state']) && ! empty($data['options_state'])
                    ? $data['options_state']
                    : null;
            }

            $param->save();

            // Dual-write to hospital_services.input_attributes so Master & legacy stay in sync
            $savedIA = [];
            if ($param->service) {
                $compSrv = $param->service;
                $ia = is_array($compSrv->input_attributes)
                    ? $compSrv->input_attributes
                    : (json_decode((string) $compSrv->input_attributes, true) ?: []);

                $ia['input_element'] = (string) ($data['input_element'] ?? match ($param->input_type) {
                    'options' => 'select',
                    'formula' => 'formula',
                    'text' => $ia['input_element'] ?? 'input',
                    default => 'input',
                });
                $ia['input_type'] = $param->input_type === 'numeric' ? 'number' : 'text';
                $ia['unit'] = $param->unit;
                $ia['formula'] = $param->formula;
                $ia['options'] = $param->options ?? [];
                $ia['options_state'] = $param->options_state ?? [];
                $ia['input_min_range'] = $data['input_min_range'] ?? ($ia['input_min_range'] ?? '');
                $ia['input_max_range'] = $data['input_max_range'] ?? ($ia['input_max_range'] ?? '');
                $ia['default_value'] = $data['default_value'] ?? ($ia['default_value'] ?? '');
                $ia['default_select_value'] = $data['default_select_value'] ?? ($ia['default_select_value'] ?? '');
                $ia['biological_reference_type'] = $data['biological_reference_type'] ?? ($ia['biological_reference_type'] ?? 'within_range');
                if ($textRangeVal !== null) {
                    $ia['biological_reference_range_text'] = $textRangeVal;
                }
                if (isset($data['template']) && is_array($data['template'])) {
                    $ia['template'] = [
                        'normal' => $data['template']['normal'] ?? ($ia['template']['normal'] ?? null),
                        'abnormal' => $data['template']['abnormal'] ?? ($ia['template']['abnormal'] ?? null),
                    ];
                }
                $compSrv->input_attributes = $ia;
                $compSrv->save();
                $savedIA = $ia;
            }

            $patient = $orderItem->order?->patient;
            $ageInDays = $this->rangeResolver->resolveAgeInDaysForPatient($patient);
            $sex = $this->rangeResolver->normalizeSex($patient ? (string) $patient->sex : 'both');
            $bracket = $this->rangeResolver->resolveBracketForAge($ageInDays);

            $legacyBioRef = ['Male' => [], 'Female' => []];

            if ($hasMatrix) {
                LabReferenceRange::where('parameter_id', $param->id)->delete();

                foreach ($data['ranges'] as $r) {
                    $rSex = strtolower((string) ($r['sex'] ?? 'both'));
                    $rFrom = (int) ($r['age_from_days'] ?? 0);
                    $rTo = (int) ($r['age_to_days'] ?? 43800);
                    $rLow = isset($r['low']) && $r['low'] !== '' && $r['low'] !== null ? (float) $r['low'] : null;
                    $rHigh = isset($r['high']) && $r['high'] !== '' && $r['high'] !== null ? (float) $r['high'] : null;
                    $rCritLow = isset($r['critical_low']) && $r['critical_low'] !== '' && $r['critical_low'] !== null ? (float) $r['critical_low'] : null;
                    $rCritHigh = isset($r['critical_high']) && $r['critical_high'] !== '' && $r['critical_high'] !== null ? (float) $r['critical_high'] : null;
                    $rText = trim((string) ($r['text_range'] ?? ''));

                    if ($rLow === null && $rHigh === null && $rCritLow === null && $rCritHigh === null && $rText === '') {
                        continue;
                    }

                    LabReferenceRange::create([
                        'parameter_id' => $param->id,
                        'sex' => $rSex,
                        'age_from_days' => $rFrom,
                        'age_to_days' => $rTo,
                        'low' => $rLow,
                        'high' => $rHigh,
                        'critical_low' => $rCritLow,
                        'critical_high' => $rCritHigh,
                        'text_range' => $rText !== '' ? $rText : null,
                    ]);

                    $genderKeys = match ($rSex) {
                        'male' => ['Male'],
                        'female' => ['Female'],
                        default => ['Male', 'Female'],
                    };
                    $groupName = (string) ($r['group_name'] ?? 'Adult');
                    foreach ($genderKeys as $gk) {
                        $legacyBioRef[$gk][$groupName] = [
                            'min' => $rLow !== null ? (string) $rLow : '',
                            'max' => $rHigh !== null ? (string) $rHigh : '',
                            'critical_lower' => $rCritLow !== null ? (string) $rCritLow : '',
                            'critical_higher' => $rCritHigh !== null ? (string) $rCritHigh : '',
                        ];
                    }
                }

                // Dual-write full matrix into hospital_services.input_attributes
                if ($param->service) {
                    $compSrv = $param->service;
                    $ia = is_array($compSrv->input_attributes)
                        ? $compSrv->input_attributes
                        : (json_decode((string) $compSrv->input_attributes, true) ?: []);
                    $ia['biological_reference'] = (! empty($legacyBioRef['Male']) || ! empty($legacyBioRef['Female']))
                        ? $legacyBioRef
                        : ($ia['biological_reference'] ?? []);
                    $compSrv->input_attributes = $ia;
                    $compSrv->save();
                    $savedIA = $ia;
                }

                $resolved = $this->rangeResolver->resolve($param, $ageInDays, $sex);
                $low = $resolved['low'];
                $high = $resolved['high'];
                $critLow = $resolved['critical_low'];
                $critHigh = $resolved['critical_high'];
                $textRangeVal = $resolved['text_range'];
            } else {
                $range = LabReferenceRange::where('parameter_id', $param->id)
                    ->where('sex', $sex)
                    ->where('age_from_days', '<=', $ageInDays)
                    ->where('age_to_days', '>=', $ageInDays)
                    ->orderByRaw('(age_to_days - age_from_days) ASC')
                    ->first();

                if (! $range && $sex !== 'both') {
                    $range = LabReferenceRange::where('parameter_id', $param->id)
                        ->where('sex', 'both')
                        ->where('age_from_days', '<=', $ageInDays)
                        ->where('age_to_days', '>=', $ageInDays)
                        ->orderByRaw('(age_to_days - age_from_days) ASC')
                        ->first();
                }

                if (! $range) {
                    $range = new LabReferenceRange([
                        'parameter_id' => $param->id,
                        'sex' => $sex,
                        'age_from_days' => $bracket['from'],
                        'age_to_days' => $bracket['to'],
                    ]);
                }

                $range->low = $low;
                $range->high = $high;
                $range->critical_low = $critLow;
                $range->critical_high = $critHigh;
                $range->text_range = $textRangeVal;
                $range->save();
            }

            $allRanges = LabReferenceRange::where('parameter_id', $param->id)
                ->orderBy('sex')
                ->orderBy('age_from_days')
                ->get()
                ->values()
                ->toArray();

            // Sync existing result value snapshot on this order item if already saved
            $updatedFlag = null;
            $existingResult = LabResultValue::where('order_item_id', $orderItem->id)
                ->where('parameter_id', $param->id)
                ->first();

            if ($existingResult) {
                $updatedFlag = $this->flagCalculator->calculate(
                    $existingResult->value_numeric !== null ? (float) $existingResult->value_numeric : null,
                    $low,
                    $high,
                    $critLow,
                    $critHigh,
                    $existingResult->value_text,
                    $param->options_state
                );

                $existingResult->unit = $param->unit;
                $existingResult->ref_low = $low;
                $existingResult->ref_high = $high;
                $existingResult->ref_text = $textRangeVal;
                $existingResult->flag = $updatedFlag;
                $existingResult->save();
            }

            LabOrderEvent::create([
                'order_id' => $orderItem->lab_order_id ?? $orderItem->order?->id,
                'order_item_id' => $orderItem->id,
                'from_state' => $orderItem->status->value,
                'to_state' => $orderItem->status->value,
                'user_id' => $user->id,
                'meta' => [
                    'action' => 'parameter_meta_updated',
                    'parameter_id' => $param->id,
                    'parameter_name' => $param->name,
                    'input_type' => $param->input_type,
                    'options' => $param->options,
                    'options_state' => $param->options_state,
                    'old_unit' => $oldUnit,
                    'new_unit' => $param->unit,
                    'low' => $low,
                    'high' => $high,
                    'critical_low' => $critLow,
                    'critical_high' => $critHigh,
                    'text_range' => $textRangeVal,
                ],
            ]);

            return [
                'input_type' => $param->input_type,
                'input_element' => $savedIA['input_element'] ?? 'input',
                'unit' => $param->unit ?? '',
                'formula' => $param->formula ?? '',
                'options' => $param->options ?? [],
                'options_state' => $param->options_state ?? [],
                'input_min_range' => $savedIA['input_min_range'] ?? '',
                'input_max_range' => $savedIA['input_max_range'] ?? '',
                'default_value' => $savedIA['default_value'] ?? '',
                'default_select_value' => $savedIA['default_select_value'] ?? '',
                'biological_reference_type' => $savedIA['biological_reference_type'] ?? 'within_range',
                'template' => $savedIA['template'] ?? ['normal' => '', 'abnormal' => ''],
                'range' => [
                    'low' => $low,
                    'high' => $high,
                    'critical_low' => $critLow,
                    'critical_high' => $critHigh,
                    'text_range' => $textRangeVal,
                ],
                'all_ranges' => $allRanges,
                'flag' => $updatedFlag,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Parameter configuration updated and synced with Master.',
            'input_type' => $payload['input_type'],
            'input_element' => $payload['input_element'],
            'unit' => $payload['unit'],
            'formula' => $payload['formula'],
            'options' => $payload['options'],
            'options_state' => $payload['options_state'],
            'input_min_range' => $payload['input_min_range'],
            'input_max_range' => $payload['input_max_range'],
            'default_value' => $payload['default_value'],
            'default_select_value' => $payload['default_select_value'],
            'biological_reference_type' => $payload['biological_reference_type'],
            'template' => $payload['template'],
            'range' => $payload['range'],
            'all_ranges' => $payload['all_ranges'],
            'flag' => $payload['flag'],
        ]);
    }

    /**
     * Admin-only: Remove a component test from a group panel (without deleting the test or parameters).
     */
    public function removeParameter(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only administrators can remove tests from a group.',
            ], 403);
        }

        $data = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'parameter_id' => ['required', 'integer', 'exists:lab_parameters,id'],
        ]);

        $orderItem = LabOrderItem::with('service')->findOrFail($data['order_item_id']);
        $param = LabParameter::with('service')->findOrFail($data['parameter_id']);
        $groupService = $orderItem->service;

        if (! $groupService || (! $groupService->is_group && ! $groupService->is_subgroup && $groupService->flag !== 'lab_package')) {
            return response()->json([
                'success' => false,
                'message' => 'Only tests inside a group panel can be removed from the group.',
            ], 422);
        }

        // Collect the group ID and any nested active subgroup IDs
        $groupIds = [$groupService->id];
        $queue = [$groupService->id];
        $visited = [$groupService->id];

        while (! empty($queue)) {
            $currentGroupId = array_shift($queue);
            $children = InvestigationGroupTestIndex::with('test')
                ->where('group_id', $currentGroupId)
                ->where('is_active', 1)
                ->get();

            foreach ($children as $child) {
                $childTest = $child->test;
                if ($childTest && ($childTest->is_group || $childTest->is_subgroup || $childTest->flag === 'lab_package')) {
                    if (! in_array($childTest->id, $visited, true)) {
                        $visited[] = $childTest->id;
                        $groupIds[] = $childTest->id;
                        $queue[] = $childTest->id;
                    }
                }
            }
        }

        $componentServiceId = (int) $param->service_id;
        $componentName = $param->service?->service ?: $param->name;
        $groupName = $groupService->service ?: ('Group #'.$groupService->id);

        $mappings = InvestigationGroupTestIndex::whereIn('group_id', $groupIds)
            ->where('test_id', $componentServiceId)
            ->where('is_active', 1)
            ->get();

        if ($mappings->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => "'{$componentName}' is not an active test in '{$groupName}'.",
            ], 422);
        }

        DB::transaction(function () use ($orderItem, $mappings, $componentServiceId, $componentName, $groupService, $groupName, $user) {
            InvestigationGroupTestIndex::whereIn('id', $mappings->pluck('id'))
                ->update(['is_active' => 0]);

            $componentParamIds = LabParameter::where('service_id', $componentServiceId)->pluck('id');
            if ($componentParamIds->isNotEmpty()) {
                LabResultValue::where('order_item_id', $orderItem->id)
                    ->whereIn('parameter_id', $componentParamIds)
                    ->delete();
            }

            LabOrderEvent::create([
                'order_id' => $orderItem->lab_order_id ?? $orderItem->order?->id,
                'order_item_id' => $orderItem->id,
                'from_state' => $orderItem->status->value,
                'to_state' => $orderItem->status->value,
                'user_id' => $user->id,
                'meta' => [
                    'action' => 'group_component_removed',
                    'group_service_id' => $groupService->id,
                    'group_name' => $groupName,
                    'component_service_id' => $componentServiceId,
                    'component_name' => $componentName,
                ],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => "Removed '{$componentName}' from '{$groupName}'.",
            'removed_service_id' => $componentServiceId,
        ]);
    }

    /**
     * Reorder parameters from Result Entry and update Test Master default sort_order.
     */
    public function reorderParameters(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:lab_order_items,id'],
            'parameter_ids' => ['required', 'array', 'min:1'],
            'parameter_ids.*' => ['integer', 'exists:lab_parameters,id'],
        ]);

        $orderItem = LabOrderItem::with(['order', 'service'])->findOrFail((int) $data['order_item_id']);
        $parameterIds = array_values(array_unique(array_map('intval', $data['parameter_ids'])));

        DB::transaction(function () use ($parameterIds, $orderItem, $request) {
            $params = LabParameter::whereIn('id', $parameterIds)->get()->keyBy('id');

            // 1. Update per-service parameter sort_order (preserves Test Master default inside each service)
            $perServiceSeq = [];
            // 2. Track ordered component service IDs for group panels (InvestigationGroupTestIndex.sequence_no)
            $orderedServiceIds = [];

            foreach ($parameterIds as $pid) {
                $param = $params->get($pid);
                if (! $param) {
                    continue;
                }
                $svcId = (int) $param->service_id;
                $perServiceSeq[$svcId] = ($perServiceSeq[$svcId] ?? 0) + 1;
                $param->sort_order = $perServiceSeq[$svcId];
                $param->save();

                if (! in_array($svcId, $orderedServiceIds, true)) {
                    $orderedServiceIds[] = $svcId;
                }
            }

            // 3. If this item is a group/subgroup/package, sync InvestigationGroupTestIndex.sequence_no
            $parentService = $orderItem->service;
            if ($parentService && ($parentService->is_group || $parentService->is_subgroup || $parentService->flag === 'lab_package')) {
                $groupIds = [(int) $parentService->id];
                $subGroupIds = InvestigationGroupTestIndex::where('group_id', $parentService->id)
                    ->where('is_active', 1)
                    ->pluck('test_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $groupIds = array_values(array_unique(array_merge($groupIds, $subGroupIds)));

                $seqNo = 1;
                foreach ($orderedServiceIds as $svcId) {
                    $updated = InvestigationGroupTestIndex::whereIn('group_id', $groupIds)
                        ->where('test_id', $svcId)
                        ->where('is_active', 1)
                        ->update(['sequence_no' => $seqNo]);
                    if ($updated > 0) {
                        $seqNo++;
                    }
                }
            }

            LabOrderEvent::create([
                'order_id' => $orderItem->lab_order_id ?? $orderItem->order?->id,
                'order_item_id' => $orderItem->id,
                'from_state' => $orderItem->status->value,
                'to_state' => $orderItem->status->value,
                'user_id' => $request->user()?->id,
                'meta' => [
                    'action' => 'parameters_reordered',
                    'parameter_ids' => $parameterIds,
                    'service_order' => $orderedServiceIds,
                ],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Sequence saved and synced to Test Master default.',
        ]);
    }
}
