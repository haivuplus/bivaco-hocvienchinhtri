<?php

namespace App\Services;

use App\Enums\DiscrepancyResolutionType;
use App\Enums\DiscrepancyStatus;
use App\Enums\MovementType;
use App\Models\InventoryDiscrepancy;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscrepancyService
{
    public function __construct(
        private StockLedgerService $ledgerService,
    ) {}

    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        return InventoryDiscrepancy::query()
            ->forUserUnit($user)
            ->with([
                'adjustment:id,code',
                'originalReceipt:id,code,receipt_date',
                'unit:id,code,name',
                'item:id,code,name,unit_of_measure',
                'resolver:id,name',
            ])
            ->when($filters['discrepancy_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['unit_id'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'disc_page')
            ->withQueryString();
    }

    public function resolve(InventoryDiscrepancy $discrepancy, array $data, User $actor): InventoryDiscrepancy
    {
        if (! $actor->canAccessUnit($discrepancy->unit_id)) {
            throw ValidationException::withMessages([
                'discrepancy' => __('You do not have permission to resolve discrepancies for this unit.'),
            ]);
        }

        return DB::transaction(function () use ($discrepancy, $data, $actor) {
            $locked = InventoryDiscrepancy::query()->lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->status !== DiscrepancyStatus::Pending) {
                throw ValidationException::withMessages([
                    'discrepancy' => __('This discrepancy has already been resolved.'),
                ]);
            }

            $resolutionType = DiscrepancyResolutionType::from($data['resolution_type']);
            $stock = $this->ledgerService->lockOrCreateStock($locked->unit_id, $locked->item_id);

            // Log non-negative resolution audit movement in stock_movements (0 qty/value change
            // when written off or offset against an existing supplementary receipt).
            $this->ledgerService->recordMovement(
                $locked->unit_id,
                $locked->item_id,
                now()->toDateString(),
                MovementType::DiscrepancyResolution,
                InventoryDiscrepancy::class,
                $locked->id,
                $locked->code,
                $locked->stock_receipt_item_id,
                0,
                (float) $locked->unit_cost,
                0,
                $stock,
                $actor->id
            );

            $locked->update([
                'status' => DiscrepancyStatus::Resolved,
                'resolution_type' => $resolutionType,
                'resolution_note' => $data['resolution_note'],
                'related_voucher_code' => $data['related_voucher_code'] ?? null,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            return $locked->fresh(['adjustment', 'originalReceipt', 'unit', 'item', 'resolver']);
        });
    }
}
