<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(): array
    {
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Alpha Customer']);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'name' => 'Beta Customer']);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $carrier = Carrier::create([
            'name' => 'FastShip Logistics',
            'code' => 'FAST',
            'mode' => 'SEA',
            'contact_email' => 'ops@fastship.test',
            'is_active' => true,
        ]);

        $origin = Location::create([
            'name' => 'Port of Tanjung Priok',
            'code' => 'IDJKT',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1045,
            'longitude' => 106.8804,
        ]);

        $dest = Location::create([
            'name' => 'Port of Singapore',
            'code' => 'SGSIN',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
        ]);

        $shipmentA = Shipment::create([
            'shipment_number' => 'CT-20261129-A001',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'total_weight_kg' => 1500,
            'total_volume_cbm' => 6,
            'expected_departure_at' => now()->subDays(2),
            'expected_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(3),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 24,
            'delay_severity' => 'MEDIUM',
        ]);

        $shipmentB = Shipment::create([
            'shipment_number' => 'CT-20261129-B002',
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Textiles',
            'total_weight_kg' => 900,
            'total_volume_cbm' => 3,
            'expected_departure_at' => now()->subDay(),
            'expected_arrival_at' => now()->addDays(4),
            'estimated_arrival_at' => now()->addDays(4),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipmentA->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => 'Batam Strait',
            'latitude' => 1.0456,
            'longitude' => 104.0305,
            'description' => 'Vessel en route',
            'occurred_at' => now()->subHour(),
            'created_by' => $operator->id,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipmentA->id,
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_OPEN,
            'title' => 'Customs inspection required',
            'description' => 'Awaiting manifest clearance',
            'detected_at' => now()->subHours(2),
            'reported_by' => $operator->id,
        ]);

        return compact('customerA', 'customerB', 'operator', 'carrier', 'shipmentA', 'shipmentB');
    }

    public function test_dashboard_and_operations_pages_render_and_scope_by_role(): void
    {
        $data = $this->seedScenario();

        // Operator sees both shipments on Dashboard, Tracking, Exceptions, Carriers, Reports
        $this->actingAs($data['operator'])
            ->get('/')
            ->assertStatus(200)
            ->assertSee('CT-20261129-A001')
            ->assertSee('CT-20261129-B002')
            ->assertSee('Delay Rate by Carrier')
            ->assertSee('Shipment Map')
            ->assertSee('Recent Shipments');

        $this->actingAs($data['operator'])
            ->get('/tracking')
            ->assertStatus(200)
            ->assertSee('Batam Strait');

        $this->actingAs($data['operator'])
            ->get('/exceptions')
            ->assertStatus(200)
            ->assertSee('Customs inspection required');

        $this->actingAs($data['operator'])
            ->get('/carriers')
            ->assertStatus(200)
            ->assertSee('FastShip Logistics');

        $this->actingAs($data['operator'])
            ->get('/reports')
            ->assertStatus(200)
            ->assertSee('Export Shipments CSV');

        // Customer B only sees their own shipment, not Customer A's
        $this->actingAs($data['customerB'])
            ->get('/')
            ->assertStatus(200)
            ->assertSee('CT-20261129-B002')
            ->assertDontSee('CT-20261129-A001');

        $this->actingAs($data['customerB'])
            ->get('/exceptions')
            ->assertStatus(200)
            ->assertDontSee('Customs inspection required');
    }

    public function test_csv_exports_work_and_respect_customer_isolation(): void
    {
        $data = $this->seedScenario();

        $response = $this->actingAs($data['customerB'])->get('/shipments/export');
        $response->assertStatus(200);
        $csv = $response->streamedContent();
        $this->assertStringContainsString('CT-20261129-B002', $csv);
        $this->assertStringNotContainsString('CT-20261129-A001', $csv);

        $exResponse = $this->actingAs($data['operator'])->get('/reports/export-exceptions');
        $exResponse->assertStatus(200);
        $exCsv = $exResponse->streamedContent();
        $this->assertStringContainsString('Customs inspection required', $exCsv);
    }

    public function test_non_admin_cannot_create_or_toggle_carriers(): void
    {
        $data = $this->seedScenario();

        $this->actingAs($data['operator'])
            ->post('/carriers', [
                'name' => 'Test Carrier',
                'code' => 'TEST',
                'mode' => 'AIR',
                'contact_email' => 'test@carrier.test',
            ])
            ->assertStatus(403);

        $this->actingAs($data['operator'])
            ->patch("/carriers/{$data['carrier']->id}/toggle")
            ->assertStatus(403);
    }

    public function test_live_dashboard_map_data_endpoint_returns_waypoints_and_scopes_by_role(): void
    {
        $data = $this->seedScenario();

        $this->actingAs($data['operator'])
            ->getJson('/dashboard/map-data?scope=active')
            ->assertStatus(200)
            ->assertJsonCount(1, 'shipments')
            ->assertJsonPath('shipments.0.shipment_number', 'CT-20261129-A001')
            ->assertJsonPath('shipments.0.current.location', 'Batam Strait');

        $this->actingAs($data['customerB'])
            ->getJson('/dashboard/map-data?scope=all')
            ->assertStatus(200)
            ->assertJsonCount(1, 'shipments')
            ->assertJsonPath('shipments.0.shipment_number', 'CT-20261129-B002');
    }
}
