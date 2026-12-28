<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lab;

use App\Domain\Lab\Actions\CreateOrUpdateLabTest;
use App\Domain\Lab\Actions\SaveTestParametersAndRanges;
use App\Domain\Lab\Actions\SaveTestPricing;
use App\Domain\Lab\Models\LabParameter;
use App\Domain\Lab\Models\LabPriceList;
use App\Domain\Lab\Models\LabPriceListItem;
use App\Domain\Lab\Models\LabReferenceRange;
use App\Domain\Lab\Services\PriceResolver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lab\CreateTestRequest;
use App\Http\Requests\Lab\UpdateTestRequest;
use App\Models\Legacy\HospitalService;
use App\Models\Legacy\HospitalServiceCharge;
use App\Models\Legacy\InvestigationGroupTestIndex;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TestMasterController extends Controller
{
    public function __construct(
        protected CreateOrUpdateLabTest $createOrUpdateTest,
        protected SaveTestParametersAndRanges $saveParametersAndRanges,
        protected SaveTestPricing $savePricingAction,
        protected PriceResolver $priceResolver
    ) {}

    protected function ensureAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->isAdmin(), 403, 'Only administrators can manage Lab Masters.');
    }

    /**
     * Display list of lab tests, profiles, and packages.
     */
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $tab = (string) $request->input('tab', 'all');
        $search = trim((string) $request->input('q', ''));
        $department = trim((string) $request->input('department', ''));

        $query = HospitalService::query()
            ->whereIn('flag', ['test', 'lab_package'])
            ->with(['charges', 'groupTests', 'labParameters.referenceRanges'])
            ->withCount(['groupTests', 'labParameters'])
            ->latest('id');

        if ($tab === 'single') {
            $query->where('flag', 'test')->where('is_group', 0);
        } elseif ($tab === 'group') {
            $query->where('flag', 'test')->where('is_group', 1);
        } elseif ($tab === 'packages') {
            $query->where('flag', 'lab_package');
        } elseif ($tab === 'active') {
            $query->where('active', 1);
        } elseif ($tab === 'inactive') {
            $query->where('active', 0);
        } elseif ($tab === 'missing_range') {
            $query->where('is_group', 0)
                ->whereDoesntHave('labParameters.referenceRanges');
        } elseif ($tab === 'outsource') {
            $query->where('group_attributes', 'like', '%"is_outsource":true%');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('service', 'like', "%{$search}%")
                    ->orWhere('short_code', 'like', "%{$search}%")
                    ->orWhere('loinc_code', 'like', "%{$search}%")
                    ->orWhere('display_full_name', 'like', "%{$search}%");
            });
        }

        if ($department !== '') {
            $query->where('group_attributes', 'like', '%"group":"'.$department.'"%');
        }

        $tests = $query->paginate(25);

        // Fetch distinct departments for filtering (optimized pluck)
        $departments = HospitalService::whereIn('flag', ['test', 'lab_package'])
            ->whereNotNull('group_attributes')
            ->pluck('group_attributes')
            ->map(function ($ga) {
                $decoded = is_array($ga) ? $ga : json_decode((string) $ga, true);

                return is_array($decoded) && ! empty($decoded['group']) && is_string($decoded['group'])
                    ? trim($decoded['group'])
                    : null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // Summary counts for filter pill counters
        $counts = [
            'total' => HospitalService::whereIn('flag', ['test', 'lab_package'])->count(),
            'single' => HospitalService::where('flag', 'test')->where('is_group', 0)->count(),
            'group' => HospitalService::where('flag', 'test')->where('is_group', 1)->count(),
            'packages' => HospitalService::where('flag', 'lab_package')->count(),
            'active' => HospitalService::whereIn('flag', ['test', 'lab_package'])->where('active', 1)->count(),
            'inactive' => HospitalService::whereIn('flag', ['test', 'lab_package'])->where('active', 0)->count(),
            'missing_range' => HospitalService::where('flag', 'test')->where('is_group', 0)->whereDoesntHave('labParameters.referenceRanges')->count(),
            'outsource' => HospitalService::whereIn('flag', ['test', 'lab_package'])->where('group_attributes', 'like', '%"is_outsource":true%')->count(),
        ];

        $packageComponentsMap = [];
        $packageIds = $tests->getCollection()->where('flag', 'lab_package')->pluck('id')->all();
        if (! empty($packageIds)) {
            $links = InvestigationGroupTestIndex::with('test')
                ->whereIn('group_id', $packageIds)
                ->where('is_active', 1)
                ->orderBy('sequence_no')
                ->get();

            $childServices = $links->pluck('test')->filter()->unique('id')->values();
            $childPrices = $this->priceResolver->resolveBatch($childServices, 'general');

            foreach ($links as $link) {
                if (! $link->test) {
                    continue;
                }
                $packageComponentsMap[$link->group_id][] = [
                    'id' => (int) $link->test->id,
                    'service' => (string) $link->test->service,
                    'short_code' => (string) ($link->test->short_code ?? ''),
                    'is_group' => (bool) $link->test->is_group,
                    'price' => (float) ($childPrices[$link->test->id] ?? 0.0),
                ];
            }
        }

        return view('lab.masters.tests.index', [
            'tests' => $tests,
            'tab' => $tab,
            'search' => $search,
            'department' => $department,
            'departments' => $departments,
            'counts' => $counts,
            'packageComponentsMap' => $packageComponentsMap,
        ]);
    }

    /**
     * Show form to create new test or group panel.
     */
    public function create(Request $request): View
    {
        $this->ensureAdmin($request);

        $allTests = HospitalService::where('flag', 'test')
            ->where('is_group', 0)
            ->where('active', 1)
            ->orderBy('service')
            ->get(['id', 'service', 'short_code']);

        return view('lab.masters.tests.create', [
            'allTests' => $allTests,
        ]);
    }

    /**
     * Store newly created test or profile.
     */
    public function store(CreateTestRequest $request): JsonResponse|RedirectResponse
    {
        $this->ensureAdmin($request);

        $service = $this->createOrUpdateTest->execute($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Lab test master created successfully.',
                'test' => $service,
                'redirect_url' => route('lab.masters.tests.edit', $service->id),
            ]);
        }

        return redirect()->route('lab.masters.tests.edit', $service->id)
            ->with('success', 'Lab test master created successfully.');
    }

    /**
     * Show the detailed editor for a test.
     */
    public function edit(Request $request, HospitalService $test): View
    {
        $this->ensureAdmin($request);

        $parameters = LabParameter::with('referenceRanges')
            ->where('service_id', $test->id)
            ->orderBy('sort_order')
            ->get();

        $groupComponentIds = [];
        $groupComponents = collect();
        if ($test->is_group) {
            $groupComponents = InvestigationGroupTestIndex::leftJoin('hospital_services', 'hospital_services.id', '=', 'table_investigation_group_test_index.test_id')
                ->where('table_investigation_group_test_index.group_id', $test->id)
                ->where('table_investigation_group_test_index.is_active', 1)
                ->orderBy('table_investigation_group_test_index.sequence_no')
                ->select('hospital_services.*', 'table_investigation_group_test_index.sequence_no')
                ->get();
            $groupComponentIds = $groupComponents->pluck('id')->toArray();
        }

        $allAvailableTests = HospitalService::where('flag', 'test')
            ->where('is_group', 0)
            ->where('id', '!=', $test->id)
            ->where('active', 1)
            ->orderBy('service')
            ->get(['id', 'service', 'short_code']);

        // Pricing
        $priceLists = LabPriceList::with(['items' => function ($q) use ($test) {
            $q->where('service_id', $test->id);
        }])->get();

        $firstCharge = HospitalServiceCharge::where('service', $test->id)->first();
        $baseCharge = $firstCharge ? (float) $firstCharge->charges : 0.0;
        $testUnits = DB::table('inv_test_units')->orderBy('unit_name')->get(['id', 'unit_name']);

        return view('lab.masters.tests.edit', [
            'test' => $test,
            'parameters' => $parameters,
            'groupComponents' => $groupComponents,
            'groupComponentIds' => $groupComponentIds,
            'allAvailableTests' => $allAvailableTests,
            'priceLists' => $priceLists,
            'baseCharge' => $baseCharge,
            'testUnits' => $testUnits,
        ]);
    }

    /**
     * Update existing test details.
     */
    public function update(UpdateTestRequest $request, HospitalService $test): JsonResponse|RedirectResponse
    {
        $this->ensureAdmin($request);

        $service = $this->createOrUpdateTest->execute($request->validated(), $test);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Test updated successfully.',
                'test' => $service,
            ]);
        }

        return back()->with('success', 'Test updated successfully.');
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Request $request, HospitalService $test): JsonResponse
    {
        $this->ensureAdmin($request);

        $test->active = $test->active ? 0 : 1;
        $test->save();

        return response()->json([
            'success' => true,
            'active' => (bool) $test->active,
            'message' => 'Status updated successfully.',
        ]);
    }

    /**
     * Save parameters and reference range matrix.
     */
    public function saveParameters(Request $request, HospitalService $test): JsonResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'parameter_id' => ['nullable', 'integer', 'exists:lab_parameters,id'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'short_code' => ['required', 'string', 'max:50'],
            'unit' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', 'string', 'max:100'],
            'loinc_code' => ['nullable', 'string', 'max:50'],
            'input_type' => ['required', 'string', 'in:numeric,text,options,formula'],
            'decimal_places' => ['nullable', 'integer', 'min:0', 'max:4'],
            'input_element' => ['nullable', 'string', 'in:input,select,textarea,formula'],
            'input_min_range' => ['nullable', 'numeric'],
            'input_max_range' => ['nullable', 'numeric'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'default_select_value' => ['nullable', 'string', 'max:255'],
            'biological_reference_type' => ['nullable', 'string', 'in:within_range,no_lower_limit,no_upper_limit'],
            'template' => ['nullable', 'array'],
            'template.normal' => ['nullable', 'string'],
            'template.abnormal' => ['nullable', 'string'],
            'formula' => ['nullable', 'string', 'max:500'],
            'options' => ['nullable'],
            'options_state' => ['nullable', 'array'],
            'text_range' => ['nullable', 'string', 'max:500'],
            'ranges' => ['nullable', 'array'],
            'ranges.*.sex' => ['required', 'string', 'in:male,female,both'],
            'ranges.*.group_name' => ['required', 'string'],
            'ranges.*.age_from_days' => ['required', 'integer', 'min:0'],
            'ranges.*.age_to_days' => ['required', 'integer', 'min:0'],
            'ranges.*.low' => ['nullable', 'numeric'],
            'ranges.*.high' => ['nullable', 'numeric'],
            'ranges.*.critical_low' => ['nullable', 'numeric'],
            'ranges.*.critical_high' => ['nullable', 'numeric'],
            'ranges.*.text_range' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['options']) && is_string($validated['options'])) {
            $validated['options'] = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['options']) ?: [])));
        }

        $this->saveParametersAndRanges->execute($test, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Parameters and Reference Ranges saved successfully.',
        ]);
    }

    /**
     * Reorder parameters for a test.
     */
    public function reorderParameters(Request $request, HospitalService $test): JsonResponse
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'parameter_ids' => ['required', 'array', 'min:1'],
            'parameter_ids.*' => ['integer', 'exists:lab_parameters,id'],
        ]);

        DB::transaction(function () use ($test, $data) {
            $seq = 1;
            foreach ($data['parameter_ids'] as $pid) {
                LabParameter::where('service_id', $test->id)
                    ->where('id', (int) $pid)
                    ->update(['sort_order' => $seq++]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Parameter order updated.',
        ]);
    }

    /**
     * Soft-delete a parameter from a test master (preserves historical patient results).
     */
    public function deleteParameter(Request $request, HospitalService $test, LabParameter $parameter): JsonResponse
    {
        $this->ensureAdmin($request);

        if ((int) $parameter->service_id !== (int) $test->id) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter does not belong to this test.',
            ], 422);
        }

        $name = $parameter->name;
        $parameter->delete();

        return response()->json([
            'success' => true,
            'message' => "Parameter '{$name}' removed safely.",
        ]);
    }

    /**
     * Quick-create a unit in inv_test_units.
     */
    public function storeUnit(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'unit_name' => ['required', 'string', 'max:50'],
        ]);

        $unitName = trim($data['unit_name']);
        $existing = DB::table('inv_test_units')
            ->whereRaw('LOWER(unit_name) = ?', [strtolower($unitName)])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => "Unit '{$existing->unit_name}' already exists.",
                'unit' => $existing,
            ]);
        }

        $id = DB::table('inv_test_units')->insertGetId([
            'unit_name' => $unitName,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Unit '{$unitName}' added.",
            'unit' => ['id' => $id, 'unit_name' => $unitName],
        ]);
    }

    /**
     * Clone/duplicate an existing test or group panel.
     */
    public function cloneTest(Request $request, HospitalService $test): RedirectResponse|JsonResponse
    {
        $this->ensureAdmin($request);

        $cloned = DB::transaction(function () use ($test) {
            $baseName = $test->service.' (Copy)';
            $candidateName = $baseName;
            $suffix = 2;
            while (HospitalService::where('service', $candidateName)->exists()) {
                $candidateName = $test->service.' (Copy '.$suffix++.')';
            }

            $newService = $test->replicate();
            $newService->service = $candidateName;
            $newService->short_code = $test->short_code ? substr($test->short_code, 0, 42).'_CPY' : null;
            $newService->display_full_name = $candidateName;
            $newService->active = 1;
            $newService->save();

            // Copy charges
            foreach ($test->charges as $charge) {
                $newCharge = $charge->replicate();
                $newCharge->service = $newService->id;
                $newCharge->save();
            }

            // Copy price list items
            $priceItems = LabPriceListItem::where('service_id', $test->id)->get();
            foreach ($priceItems as $pi) {
                LabPriceListItem::create([
                    'price_list_id' => $pi->price_list_id,
                    'service_id' => $newService->id,
                    'charge' => $pi->charge,
                ]);
            }

            if ($test->is_group) {
                $components = InvestigationGroupTestIndex::where('group_id', $test->id)
                    ->where('is_active', 1)
                    ->orderBy('sequence_no')
                    ->get();
                foreach ($components as $comp) {
                    InvestigationGroupTestIndex::create([
                        'group_id' => $newService->id,
                        'test_id' => $comp->test_id,
                        'sequence_no' => $comp->sequence_no,
                        'is_active' => 1,
                    ]);
                }
            } else {
                $params = LabParameter::with('referenceRanges')
                    ->where('service_id', $test->id)
                    ->orderBy('sort_order')
                    ->get();
                foreach ($params as $p) {
                    $newParam = $p->replicate();
                    $newParam->service_id = $newService->id;
                    $newParam->save();

                    foreach ($p->referenceRanges as $r) {
                        $newRange = $r->replicate();
                        $newRange->parameter_id = $newParam->id;
                        $newRange->save();
                    }
                }
            }

            return $newService;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Cloned test as '{$cloned->service}'.",
                'redirect_url' => route('lab.masters.tests.edit', $cloned->id),
            ]);
        }

        return redirect()->route('lab.masters.tests.edit', $cloned->id)
            ->with('status', "Cloned test as '{$cloned->service}'.");
    }

    /**
     * Save pricing across payer categories.
     */
    public function savePricing(Request $request, HospitalService $test): JsonResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'pricing' => ['required', 'array'],
            'pricing.*' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        /** @var array<string, float|int|numeric-string> $pricingMap */
        $pricingMap = $validated['pricing'];
        $cost = array_key_exists('cost', $validated) && $validated['cost'] !== null
            ? (float) $validated['cost']
            : null;

        $this->savePricingAction->execute($test, $pricingMap, $cost);

        return response()->json([
            'success' => true,
            'message' => 'Pricing saved and synchronized successfully.',
        ]);
    }

    /**
     * Inline quick update for base test charge.
     */
    public function updateChargeInline(Request $request, HospitalService $test): JsonResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'charge' => ['required', 'numeric', 'min:0'],
        ]);

        $charge = (float) $validated['charge'];

        $this->savePricingAction->execute($test, [
            'general' => $charge,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Charge for '{$test->service}' updated to ₹".number_format($charge, 2).' successfully.',
            'charge' => $charge,
            'formatted_charge' => '₹ '.number_format($charge, 2),
        ]);
    }

    /**
     * Search available tests for group/package inclusion autocomplete.
     */
    public function searchAvailableTests(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $forPackage = $request->boolean('for_package');

        if (! $forPackage && strlen($q) < 1) {
            return response()->json([]);
        }

        $query = HospitalService::where('flag', 'test')
            ->where('active', 1);

        if (! $forPackage) {
            $query->where('is_group', 0);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('service', 'like', "%{$q}%")
                    ->orWhere('short_code', 'like', "%{$q}%");
            });
        }

        $tests = $query->orderBy('service')
            ->limit($forPackage ? 50 : 20)
            ->get(['id', 'service', 'short_code', 'is_group', 'input_attributes']);

        if ($forPackage) {
            $prices = $this->priceResolver->resolveBatch($tests, 'general');

            return response()->json($tests->map(function ($t) use ($prices) {
                return [
                    'id' => (int) $t->id,
                    'service' => (string) $t->service,
                    'short_code' => (string) ($t->short_code ?? ''),
                    'is_group' => (bool) $t->is_group,
                    'price' => round((float) ($prices[$t->id] ?? 0.0), 2),
                ];
            })->values());
        }

        return response()->json($tests->map(fn ($t) => [
            'id' => (int) $t->id,
            'service' => (string) $t->service,
            'short_code' => (string) ($t->short_code ?? ''),
        ])->values());
    }
}
