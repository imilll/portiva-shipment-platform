<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR, User::ROLE_CUSTOMER);
    }

    public function view(User $user, ShipmentException $exception): bool
    {
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR)) {
            return true;
        }

        return $user->isCustomer() && (int) $exception->shipment->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }
}
