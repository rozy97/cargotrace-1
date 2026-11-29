<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function createShipment(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $carrier = Carrier::create([
            'name' => 'DHL Global',
            'code' => 'DHLG',
            'mode' => 'AIR',
            'contact_email' => 'air@dhl.test',
        ]);

        $origin = Location::create([
            'name' => 'Jakarta Hub',
            'code' => 'IDJKT',
            'type' => 'AIRPORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1256,
            'longitude' => 106.6558,
        ]);

        $dest = Location::create([
            'name' => 'Hamburg Airport',
            'code' => 'DEHAM',
            'type' => 'AIRPORT',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'latitude' => 53.6304,
            'longitude' => 9.9882,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-20261129-LIFE',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'total_weight_kg' => 450,
            'total_volume_cbm' => 2.1,
            'expected_departure_at' => now()->subDay(),
            'expected_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(2),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        return compact('admin', 'operator', 'customer', 'shipment', 'origin', 'dest');
    }

    public function test_valid_sequential_transitions_succeed_and_skip_transitions_are_rejected(): void
    {
        $data = $this->createShipment();
        $shipment = $data['shipment'];
        Sanctum::actingAs($data['operator']);

        // Reject skipping CREATED -> IN_TRANSIT
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => 'Singapore',
            'occurred_at' => now()->toDateTimeString(),
            'description' => 'Attempted skip',
        ])->assertStatus(422);

        // Sequential: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $baseTime = now();
        foreach ([
            Shipment::STATUS_BOOKED,
            Shipment::STATUS_PICKED_UP,
            Shipment::STATUS_IN_TRANSIT,
            Shipment::STATUS_DELIVERED,
        ] as $idx => $nextStatus) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", [
                'status' => $nextStatus,
                'location_id' => $data['origin']->id,
                'occurred_at' => $baseTime->copy()->addHours($idx + 1)->toDateTimeString(),
                'description' => "Transitioned to {$nextStatus}",
            ])->assertStatus(201);
        }

        $shipment->refresh();
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->current_status);

        // Terminal status DELIVERED is locked against backward transition
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => 'Hamburg',
            'occurred_at' => $baseTime->copy()->addHours(10)->toDateTimeString(),
            'description' => 'Should fail',
        ])->assertStatus(422);
    }

    public function test_only_admin_can_override_terminal_delivered_status_with_audit_log(): void
    {
        $data = $this->createShipment();
        $shipment = $data['shipment'];
        $shipment->update(['current_status' => Shipment::STATUS_DELIVERED]);

        Sanctum::actingAs($data['operator']);
        $this->postJson("/api/shipments/{$shipment->id}/override-status", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'reason' => 'Operator should be forbidden',
        ])->assertStatus(403);

        Sanctum::actingAs($data['admin']);
        $this->postJson("/api/shipments/{$shipment->id}/override-status", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'reason' => 'POD was uploaded to wrong container; reopening transit.',
        ])->assertStatus(200)
            ->assertJsonPath('data.current_status', Shipment::STATUS_IN_TRANSIT);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ADMIN_STATUS_OVERRIDE',
            'auditable_id' => $shipment->id,
        ]);
    }
}
