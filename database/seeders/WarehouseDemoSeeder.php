<?php

namespace Database\Seeders;

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\UnitType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Role;
use App\Models\StockReceipt;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockIssueService;
use App\Services\StockReceiptService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WarehouseDemoSeeder extends Seeder
{
    public function run(StockReceiptService $receiptService, StockIssueService $issueService): void
    {
        $unitsData = [
            ['code' => 'DV01', 'name' => 'Phòng Hành chính', 'type' => UnitType::Department, 'manager_name' => 'Nguyễn Thị Lan', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV02', 'name' => 'Phòng Kế toán', 'type' => UnitType::Department, 'manager_name' => 'Bùi Lan Anh', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV03', 'name' => 'Phòng Kỹ thuật', 'type' => UnitType::Department, 'manager_name' => 'Phạm Quang Minh', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV04', 'name' => 'Phòng Kinh doanh', 'type' => UnitType::Department, 'manager_name' => 'Lê Văn Hoàng', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV05', 'name' => 'Kho trung tâm', 'type' => UnitType::Warehouse, 'manager_name' => 'Lê Hoàng Cường', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV06', 'name' => 'Chi nhánh Hà Nội', 'type' => UnitType::Branch, 'manager_name' => 'Trần Thị Bình', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV07', 'name' => 'Chi nhánh Đà Nẵng', 'type' => UnitType::Branch, 'manager_name' => 'Đỗ Minh Quân', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV08', 'name' => 'Chi nhánh TP.HCM', 'type' => UnitType::Branch, 'manager_name' => 'Vũ Thanh Hải', 'costing_method' => CostingMethod::Fifo],
            ['code' => 'DV09', 'name' => 'Xưởng sản xuất', 'type' => UnitType::Workshop, 'manager_name' => 'Ngô Quang Huy', 'costing_method' => CostingMethod::WeightedAverage],
            ['code' => 'DV10', 'name' => 'Ban Quản lý dự án', 'type' => UnitType::Project, 'manager_name' => 'Trịnh Văn Long', 'costing_method' => CostingMethod::Fifo],
        ];

        $units = [];
        foreach ($unitsData as $u) {
            $units[$u['code']] = Unit::query()->updateOrCreate(['code' => $u['code']], $u);
        }

        $categoriesData = [
            'Văn phòng phẩm',
            'Vật tư xây dựng',
            'Bảo hộ lao động',
            'Vật tư điện – cơ khí',
        ];
        $categories = [];
        foreach ($categoriesData as $catName) {
            $categories[$catName] = ItemCategory::query()->updateOrCreate(
                ['slug' => Str::slug($catName)],
                ['name' => $catName]
            );
        }

        $itemsData = [
            ['code' => 'HH001', 'name' => 'Giấy A4 Double A', 'cat' => 'Văn phòng phẩm', 'uom' => 'Ram', 'min' => 20],
            ['code' => 'HH002', 'name' => 'Bút bi Thiên Long', 'cat' => 'Văn phòng phẩm', 'uom' => 'Cái', 'min' => 50],
            ['code' => 'HH003', 'name' => 'Mực in HP 12A', 'cat' => 'Văn phòng phẩm', 'uom' => 'Hộp', 'min' => 5],
            ['code' => 'HH004', 'name' => 'Găng tay bảo hộ', 'cat' => 'Bảo hộ lao động', 'uom' => 'Đôi', 'min' => 30],
            ['code' => 'HH005', 'name' => 'Xi măng PCB40', 'cat' => 'Vật tư xây dựng', 'uom' => 'Bao', 'min' => 40],
            ['code' => 'HH006', 'name' => 'Sắt phi 10', 'cat' => 'Vật tư xây dựng', 'uom' => 'Cây', 'min' => 30],
            ['code' => 'HH007', 'name' => 'Dầu nhớt Castrol', 'cat' => 'Vật tư điện – cơ khí', 'uom' => 'Lít', 'min' => 20],
            ['code' => 'HH008', 'name' => 'Khẩu trang y tế', 'cat' => 'Bảo hộ lao động', 'uom' => 'Hộp', 'min' => 15],
            ['code' => 'HH009', 'name' => 'Sơn Dulux 18L', 'cat' => 'Vật tư xây dựng', 'uom' => 'Thùng', 'min' => 8],
            ['code' => 'HH010', 'name' => 'Dây điện Cadivi', 'cat' => 'Vật tư điện – cơ khí', 'uom' => 'Cuộn', 'min' => 10],
        ];

        $items = [];
        foreach ($itemsData as $it) {
            $items[$it['code']] = Item::query()->updateOrCreate(
                ['code' => $it['code']],
                [
                    'name' => $it['name'],
                    'item_category_id' => $categories[$it['cat']]->id,
                    'unit_of_measure' => $it['uom'],
                    'min_stock' => $it['min'],
                    'is_active' => true,
                ]
            );
        }

        $roles = Role::query()->pluck('id', 'name');
        $password = Hash::make('password');

        $usersData = [
            ['username' => 'admin', 'name' => 'Nguyễn Minh Đức', 'email' => 'admin@warehouse.local', 'role' => 'system_admin', 'unit' => null, 'active' => true],
            ['username' => 'viet.tq', 'name' => 'Trần Quốc Việt', 'email' => 'viet.tq@warehouse.local', 'role' => 'executive', 'unit' => null, 'active' => true],
            ['username' => 'ha.pt', 'name' => 'Phạm Thu Hà', 'email' => 'ha.pt@warehouse.local', 'role' => 'accountant', 'unit' => null, 'active' => true],
            ['username' => 'cuong.lh', 'name' => 'Lê Hoàng Cường', 'email' => 'cuong.lh@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV05', 'active' => true],
            ['username' => 'binh.tt', 'name' => 'Trần Thị Bình', 'email' => 'binh.tt@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV06', 'active' => true],
            ['username' => 'quan.dm', 'name' => 'Đỗ Minh Quân', 'email' => 'quan.dm@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV07', 'active' => true],
            ['username' => 'hai.vt', 'name' => 'Vũ Thanh Hải', 'email' => 'hai.vt@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV08', 'active' => true],
            ['username' => 'huy.nq', 'name' => 'Ngô Quang Huy', 'email' => 'huy.nq@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV09', 'active' => true],
            ['username' => 'anh.bl', 'name' => 'Bùi Lan Anh', 'email' => 'anh.bl@warehouse.local', 'role' => 'accountant', 'unit' => 'DV02', 'active' => true],
            ['username' => 'mai.h', 'name' => 'Hoàng Mai', 'email' => 'mai.h@warehouse.local', 'role' => 'viewer', 'unit' => 'DV10', 'active' => true],
            ['username' => 'trang.dt', 'name' => 'Đặng Thu Trang', 'email' => 'trang.dt@warehouse.local', 'role' => 'warehouse_keeper', 'unit' => 'DV01', 'active' => false],
        ];

        $users = [];
        foreach ($usersData as $u) {
            $users[$u['username']] = User::query()->updateOrCreate(
                ['username' => $u['username']],
                [
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'password' => $password,
                    'role_id' => $roles[$u['role']] ?? null,
                    'unit_id' => $u['unit'] ? $units[$u['unit']]->id : null,
                    'is_active' => $u['active'],
                ]
            );
        }

        if (StockReceipt::query()->exists()) {
            return;
        }

        $actor = $users['admin'];
        $keeper = $users['cuong.lh'];

        // Central Warehouse (DV05 - FIFO) sample receipts
        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(40)->toDateString(),
            'reason' => ReceiptReason::SuperiorAllocation->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1200',
            'note' => 'Lô A4 đầu kỳ',
            'items' => [
                ['item_id' => $items['HH001']->id, 'qty' => 62, 'unit_price' => 62000, 'vat_rate' => 8],
            ],
        ], [], $keeper);

        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(38)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1207',
            'items' => [
                ['item_id' => $items['HH002']->id, 'qty' => 1000, 'unit_price' => 3200, 'vat_rate' => 8],
            ],
        ], [], $keeper);

        // Unissued receipt (remains editable/cancellable directly)
        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(35)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1214',
            'note' => 'Chưa phát sinh xuất kho - cho phép sửa/hủy trực tiếp',
            'items' => [
                ['item_id' => $items['HH003']->id, 'qty' => 30, 'unit_price' => 1250000, 'vat_rate' => 10],
            ],
        ], [], $keeper);

        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(32)->toDateString(),
            'reason' => ReceiptReason::SuperiorAllocation->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1221',
            'items' => [
                ['item_id' => $items['HH004']->id, 'qty' => 300, 'unit_price' => 18000, 'vat_rate' => 8],
            ],
        ], [], $keeper);

        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(30)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1228',
            'items' => [
                ['item_id' => $items['HH005']->id, 'qty' => 500, 'unit_price' => 92000, 'vat_rate' => 10],
            ],
        ], [], $keeper);

        // Newer lot of HH001 at different price (65,000) to demonstrate 2-line FIFO split
        $receiptService->create([
            'unit_id' => $units['DV05']->id,
            'receipt_date' => now()->subDays(25)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ1245',
            'note' => 'Lô A4 giá mới',
            'items' => [
                ['item_id' => $items['HH001']->id, 'qty' => 40, 'unit_price' => 65000, 'vat_rate' => 8],
            ],
        ], [], $keeper);

        // Issue 60 of HH001 -> leaves 2 in Lot 1 (@ 62,000) + 40 in Lot 2 (@ 65,000)
        $issueService->create([
            'unit_id' => $units['DV05']->id,
            'issue_date' => now()->subDays(20)->toDateString(),
            'reason' => IssueReason::InternalUse->value,
            'source_doc_no' => 'PXK-021',
            'items' => [
                ['item_id' => $items['HH001']->id, 'qty' => 60],
            ],
        ], $keeper);

        // Issue 200 of HH005 & 980 of HH002 (puts HH002 at 20 < min_stock 50)
        $issueService->create([
            'unit_id' => $units['DV05']->id,
            'issue_date' => now()->subDays(15)->toDateString(),
            'reason' => IssueReason::TransferToUnit->value,
            'destination_unit_id' => $units['DV06']->id,
            'source_doc_no' => 'PXK-024',
            'items' => [
                ['item_id' => $items['HH005']->id, 'qty' => 200],
                ['item_id' => $items['HH002']->id, 'qty' => 980],
            ],
        ], $keeper);

        // Issue 10 of HH001 via FIFO -> pulls 2 (@ 62,000) + 8 (@ 65,000) = 2 allocation lines!
        $issueService->create([
            'unit_id' => $units['DV05']->id,
            'issue_date' => now()->subDays(5)->toDateString(),
            'reason' => IssueReason::InternalUse->value,
            'source_doc_no' => 'PXK-033',
            'note' => 'Minh họa tách 2 dòng FIFO: 2 cũ giá 62.000 + 8 mới giá 65.000',
            'items' => [
                ['item_id' => $items['HH001']->id, 'qty' => 10],
            ],
        ], $keeper);

        // Workshop (DV09 - Weighted Average) demo receipts + issue
        $receiptService->create([
            'unit_id' => $units['DV09']->id,
            'receipt_date' => now()->subDays(18)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ2001',
            'items' => [
                ['item_id' => $items['HH005']->id, 'qty' => 200, 'unit_price' => 92000, 'vat_rate' => 10],
            ],
        ], [], $actor);

        $receiptService->create([
            'unit_id' => $units['DV09']->id,
            'receipt_date' => now()->subDays(12)->toDateString(),
            'reason' => ReceiptReason::SelfPurchase->value,
            'source_doc_type' => ReceiptSourceType::Invoice->value,
            'source_doc_no' => 'HĐ2015',
            'items' => [
                ['item_id' => $items['HH005']->id, 'qty' => 120, 'unit_price' => 94000, 'vat_rate' => 10],
            ],
        ], [], $actor);

        $issueService->create([
            'unit_id' => $units['DV09']->id,
            'issue_date' => now()->subDays(4)->toDateString(),
            'reason' => IssueReason::InternalUse->value,
            'source_doc_no' => 'PXK-031',
            'items' => [
                ['item_id' => $items['HH005']->id, 'qty' => 150],
            ],
        ], $actor);
    }
}
