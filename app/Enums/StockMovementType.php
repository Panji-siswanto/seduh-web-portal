<?php

namespace App\Enums;

enum StockMovementType: string
{
    case RestockIn = 'restock_in';
    case SaleOut = 'sale_out';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case Waste = 'waste';
    case ReturnIn = 'return_in';
}