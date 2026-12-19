<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Staff portal roles
    |--------------------------------------------------------------------------
    |
    | `users.role` remains the primary role slug for staff. Permissions are
    | also stored in roles/permissions tables so they can be edited later.
    |
    */

    'aliases' => [
        'delivery' => 'driver',
        'sales' => 'store_staff',
        'accountant' => 'finance',
    ],

    /*
    | Shared staff sign-in URL used from the public portal. After login, users are
    | redirected to the portal that matches their role (driver, operations, etc.).
    */
    'login' => [
        'path' => 'staff',
    ],

    /*
    | Each staff role has its own Filament portal. `/admin` is administrators only.
    */
    'panels' => [
        'admin' => [
            'path' => 'admin',
            'brand' => 'Admin',
            'dashboard_title' => 'Odyssey X Vino · Admin',
            'roles' => ['super_admin', 'admin'],
        ],
        'operations' => [
            'path' => 'operations',
            'brand' => 'Operations',
            'dashboard_title' => 'Operations dashboard',
            'roles' => ['operations'],
        ],
        'store' => [
            'path' => 'store',
            'brand' => 'Store',
            'dashboard_title' => 'Store dashboard',
            'roles' => ['store_staff'],
        ],
        'warehouse' => [
            'path' => 'warehouse',
            'brand' => 'Warehouse',
            'dashboard_title' => 'Warehouse dashboard',
            'roles' => ['warehouse'],
        ],
        'finance' => [
            'path' => 'finance',
            'brand' => 'Finance',
            'dashboard_title' => 'Finance dashboard',
            'roles' => ['finance'],
        ],
        'experiences' => [
            'path' => 'experiences',
            'brand' => 'Experiences',
            'dashboard_title' => 'Experiences dashboard',
            'roles' => ['experience_coordinator'],
        ],
        'community' => [
            'path' => 'community',
            'brand' => 'Community',
            'dashboard_title' => 'Community moderation',
            'roles' => ['moderator'],
        ],
        'driver' => [
            'path' => 'driver',
            'brand' => 'Driver',
            'dashboard_title' => 'My deliveries',
            'roles' => ['driver'],
        ],
        'chef' => [
            'path' => 'chef',
            'brand' => 'Chef',
            'dashboard_title' => 'My experiences',
            'roles' => ['chef'],
        ],
        'staff' => [
            'path' => 'staff',
            'brand' => 'Staff',
            'dashboard_title' => 'Staff sign in',
            'roles' => [],
        ],
    ],


    'roles' => [
        'super_admin' => [
            'name' => 'Super Admin',
            'description' => 'Full staff portal access, including users and settings.',
            'permissions' => ['*'],
        ],
        'admin' => [
            'name' => 'Admin',
            'description' => 'Day-to-day operations without system administration.',
            'permissions' => [
                'dashboard.view',
                'catalog.wines',
                'catalog.categories',
                'catalog.brands',
                'catalog.regions',
                'catalog.countries',
                'catalog.promotions',
                'experiences.packages',
                'experiences.chefs',
                'experiences.menus',
                'experiences.addons',
                'experiences.bookings',
                'sales.orders',
                'sales.payments',
                'operations.deliveries',
                'operations.drivers',
                'operations.zones',
                'operations.inventory',
                'operations.warehouses',
                'operations.branch_orders',
                'operations.stock_transfers',
                'community.rooms',
                'community.moderation',
            ],
        ],
        'operations' => [
            'name' => 'Operations Manager',
            'description' => 'Orders, deliveries, drivers, experiences, and inventory.',
            'permissions' => [
                'dashboard.view',
                'sales.orders',
                'operations.deliveries',
                'operations.drivers',
                'operations.zones',
                'operations.inventory',
                'operations.warehouses',
                'operations.branch_orders',
                'operations.stock_transfers',
                'experiences.packages',
                'experiences.chefs',
                'experiences.menus',
                'experiences.bookings',
            ],
        ],
        'store_staff' => [
            'name' => 'Store Staff',
            'description' => 'Orders, wines, and inventory.',
            'permissions' => [
                'dashboard.view',
                'sales.orders',
                'catalog.wines',
                'catalog.categories',
                'operations.inventory',
            ],
        ],
        'warehouse' => [
            'name' => 'Warehouse',
            'description' => 'Assigned branch stock and order fulfilment.',
            'permissions' => [
                'dashboard.view',
                'catalog.wines',
                'operations.inventory',
                'operations.warehouses',
                'operations.branch_orders',
                'operations.stock_transfers',
            ],
        ],
        'finance' => [
            'name' => 'Finance',
            'description' => 'Payments and order totals.',
            'permissions' => [
                'dashboard.view',
                'sales.orders',
                'sales.payments',
            ],
        ],
        'experience_coordinator' => [
            'name' => 'Experience Coordinator',
            'description' => 'Packages, chefs, menus, and bookings.',
            'permissions' => [
                'dashboard.view',
                'experiences.packages',
                'experiences.chefs',
                'experiences.menus',
                'experiences.addons',
                'experiences.bookings',
            ],
        ],
        'moderator' => [
            'name' => 'Community Moderator',
            'description' => 'Chat rooms, mutes, and reports.',
            'permissions' => [
                'dashboard.view',
                'community.rooms',
                'community.moderation',
            ],
        ],
        'driver' => [
            'name' => 'Driver',
            'description' => 'Assigned deliveries only.',
            'permissions' => [
                'dashboard.view',
                'operations.deliveries.own',
            ],
        ],
        'chef' => [
            'name' => 'Chef',
            'description' => 'Assigned experience bookings only.',
            'permissions' => [
                'dashboard.view',
                'experiences.bookings.own',
            ],
        ],
    ],

    'permissions' => [
        'dashboard.view' => 'View dashboard',
        'catalog.wines' => 'Manage wines',
        'catalog.categories' => 'Manage categories',
        'catalog.brands' => 'Manage brands',
        'catalog.regions' => 'Manage regions',
        'catalog.countries' => 'Manage countries',
        'catalog.promotions' => 'Manage promotions',
        'experiences.packages' => 'Manage experience packages',
        'experiences.chefs' => 'Manage chefs',
        'experiences.chefs.own' => 'Manage own chef profile',
        'experiences.menus' => 'Manage menus',
        'experiences.addons' => 'Manage experience add-ons',
        'experiences.bookings' => 'Manage experience bookings',
        'experiences.bookings.own' => 'View own experience bookings',
        'sales.orders' => 'Manage orders',
        'sales.payments' => 'Manage payments',
        'operations.deliveries' => 'Manage all deliveries',
        'operations.deliveries.own' => 'Manage assigned deliveries',
        'operations.drivers' => 'Manage drivers',
        'operations.zones' => 'Manage delivery zones',
        'operations.inventory' => 'Manage inventory',
        'operations.warehouses' => 'Manage warehouses',
        'operations.branch_orders' => 'Fulfil orders for an assigned branch',
        'operations.stock_transfers' => 'Move stock between warehouses',
        'community.rooms' => 'Manage chat rooms',
        'community.moderation' => 'Moderate community',
        'system.users' => 'Manage users and roles',
        'system.settings' => 'Manage settings',
        'system.audit' => 'View audit logs',
    ],

    /*
    | Demo chef profiles (PackageSeeder) → staff portal logins after ChefStaffSeeder.
    */
    'demo_chef_emails' => [
        'Chef James Banda' => 'chef@winedelivery.zm',
        'Chef Sarah Mwila' => 'sarah.mwila@winedelivery.zm',
        'Chef Michael Phiri' => 'michael.phiri@winedelivery.zm',
        'Chef Natasha Tembo' => 'natasha.tembo@winedelivery.zm',
        'Chef Daniel Zulu' => 'daniel.zulu@winedelivery.zm',
    ],
];
