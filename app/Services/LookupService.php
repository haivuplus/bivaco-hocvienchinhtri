<?php

namespace App\Services;

use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Position;
use App\Models\Rank;
use App\Models\StockIssue;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use Illuminate\Support\Collection;

class LookupService
{
    public const PER_PAGE = 20;

    /**
     * Paginated units lookup for Select2 AJAX respecting user permission scope.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchUnits(User $user, array $params): array
    {
        $scope = (string) ($params['scope'] ?? 'accessible');
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));
        $activeOnly = filter_var($params['active_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $withCosting = filter_var($params['with_costing'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $includeAllUnits = filter_var($params['include_all_units'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $query = Unit::query()
            ->select(['id', 'code', 'name', 'costing_method', 'is_active'])
            ->when($scope === 'accessible', fn ($q) => $q->accessibleBy($user))
            ->when($activeOnly || $scope === 'destination', fn ($q) => $q->active())
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code');

        $paginator = $query->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        $results = [];
        if ($includeAllUnits && $page === 1) {
            $allUnitsLabel = __('All units');
            if ($search === '' || mb_stripos($allUnitsLabel, $search) !== false) {
                $results[] = [
                    'id' => 'all_units',
                    'text' => $allUnitsLabel,
                ];
            }
        }

        foreach ($paginator->items() as $unit) {
            $label = $withCosting
                ? "{$unit->name} ({$unit->costing_method->label()})"
                : $unit->name;

            $results[] = [
                'id' => $unit->id,
                'text' => $label,
                'code' => $unit->code,
                'name' => $unit->name,
                'costing_method' => $unit->costing_method->value,
            ];
        }

        return [
            'results' => $results,
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated items catalog lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchItems(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));
        $activeOnly = filter_var($params['active_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $withUom = filter_var($params['with_uom'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $excludeIds = collect((array) ($params['exclude_ids'] ?? []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $paginator = Item::query()
            ->select(['id', 'code', 'name', 'unit_of_measure', 'is_active'])
            ->when($activeOnly, fn ($q) => $q->active())
            ->when($excludeIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $excludeIds->all()))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        $results = collect($paginator->items())->map(function (Item $item) use ($withUom) {
            $text = "{$item->code} — {$item->name}";
            if ($withUom && $item->unit_of_measure) {
                $text .= " ({$item->unit_of_measure})";
            }

            return [
                'id' => $item->id,
                'text' => $text,
                'code' => $item->code,
                'name' => $item->name,
                'unit_of_measure' => $item->unit_of_measure,
            ];
        })->values()->all();

        return [
            'results' => $results,
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated item categories lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchItemCategories(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = ItemCategory::query()
            ->select(['id', 'name'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (ItemCategory $cat) => [
                'id' => $cat->id,
                'text' => $cat->name,
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated positions lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchPositions(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = Position::query()
            ->select(['id', 'name'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (Position $position) => [
                'id' => $position->id,
                'text' => $position->name,
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated ranks lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchRanks(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = Rank::query()
            ->select(['id', 'name'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (Rank $rank) => [
                'id' => $rank->id,
                'text' => $rank->name,
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated unit groups lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchUnitGroups(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = UnitGroup::query()
            ->select(['id', 'name'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (UnitGroup $group) => [
                'id' => $group->id,
                'text' => $group->name,
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated departments lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchDepartments(array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = Department::query()
            ->select(['id', 'code', 'name'])
            ->active()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (Department $department) => [
                'id' => $department->id,
                'text' => $department->name,
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Paginated internal transfer issue vouchers lookup for Select2 AJAX.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function searchTransferIssues(User $user, array $params): array
    {
        $search = trim((string) ($params['q'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = StockIssue::query()
            ->where('status', IssueStatus::Active->value)
            ->where('reason', IssueReason::TransferToUnit->value)
            ->when($user->unit_id !== null, fn ($q) => $q->where('destination_unit_id', $user->unit_id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('source_doc_no', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->with(['unit:id,name', 'destinationUnit:id,name'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE, ['id', 'code', 'issue_date', 'unit_id', 'destination_unit_id'], 'page', $page);

        return [
            'results' => collect($paginator->items())->map(fn (StockIssue $issue) => [
                'id' => $issue->id,
                'text' => "{$issue->code} — {$issue->unit?->name} ({$issue->issue_date?->format('d/m/Y')})",
            ])->values()->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ];
    }

    /**
     * Resolve only currently selected / fallback unit option(s) for Blade initial rendering.
     *
     * @return Collection<int, Unit>
     */
    public function selectedUnits(
        User $user,
        mixed $selectedId = null,
        string $scope = 'accessible',
        bool $fallbackFirst = false,
        bool $activeOnly = false
    ): Collection {
        $id = is_numeric($selectedId) ? (int) $selectedId : null;

        if ($id) {
            $unit = Unit::query()
                ->select(['id', 'code', 'name', 'costing_method'])
                ->when($scope === 'accessible', fn ($q) => $q->accessibleBy($user))
                ->where('id', $id)
                ->first();

            if ($unit) {
                return collect([$unit]);
            }
        }

        if (! $fallbackFirst) {
            return collect();
        }

        $first = Unit::query()
            ->select(['id', 'code', 'name', 'costing_method'])
            ->when($scope === 'accessible', fn ($q) => $q->accessibleBy($user))
            ->when($activeOnly, fn ($q) => $q->active())
            ->orderBy('code')
            ->first();

        return $first ? collect([$first]) : collect();
    }

