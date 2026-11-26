<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_authentication_lifecycle_and_unauthenticated_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401)->assertJson(['success' => false]);
        $this->getJson('/api/shipments')->assertStatus(401)->assertJson(['success' => false]);

        $reg = $this->postJson('/api/register', [
            'name' => 'API Customer',
            'email' => 'apicustomer@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $reg->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER)
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);

        // Invalid login returns 401
        $this->postJson('/api/login', [
            'email' => 'apicustomer@example.com',
            'password' => 'WrongPassword!',
        ])->assertStatus(401)->assertJson(['success' => false]);

        $login = $this->postJson('/api/login', [
            'email' => 'apicustomer@example.com',
            'password' => 'SecretPass123!',
        ]);

        $login->assertStatus(200)->assertJsonPath('success', true);
        $token = $login->json('data.token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'apicustomer@example.com');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertStatus(200);
    }

    public function test_api_shipments_tracking_and_exceptions_enforce_authorization_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $dest = Location::factory()->create();

        // Operator creates shipment via API
        Sanctum::actingAs($operator);
        $createRes = $this->postJson('/api/shipments', [
            'shipment_number' => 'PTV-API-100',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Pharmaceuticals',
            'expected_departure' => now()->toIso8601String(),
            'expected_arrival' => now()->addDays(3)->toIso8601String(),
        ]);
        $createRes->assertStatus(201)->assertJsonPath('data.shipment_number', 'PTV-API-100');
        $shipmentId = $createRes->json('data.id');

        // Validation error 422
        $this->postJson('/api/shipments', [])->assertStatus(422)->assertJsonStructure(['message', 'errors']);

        // Tracking API
        $this->postJson("/api/shipments/{$shipmentId}/tracking", [
            'location_id' => $origin->id,
            'event_type' => 'CHECKPOINT',
            'shipment_status' => Shipment::STATUS_BOOKED,
            'event_timestamp' => now()->addMinute()->toIso8601String(),
            'description' => 'Booked via API',
        ])->assertStatus(201);

        // Update shipment via PATCH & verify invalid status jump returns 422
        $this->patchJson("/api/shipments/{$shipmentId}", [
            'cargo_type' => 'Cold-Chain Pharmaceuticals',
        ])->assertStatus(200)->assertJsonPath('data.cargo_type', 'Cold-Chain Pharmaceuticals');

        $this->postJson("/api/shipments/{$shipmentId}/transition", [
            'status' => Shipment::STATUS_DELIVERED,
        ])->assertStatus(422);

        $this->postJson("/api/shipments/{$shipmentId}/transition", [
            'status' => Shipment::STATUS_PICKED_UP,
            'note' => 'Picked up via transition endpoint',
        ])->assertStatus(200)->assertJsonPath('data.status', Shipment::STATUS_PICKED_UP);

        // Exceptions API
        $exRes = $this->postJson("/api/shipments/{$shipmentId}/exceptions", [
            'exception_type' => 'DOCUMENTATION_ISSUE',
            'severity' => 'MEDIUM',
            'description' => 'Invoice signature missing.',
        ])->assertStatus(201);
        $exId = $exRes->json('data.id');

        $this->patchJson("/api/exceptions/{$exId}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Signed invoice uploaded.',
        ])->assertStatus(200)->assertJsonPath('data.status', ShipmentException::STATUS_RESOLVED);

        // Customer A can access own shipment, tracking, exceptions
        Sanctum::actingAs($customerA);
        $this->getJson('/api/shipments')->assertStatus(200)->assertJsonPath('meta.total', 1);
        $this->getJson("/api/shipments/{$shipmentId}")->assertStatus(200);
        $this->getJson("/api/shipments/{$shipmentId}/tracking")->assertStatus(200);
        $this->getJson("/api/shipments/{$shipmentId}/exceptions")->assertStatus(200);

        // Customer B is strictly forbidden (403)
        Sanctum::actingAs($customerB);
        $this->getJson('/api/shipments')->assertStatus(200)->assertJsonPath('meta.total', 0);
        $this->getJson("/api/shipments/{$shipmentId}")->assertStatus(403);
        $this->getJson("/api/shipments/{$shipmentId}/tracking")->assertStatus(403);
        $this->getJson("/api/shipments/{$shipmentId}/exceptions")->assertStatus(403);
        $this->postJson('/api/carriers', ['name' => 'X', 'code' => 'X', 'service_type' => 'AIR'])->assertStatus(403);

        // 404 on nonexistent shipment
        Sanctum::actingAs($admin);
        $this->getJson('/api/shipments/999999')->assertStatus(404);

        // Admin-only Carrier & Location creation via API
        $this->postJson('/api/carriers', [
            'name' => 'API Maritime Line',
            'code' => 'APIMAR',
            'service_type' => 'OCEAN',
        ])->assertStatus(201);

        $this->postJson('/api/locations', [
            'name' => 'API Port Terminal',
            'code' => 'APIPT',
            'type' => 'PORT',
            'city' => 'Batam',
            'country' => 'Indonesia',
            'latitude' => 1.1301,
            'longitude' => 104.0529,
        ])->assertStatus(201);

        $this->getJson('/api/carriers')->assertStatus(200)->assertJsonStructure(['success', 'data', 'meta']);
        $this->getJson('/api/locations')->assertStatus(200)->assertJsonStructure(['success', 'data', 'meta']);
        $this->getJson('/api/dashboard/summary')->assertStatus(200)->assertJsonPath('data.role', 'admin');

        // Operator cannot create admin-only carriers or locations via API
        Sanctum::actingAs($operator);
        $this->postJson('/api/carriers', ['name' => 'OpTest', 'code' => 'OPTEST', 'service_type' => 'AIR'])->assertStatus(403);
        $this->postJson('/api/locations', ['name' => 'OpLoc', 'code' => 'OPLOC', 'type' => 'HUB', 'city' => 'X', 'country' => 'Y'])->assertStatus(403);

        // Customer cannot update or delete shipments via API
        Sanctum::actingAs($customerA);
        $this->patchJson("/api/shipments/{$shipmentId}", ['cargo_type' => 'Tampered'])->assertStatus(403);
        $this->deleteJson("/api/shipments/{$shipmentId}")->assertStatus(403);

        // Operator deletes shipment via API
        Sanctum::actingAs($operator);
        $this->deleteJson("/api/shipments/{$shipmentId}")->assertStatus(200)->assertJsonPath('success', true);
    }
}
