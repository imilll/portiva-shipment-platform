<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebPagesAndAdminModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_and_public_tracking_pages_render_properly(): void
    {
        $shipment = Shipment::factory()->create(['shipment_number' => 'PTV-PUB-001']);

        $this->get('/login')->assertOk()->assertSee('Sign in to your account');
        $this->get('/register')->assertOk()->assertSee('Create Customer Account');
        $this->get('/track')->assertOk()->assertSee('Track Your International Shipment');

        Http::fake(['*' => Http::response([], 503)]);

        $this->get('/track?shipment_number=PTV-PUB-001')
            ->assertOk()
            ->assertSee('PTV-PUB-001');

        $this->get('/track?shipment_number=PTV-NONEXISTENT')
            ->assertOk()
            ->assertSee('No shipment found');
    }

    public function test_shipment_edit_exceptions_and_notifications_pages_and_ownership(): void
    {
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $shipmentA = Shipment::factory()->create(['customer_id' => $customerA->id, 'shipment_number' => 'PTV-EX-A']);
        $shipmentB = Shipment::factory()->create(['customer_id' => $customerB->id, 'shipment_number' => 'PTV-EX-B']);

        ShipmentException::factory()->create([
            'shipment_id' => $shipmentA->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'description' => 'Alpha hold',
        ]);
        ShipmentException::factory()->create([
            'shipment_id' => $shipmentB->id,
            'exception_type' => 'DAMAGED',
            'description' => 'Beta damage',
        ]);

        // Edit page accessible to operator, forbidden to customer
        $this->actingAs($operator)->get("/shipments/{$shipmentA->id}/edit")->assertOk()->assertSee($shipmentA->shipment_number);
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/edit")->assertForbidden();

        // Exceptions page scopes customer to own exceptions only
        $this->actingAs($customerA)->get('/exceptions')
            ->assertOk()
            ->assertSee('PTV-EX-A')
            ->assertDontSee('PTV-EX-B');

        $this->actingAs($operator)->get('/exceptions?exception_type=DAMAGED')
            ->assertOk()
            ->assertSee('Beta damage')
            ->assertDontSee('Alpha hold');

        // Notifications ownership and read actions
        $notifA = AppNotification::create([
            'user_id' => $customerA->id,
            'shipment_id' => $shipmentA->id,
            'type' => 'STATUS_CHANGED',
            'severity' => 'INFO',
            'title' => 'Customer A Alert',
            'message' => 'Status updated',
            'is_read' => false,
        ]);

        $this->actingAs($customerB)->post("/notifications/{$notifA->id}/read")->assertForbidden();
        $this->actingAs($customerA)->get('/notifications')->assertOk()->assertSee('Customer A Alert');
        $this->actingAs($customerA)->post("/notifications/{$notifA->id}/read")->assertRedirect();
        $this->assertTrue($notifA->fresh()->is_read);

        $this->actingAs($customerA)->post('/notifications/read-all')->assertRedirect();
    }

    public function test_admin_can_create_edit_and_delete_locations_and_carriers(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();

        // Location CRUD
        $this->actingAs($operator)->post('/locations', [
            'name' => 'Blocked Hub',
            'code' => 'BLK01',
            'type' => 'HUB',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
        ])->assertForbidden();

        $this->actingAs($admin)->post('/locations', [
            'name' => 'Port of Busan',
            'code' => 'KRPUS',
            'type' => 'PORT',
            'city' => 'Busan',
            'country' => 'South Korea',
            'latitude' => 35.1028,
            'longitude' => 129.0403,
            'auto_geocode' => false,
        ])->assertRedirect('/locations');

        $location = Location::where('code', 'KRPUS')->firstOrFail();

        $this->actingAs($admin)->get('/locations')->assertOk()->assertSee('Port of Busan')->assertSee('Edit');

        $this->actingAs($admin)->put("/locations/{$location->id}", [
            'name' => 'Port of Busan New Terminal',
            'code' => 'KRPUS',
            'type' => 'PORT',
            'city' => 'Busan',
            'country' => 'South Korea',
            'latitude' => 35.0794,
            'longitude' => 128.8312,
            'is_active' => true,
        ])->assertRedirect('/locations');

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Port of Busan New Terminal',
        ]);

        $this->actingAs($admin)->delete("/locations/{$location->id}")->assertRedirect('/locations');
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);

        // Carrier CRUD
        $this->actingAs($admin)->post('/carriers', [
            'name' => 'Pacific Star Lines',
            'code' => 'PSL-01',
            'service_type' => 'OCEAN',
            'contact_email' => 'ops@psl.example',
            'is_active' => true,
        ])->assertRedirect('/carriers');

        $carrier = Carrier::where('code', 'PSL-01')->firstOrFail();

        $this->actingAs($admin)->get('/carriers')->assertOk()->assertSee('Pacific Star Lines')->assertSee('Edit');

        $this->actingAs($admin)->put("/carriers/{$carrier->id}", [
            'name' => 'Pacific Star Maritime',
            'code' => 'PSL-01',
            'service_type' => 'MULTIMODAL',
            'contact_email' => 'dispatch@psl.example',
            'is_active' => false,
        ])->assertRedirect('/carriers');

        $this->assertDatabaseHas('carriers', [
            'id' => $carrier->id,
            'name' => 'Pacific Star Maritime',
            'service_type' => 'MULTIMODAL',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->delete("/carriers/{$carrier->id}")->assertRedirect('/carriers');
        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);
    }

    public function test_admin_user_management_and_delay_settings_recalculation(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create([
            'status' => Shipment::STATUS_IN_TRANSIT,
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2)->addHours(10),
        ]);

        // Provision operator via Admin Users
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Operator',
            'email' => 'newop@portiva.io',
            'role' => User::ROLE_OPERATOR,
            'password' => 'OperatorPass123!',
            'is_active' => true,
        ])->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', ['email' => 'newop@portiva.io', 'role' => User::ROLE_OPERATOR]);

        // Update delay thresholds so 10h delay becomes HIGH severity (medium_max_hours = 8)
        $this->actingAs($admin)->put('/admin/settings', [
            'grace_minutes' => 0,
            'low_max_hours' => 2,
            'medium_max_hours' => 8,
            'auto_flag_delay' => true,
            'default_timezone' => 'UTC',
        ])->assertRedirect('/admin/settings');

        $this->assertSame('HIGH', $shipment->fresh()->delay_severity);
    }
}
