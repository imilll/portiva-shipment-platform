<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected AuditLogService $auditLogService,
        protected NotificationService $notificationService
    ) {}

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor): Shipment {
            $origin = Location::findOrFail($data['origin_location_id']);
            $destination = Location::findOrFail($data['destination_location_id']);

            if ($origin->id === $destination->id) {
                throw ValidationException::withMessages([
                    'destination_location_id' => ['Destination location must differ from origin location.'],
                ]);
            }

            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();
            $expectedDeparture = Carbon::parse($data['expected_departure']);
            $expectedArrival = Carbon::parse($data['expected_arrival']);
            $estimatedArrival = isset($data['estimated_arrival']) && $data['estimated_arrival'] !== ''
                ? Carbon::parse($data['estimated_arrival'])
                : $expectedArrival->copy();

            $items = $data['items'] ?? [];
            $totalWeight = (float) ($data['total_weight'] ?? 0);
            $totalVolume = (float) ($data['total_volume'] ?? 0);

            if (! empty($items)) {
                $computedWeight = collect($items)->sum(fn ($item) => (float) ($item['weight'] ?? 0));
                $computedVolume = collect($items)->sum(fn ($item) => (float) ($item['volume'] ?? 0));
                if ($totalWeight <= 0) {
                    $totalWeight = $computedWeight;
                }
                if ($totalVolume <= 0) {
                    $totalVolume = $computedVolume;
                }
            }

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'reference_number' => $data['reference_number'] ?? null,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'current_location_id' => $origin->id,
                'created_by' => $actor->id,
                'cargo_type' => $data['cargo_type'],
                'total_weight' => $totalWeight,
                'total_volume' => $totalVolume,
                'expected_departure' => $expectedDeparture,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'status' => Shipment::STATUS_CREATED,
                'description' => $data['description'] ?? null,
            ]);

            foreach ($items as $item) {
                if (empty($item['name'])) {
                    continue;
                }

                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku' => $item['sku'] ?? null,
                    'name' => $item['name'],
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit' => $item['unit'] ?? 'PCS',
                    'weight' => (float) ($item['weight'] ?? 0),
                    'volume' => (float) ($item['volume'] ?? 0),
                    'hs_code' => $item['hs_code'] ?? null,
                    'is_hazardous' => (bool) ($item['is_hazardous'] ?? false),
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $origin->id,
                'created_by' => $actor->id,
                'event_type' => 'STATUS_UPDATE',
                'shipment_status' => Shipment::STATUS_CREATED,
                'event_timestamp' => now(),
                'location_name' => $origin->fullLabel(),
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Shipment record registered and manifested at origin.',
                'is_exception' => false,
            ]);

            $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation']);
            $this->etaService->recalculateForShipment($shipment, $actor, true);

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                $shipment->shipment_number,
                null,
                [
                    'shipment_number' => $shipment->shipment_number,
                    'customer_id' => $shipment->customer_id,
                    'carrier_id' => $shipment->carrier_id,
                    'status' => $shipment->status,
                ]
            );

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'SHIPMENT_CREATED',
                "New Shipment Created: {$shipment->shipment_number}",
                "Shipment from {$origin->city} to {$destination->city} has been registered.",
                'INFO',
                false,
                $actor
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'currentLocation', 'items', 'trackingEvents']);
        });
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $oldValues = $shipment->only([
                'reference_number', 'customer_id', 'carrier_id', 'origin_location_id',
                'destination_location_id', 'cargo_type', 'total_weight', 'total_volume',
                'expected_departure', 'expected_arrival', 'estimated_arrival', 'status',
            ]);

            if (isset($data['origin_location_id'], $data['destination_location_id'])
                && (int) $data['origin_location_id'] === (int) $data['destination_location_id']) {
                throw ValidationException::withMessages([
                    'destination_location_id' => ['Destination location must differ from origin location.'],
                ]);
            }

            if (array_key_exists('status', $data) && $data['status'] !== null && $data['status'] !== $shipment->status) {
                $this->transitionStatus($shipment, $data['status'], $actor, $data['status_note'] ?? null);
                $shipment->refresh();
            }

            $updatable = array_intersect_key($data, array_flip([
                'reference_number',
                'customer_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'total_weight',
                'total_volume',
                'expected_departure',
                'expected_arrival',
                'estimated_arrival',
                'description',
            ]));

            if (! empty($updatable)) {
                $shipment->update($updatable);
            }

            if (array_key_exists('items', $data) && is_array($data['items'])) {
                $shipment->items()->delete();
                foreach ($data['items'] as $item) {
                    if (empty($item['name'])) {
                        continue;
                    }
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'sku' => $item['sku'] ?? null,
                        'name' => $item['name'],
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit' => $item['unit'] ?? 'PCS',
                        'weight' => (float) ($item['weight'] ?? 0),
                        'volume' => (float) ($item['volume'] ?? 0),
                        'hs_code' => $item['hs_code'] ?? null,
                        'is_hazardous' => (bool) ($item['is_hazardous'] ?? false),
                        'notes' => $item['notes'] ?? null,
                    ]);
                }
            }

            $shipment->refresh();
            $this->etaService->recalculateForShipment($shipment, $actor, true);

            $newValues = $shipment->only(array_keys($oldValues));
            $this->auditLogService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                $shipment->shipment_number,
                $oldValues,
                $newValues
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'currentLocation', 'items']);
        });
    }

    public function transitionStatus(
        Shipment $shipment,
        string $targetStatus,
        User $actor,
        ?string $note = null,
        ?int $locationId = null
    ): Shipment {
        return DB::transaction(function () use ($shipment, $targetStatus, $actor, $note, $locationId): Shipment {
            $shipment->refresh();

            if (! in_array($targetStatus, Shipment::STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Unknown shipment status: {$targetStatus}."],
                ]);
            }

            if ($shipment->isDelivered()) {
                throw ValidationException::withMessages([
                    'status' => ['DELIVERED is a terminal status and cannot be changed back to an earlier stage.'],
                ]);
            }

            if (! $shipment->canTransitionTo($targetStatus)) {
                $allowed = implode(', ', Shipment::ALLOWED_TRANSITIONS[$shipment->status] ?? []) ?: 'none';
                throw ValidationException::withMessages([
                    'status' => ["Invalid status transition from {$shipment->status} to {$targetStatus}. Allowed next status: {$allowed}."],
                ]);
            }

            $previousStatus = $shipment->status;
            $now = now();

            $latestEvent = $shipment->latestTrackingEvent();
            $eventTime = ($latestEvent && $now->lt($latestEvent->event_timestamp))
                ? $latestEvent->event_timestamp->copy()->addSecond()
                : $now;

            $location = $locationId
                ? Location::find($locationId)
                : ($targetStatus === Shipment::STATUS_DELIVERED
                    ? $shipment->destinationLocation
                    : ($shipment->currentLocation ?? $shipment->originLocation));

            $updates = [
                'status' => $targetStatus,
            ];

            if (in_array($targetStatus, [Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT], true) && ! $shipment->actual_departure) {
                $updates['actual_departure'] = $eventTime;
            }
            if ($targetStatus === Shipment::STATUS_DELIVERED) {
                $updates['actual_arrival'] = $eventTime;
                $updates['current_location_id'] = $shipment->destination_location_id;
            } elseif ($location) {
                $updates['current_location_id'] = $location->id;
            }

            $shipment->update($updates);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'created_by' => $actor->id,
                'event_type' => $targetStatus === Shipment::STATUS_DELIVERED ? 'ARRIVAL' : 'STATUS_UPDATE',
                'shipment_status' => $targetStatus,
                'event_timestamp' => $eventTime,
                'location_name' => $location?->fullLabel() ?? 'Operations Center',
                'latitude' => $location?->latitude,
                'longitude' => $location?->longitude,
                'description' => $note ?: $this->defaultTransitionDescription($targetStatus),
                'is_exception' => false,
            ]);

            $shipment->refresh();
            $this->etaService->recalculateForShipment($shipment, $actor, true);

            $this->auditLogService->log(
                $actor,
                'STATUS_TRANSITION',
                'Shipment',
                $shipment->id,
                $shipment->shipment_number,
                ['status' => $previousStatus],
                ['status' => $targetStatus, 'note' => $note]
            );

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'STATUS_CHANGED',
                "Shipment {$shipment->shipment_number} is now {$targetStatus}",
                $note ?: "Lifecycle transitioned from {$previousStatus} to {$targetStatus}.",
                $targetStatus === Shipment::STATUS_DELIVERED ? 'SUCCESS' : 'INFO',
                false,
                $actor
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'currentLocation']);
        });
    }

    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor): void {
            $snapshot = $shipment->only(['shipment_number', 'status', 'customer_id', 'carrier_id']);
            $shipment->delete();

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_DELETED',
                'Shipment',
                $shipment->id,
                $shipment->shipment_number,
                $snapshot,
                null
            );
        });
    }

    public function generateShipmentNumber(): string
    {
        do {
            $candidate = 'PTV-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Shipment::withTrashed()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }

    protected function defaultTransitionDescription(string $status): string
    {
        return match ($status) {
            Shipment::STATUS_BOOKED => 'Carrier booking confirmed and capacity allocated.',
            Shipment::STATUS_PICKED_UP => 'Cargo collected from origin facility.',
            Shipment::STATUS_IN_TRANSIT => 'Shipment departed and is actively in transit.',
            Shipment::STATUS_DELIVERED => 'Shipment arrived at destination and delivery confirmed.',
            default => "Status updated to {$status}.",
        };
    }
}
