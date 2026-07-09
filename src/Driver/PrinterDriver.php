<?php

declare(strict_types=1);

namespace LauLaman\ReceiptPrinter\StarMicronics\Driver;

use LauLaman\ReceiptPrinter\Domain\Command\Command;
use LauLaman\ReceiptPrinter\Domain\Command\ContainerCommand;
use LauLaman\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLaman\ReceiptPrinter\Domain\Contract\TextNormalizerInterface;
use LauLaman\ReceiptPrinter\Domain\Enum\FontType;
use LauLaman\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLaman\ReceiptPrinter\Domain\PrinterSettings;
use LauLaman\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLaman\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLaman\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;

class PrinterDriver implements PrinterDriverInterface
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

    public function encode(PrinterSettingsInterface $printerSettings, Command ...$commands): string
    {
        $printerSettings->getPrintSettings()->add(
            new PrintableAreaSetting(),
            new CurrentFont(FontType::A)
        );

        $this->printerSettings = $printerSettings;

        $prefix = '';
        $body   = '';

        foreach ($printerSettings->getPrintSettings()->all() as $setting) {

            if ($setting instanceof Command) {
                $prefix .= $this->transformCommand($setting);
            }
        }

        foreach ($commands as $command) {
            $body .= $this->transformCommand($command);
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
                    fn($text) => $this->textNormalizer->normalize($text, $this->printerSettings),
                    $this->printerSettings
                );
            }
        }

        throw new \LogicException('Unsupported command ' . $command::class);
    }

    private function children(ContainerCommand $command): string
    {
        return implode('', array_map($this->transformCommand(...), $command->children()));
    }
}