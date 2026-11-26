<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notifyUser(
        User $user,
        ?Shipment $shipment,
        string $type,
        string $title,
        string $message,
        string $severity = 'INFO',
        ?string $actionUrl = null
    ): AppNotification {
        return AppNotification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl ?? ($shipment ? route('shipments.show', $shipment) : null),
            'is_read' => false,
        ]);
    }

    public function notifyShipmentStakeholders(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        string $severity = 'INFO',
        bool $includeStaff = true,
        ?User $excludeActor = null
    ): void {
        $recipients = collect();

        if ($shipment->customer && $shipment->customer->is_active) {
            $recipients->push($shipment->customer);
        }

        if ($includeStaff) {
            $staff = User::query()
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
                ->where('is_active', true)
                ->get();
            $recipients = $recipients->merge($staff);
        }

        $recipients
            ->unique('id')
            ->reject(fn (User $u) => $excludeActor && $u->id === $excludeActor->id)
            ->each(function (User $recipient) use ($shipment, $type, $title, $message, $severity) {
                $this->notifyUser($recipient, $shipment, $type, $title, $message, $severity);
            });
    }
}
