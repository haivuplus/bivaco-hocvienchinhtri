<?php

namespace App\Enums;

enum MovementType: string
{
    case Receipt = 'receipt';
    case ReceiptCancel = 'receipt_cancel';
    case Issue = 'issue';
    case IssueCancel = 'issue_cancel';
    case AdjustmentQty = 'adjustment_qty';
    case AdjustmentValue = 'adjustment_value';
    case DiscrepancyResolution = 'discrepancy_resolution';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => __('Goods receipt'),
            self::ReceiptCancel => __('Receipt cancellation'),
            self::Issue => __('Goods issue'),
            self::IssueCancel => __('Issue cancellation'),
            self::AdjustmentQty => __('Quantity adjustment'),
            self::AdjustmentValue => __('Valuation adjustment'),
            self::DiscrepancyResolution => __('Discrepancy resolution'),
        };
    }
}
