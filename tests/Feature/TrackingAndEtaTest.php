<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExternalApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndEtaTest extends TestCase
{
    use RefreshDatabase;

    public function test_chronological_tracking_event_order_is_enforced(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'mode' => 'SEA', 'contact_email' => 'ops@maersk.test']);
        $origin = Location::create(['name' => 'Jakarta', 'code' => 'IDJKT', 'type' => 'PORT', 'city' => 'Jakarta', 'country' => 'ID', 'latitude' => -6.1, 'longitude' => 106.8]);
        $dest = Location::create(['name' => 'Rotterdam', 'code' => 'NLRTM', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'NL', 'latitude' => 51.9, 'longitude' => 4.4]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-20261129-TRK1',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Coffee',
            'total_weight_kg' => 1000,
            'total_volume_cbm' => 5,
            'expected_departure_at' => now()->subDays(2),
            'expected_arrival_at' => now()->addDays(5),
            'estimated_arrival_at' => now()->addDays(5),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        $firstTime = now()->subHours(5);
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_CREATED,
            'location_id' => $origin->id,
            'location_name' => 'Jakarta',
            'occurred_at' => $firstTime,
            'description' => 'Created',
            'created_by' => $operator->id,
        ]);

        Sanctum::actingAs($operator);

        // Earlier timestamp must fail with 422
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'location_name' => 'Jakarta',
            'occurred_at' => $firstTime->copy()->subHour()->toDateTimeString(),
            'description' => 'Out of order event',
        ])->assertStatus(422);

        // Later timestamp succeeds and advances status + notifies customer
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'location_name' => 'Jakarta',
            'occurred_at' => $firstTime->copy()->addHour()->toDateTimeString(),
            'description' => 'Booking confirmed',
        ])->assertStatus(201);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'current_status' => Shipment::STATUS_BOOKED,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
        ]);
    }

    public function test_eta_service_calculates_deterministic_delay_severities(): void
    {
        $etaService = app(EtaService::class);
        $expected = now();

        $lowShipment = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(4),
        ]);
        $low = $etaService->evaluate($lowShipment);
        $this->assertTrue($low['is_delayed']);
        $this->assertEquals(Shipment::DELAY_LOW, $low['delay_severity']);
        $this->assertEquals(4.0, $low['delay_hours']);

        $medShipment = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(14),
        ]);
        $med = $etaService->evaluate($medShipment);
        $this->assertEquals(Shipment::DELAY_MEDIUM, $med['delay_severity']);
        $this->assertStringContainsString('14.00 hours', $med['delay_reason']);

        $highShipment = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(30),
        ]);
        $high = $etaService->evaluate($highShipment);
        $this->assertEquals(Shipment::DELAY_HIGH, $high['delay_severity']);
    }

    public function test_external_api_service_handles_failures_gracefully(): void
    {
        Http::fake([
            '*' => Http::response(null, 503),
        ]);

        $api = app(ExternalApiService::class);
        $weather = $api->getWeather(-6.1, 106.8);

        $this->assertFalse($weather['available']);
        $this->assertEquals('Weather data temporarily unavailable', $weather['message']);
    }
}
