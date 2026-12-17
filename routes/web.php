<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryDiscrepancyController;
use App\Http\Controllers\ItemCategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\RankController;
use App\Http\Controllers\ReceiptAdjustmentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StockIssueController;
use App\Http\Controllers\StockReceiptController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UnitGroupController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/lang-js/{locale}', function (string $locale) {
    $path = resource_path("lang/{$locale}.json");

    if (! File::exists($path)) {
        abort(404);
    }

    $json = File::get($path);

    return response("window.i18n = {$json};", 200)
        ->header('Content-Type', 'application/javascript')
        ->header('Cache-Control', 'public, max-age=3600');
})->name('lang.js');

Route::get('/locale/{locale}', [AuthController::class, 'switchLocale'])->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/profile/password', [AuthController::class, 'changePassword'])->name('profile.password');

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.index');

    Route::prefix('lookups')->name('lookups.')->group(function () {
        Route::get('/units', [LookupController::class, 'units'])
            ->middleware('permission:receipts.view,receipts.create,receipts.edit,issues.view,issues.create,adjustments.view,discrepancies.view,inventory.view,reports.view_unit,reports.view_all,users.view,users.create,users.edit')
            ->name('units');
        Route::get('/items', [LookupController::class, 'items'])
            ->middleware('permission:receipts.view,receipts.create,receipts.edit,issues.view,issues.create,inventory.view,reports.view_unit,reports.view_all,items.view')
            ->name('items');
        Route::get('/item-categories', [LookupController::class, 'itemCategories'])
            ->middleware('permission:items.view,items.create,items.edit,item_categories.view')
            ->name('item-categories');
        Route::get('/positions', [LookupController::class, 'positions'])
            ->middleware('permission:users.view,users.create,users.edit,positions.view')
            ->name('positions');
        Route::get('/ranks', [LookupController::class, 'ranks'])
            ->middleware('permission:users.view,users.create,users.edit,ranks.view')
            ->name('ranks');
        Route::get('/unit-groups', [LookupController::class, 'unitGroups'])
            ->middleware('permission:units.view,units.create,units.edit,unit_groups.view')
            ->name('unit-groups');
        Route::get('/departments', [LookupController::class, 'departments'])
            ->middleware('permission:units.view,units.create,units.edit,departments.view')
            ->name('departments');
        Route::get('/transfer-issues', [LookupController::class, 'transferIssues'])
            ->middleware('permission:receipts.create,receipts.edit')
            ->name('transfer-issues');
    });

    Route::prefix('receipts')->name('receipts.')->group(function () {
        Route::get('/', [StockReceiptController::class, 'index'])->middleware('permission:receipts.view')->name('index');
        Route::post('/', [StockReceiptController::class, 'store'])->middleware('permission:receipts.create')->name('store');
        Route::get('/lookup-issue/{issue}', [StockReceiptController::class, 'lookupSourceIssue'])->middleware('permission:receipts.create,receipts.edit')->name('lookup-issue');
        Route::get('/{receipt}', [StockReceiptController::class, 'show'])->middleware('permission:receipts.view')->name('show');
        Route::get('/{receipt}/print', [StockReceiptController::class, 'print'])->middleware('permission:receipts.print')->name('print');
        Route::get('/{receipt}/edit', [StockReceiptController::class, 'edit'])->middleware('permission:receipts.edit')->name('edit');
        Route::put('/{receipt}', [StockReceiptController::class, 'update'])->middleware('permission:receipts.edit')->name('update');
        Route::post('/{receipt}/cancel', [StockReceiptController::class, 'cancel'])->middleware('permission:receipts.cancel')->name('cancel');
        Route::post('/{receipt}/attachments', [StockReceiptController::class, 'uploadAttachments'])->middleware('permission:receipts.upload_attachment')->name('attachments.store');
        Route::delete('/{receipt}/attachments/{attachment}', [StockReceiptController::class, 'deleteAttachment'])->middleware('permission:receipts.upload_attachment,receipts.edit')->name('attachments.destroy');
        Route::get('/{receipt}/attachments/{attachment}', [StockReceiptController::class, 'showAttachment'])->middleware('permission:receipts.view')->name('attachments.show');
    });

    Route::prefix('issues')->name('issues.')->group(function () {
        Route::get('/', [StockIssueController::class, 'index'])->middleware('permission:issues.view')->name('index');
        Route::post('/', [StockIssueController::class, 'store'])->middleware('permission:issues.create')->name('store');
        Route::post('/preview-allocation', [StockIssueController::class, 'previewAllocation'])->middleware('permission:issues.create,issues.view')->name('preview-allocation');
        Route::get('/available-lots', [StockIssueController::class, 'availableLots'])->middleware('permission:issues.create,issues.view')->name('available-lots');
        Route::get('/{issue}', [StockIssueController::class, 'show'])->middleware('permission:issues.view')->name('show');
        Route::get('/{issue}/print', [StockIssueController::class, 'print'])->middleware('permission:issues.print')->name('print');
        Route::post('/{issue}/cancel', [StockIssueController::class, 'cancel'])->middleware('permission:issues.cancel')->name('cancel');
    });

    Route::prefix('adjustments')->name('adjustments.')->group(function () {
        Route::get('/', [ReceiptAdjustmentController::class, 'index'])->middleware('permission:adjustments.view,discrepancies.view')->name('index');
        Route::get('/{adjustment}', [ReceiptAdjustmentController::class, 'show'])->middleware('permission:adjustments.view')->name('show');
        Route::post('/{adjustment}/approve', [ReceiptAdjustmentController::class, 'approve'])->middleware('permission:adjustments.approve')->name('approve');
        Route::post('/{adjustment}/reject', [ReceiptAdjustmentController::class, 'reject'])->middleware('permission:adjustments.approve')->name('reject');
    });

    Route::prefix('receipts/{receipt}/adjustments')->name('receipts.adjustments.')->group(function () {
        Route::get('/create', [ReceiptAdjustmentController::class, 'create'])->middleware('permission:adjustments.create')->name('create');
        Route::post('/preview', [ReceiptAdjustmentController::class, 'preview'])->middleware('permission:adjustments.create')->name('preview');
        Route::post('/', [ReceiptAdjustmentController::class, 'store'])->middleware('permission:adjustments.create')->name('store');
    });

    Route::prefix('discrepancies')->name('discrepancies.')->group(function () {
        Route::get('/{discrepancy}', [InventoryDiscrepancyController::class, 'show'])->middleware('permission:discrepancies.view')->name('show');
        Route::post('/{discrepancy}/resolve', [InventoryDiscrepancyController::class, 'resolve'])->middleware('permission:discrepancies.resolve')->name('resolve');
    });

    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('index');
        Route::get('/{unit}/{item}/lots', [InventoryController::class, 'lots'])->middleware('permission:inventory.view')->name('lots');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view_unit,reports.view_all')->name('index');
        Route::get('/export', [ReportController::class, 'exportCsv'])->middleware('permission:reports.export')->name('export');
    });

    Route::prefix('units')->name('units.')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->middleware('permission:units.view')->name('index');
        Route::post('/', [UnitController::class, 'store'])->middleware('permission:units.create')->name('store');
        Route::put('/{unit}', [UnitController::class, 'update'])->middleware('permission:units.edit')->name('update');
        Route::delete('/{unit}', [UnitController::class, 'destroy'])->middleware('permission:units.delete')->name('destroy');
    });

    Route::prefix('departments')->name('departments.')->group(function () {
        Route::get('/', [DepartmentController::class, 'index'])->middleware('permission:departments.view')->name('index');
        Route::post('/', [DepartmentController::class, 'store'])->middleware('permission:departments.create')->name('store');
        Route::put('/{department}', [DepartmentController::class, 'update'])->middleware('permission:departments.edit')->name('update');
        Route::delete('/{department}', [DepartmentController::class, 'destroy'])->middleware('permission:departments.delete')->name('destroy');
    });

    Route::prefix('unit-groups')->name('unit-groups.')->group(function () {
        Route::post('/', [UnitGroupController::class, 'store'])->middleware('permission:unit_groups.create')->name('store');
        Route::put('/{unitGroup}', [UnitGroupController::class, 'update'])->middleware('permission:unit_groups.edit')->name('update');
        Route::delete('/{unitGroup}', [UnitGroupController::class, 'destroy'])->middleware('permission:unit_groups.delete')->name('destroy');
    });

    Route::prefix('items')->name('items.')->group(function () {
        Route::get('/', [ItemController::class, 'index'])->middleware('permission:items.view')->name('index');
        Route::post('/', [ItemController::class, 'store'])->middleware('permission:items.create')->name('store');
        Route::put('/{item}', [ItemController::class, 'update'])->middleware('permission:items.edit')->name('update');
        Route::delete('/{item}', [ItemController::class, 'destroy'])->middleware('permission:items.delete')->name('destroy');
    });

    Route::prefix('item-categories')->name('item-categories.')->group(function () {
        Route::post('/', [ItemCategoryController::class, 'store'])->middleware('permission:item_categories.create')->name('store');
        Route::put('/{itemCategory}', [ItemCategoryController::class, 'update'])->middleware('permission:item_categories.edit')->name('update');
        Route::delete('/{itemCategory}', [ItemCategoryController::class, 'destroy'])->middleware('permission:item_categories.delete')->name('destroy');
    });

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->middleware('permission:users.view')->name('index');
        Route::post('/', [UserController::class, 'store'])->middleware('permission:users.create')->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('update');
        Route::post('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.edit')->name('toggle-status');
        Route::delete('/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('destroy');
    });

    Route::prefix('positions')->name('positions.')->group(function () {
        Route::get('/', [PositionController::class, 'index'])->middleware('permission:positions.view')->name('index');
        Route::post('/', [PositionController::class, 'store'])->middleware('permission:positions.create')->name('store');
        Route::put('/{position}', [PositionController::class, 'update'])->middleware('permission:positions.edit')->name('update');
        Route::delete('/{position}', [PositionController::class, 'destroy'])->middleware('permission:positions.delete')->name('destroy');
    });

    Route::prefix('ranks')->name('ranks.')->group(function () {
        Route::get('/', [RankController::class, 'index'])->middleware('permission:ranks.view')->name('index');
        Route::post('/', [RankController::class, 'store'])->middleware('permission:ranks.create')->name('store');
        Route::put('/{rank}', [RankController::class, 'update'])->middleware('permission:ranks.edit')->name('update');
        Route::delete('/{rank}', [RankController::class, 'destroy'])->middleware('permission:ranks.delete')->name('destroy');
    });

    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('index');
        Route::post('/', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->middleware('permission:roles.edit')->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete')->name('destroy');
        Route::post('/matrix', [RoleController::class, 'updateMatrix'])->middleware('permission:roles.edit')->name('matrix.update');
    });
});
