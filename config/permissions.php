<?php

return [
    [
        'name' => 'dashboard',
        'description' => 'Dashboard',
        'childs' => [
            ['name' => 'view', 'description' => 'View dashboard'],
        ],
    ],
    [
        'name' => 'receipts',
        'description' => 'Goods Receipts',
        'childs' => [
            ['name' => 'view', 'description' => 'View receipts'],
            ['name' => 'create', 'description' => 'Create receipts'],
            ['name' => 'edit', 'description' => 'Edit unissued receipts'],
            ['name' => 'cancel', 'description' => 'Cancel unissued receipts'],
            ['name' => 'upload_attachment', 'description' => 'Upload receipt documents'],
            ['name' => 'print', 'description' => 'Print receipts'],
        ],
    ],
    [
        'name' => 'issues',
        'description' => 'Goods Issues',
        'childs' => [
            ['name' => 'view', 'description' => 'View issues'],
            ['name' => 'create', 'description' => 'Create issues'],
            ['name' => 'cancel', 'description' => 'Cancel issues'],
            ['name' => 'print', 'description' => 'Print issues'],
        ],
    ],
    [
        'name' => 'adjustments',
        'description' => 'Receipt Adjustments',
        'childs' => [
            ['name' => 'view', 'description' => 'View receipt adjustments'],
            ['name' => 'create', 'description' => 'Create adjustment requests'],
            ['name' => 'approve', 'description' => 'Approve or reject adjustments'],
        ],
    ],
    [
        'name' => 'discrepancies',
        'description' => 'Inventory Discrepancies',
        'childs' => [
            ['name' => 'view', 'description' => 'View discrepancies'],
            ['name' => 'resolve', 'description' => 'Resolve discrepancies'],
        ],
    ],
    [
        'name' => 'inventory',
        'description' => 'Inventory Balance',
        'childs' => [
            ['name' => 'view', 'description' => 'View inventory'],
        ],
    ],
    [
        'name' => 'reports',
        'description' => 'Warehouse Reports',
        'childs' => [
            ['name' => 'view_unit', 'description' => 'View own unit reports'],
            ['name' => 'view_all', 'description' => 'View consolidated all-unit reports'],
            ['name' => 'export', 'description' => 'Print and export reports'],
        ],
    ],
    [
        'name' => 'units',
        'description' => 'Units & Warehouses',
        'childs' => [
            ['name' => 'view', 'description' => 'View units'],
            ['name' => 'create', 'description' => 'Create units'],
            ['name' => 'edit', 'description' => 'Edit units'],
            ['name' => 'delete', 'description' => 'Delete units'],
        ],
    ],
    [
        'name' => 'departments',
        'description' => 'Departments',
        'childs' => [
            ['name' => 'view', 'description' => 'View departments'],
            ['name' => 'create', 'description' => 'Create departments'],
            ['name' => 'edit', 'description' => 'Edit departments'],
            ['name' => 'delete', 'description' => 'Delete departments'],
        ],
    ],
    [
        'name' => 'unit_groups',
        'description' => 'Unit Groups',
        'childs' => [
            ['name' => 'view', 'description' => 'View unit groups'],
            ['name' => 'create', 'description' => 'Create unit groups'],
            ['name' => 'edit', 'description' => 'Edit unit groups'],
            ['name' => 'delete', 'description' => 'Delete unit groups'],
        ],
    ],
    [
        'name' => 'items',
        'description' => 'Catalog Items',
        'childs' => [
            ['name' => 'view', 'description' => 'View items'],
            ['name' => 'create', 'description' => 'Create items'],
            ['name' => 'edit', 'description' => 'Edit items'],
            ['name' => 'delete', 'description' => 'Delete items'],
        ],
    ],
    [
        'name' => 'item_categories',
        'description' => 'Item Categories',
        'childs' => [
            ['name' => 'view', 'description' => 'View item categories'],
            ['name' => 'create', 'description' => 'Create item categories'],
            ['name' => 'edit', 'description' => 'Edit item categories'],
            ['name' => 'delete', 'description' => 'Delete item categories'],
        ],
    ],
    [
        'name' => 'users',
        'description' => 'Users & Staff',
        'childs' => [
            ['name' => 'view', 'description' => 'View users'],
            ['name' => 'create', 'description' => 'Create users'],
            ['name' => 'edit', 'description' => 'Edit users'],
            ['name' => 'delete', 'description' => 'Delete users'],
            ['name' => 'renew', 'description' => 'Renew account validity'],
        ],
    ],
    [
        'name' => 'positions',
        'description' => 'Positions',
        'childs' => [
            ['name' => 'view', 'description' => 'View positions'],
            ['name' => 'create', 'description' => 'Create positions'],
            ['name' => 'edit', 'description' => 'Edit positions'],
            ['name' => 'delete', 'description' => 'Delete positions'],
        ],
    ],
    [
        'name' => 'ranks',
        'description' => 'Ranks',
        'childs' => [
            ['name' => 'view', 'description' => 'View ranks'],
            ['name' => 'create', 'description' => 'Create ranks'],
            ['name' => 'edit', 'description' => 'Edit ranks'],
            ['name' => 'delete', 'description' => 'Delete ranks'],
        ],
    ],
    [
        'name' => 'roles',
        'description' => 'Roles & Permissions',
        'childs' => [
            ['name' => 'view', 'description' => 'View permission matrix'],
            ['name' => 'create', 'description' => 'Create roles'],
            ['name' => 'edit', 'description' => 'Update role permissions'],
            ['name' => 'delete', 'description' => 'Delete roles'],
        ],
    ],
];
