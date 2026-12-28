<?php

namespace App\Models;

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'unit_group_id',
        'department_id',
        'manager_name',
        'storekeeper_name',
        'department_head_name',
        'costing_method',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => UnitType::class,
            'costing_method' => CostingMethod::class,
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function accessibleBy(Builder $query, ?User $user): Builder
    {
        if ($user && $user->unit_id !== null) {
            return $query->where('id', $user->unit_id);
        }

        return $query;
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(UnitGroup::class, 'unit_group_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(StockIssue::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(UnitItemStock::class);
    }
}
