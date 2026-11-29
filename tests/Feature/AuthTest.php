<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_succeeds_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'operator@cargotrace.test',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_OPERATOR,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'operator@cargotrace.test',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'token'],
            ]);
    }

    public function test_api_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'operator@cargotrace.test',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'operator@cargotrace.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_protected_endpoints_require_authentication(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_api_register_creates_customer_account(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'company_name' => 'Test Logistics Ltd',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER);

        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }
}
