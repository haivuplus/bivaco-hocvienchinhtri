<?php

return [
    /**
     * Cấu trúc name => name parent '.' name child
     * Ví dụ: ['name' => 'post', 'childs' => ['view', 'create', '...']]
     * post.view; post.create; ...
     * Chú ý: Điền mới xong phải chạy lại PermissionSeeder:
     * php artisan db:seed --class=PermissionSeeder --force
     */
    [
        'name'        => 'users',
        'description' => 'Quản trị viên & Nhân sự',
        'childs'      => [
            ['name' => 'view', 'description' => 'Xem'],
            ['name' => 'create', 'description' => 'Thêm mới'],
            ['name' => 'edit', 'description' => 'Chỉnh sửa'],
            ['name' => 'delete', 'description' => 'Xóa'],
            ['name' => 'view.department', 'description' => 'Xem theo phòng ban'],
            ['name' => 'view.branch', 'description' => 'Xem theo chi nhánh'],
            ['name' => 'create.department', 'description' => 'Thêm mới theo phòng ban'],
            ['name' => 'create.branch', 'description' => 'Thêm mới theo chi nhánh'],
            ['name' => 'edit.department', 'description' => 'Chỉnh sửa theo phòng ban'],
            ['name' => 'edit.branch', 'description' => 'Chỉnh sửa theo chi nhánh'],
            ['name' => 'delete.department', 'description' => 'Xóa theo phòng ban'],
            ['name' => 'delete.branch', 'description' => 'Xóa theo chi nhánh'],
            ['name' => 'renew', 'description' => 'Gia hạn tài khoản'],
        ],
    ],
    [
        'name'        => 'roles',
        'description' => 'Vai trò & Phân quyền',
        'childs'      => [
            ['name' => 'view', 'description' => 'Xem'],
            ['name' => 'create', 'description' => 'Thêm mới'],
            ['name' => 'edit', 'description' => 'Chỉnh sửa'],
            ['name' => 'delete', 'description' => 'Xóa'],
        ],
    ],
];
