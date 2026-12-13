<?php

use App\Domain\Lab\Actions\CreateLabBill;
use App\Domain\Lab\Actions\ReleaseReport;
use App\Domain\Lab\Actions\SaveResults;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Lab\Models\LabParameter;
use App\Domain\Lab\Models\LabResultValue;
use App\Domain\Lab\Services\ReportRenderer;
use App\Models\LabSetting;
use App\Models\Legacy\HospitalService;
use App\Models\Legacy\Patient;
use App\Models\User;

beforeEach(function () {
    $this->patient = Patient::first() ?? Patient::create([
        'uhid' => 999901,
        'prefix' => 'Mr.',
        'Fname' => 'ParamCheck',
        'Lname' => 'Patient',
        'age' => 35,
        'sex' => 'M',
        'mobile_no' => '9876543210',
        'i_cover' => '',
    ]);

    $this->adminUser = User::first() ?? User::factory()->create();
});

test('parameter print checkboxes default to checked on result entry page', function () {
    $this->actingAs($this->adminUser);

    $order = LabOrder::find(271);
    if (! $order) {
        $service = HospitalService::where('flag', 'test')->where('active', 1)->firstOrFail();
        $order = app(CreateLabBill::class)->execute([
            'patient_id' => $this->patient->id,
            'items' => [['service_id' => $service->id]],
            'user_id' => $this->adminUser->id,
        ]);
    }

    $response = $this->get(route('lab.results.entry', $order->id));
    $response->assertOk();
    $response->assertSee('param-print-checkbox');
    $response->assertSee('check-all-print');
    $response->assertSee('checked');
});

test('togglePrint endpoint updates parameter include_in_print state', function () {
    $this->actingAs($this->adminUser);

    $order = LabOrder::with('items')->find(271);
    if (! $order) {
        $service = HospitalService::where('flag', 'test')->where('active', 1)->firstOrFail();
        $order = app(CreateLabBill::class)->execute([
            'patient_id' => $this->patient->id,
            'items' => [['service_id' => $service->id]],
            'user_id' => $this->adminUser->id,
        ]);
    }

    $item = $order->items->first();
    $param = LabParameter::where('service_id', $item->service_id)->first()
        ?? LabParameter::first();

    // Toggle to false
    $res = $this->postJson(route('lab.results.toggle-print'), [
        'order_item_id' => $item->id,
        'parameter_id' => $param->id,
        'include_in_print' => false,
    ]);

    $res->assertOk();
    $res->assertJson(['success' => true, 'include_in_print' => false]);

    $rv = LabResultValue::where('order_item_id', $item->id)
        ->where('parameter_id', $param->id)
        ->first();
    expect($rv)->not->toBeNull();
    expect($rv->include_in_print)->toBeFalse();

    // Toggle back to true
    $res2 = $this->postJson(route('lab.results.toggle-print'), [
        'order_item_id' => $item->id,
        'parameter_id' => $param->id,
        'include_in_print' => true,
    ]);

    $res2->assertOk();
    $res2->assertJson(['success' => true, 'include_in_print' => true]);
    $rv->refresh();
    expect($rv->include_in_print)->toBeTrue();
});

test('unchecked parameter does not come in print report while checked parameter does', function () {
    $this->actingAs($this->adminUser);

    // Create a new order with 2 parameters
    $service = HospitalService::where('flag', 'test')->where('active', 1)->firstOrFail();
    $order = app(CreateLabBill::class)->execute([
        'patient_id' => $this->patient->id,
        'items' => [['service_id' => $service->id]],
        'user_id' => $this->adminUser->id,
    ]);

    $item = $order->items->first();

    // Ensure we have 2 parameters
    $param1 = LabParameter::firstOrCreate(
        ['service_id' => $service->id, 'short_code' => 'TEST_P1'],
        ['name' => 'Visible Parameter One', 'input_type' => 'numeric', 'unit' => 'mg/dL']
    );
    $param2 = LabParameter::firstOrCreate(
        ['service_id' => $service->id, 'short_code' => 'TEST_P2'],
        ['name' => 'Hidden Parameter Two', 'input_type' => 'numeric', 'unit' => 'mg/dL']
    );

    // Save results: param1 included in print, param2 UNCHECKED (include_in_print = false)
    app(SaveResults::class)->execute([
        'order_item_id' => $item->id,
        'expected_row_version' => $item->row_version,
        'results' => [
            ['parameter_id' => $param1->id, 'value' => '12.5', 'include_in_print' => 1],
            ['parameter_id' => $param2->id, 'value' => '77.88', 'include_in_print' => 0],
        ],
        'entered_by' => $this->adminUser->id,
    ]);

    $report = app(ReleaseReport::class)->execute($order->id, $this->adminUser->id);
    $order->refresh();

    $renderer = app(ReportRenderer::class);
    $html = $renderer->renderHtml($order, $report);

    // param1 (checked) MUST appear in print
    expect($html)->toContain('Visible Parameter One');
    expect($html)->toContain('12.5');

    // param2 (unchecked) MUST NOT appear in print
    expect($html)->not->toContain('Hidden Parameter Two');
    expect($html)->not->toContain('77.88');
});
