<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected EtaService $etaService,
        protected WeatherService $weatherService,
        protected NotificationService $notificationService,
        protected AuditLogService $auditLogService
    ) {}

    public function addEvent(Shipment $shipment, array $data, User $actor, bool $captureWeather = false): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor, $captureWeather): TrackingEvent {
            $shipment->refresh();

            $eventTimestamp = isset($data['event_timestamp'])
                ? Carbon::parse($data['event_timestamp'])
                : now();

            $latestEvent = $shipment->latestTrackingEvent();
            if ($latestEvent && $eventTimestamp->lt($latestEvent->event_timestamp)) {
                throw ValidationException::withMessages([
                    'event_timestamp' => [
                        'Tracking events must be chronological. Timestamp cannot be earlier than the latest recorded event ('
                        .$latestEvent->event_timestamp->format('Y-m-d H:i').').',
                    ],
                ]);
            }

            $targetStatus = $data['shipment_status'] ?? null;
            if ($targetStatus !== null && $targetStatus !== '' && $targetStatus !== $shipment->status) {
                if (! $shipment->canTransitionTo($targetStatus)) {
                    throw ValidationException::withMessages([
                        'shipment_status' => [
                            "Invalid status transition from {$shipment->status} to {$targetStatus}.",
                        ],
                    ]);
                }
            } else {
                $targetStatus = null;
            }

            $location = ! empty($data['location_id'])
                ? Location::find($data['location_id'])
                : null;

            $locationName = $data['location_name'] ?? $location?->fullLabel() ?? 'Unspecified Checkpoint';
            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $weatherSnapshot = null;
            if ($captureWeather && $latitude !== null && $longitude !== null) {
                $weather = $this->weatherService->currentConditions((float) $latitude, (float) $longitude);
                if ($weather['available']) {
                    $weatherSnapshot = $weather;
                }
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'created_by' => $actor->id,
                'event_type' => $data['event_type'] ?? 'CHECKPOINT',
                'shipment_status' => $targetStatus ?? $shipment->status,
                'event_timestamp' => $eventTimestamp,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'is_exception' => (bool) ($data['is_exception'] ?? false),
                'weather_snapshot' => $weatherSnapshot,
            ]);

            $shipmentUpdates = [];
            if ($location) {
                $shipmentUpdates['current_location_id'] = $location->id;
            }
            if ($targetStatus !== null) {
                $shipmentUpdates['status'] = $targetStatus;
                if (in_array($targetStatus, [Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT], true) && ! $shipment->actual_departure) {
                    $shipmentUpdates['actual_departure'] = $eventTimestamp;
                }
                if ($targetStatus === Shipment::STATUS_DELIVERED) {
                    $shipmentUpdates['actual_arrival'] = $eventTimestamp;
                    if ($shipment->destination_location_id) {
                        $shipmentUpdates['current_location_id'] = $shipment->destination_location_id;
                    }
                }
            }
            if (! empty($data['estimated_arrival'])) {
                $shipmentUpdates['estimated_arrival'] = Carbon::parse($data['estimated_arrival']);
            }

            if ($shipmentUpdates !== []) {
                $oldStatus = $shipment->status;
                $shipment->update($shipmentUpdates);
                $shipment->refresh();

                if ($targetStatus !== null && $targetStatus !== $oldStatus) {
                    $this->auditLogService->log(
                        $actor,
                        'STATUS_TRANSITION',
                        'Shipment',
                        $shipment->id,
                        $shipment->shipment_number,
                        ['status' => $oldStatus],
                        ['status' => $targetStatus]
                    );
                }
            }

            $this->etaService->recalculateForShipment($shipment, $actor, true);

            $this->auditLogService->log(
                $actor,
                'TRACKING_EVENT_ADDED',
                'TrackingEvent',
                $event->id,
                "{$shipment->shipment_number} @ {$locationName}",
                null,
                [
                    'event_type' => $event->event_type,
                    'shipment_status' => $event->shipment_status,
                    'location_name' => $locationName,
                    'event_timestamp' => $eventTimestamp->toIso8601String(),
                ]
            );

            $notifType = $targetStatus ? 'STATUS_CHANGED' : 'TRACKING_EVENT';
            $notifTitle = $targetStatus
                ? "Status Updated ({$targetStatus}): {$shipment->shipment_number}"
                : "Tracking Update: {$shipment->shipment_number}";

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                $notifType,
                $notifTitle,
                "{$locationName}: {$event->description}",
                $targetStatus === Shipment::STATUS_DELIVERED ? 'SUCCESS' : 'INFO',
                false,
                $actor
            );

            return $event->load(['location', 'creator']);
        });
    }
}
