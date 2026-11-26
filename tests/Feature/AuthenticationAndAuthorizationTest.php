<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_from_protected_web_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_valid_and_invalid_login(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'Secret123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_public_registration_always_assigns_customer_role_even_if_role_is_injected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Public User',
            'email' => 'public@example.com',
            'company_name' => 'Acme Co',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'public@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_role_permissions_for_admin_operator_and_customer(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $dest = Location::factory()->create();

        $shipmentA = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
        ]);

        $shipmentB = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
        ]);

        // Customer A can view own shipment, forbidden from Customer B's shipment & operator/admin routes
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}")->assertForbidden();
        $this->actingAs($customerA)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customerA)->get('/carriers')->assertForbidden();
        $this->actingAs($customerA)->get('/admin/users')->assertForbidden();

        // Operator can access shipments & carriers list, but forbidden from admin-only endpoints
        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->get('/carriers')->assertOk();
        $this->actingAs($operator)->post('/carriers', ['name' => 'Test', 'code' => 'TST', 'service_type' => 'AIR'])->assertForbidden();
        $this->actingAs($operator)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($operator)->get('/admin/settings')->assertForbidden();

        // Admin can access all admin endpoints
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();

        // Dashboards render cleanly for all three roles
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Executive Control Tower');
        $this->actingAs($operator)->get('/dashboard')->assertOk()->assertSee('Operations Dispatch Center');
        $this->actingAs($customerA)->get('/dashboard')->assertOk()->assertSee('Customer Shipment Overview');

        // Public tracking page blocks Customer A from inspecting Customer B's shipment
        $this->actingAs($customerA)
            ->get('/track?shipment_number='.$shipmentA->shipment_number)
            ->assertOk()
            ->assertSee($shipmentA->shipment_number);

        $this->actingAs($customerA)
            ->get('/track?shipment_number='.$shipmentB->shipment_number)
            ->assertOk()
            ->assertSee('not authorized');
    }
}
