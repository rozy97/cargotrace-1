<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_root_redirects_to_login_and_login_page_loads(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }

    public function test_all_primary_web_views_render_without_errors_for_admin(): void
    {
        Http::fake(['*' => Http::response(['current' => ['temperature_2m' => 28.5, 'wind_speed_10m' => 12.0, 'weather_code' => 1]], 200)]);

        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@cargotrace.test')->firstOrFail();
        $shipment = Shipment::firstOrFail();

        $this->actingAs($admin)->get('/')->assertStatus(200)->assertSee('Logistics Control Tower');
        $this->actingAs($admin)->get('/shipments')->assertStatus(200);
        $this->actingAs($admin)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}")->assertStatus(200)->assertSee('Current Location:');
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->get('/carriers')->assertStatus(200);
        $this->actingAs($admin)->get('/locations')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/settings')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/audit-logs')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/notifications')->assertStatus(200);
    }
}
