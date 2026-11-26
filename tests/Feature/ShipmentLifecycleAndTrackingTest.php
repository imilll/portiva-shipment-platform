<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLifecycleAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_crud_and_validation_errors(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $dest = Location::factory()->create();

        // Validation error when destination == origin or missing cargo_type
        $this->actingAs($operator)
            ->post('/shipments', [
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $origin->id,
            ])
            ->assertSessionHasErrors(['destination_location_id', 'cargo_type']);

        // Valid create
        $createRes = $this->actingAs($operator)->post('/shipments', [
            'shipment_number' => 'PTV-TEST-001',
            'reference_number' => 'PO-999',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'expected_departure' => now()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'estimated_arrival' => now()->addDays(2)->addHours(10)->format('Y-m-d H:i:s'),
            'items' => [
                ['sku' => 'SKU-1', 'name' => 'Motherboards', 'quantity' => 10, 'unit' => 'BOXES', 'weight' => 250, 'volume' => 1.5],
            ],
        ]);

        $shipment = Shipment::where('shipment_number', 'PTV-TEST-001')->firstOrFail();
        $createRes->assertRedirect("/shipments/{$shipment->id}");

        $this->assertTrue($shipment->is_delayed);
        $this->assertSame('MEDIUM', $shipment->delay_severity);
        $this->assertDatabaseHas('shipment_items', ['shipment_id' => $shipment->id, 'name' => 'Motherboards']);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'shipment_status' => 'CREATED']);

        // Update
        $this->actingAs($operator)->put("/shipments/{$shipment->id}", [
            'cargo_type' => 'Medical Electronics',
            'reference_number' => 'PO-999-REV',
        ])->assertRedirect("/shipments/{$shipment->id}");

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Medical Electronics',
            'reference_number' => 'PO-999-REV',
        ]);

        // Delete (soft delete) and verify dashboard & exceptions remain healthy
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'MEDIUM',
            'description' => 'Exception prior to archive.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($operator)->delete("/shipments/{$shipment->id}")->assertRedirect('/shipments');
        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);

        $this->actingAs($operator)->get('/dashboard')->assertOk();
        $this->actingAs($operator)->get('/exceptions')->assertOk();
    }

    public function test_lifecycle_transitions_reject_invalid_jumps_and_lock_delivered(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create(['status' => Shipment::STATUS_CREATED]);

        // Invalid jump: CREATED -> IN_TRANSIT
        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/transition", ['status' => Shipment::STATUS_IN_TRANSIT])
            ->assertSessionHasErrors('status');
        $this->assertSame(Shipment::STATUS_CREATED, $shipment->fresh()->status);

        // Valid sequential lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        foreach ([Shipment::STATUS_BOOKED, Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_DELIVERED] as $next) {
            $this->actingAs($operator)
                ->post("/shipments/{$shipment->id}/transition", ['status' => $next])
                ->assertSessionHasNoErrors();
            $this->assertSame($next, $shipment->fresh()->status);
        }

        // Terminal lock: DELIVERED cannot revert to IN_TRANSIT
        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/transition", ['status' => Shipment::STATUS_IN_TRANSIT])
            ->assertSessionHasErrors('status');
        $this->assertSame(Shipment::STATUS_DELIVERED, $shipment->fresh()->status);
    }

    public function test_tracking_events_are_chronological_and_never_overwritten(): void
    {
        $operator = User::factory()->operator()->create();
        $location = Location::factory()->create();
        $shipment = Shipment::factory()->create(['status' => Shipment::STATUS_IN_TRANSIT]);

        $t1 = now()->subHours(5)->format('Y-m-d H:i:s');
        $t0 = now()->subHours(8)->format('Y-m-d H:i:s');
        $t2 = now()->subHours(2)->format('Y-m-d H:i:s');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'location_id' => $location->id,
            'event_type' => 'CHECKPOINT',
            'event_timestamp' => $t1,
            'description' => 'Arrived at intermediate port.',
            'capture_weather' => false,
        ])->assertSessionHasNoErrors();

        // Out-of-order earlier timestamp must be rejected
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'location_id' => $location->id,
            'event_type' => 'CHECKPOINT',
            'event_timestamp' => $t0,
            'description' => 'Backdated event.',
            'capture_weather' => false,
        ])->assertSessionHasErrors('event_timestamp');

        // Later timestamp appends without overwriting previous
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'location_id' => $location->id,
            'event_type' => 'CUSTOMS',
            'event_timestamp' => $t2,
            'description' => 'Cleared customs inspection.',
            'capture_weather' => false,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $shipment->trackingEvents()->count());
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'description' => 'Arrived at intermediate port.']);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'description' => 'Cleared customs inspection.']);

        // Render shipment show & public track views with multiple geocoded tracking events
        $this->actingAs($operator)
            ->get("/shipments/{$shipment->id}")
            ->assertOk()
            ->assertSee('Cleared customs inspection.')
            ->assertSee('shipment-detail-map');

        $this->get('/track?shipment_number='.$shipment->shipment_number)
            ->assertOk()
            ->assertSee('Cleared customs inspection.')
            ->assertSee('public-shipment-map');
    }

    public function test_exception_creation_and_resolution_workflow(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Missing certificate of origin.',
            'revised_eta' => $shipment->expected_arrival->copy()->addHours(30)->format('Y-m-d H:i:s'),
        ])->assertSessionHasNoErrors();

        $exception = ShipmentException::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertSame('OPEN', $exception->status);
        $this->assertTrue($shipment->fresh()->is_delayed);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'shipment_id' => $shipment->id, 'type' => 'EXCEPTION_OPENED']);

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Certificate submitted and cleared.',
        ])->assertSessionHasNoErrors();

        $exception->refresh();
        $this->assertSame(ShipmentException::STATUS_RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'shipment_id' => $shipment->id, 'type' => 'EXCEPTION_RESOLVED']);
    }

    public function test_shipments_search_and_filter_with_real_database_records(): void
    {
        $operator = User::factory()->operator()->create();
        $carrier1 = Carrier::factory()->create();
        $carrier2 = Carrier::factory()->create();

        Shipment::factory()->create(['shipment_number' => 'PTV-ALPHA-100', 'carrier_id' => $carrier1->id, 'status' => Shipment::STATUS_IN_TRANSIT]);
        Shipment::factory()->create(['shipment_number' => 'PTV-BETA-200', 'carrier_id' => $carrier2->id, 'status' => Shipment::STATUS_DELIVERED]);

        $this->actingAs($operator)
            ->get('/shipments?search=ALPHA&status=IN_TRANSIT')
            ->assertOk()
            ->assertSee('PTV-ALPHA-100')
            ->assertDontSee('PTV-BETA-200');
    }
}
