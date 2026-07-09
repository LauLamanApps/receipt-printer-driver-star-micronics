<?php

declare(strict_types=1);

use LauLaman\ReceiptPrinter\Domain\Enum\FontType;
use LauLaman\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;
use LauLaman\ReceiptPrinter\StarMicronics\PrinterModel;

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