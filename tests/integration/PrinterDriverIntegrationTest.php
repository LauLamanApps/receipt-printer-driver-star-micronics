<?php

declare(strict_types=1);

namespace Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics;

use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics\Doubles\InMemoryTransport;

class PrinterDriverIntegrationTest extends TestCase
{

    #[Test]
    public function itBuildsWifiCouponAndTransformsIt(): void
    {
        $model = PrinterModel::MC_PRINT2;
        $paper = PaperWidth::SMALL;

        $builder = ReceiptBuilder::create()
            ->align(Alignment::CENTER)
            ->bold()
            ->magnify(3)
            ->text("WiFi")
            ->newline()
            ->end()
            ->end()
            ->magnify(2, text: "YourWifi")->newline()
            ->separator()
            ->magnify(2)
            ->negative("12345-67890")->newline()
            ->end()
            ->font(FontType::B)
            ->underline("Valid until 2026-01-29 02:41:38")->newline()
            ->end()
            ->separator('.')
            ->qrCode('WIFI:T:nopass;S:SSID;;')
            ->end()
            ->cut(partial: true);

        $receipt = $builder->build();

        $printerSettings = (new PrinterSettingsFactory())->create($model, $paper);

        //-- We need to set the settings for the print
        $printerSettings->setPrintSettings(new PrintSettings());

        $driver = (new PrinterDriverFactory())->create();

        $bytes = $driver->encode(
            $printerSettings,
            ...$receipt->getCommands()
        );

        $this->assertSame(
            '1b1d61011b451b6902021b6802576946690a1b6900001b68001b461b6901011b6801596f7572576966691b6900001b68000a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68001b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030323a34313a33381b2d000a1b1e46002e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403',
            bin2hex($bytes)
        );
    }

    #[Test]
    public function itBuildsStoreReceiptAndTransformsIt(): void
    {
        $model = PrinterModel::MC_PRINT2;
        $paper = PaperWidth::SMALL;

        $builder = ReceiptBuilder::create(new CodePageSetting())
            ->align(Alignment::CENTER)
            ->logo(2)
            ->bold()
            ->magnify(2, text: "MY STORE")->newline()
            ->end()
            ->upsideDown()
            ->text("123 Main Street")->newline()
            ->end()
            ->underline()
            ->text("City, State 12345")->newline()
            ->end()
            ->upperline()
            ->text("Tel: (555) 123-4567")->newline()
            ->end()
            ->feed()
            ->separator()
            ->magnify(3, 4)
            ->negative("10897")->newline()
            ->end()
            ->end()
            ->separator()
            ->column("1 x Cappuccino", "€4.50")
            ->column(fn($left) => $left->negative()->text("1 x Pizza")->end(), "€13.50")
            ->column("    2 x Deposit",  fn($right) => $right->negative("€0.30"))
            ->separator()
            ->bold()
            ->column("TOTAL", "€43.30")
            ->end()
            ->feed()
            ->align(Alignment::CENTER)
            ->underline("Thank you for your purchase!")->newline()
            ->upperline("Please come again.")->newline()
            ->upsideDown("Have a nice day!")->newline()
            ->feed(2)
            ->barcode("123456", BarcodeType::CODE128)
            ->end()
            ->cut();

        $receipt = $builder->build();

        $printerSettings = (new PrinterSettingsFactory())->create($model, $paper);

        //-- We need to set the settings for the print
        $printerSettings->setPrintSettings(new PrintSettings());

        $driver = (new PrinterDriverFactory())->create();

        $bytes = $driver->encode(
            $printerSettings,
            ...$receipt->getCommands()
        );

        $this->assertSame(
            '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b460f313233204d61696e205374726565740a121b2d01436974792c2053746174652031323334350a1b2d001b5f0154656c3a202835353529203132332d343536370a1b5f000a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f20202020202020202020202020d5342e35300a3120782050697a7a612020202020202020202020202020202020d531332e35300a20202020322078204465706f736974202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61011b2d015468616e6b20796f7520666f7220796f7572207075726368617365211b2d000a1b5f01506c6561736520636f6d6520616761696e2e1b5f000a0f486176652061206e6963652064617921120a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402',
            bin2hex($bytes)
        );
    }

