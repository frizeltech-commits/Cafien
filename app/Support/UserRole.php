<?php

namespace App\Support;

final class UserRole
{
    public const OWNER = 'owner';
    public const ADMIN = 'admin';
    public const STAFF = 'staff';
    public const CUSTOMER = 'customer';

    /**
     * All supported canonical role slugs.
     *
     * @var array<int, string>
     */
    public const ALL = [
        self::OWNER,
        self::ADMIN,
        self::STAFF,
        self::CUSTOMER,
    ];

    /**
     * Roles permitted to access internal coffee shop management dashboards.
     *
     * @var array<int, string>
     */
    public const INTERNAL = [
        self::OWNER,
        self::ADMIN,
        self::STAFF,
    ];

    /**
     * Role metadata used for migrations, seeding, and display labels.
     *
     * @return array<string, array{name: string, description: string}>
     */
    public static function definitions(): array
    {
        return [
            self::OWNER => [
                'name' => 'Owner',
                'description' => 'Coffee shop owner with full operational visibility and account governance.',
            ],
            self::ADMIN => [
                'name' => 'Admin',
                'description' => 'System administrator managing operational areas and daily configuration.',
            ],
            self::STAFF => [
                'name' => 'Staff',
                'description' => 'Floor and barista team member handling daily coffee shop operations.',
            ],
            self::CUSTOMER => [
                'name' => 'Customer',
                'description' => 'Registered guest with access to personal account and future table reservations.',
            ],
        ];
    }

    public static function isValid(?string $slug): bool
    {
        return $slug !== null && in_array($slug, self::ALL, true);
    }

    public static function label(?string $slug): string
    {
        $definitions = self::definitions();

        if ($slug !== null && isset($definitions[$slug])) {
            return $definitions[$slug]['name'];
        }

        return 'Guest';
    }

    public static function dashboardRouteName(?string $slug): string
    {
        return match ($slug) {
            self::OWNER => 'owner.dashboard',
            self::ADMIN => 'admin.dashboard',
            self::STAFF => 'staff.dashboard',
            self::CUSTOMER => 'customer.dashboard',
            default => 'home',
        };
    }
}
