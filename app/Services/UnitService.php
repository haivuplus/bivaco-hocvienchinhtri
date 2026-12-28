<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitService
{
    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        return Unit::query()
            ->accessibleBy($user)
            ->with(['group:id,name', 'department:id,name'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('manager_name', 'like', "%{$search}%")
                        ->orWhere('storekeeper_name', 'like', "%{$search}%")
                        ->orWhere('department_head_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['unit_group_id'] ?? null, fn ($query, $groupId) => $query->where('unit_group_id', $groupId))
            ->when($filters['department_id'] ?? null, fn ($query, $deptId) => $query->where('department_id', $deptId))
            ->withCount(['receipts', 'issues'])
            ->withSum('stocks as total_stock_qty', 'on_hand_qty')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): Unit
    {
        return Unit::query()->create($data);
    }

    public function update(Unit $unit, array $data): Unit
    {
        if (
            isset($data['costing_method'])
            && $data['costing_method'] !== $unit->costing_method->value
            && ($unit->receipts()->exists() || $unit->issues()->exists())
        ) {
            throw ValidationException::withMessages([
                'costing_method' => __('Cannot change costing method after vouchers have already been posted for this unit.'),
            ]);
        }

        $unit->update($data);

        return $unit->refresh();
    }

    public function delete(Unit $unit): void
    {
        if ($unit->receipts()->exists() || $unit->issues()->exists() || $unit->users()->exists()) {
            throw ValidationException::withMessages([
                'unit' => __('Cannot delete a unit that has users or warehouse vouchers.'),
            ]);
        }

        DB::transaction(fn () => $unit->delete());
    }
}