    #[Test]
    #[DataProvider('canSentBytesToPrinterProvider')]
    public function itSendsReceiptBytesToPrinter($printer, $paper, Receipt $receipt, $expected): void
    {
        $printerSettingsFactory = new PrinterSettingsFactory();
        $driverFactory = new PrinterDriverFactory();

        $inMemoryTransport = new InMemoryTransport();

        $printer = new Printer(
            $printerSettingsFactory->create($printer, $paper),
            $driverFactory->create(),
            $inMemoryTransport
        );

        $printer->print($receipt);

        $this->assertSame($expected, bin2hex($inMemoryTransport->getData()));
    }

    public static function canSentBytesToPrinterProvider(): array
    {
        $wifiReceipt = self::getWifiReceipt();
        $storeReceipt = self::getStoreReceipt();

        return [
            //-- Wi-Fi receipt
            'mC-Print2 Wi-Fi Receipt on Small paper' => [PrinterModel::MC_PRINT2, PaperWidth::SMALL, $wifiReceipt, '1b1d61011b451b6902021b6802576946690a1b6900001b68001b460a1b6901011b6801596f7572576966691b6900001b68000a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68000a1b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030333a32323a33391b2d000a1b1e46000a2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403'],
            'mC-Print3 Wi-Fi Receipt on Small paper' => [PrinterModel::MC_PRINT3, PaperWidth::SMALL, $wifiReceipt, '1b1d61011b451b6902021b6802576946690a1b6900001b68001b460a1b6901011b6801596f7572576966691b6900001b68000a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68000a1b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030333a32323a33391b2d000a1b1e46000a2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403'],
            'mC-Print3 Wi-Fi Receipt on Large paper' => [PrinterModel::MC_PRINT3, PaperWidth::LARGE, $wifiReceipt, '1b1d61011b451b6902021b6802576946690a1b6900001b68001b460a1b6901011b6801596f7572576966691b6900001b68000a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68000a1b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030333a32323a33391b2d000a1b1e46000a2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403'],
            'Star TSP650 II Wi-Fi Receipt on Small paper' => [PrinterModel::TSP650_II, PaperWidth::SMALL, $wifiReceipt, '1b1d61011b451b6902021b6802576946690a1b6900001b68001b460a1b6901011b6801596f7572576966691b6900001b68000a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68000a1b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030333a32323a33391b2d000a1b1e46000a2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403'],
            'Star TSP650 II Wi-Fi Receipt on Lage paper' => [PrinterModel::TSP650_II, PaperWidth::LARGE,  $wifiReceipt, '1b1d61011b451b6902021b6802576946690a1b6900001b68001b460a1b6901011b6801596f7572576966691b6900001b68000a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6901011b68011b3431323334352d36373839301b350a1b6900001b68000a1b1e46011b2d0156616c696420756e74696c20323032362d30312d32392030333a32323a33391b2d000a1b1e46000a2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e2e0a1b1d795330021b1d795331011b1d795332051b1d794431001600574946493a543a6e6f706173733b533a535349443b3b1b1d79500a1b1d61000a0a0a0a1b6403'],
            //-- Store receipt
            'mC-Print2 Store Receipt on Small paper' => [PrinterModel::MC_PRINT2, PaperWidth::SMALL, $storeReceipt, '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b46313233204d61696e205374726565740a436974792c2053746174652031323334350a54656c3a202835353529203132332d343536370a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f20202020202020202020202020d5342e35300a3120782050697a7a612020202020202020202020202020202020d531332e35300a202020322078204465706f73697420202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61015468616e6b20796f7520666f7220796f7572207075726368617365210a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402'],
            'mC-Print3 Store Receipt on Large paper' => [PrinterModel::MC_PRINT3, PaperWidth::LARGE, $storeReceipt, '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b46313233204d61696e205374726565740a436974792c2053746174652031323334350a54656c3a202835353529203132332d343536370a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f2020202020202020202020202020202020202020202020202020202020d5342e35300a3120782050697a7a61202020202020202020202020202020202020202020202020202020202020202020d531332e35300a202020322078204465706f7369742020202020202020202020202020202020202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c20202020202020202020202020202020202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61015468616e6b20796f7520666f7220796f7572207075726368617365210a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402'],
            'mC-Print3 Store Receipt on Small paper' => [PrinterModel::MC_PRINT3, PaperWidth::SMALL, $storeReceipt, '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b46313233204d61696e205374726565740a436974792c2053746174652031323334350a54656c3a202835353529203132332d343536370a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f2020202020202020202020202020d5342e35300a3120782050697a7a61202020202020202020202020202020202020d531332e35300a202020322078204465706f7369742020202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c20202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61015468616e6b20796f7520666f7220796f7572207075726368617365210a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402'],
            'Star TSP650 II Receipt on Small paper' => [PrinterModel::TSP650_II, PaperWidth::SMALL, $storeReceipt, '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b46313233204d61696e205374726565740a436974792c2053746174652031323334350a54656c3a202835353529203132332d343536370a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f2020202020202020202020202020d5342e35300a3120782050697a7a61202020202020202020202020202020202020d531332e35300a202020322078204465706f7369742020202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c20202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61015468616e6b20796f7520666f7220796f7572207075726368617365210a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402'],
            'Star TSP650 II Receipt on Lage paper' => [PrinterModel::TSP650_II, PaperWidth::LARGE,  $storeReceipt, '1b1d74041b1d61011b1c7002001b451b6901011b68014d592053544f52451b6900001b68000a1b46313233204d61696e205374726565740a436974792c2053746174652031323334350a54656c3a202835353529203132332d343536370a0a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b6902021b68031b3431303839371b350a1b6900001b68001b1d61002d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a3120782043617070756363696e6f2020202020202020202020202020202020202020202020202020202020d5342e35300a3120782050697a7a61202020202020202020202020202020202020202020202020202020202020202020d531332e35300a202020322078204465706f7369742020202020202020202020202020202020202020202020202020202020d5302e33300a2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d2d0a1b45544f54414c20202020202020202020202020202020202020202020202020202020202020202020202020d534332e33300a1b460a1b1d61015468616e6b20796f7520666f7220796f7572207075726368617365210a0a0a1b62060201503132333435361e0a1b1d61000a0a0a0a1b6402'],
        ];
    }

