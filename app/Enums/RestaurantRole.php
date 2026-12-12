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

    /**
     * Named route of the screen this role lands on after login.
     */
    public function workspaceRoute(): string
    {
        return match ($this) {
            self::Owner, self::Manager => 'restaurants.dashboard',
            self::Cashier => 'restaurants.billing.index',
            self::Kitchen => 'restaurants.work.kitchen',
            self::Waiter => 'restaurants.work.waiter',
        };
    }

    /**
     * Translation key for the button that opens the role workspace.
     */
    public function workspaceLabel(): string
    {
        return match ($this) {
            self::Owner, self::Manager => 'Open dashboard',
            self::Cashier => 'Open billing',
            self::Kitchen => 'Open kitchen workspace',
            self::Waiter => 'Open waiter workspace',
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
