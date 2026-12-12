<?php

namespace App\Enums;

enum RestaurantRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case Kitchen = 'kitchen';
    case Waiter = 'waiter';

    public function permissions(): array
    {
        return match ($this) {
            self::Owner => [
                'dashboard.view',
                'restaurant.manage',
                'staff.manage',
                'menu.manage',
                'tables.manage',
                'theme.manage',
                'orders.view',
                'orders.create',
                'orders.manage',
                'kitchen.manage',
                'payments.manage',
                'reports.view',
            ],
            self::Manager => [
                'dashboard.view',
                'menu.manage',
                'tables.manage',
                'theme.manage',
                'orders.view',
                'orders.create',
                'orders.manage',
                'kitchen.manage',
                'reports.view',
            ],
            self::Cashier => [
                'dashboard.view',
                'orders.view',
                'orders.create',
                'payments.manage',
            ],
            self::Kitchen => [
                'orders.view',
                'kitchen.manage',
            ],
            self::Waiter => [
                'orders.view',
                'orders.create',
            ],
        };
    }

    public function allows(string $permission): bool
    {
        return in_array(
            $permission,
            $this->permissions(),
            true
        );
    }
}