    private static function getWifiReceipt(): Receipt
    {
        return ReceiptBuilder::create()
            ->align(Alignment::CENTER)
                ->bold()
                    ->magnify(3)
                        ->text("WiFi")->newline()
                    ->end()
                ->end()
                ->newLine()

                ->magnify(2, text: "YourWifi")->newline()
                ->newLine()

                ->separator()

                ->magnify(2)
                    ->negative("12345-67890")->newline()
                ->end()
                ->newLine()

                ->font(FontType::B)
                    ->underline("Valid until 2026-01-29 03:22:39")->newline()
                ->end()
                ->newLine()

                ->separator('.')
                ->qrCode('WIFI:T:nopass;S:SSID;;')
            ->end()
            ->cut(partial: true)
            ->build();
    }

    private static function getStoreReceipt(): Receipt
    {
        return ReceiptBuilder::create(new CodePageSetting())
            ->align(Alignment::CENTER)
                ->logo(2)
                ->bold()
                    ->magnify(2, text: "MY STORE")->newline()
                ->end()
                ->text("123 Main Street")->newline()
                ->text("City, State 12345")->newline()
                ->text("Tel: (555) 123-4567")->newline()
                ->feed()
                ->separator()
                ->magnify(3, 4)
                    ->negative("10897")->newline()
                ->end()
            ->end()
            ->separator()
            ->column("1 x Cappuccino", "€4.50")
            ->column(fn($left) => $left->invert("1 x Pizza"), "€13.50")
            ->column("2 x Deposit",  fn($right) => $right->invert("€0.30"), indent: 30)
            ->separator()
            ->bold()
                ->column("TOTAL", "€43.30")
            ->end()
            ->feed()
            ->align(Alignment::CENTER)
                ->text("Thank you for your purchase!")->newline()
                ->feed(2)
                ->barcode("123456", BarcodeType::CODE128)
            ->end()
            ->cut()
            ->build();
    }
}
