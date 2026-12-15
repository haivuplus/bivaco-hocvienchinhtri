<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

if (! function_exists('has_permission')) {
    /**
     * Check whether the authenticated user holds any of the given permissions.
     */
    function has_permission(string|array $permissions): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if (! $user->isActiveAccount()) {
            return false;
        }

        return $user->hasPermission($permissions);
    }
}

if (! function_exists('can_access_all_units')) {
    /**
     * Determine whether the authenticated user can access all units/warehouses.
     */
    function can_access_all_units(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->unit_id === null;
    }
}

if (! function_exists('accessible_unit_id')) {
    /**
     * Return the assigned unit ID for unit-scoped users, or null for global users.
     */
    function accessible_unit_id(): ?int
    {
        $user = Auth::user();

        return $user instanceof User ? $user->unit_id : null;
    }
}

if (! function_exists('format_qty')) {
    /**
     * Format inventory quantity cleanly without redundant decimal zeros.
     */
    function format_qty(int|float|string|null $qty): string
    {
        $value = round((float) ($qty ?? 0), 3);

        if (abs($value) < 0.0005) {
            return '0';
        }

        $formatted = number_format($value, 3, ',', '.');
        $trimmed = rtrim(rtrim($formatted, '0'), ',');

        return $trimmed === '' ? '0' : $trimmed;
    }
}

if (! function_exists('format_money')) {

    function format_money(
        $amount,
        ?string $currency = 'VND',
        ?string $locale = 'vi',
        bool $withSymbol = true
    ): string {

        $locale = $locale ?: app()->getLocale();

        $locale = match ($locale) {
            'vi'    => 'vi_VN',
            'en'    => 'en_US',
            default => $locale,
        };

        if (class_exists('NumberFormatter')) {
            $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
            $formatter->setSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL, ',');
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
            $formatted = $formatter->format((float) $amount);
        } else {
            $formatted = number_format((float) $amount, 0, '.', ',');
        }

        if (! $withSymbol) {
            return $formatted;
        }

        // Custom hiển thị tiền tệ
        return match ($currency) {
            'VND'   => $formatted . ' ₫',
            'USD'   => '$' . $formatted,
            default => $formatted . ' ' . $currency,
        };
    }
}

if (! function_exists('format_unit_price')) {
    /**
     * Format unit price (integer if whole, otherwise up to 3 decimal places).
     */
    function format_unit_price(int|float|string|null $price): string
    {
        $value = round((float) ($price ?? 0), 3);

        if (abs($value - round($value)) < 0.0005) {
            return number_format($value, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}


if ( ! function_exists('get_version')) {
    /**
     * Lấy version
     */
    function get_version(): string
    {
        try {
            if (config('app.debug')) {
                return (string) time();
            }

            return (string) config('app.version', '1.0.0');
        } catch (Throwable) {
            return '...';
        }
    }
}

if ( ! function_exists('format_date')) {
    /**
     * Format lại ngày theo định dạng mong muốn
     *
     * @param  string|null  $dateString  - Ngày dạng chuỗi (hoặc null)
     * @param  string  $format  - Định dạng (default: d/m/Y)
     */
    function format_date(?string $dateString, string $format = 'd/m/Y'): ?string
    {
        if ( ! $dateString) {
            return null;
        }

        try {
            return Carbon::parse($dateString)
                ->locale(app()->getLocale())
                ->translatedFormat($format);
        } catch (Exception $e) {
            return null;
        }
    }
}
