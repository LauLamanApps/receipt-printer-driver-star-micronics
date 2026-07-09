<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics;


use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;

enum PrinterModel: string implements PrinterModelInterface
{
    case MC_PRINT2 = 'mC-Print2';
    case MC_PRINT3 = 'mC-Print3';
    case TSP650_II = 'TSP650 II';
}