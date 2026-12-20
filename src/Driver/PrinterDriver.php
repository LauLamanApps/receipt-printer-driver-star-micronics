<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\ContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Contract\ConfigurablePrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\TextNormalizerInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

class PrinterDriver implements ConfigurablePrinterDriverInterface
{
    /** @var CommandDriver[] */
    private array $subTransformers;

    private PrinterSettingsInterface $printerSettings;

    public function __construct(
        private readonly TextNormalizerInterface $textNormalizer,
        CommandDriver ...$subTransformers

    ) {
        $this->subTransformers = $subTransformers;
    }

    public function supports(PrinterModelInterface $model): bool
    {
        return $model instanceof PrinterModel;
    }

    public function getModels(): array
    {
        return PrinterModel::cases();
    }

    public function createSettings(PrinterModelInterface $model, PaperWidth $paperWidth): PrinterSettings
    {
        if (!$model instanceof PrinterModel) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a model of this driver.', $model->value));
        }

        return (new PrinterSettingsFactory())->create($model, $paperWidth);
    }

    public function encode(PrinterSettingsInterface $printerSettings, Command ...$commands): string
    {
        $printerSettings->getPrintSettings()->add(
            new PrintableAreaSetting(),
            new CurrentFont(FontType::A)
        );

        $this->printerSettings = $printerSettings;

        $prefix = '';
        $body   = '';

        foreach ($commands as $command) {
            $body .= $this->transformCommand($command);
        }

        // After the body, which may have added a code page
        foreach ($printerSettings->getPrintSettings()->all() as $setting) {
            if ($setting instanceof Command) {
                $prefix .= $this->transformCommand($setting);
            }
        }

        return $prefix . $body;
    }

    private function transformCommand(Command $command): string
    {
        foreach ($this->subTransformers as $t) {
            if ($t->supports($command)) {
                return $t->encode(
                    $command,
                    fn($command) => $command instanceof ContainerCommand
                        ? $this->children($command)
                        : $this->transformCommand($command),
                    $this->normalizeText(...),
                    $this->printerSettings
                );
            }
        }

        throw new \LogicException('Unsupported command ' . $command::class);
    }

    private function normalizeText(string $text): string
    {
        // A € needs a code page that has it. Receipts without a € keep the code page of the printer.
        if (str_contains($text, '€') && $this->printerSettings->getPrintSetting(CodePageSetting::class) === null) {
            $this->printerSettings->getPrintSettings()->add(new CodePageSetting());
        }

        return $this->textNormalizer->normalize($text, $this->printerSettings);
    }

    private function children(ContainerCommand $command): string
    {
        return implode('', array_map($this->transformCommand(...), $command->children()));
    }
}