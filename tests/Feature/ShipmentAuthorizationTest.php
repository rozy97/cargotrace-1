<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseEntities(): array
    {
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'mode' => 'SEA',
            'contact_email' => 'ops@maersk.test',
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
            'name' => 'Port of Rotterdam',
            'code' => 'NLRTM',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
        ]);

        $shipmentA = Shipment::create([
            'shipment_number' => 'CT-20261129-AAAA',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Coffee Beans',
            'total_weight_kg' => 5000,
            'total_volume_cbm' => 12,
            'expected_departure_at' => now()->addDay(),
            'expected_arrival_at' => now()->addDays(10),
            'estimated_arrival_at' => now()->addDays(10),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        return compact('customerA', 'customerB', 'operator', 'carrier', 'origin', 'dest', 'shipmentA');
    }

    public function test_customer_cannot_view_another_customers_shipment_via_api_or_web(): void
    {
        $data = $this->seedBaseEntities();

        // API check
        Sanctum::actingAs($data['customerB']);
        $this->getJson("/api/shipments/{$data['shipmentA']->id}")
            ->assertStatus(403);

        // Web check
        $this->actingAs($data['customerB'])
            ->get("/shipments/{$data['shipmentA']->id}")
            ->assertStatus(403);

        // Owner check succeeds
        Sanctum::actingAs($data['customerA']);
        $this->getJson("/api/shipments/{$data['shipmentA']->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.shipment_number', 'CT-20261129-AAAA');
    }

    public function test_operator_can_create_shipment_but_customer_cannot(): void
    {
        $data = $this->seedBaseEntities();

        $payload = [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['dest']->id,
            'cargo_type' => 'Medical Sensors',
            'total_weight_kg' => 1200,
            'total_volume_cbm' => 4.5,
            'expected_departure_at' => now()->addDay()->toDateTimeString(),
            'expected_arrival_at' => now()->addDays(5)->toDateTimeString(),
        ];

        Sanctum::actingAs($data['customerA']);
        $this->postJson('/api/shipments', $payload)->assertStatus(403);

        Sanctum::actingAs($data['operator']);
        $this->postJson('/api/shipments', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.current_status', Shipment::STATUS_CREATED);
    }

    public function test_operator_cannot_access_admin_settings(): void
    {
        $data = $this->seedBaseEntities();

        $this->actingAs($data['operator'])
            ->get('/admin/settings')
            ->assertStatus(403);
    }
}