    /**
     * Resolve only currently selected / fallback item option(s) for Blade initial rendering.
     *
     * @param  array<int, mixed>  $selectedIds
     * @return Collection<int, Item>
     */
    public function selectedItems(array $selectedIds = [], bool $fallbackFirst = false, bool $activeOnly = false): Collection
    {
        $ids = collect($selectedIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isNotEmpty()) {
            $found = Item::query()
                ->select(['id', 'code', 'name', 'unit_of_measure'])
                ->whereIn('id', $ids->all())
                ->orderBy('code')
                ->get();

            if ($found->isNotEmpty()) {
                return $found;
            }
        }

        if (! $fallbackFirst) {
            return collect();
        }

        $first = Item::query()
            ->select(['id', 'code', 'name', 'unit_of_measure'])
            ->when($activeOnly, fn ($q) => $q->active())
            ->orderBy('code')
            ->first();

        return $first ? collect([$first]) : collect();
    }

    /**
     * Resolve only currently selected / fallback item category for Blade initial rendering.
     *
     * @return Collection<int, ItemCategory>
     */
    public function selectedItemCategories(mixed $selectedId = null, bool $fallbackFirst = false): Collection
    {
        if (is_numeric($selectedId)) {
            $cat = ItemCategory::query()
                ->select(['id', 'name'])
                ->where('id', (int) $selectedId)
                ->first();

            if ($cat) {
                return collect([$cat]);
            }
        }

        if (! $fallbackFirst) {
            return collect();
        }

        $first = ItemCategory::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->first();

        return $first ? collect([$first]) : collect();
    }

    /**
     * Resolve only currently selected position for Blade initial rendering.
     *
     * @return Collection<int, Position>
     */
    public function selectedPositions(mixed $selectedId = null): Collection
    {
        if (! is_numeric($selectedId)) {
            return collect();
        }

        $position = Position::query()
            ->select(['id', 'name'])
            ->where('id', (int) $selectedId)
            ->first();

        return $position ? collect([$position]) : collect();
    }

    /**
     * Resolve only currently selected rank for Blade initial rendering.
     *
     * @return Collection<int, Rank>
     */
    public function selectedRanks(mixed $selectedId = null): Collection
    {
        if (! is_numeric($selectedId)) {
            return collect();
        }

        $rank = Rank::query()
            ->select(['id', 'name'])
            ->where('id', (int) $selectedId)
            ->first();

        return $rank ? collect([$rank]) : collect();
    }

    /**
     * Resolve only currently selected / fallback unit group for Blade initial rendering.
     *
     * @return Collection<int, UnitGroup>
     */
    public function selectedUnitGroups(mixed $selectedId = null, bool $fallbackFirst = false): Collection
    {
        if (is_numeric($selectedId)) {
            $group = UnitGroup::query()
                ->select(['id', 'name'])
                ->where('id', (int) $selectedId)
                ->first();

            if ($group) {
                return collect([$group]);
            }
        }

        if (! $fallbackFirst) {
            return collect();
        }

        $first = UnitGroup::query()
            ->select(['id', 'name'])
            ->orderBy('id')
            ->first();

        return $first ? collect([$first]) : collect();
    }

    /**
     * Resolve only currently selected department for Blade initial rendering.
     *
     * @return Collection<int, Department>
     */
    public function selectedDepartments(mixed $selectedId = null): Collection
    {
        if (! is_numeric($selectedId)) {
            return collect();
        }

        $department = Department::query()
            ->select(['id', 'name'])
            ->where('id', (int) $selectedId)
            ->first();

        return $department ? collect([$department]) : collect();
    }

    /**
     * Resolve a single selected transfer issue for receipt form old-input recovery.
     *
     * @return Collection<int, StockIssue>
     */
    public function selectedTransferIssues(mixed $selectedId, User $user): Collection
    {
        if (! is_numeric($selectedId)) {
            return collect();
        }

        $issue = StockIssue::query()
            ->where('id', (int) $selectedId)
            ->where('status', IssueStatus::Active->value)
            ->where('reason', IssueReason::TransferToUnit->value)
            ->when($user->unit_id !== null, fn ($q) => $q->where('destination_unit_id', $user->unit_id))
            ->with('unit:id,name')
            ->first(['id', 'code', 'issue_date', 'unit_id']);

        return $issue ? collect([$issue]) : collect();
    }
}
