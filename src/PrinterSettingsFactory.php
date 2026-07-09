<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics;

use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;

final readonly class PrinterSettingsFactory
{
    private array $config;
    public function __construct()
    {
        $this->config = require __DIR__ . '/config.php';
    }

    public function create(PrinterModel $model, PaperWidth $paperWidth): PrinterSettings
    {
        $modelConfig = $this->getModelConfig($model, $paperWidth);

        return new PrinterSettings(
            manufacturer: $this->config['manufacturer'],
            model: $model,
            dpi: $modelConfig['dpi'],
            paperWidth: $paperWidth,
            margin: $modelConfig['margin'],
            supportedFonts: $modelConfig['fonts']
        );
    }

    private function getModelConfig(PrinterModel $model, PaperWidth $paperWidth): array
    {
        if (!isset($this->config['models'][$model->value])) {
            throw new \RuntimeException('No configuration found for model ' . $model->value);
        }

        if (!in_array($paperWidth, $this->config['models'][$model->value]['paper'])) {
            throw new \RuntimeException(
                sprintf('Paper width %s not supported by printer model %s ', $paperWidth->name, $model->value)
            );
        }

        return [
            'dpi' => $this->config['models'][$model->value]['dpi'],
            'margin' => $this->config['models'][$model->value]['margin'],
            'fonts' => $this->config['models'][$model->value]['fonts'],
        ];
    }
}