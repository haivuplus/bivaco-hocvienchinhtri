<?php

namespace App\Enums;

enum DiscrepancyResolutionType: string
{
    case SupplementReceipt = 'supplement_receipt';
    case ReturnRecovery = 'return_recovery';
    case AccountingWriteOff = 'accounting_write_off';

    public function label(): string
    {
        return match ($this) {
            self::SupplementReceipt => __('Offset with supplementary receipt'),
            self::ReturnRecovery => __('Physical recovery from recipient'),
            self::AccountingWriteOff => __('Accounting variance write-off'),
        };
    }
}
