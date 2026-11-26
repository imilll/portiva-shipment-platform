<?php

namespace App\Services;

use App\Models\DelaySetting;
use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonInterface;

class EtaService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Deterministically calculate delay status, minutes, and severity.
     */
    public function calculateDelay(
        CarbonInterface $expectedArrival,
        ?CarbonInterface $estimatedArrival,
        ?DelaySetting $setting = null
    ): array {
        $setting ??= DelaySetting::current();

        $graceMinutes = (int) $setting->grace_minutes;
        $lowMaxHours = (float) $setting->low_max_hours;
        $mediumMaxHours = (float) $setting->medium_max_hours;

        if ($estimatedArrival === null) {
            return [
                'is_delayed' => false,
                'delay_minutes' => 0,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => 'Estimated arrival (ETA) has not been set yet.',
                'threshold_snapshot' => [
                    'grace_minutes' => $graceMinutes,
                    'low_max_hours' => $lowMaxHours,
                    'medium_max_hours' => $mediumMaxHours,
                    'expected_arrival' => $expectedArrival->toIso8601String(),
                    'estimated_arrival' => null,
                    'calculated_delay_minutes' => 0,
                    'calculated_delay_hours' => 0.0,
                ],
            ];
        }

        $diffMinutes = (int) round($expectedArrival->diffInMinutes($estimatedArrival, false));
        $positiveMinutes = max(0, $diffMinutes);
        $delayHours = round($positiveMinutes / 60, 2);

        if ($diffMinutes <= $graceMinutes) {
            $reason = $diffMinutes <= 0
                ? 'On schedule: estimated arrival is on or before expected arrival.'
                : "Within configured {$graceMinutes}-minute grace window ({$positiveMinutes}m variance).";

            return [
                'is_delayed' => false,
                'delay_minutes' => $positiveMinutes,
                'delay_hours' => $delayHours,
                'delay_severity' => 'NONE',
                'delay_reason' => $reason,
                'threshold_snapshot' => [
                    'grace_minutes' => $graceMinutes,
                    'low_max_hours' => $lowMaxHours,
                    'medium_max_hours' => $mediumMaxHours,
                    'expected_arrival' => $expectedArrival->toIso8601String(),
                    'estimated_arrival' => $estimatedArrival->toIso8601String(),
                    'calculated_delay_minutes' => $positiveMinutes,
                    'calculated_delay_hours' => $delayHours,
                ],
            ];
        }

        $severity = match (true) {
            $delayHours <= $lowMaxHours => 'LOW',
            $delayHours <= $mediumMaxHours => 'MEDIUM',
            default => 'HIGH',
        };

        $formattedDuration = $this->formatDuration($positiveMinutes);
        $reason = "Delayed by {$formattedDuration} ({$delayHours}h) beyond expected arrival. Severity {$severity} based on thresholds (Low <= {$lowMaxHours}h, Medium <= {$mediumMaxHours}h, Grace: {$graceMinutes}m).";

        return [
            'is_delayed' => true,
            'delay_minutes' => $positiveMinutes,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'delay_reason' => $reason,
            'threshold_snapshot' => [
                'grace_minutes' => $graceMinutes,
                'low_max_hours' => $lowMaxHours,
                'medium_max_hours' => $mediumMaxHours,
                'expected_arrival' => $expectedArrival->toIso8601String(),
                'estimated_arrival' => $estimatedArrival->toIso8601String(),
                'calculated_delay_minutes' => $positiveMinutes,
                'calculated_delay_hours' => $delayHours,
            ],
        ];
    }

    public function recalculateForShipment(
        Shipment $shipment,
        ?User $actor = null,
        bool $notifyOnDelay = true
    ): Shipment {
        $wasDelayed = (bool) $shipment->is_delayed;
        $previousSeverity = $shipment->delay_severity;
        $setting = DelaySetting::current();

        $comparisonTarget = $shipment->isDelivered() && $shipment->actual_arrival
            ? $shipment->actual_arrival
            : $shipment->estimated_arrival;

        $result = $this->calculateDelay(
            $shipment->expected_arrival,
            $comparisonTarget,
            $setting
        );

        $shipment->forceFill([
            'is_delayed' => $result['is_delayed'],
            'delay_minutes' => $result['delay_minutes'],
            'delay_severity' => $result['delay_severity'],
            'delay_reason' => $result['delay_reason'],
            'delay_threshold_snapshot' => $result['threshold_snapshot'],
        ])->save();

        if (
            $notifyOnDelay
            && $setting->auto_flag_delay
            && $result['is_delayed']
            && (! $wasDelayed || $previousSeverity !== $result['delay_severity'])
        ) {
            $severityMap = [
                'LOW' => 'WARNING',
                'MEDIUM' => 'WARNING',
                'HIGH' => 'CRITICAL',
            ];

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'SHIPMENT_DELAYED',
                "Delay Alert ({$result['delay_severity']}): {$shipment->shipment_number}",
                $result['delay_reason'],
                $severityMap[$result['delay_severity']] ?? 'WARNING',
                true,
                $actor
            );

            $this->auditLogService->log(
                $actor,
                'DELAY_DETECTED',
                'Shipment',
                $shipment->id,
                $shipment->shipment_number,
                ['is_delayed' => $wasDelayed, 'delay_severity' => $previousSeverity],
                ['is_delayed' => true, 'delay_severity' => $result['delay_severity'], 'delay_minutes' => $result['delay_minutes']]
            );
        }

        return $shipment;
    }

    public function formatDuration(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0m';
        }

        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($mins > 0 && $days === 0) {
            $parts[] = "{$mins}m";
        }

        return implode(' ', $parts) ?: '0m';
    }
}
