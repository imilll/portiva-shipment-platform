<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected EtaService $etaService,
        protected NotificationService $notificationService,
        protected AuditLogService $auditLogService
    ) {}

    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor): ShipmentException {
            $detectedAt = isset($data['detected_at'])
                ? Carbon::parse($data['detected_at'])
                : now();

            $latestEvent = $shipment->latestTrackingEvent();
            $eventTimestamp = ($latestEvent && $detectedAt->lt($latestEvent->event_timestamp))
                ? $latestEvent->event_timestamp->copy()->addSecond()
                : $detectedAt;

            $location = $shipment->currentLocation ?? $shipment->originLocation;

            $trackingEvent = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'created_by' => $actor->id,
                'event_type' => 'EXCEPTION',
                'shipment_status' => $shipment->status,
                'event_timestamp' => $eventTimestamp,
                'location_name' => $data['location_name'] ?? $location?->fullLabel() ?? 'Transit Corridor',
                'latitude' => $location?->latitude,
                'longitude' => $location?->longitude,
                'description' => "[{$data['exception_type']} | {$data['severity']}] {$data['description']}",
                'is_exception' => true,
            ]);

            $status = $data['status'] ?? ShipmentException::STATUS_OPEN;
            if (! in_array($status, [ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING], true)) {
                $status = ShipmentException::STATUS_OPEN;
            }

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'tracking_event_id' => $trackingEvent->id,
                'reported_by' => $actor->id,
                'assigned_to' => $data['assigned_to'] ?? null,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'],
                'status' => $status,
                'description' => $data['description'],
                'detected_at' => $detectedAt,
            ]);

            if (! empty($data['revised_eta'])) {
                $shipment->update(['estimated_arrival' => Carbon::parse($data['revised_eta'])]);
                $shipment->refresh();
                $this->etaService->recalculateForShipment($shipment, $actor, true);
            }

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_CREATED',
                'ShipmentException',
                $exception->id,
                "{$shipment->shipment_number} — {$exception->exception_type}",
                null,
                [
                    'exception_type' => $exception->exception_type,
                    'severity' => $exception->severity,
                    'status' => $exception->status,
                ]
            );

            $notifSeverity = in_array($exception->severity, ['HIGH', 'CRITICAL'], true) ? 'CRITICAL' : 'WARNING';
            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'EXCEPTION_OPENED',
                "Exception Reported ({$exception->exception_type}): {$shipment->shipment_number}",
                "{$exception->severity} severity: {$exception->description}",
                $notifSeverity,
                true,
                $actor
            );

            return $exception->load(['shipment', 'reporter', 'assignee', 'trackingEvent']);
        });
    }

    public function updateException(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor): ShipmentException {
            $oldValues = $exception->only(['status', 'severity', 'assigned_to', 'resolution_notes', 'resolved_at']);

            $newStatus = $data['status'] ?? $exception->status;
            if (! in_array($newStatus, ShipmentException::STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid exception status: {$newStatus}."],
                ]);
            }

            $updates = [
                'status' => $newStatus,
                'severity' => $data['severity'] ?? $exception->severity,
                'assigned_to' => array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $exception->assigned_to,
                'resolution_notes' => $data['resolution_notes'] ?? $exception->resolution_notes,
            ];

            if ($newStatus === ShipmentException::STATUS_RESOLVED && $exception->status !== ShipmentException::STATUS_RESOLVED) {
                $updates['resolved_at'] = isset($data['resolved_at']) ? Carbon::parse($data['resolved_at']) : now();
                $updates['resolved_by'] = $actor->id;
            } elseif ($newStatus !== ShipmentException::STATUS_RESOLVED) {
                $updates['resolved_at'] = null;
                $updates['resolved_by'] = null;
            }

            $exception->update($updates);
            $exception->refresh();

            if ($newStatus === ShipmentException::STATUS_RESOLVED && $oldValues['status'] !== ShipmentException::STATUS_RESOLVED) {
                $shipment = $exception->shipment;
                $latestEvent = $shipment->latestTrackingEvent();
                $eventTime = ($latestEvent && now()->lt($latestEvent->event_timestamp))
                    ? $latestEvent->event_timestamp->copy()->addSecond()
                    : now();
                $location = $shipment->currentLocation ?? $shipment->originLocation;

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $location?->id,
                    'created_by' => $actor->id,
                    'event_type' => 'CHECKPOINT',
                    'shipment_status' => $shipment->status,
                    'event_timestamp' => $eventTime,
                    'location_name' => $location?->fullLabel() ?? 'Operations Center',
                    'latitude' => $location?->latitude,
                    'longitude' => $location?->longitude,
                    'description' => "Exception {$exception->exception_type} resolved: ".($exception->resolution_notes ?: 'Operations resumed normally.'),
                    'is_exception' => false,
                ]);

                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    'EXCEPTION_RESOLVED',
                    "Exception Resolved: {$shipment->shipment_number}",
                    "{$exception->exception_type} has been marked RESOLVED. ".($exception->resolution_notes ?? ''),
                    'SUCCESS',
                    false,
                    $actor
                );
            }

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_UPDATED',
                'ShipmentException',
                $exception->id,
                "{$exception->shipment->shipment_number} — {$exception->exception_type}",
                $oldValues,
                $exception->only(['status', 'severity', 'assigned_to', 'resolution_notes', 'resolved_at'])
            );

            return $exception->fresh(['shipment', 'reporter', 'assignee', 'resolver']);
        });
    }
}
