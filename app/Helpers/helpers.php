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

if (! function_exists('normalize_numeric_input')) {
    /**
     * Strip valid comma thousands separators so formatted numeric inputs parse cleanly.
     */
    function normalize_numeric_input(mixed $value): mixed
    {
        if (! is_scalar($value)) {
            return $value;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return $trimmed;
        }

        if (preg_match('/^-?(?:\d+|\d{1,3}(?:,\d{3})*)(?:\.\d+)?$/', $trimmed)) {
            return str_replace(',', '', $trimmed);
        }

        return $trimmed;
    }
}

if (! function_exists('normalize_numeric_items')) {
    /**
     * Normalize formatted numeric attributes across an array of line-item payloads.
     */
    function normalize_numeric_items(?array $items, array $fields): ?array
    {
        if ($items === null) {
            return null;
        }

        foreach ($items as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            foreach ($fields as $field) {
                if (array_key_exists($field, $line)) {
                    $items[$index][$field] = normalize_numeric_input($line[$field]);
                }
            }
        }

        return $items;
    }
}

if (! function_exists('format_numeric_input')) {
    /**
     * Format numeric values with comma thousands separators for input fields.
     */
    function format_numeric_input(int|float|string|null $value, int $maxDecimals = 3): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = normalize_numeric_input($value);
        if (! is_numeric($normalized)) {
            return (string) $value;
        }

        $rounded = round((float) $normalized, $maxDecimals);
        if (abs($rounded) < (1 / (10 ** ($maxDecimals + 1)))) {
            return '0';
        }

        $formatted = number_format($rounded, $maxDecimals, '.', ',');
        if ($maxDecimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted === '' ? '0' : $formatted;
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
     * Format unit price consistently using format_money().
     */
    function format_unit_price(int|float|string|null $price): string
    {
        return format_money($price ?? 0);
    }
}

if (! function_exists('money_in_words_vi')) {
    /**
     * Convert a VND integer amount into Vietnamese words for accounting vouchers.
     */
    function money_in_words_vi(int|float|string|null $amount): string
    {
        $number = (int) round((float) normalize_numeric_input($amount ?? 0));
        if ($number === 0) {
            return 'Không đồng';
        }

        $isNegative = $number < 0;
        $number = abs($number);

        $digits = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
        $scales = ['', 'nghìn', 'triệu', 'tỷ', 'nghìn tỷ', 'triệu tỷ'];

        $readTriplet = static function (int $triplet, bool $isLeading) use ($digits): string {
            $hundreds = intdiv($triplet, 100);
            $tens = intdiv($triplet % 100, 10);
            $ones = $triplet % 10;
            $parts = [];

            if (! $isLeading || $hundreds > 0) {
                $parts[] = $digits[$hundreds].' trăm';
            }

            if ($tens > 1) {
                $parts[] = $digits[$tens].' mươi';
                if ($ones === 1) {
                    $parts[] = 'mốt';
                } elseif ($ones === 5) {
                    $parts[] = 'lăm';
                } elseif ($ones > 0) {
                    $parts[] = $digits[$ones];
                }
            } elseif ($tens === 1) {
                $parts[] = 'mười';
                if ($ones === 5) {
                    $parts[] = 'lăm';
                } elseif ($ones > 0) {
                    $parts[] = $digits[$ones];
                }
            } elseif ($ones > 0) {
                if (! $isLeading || $hundreds > 0) {
                    $parts[] = 'linh';
                }
                $parts[] = $digits[$ones];
            }

            return implode(' ', $parts);
        };

        $groups = [];
        while ($number > 0) {
            $groups[] = $number % 1000;
            $number = intdiv($number, 1000);
        }

        $chunks = [];
        $topIndex = count($groups) - 1;
        for ($i = $topIndex; $i >= 0; $i--) {
            $triplet = $groups[$i];
            if ($triplet === 0) {
                continue;
            }

            $text = $readTriplet($triplet, $i === $topIndex);
            $scale = $scales[$i] ?? '';
            $chunks[] = trim($text.' '.$scale);
        }

        $result = ($isNegative ? 'Âm ' : '').implode(' ', $chunks).' đồng';

        return mb_strtoupper(mb_substr($result, 0, 1, 'UTF-8'), 'UTF-8')
            .mb_substr($result, 1, null, 'UTF-8');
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
