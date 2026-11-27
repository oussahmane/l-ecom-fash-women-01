<?php

namespace App\Authorization;

final class PermissionMatrix
{
    /**
     * @var list<string>
     */
    public const PERMISSIONS = [
        'dashboard.access',
        'products.manage',
        'categories.manage',
        'delivery.manage',
        'orders.view',
        'orders.update',
        'orders.correct',
        'customers.view',
        'messages.manage',
        'pages.manage',
        'settings.manage',
        'marketing.manage',
        'users.manage',
    ];

    /**
     * @var array<string, list<string>>
     */
    public const ROLES = [
        'owner' => self::PERMISSIONS,
        'manager' => [
            'dashboard.access',
            'products.manage',
            'categories.manage',
            'delivery.manage',
            'orders.view',
            'orders.update',
            'customers.view',
            'messages.manage',
            'pages.manage',
        ],
        'staff' => [
            'dashboard.access',
            'orders.view',
            'orders.update',
            'customers.view',
            'messages.manage',
        ],
    ];
}
