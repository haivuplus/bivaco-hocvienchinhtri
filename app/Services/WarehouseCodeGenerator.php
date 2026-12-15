<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WarehouseCodeGenerator
{
    /**
     * Generate the next sequential voucher/master code with a prefix (e.g. PN0001).
     */
    public function next(string $table, string $prefix, int $pad = 4, string $column = 'code'): string
    {
        $prefixLen = strlen($prefix);

        $latest = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value($column);

        $maxNumber = 0;

        if (is_string($latest) && strlen($latest) > $prefixLen) {
            $numericPart = substr($latest, $prefixLen);
            if (ctype_digit($numericPart)) {
                $maxNumber = (int) $numericPart;
            }
        }

        // Scan highest numeric suffix safely if rows were inserted non-sequentially
        $codes = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->pluck($column);

        foreach ($codes as $code) {
            $suffix = substr((string) $code, $prefixLen);
            if (ctype_digit($suffix)) {
                $maxNumber = max($maxNumber, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($maxNumber + 1), $pad, '0', STR_PAD_LEFT);
    }
}
