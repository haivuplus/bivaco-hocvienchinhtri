<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DepartmentService
{
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Department::query()
            ->with(['units' => fn ($q) => $q->select(['id', 'department_id', 'code', 'name'])->orderBy('code')])
            ->withCount('units')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Department
    {
        $name = trim((string) $data['name']);
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            $code = app(WarehouseCodeGenerator::class)->next('departments', 'PB', 2);
        }

        return Department::query()->create([
            'code' => $code,
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    public function update(Department $department, array $data): Department
    {
        $name = trim((string) $data['name']);
        $code = trim((string) $data['code']);

        $department->update([
            'code' => $code,
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $department->id),
            'is_active' => (bool) ($data['is_active'] ?? $department->is_active),
        ]);

        return $department->refresh();
    }

    public function delete(Department $department): void
    {
        if ($department->units()->exists()) {
            throw ValidationException::withMessages([
                'department' => __('Cannot delete a department that has warehouses.'),
            ]);
        }

        $department->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'department';
        }
        $base = Str::limit($base, 140, '');

        $slug = $base;
        $counter = 2;

        while (
            Department::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
