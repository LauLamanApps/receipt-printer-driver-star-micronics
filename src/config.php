<?php

declare(strict_types=1);

use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;

return [
    'manufacturer' => 'Star Micronics',
    'models' => [
        PrinterModel::MC_PRINT2->value => [
            'dpi' => new Dpi(203),
            'margin' => new Margin(36),
            'paper' => [PaperWidth::SMALL],
            'fonts' => [
                new SupportedFont(FontType::A, new CharacterSize(12, 24)),
                new SupportedFont(FontType::B, new CharacterSize(9, 24)),
            ],
        ],
        PrinterModel::MC_PRINT3->value => [
            'dpi' => new Dpi(203),
            'margin' => new Margin(30),
            'paper' => [PaperWidth::SMALL, PaperWidth::LARGE],
            'fonts' => [
                new SupportedFont(FontType::A, new CharacterSize(12, 24)),
                new SupportedFont(FontType::B, new CharacterSize(9, 24)),
            ],
        ],
        PrinterModel::TSP650_II->value => [
            'dpi' => new Dpi(203),
            'margin' => new Margin(30),
            'paper' => [PaperWidth::SMALL, PaperWidth::LARGE],
            'fonts' => [
                new SupportedFont(FontType::A, new CharacterSize(12, 24)),
                new SupportedFont(FontType::B, new CharacterSize(9, 24)),
            ],
        ],
    ],
];