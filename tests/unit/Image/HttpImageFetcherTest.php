<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Image;

use LauLamanApps\ReceiptPrinter\StarMicronics\Image\HttpImageFetcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[RequiresPhpExtension('curl')]
final class HttpImageFetcherTest extends TestCase
{
    /** @var resource|null */
    private static $server;
    private static string $directory;
    private static int $port;

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir() . '/image-fetcher-' . bin2hex(random_bytes(6));
        mkdir(self::$directory);
        file_put_contents(self::$directory . '/index.php', <<<'PHP'
            <?php
            match (strtok($_SERVER['REQUEST_URI'], '?')) {
                '/image' => print('image bytes'),
                '/large' => print(str_repeat('x', 2000)),
                '/slow' => sleep(3),
                '/redirect' => header('Location: /image'),
                '/loop' => header('Location: /loop'),
                '/to-file' => header('Location: file:///etc/passwd'),
                '/to-other-host' => header('Location: http://localhost/image'),
                default => http_response_code(404),
            };
            PHP);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        self::$server = proc_open(
            [\PHP_BINARY, '-S', '127.0.0.1:' . self::$port, self::$directory . '/index.php'],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes
        ) ?: null;

        for ($i = 0; $i < 100; $i++) {
            if ($connection = @fsockopen('127.0.0.1', self::$port)) {
                fclose($connection);

                return;
            }
            usleep(50_000);
        }
        self::fail('The test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        unlink(self::$directory . '/index.php');
        rmdir(self::$directory);
    }

    private static function url(string $path): string
    {
        return 'http://127.0.0.1:' . self::$port . $path;
    }

    #[Test]
    public function itDownloads(): void
    {
        $fetcher = new HttpImageFetcher(allowPrivateNetworks: true);

        self::assertSame('image bytes', $fetcher->fetch(self::url('/image?size=2')));
        self::assertSame('image bytes', $fetcher->fetch(self::url('/redirect')));
        self::assertSame('image bytes', $fetcher->fetch(str_replace('127.0.0.1', 'localhost', self::url('/image'))));
    }

    #[Test]
    #[DataProvider('failureProvider')]
    public function itReportsFailures(string $path, string $message): void
    {
        $fetcher = new HttpImageFetcher(allowedHosts: ['127.0.0.1'], allowPrivateNetworks: true, timeout: 1, maxBytes: 1000);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($message);

        $fetcher->fetch(self::url($path));
    }

    public static function failureProvider(): iterable
    {
        yield 'missing' => ['/missing', 'status 404'];
        yield 'too large' => ['/large', 'larger than 1000 bytes'];
        yield 'endless redirects' => ['/loop', 'too many redirects'];
        yield 'redirect to a file' => ['/to-file', 'only http and https'];
        yield 'redirect to a host that is not allowed' => ['/to-other-host', 'host "localhost" is not allowed'];
        // Last: it keeps the test server busy
        yield 'too slow' => ['/slow', 'timed out'];
    }

    #[Test]
    #[DataProvider('privateUrlProvider')]
    public function itRefusesPrivateNetworks(string $url): void
    {
        $this->expectExceptionMessage('is not on the public internet');

        (new HttpImageFetcher())->fetch($url);
    }

    public static function privateUrlProvider(): iterable
    {
        foreach ([
            'http://127.0.0.1/', 'http://localhost/', 'http://127.1/', 'http://2130706433/', 'http://0.0.0.0/',
            'http://10.0.0.5/', 'http://172.16.0.1/', 'http://192.168.1.1/', 'http://100.64.0.1/',
            'http://169.254.169.254/latest/meta-data/', 'http://224.0.0.1/', 'http://255.255.255.255/',
            'http://[::1]/', 'http://[::ffff:10.0.0.5]/', 'http://[fd00::1]/', 'http://[fe80::1]/',
            'http://[64:ff9b::a00:5]/', 'http://[2002:a00:5::]/', 'http://[2001:0:a00:5::]/',
        ] as $url) {
            yield $url => [$url];
        }
    }

    #[Test]
    #[DataProvider('refusedUrlProvider')]
    public function itRefusesOtherUrls(string $url): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/only http and https|not allowed|not valid/');

        (new HttpImageFetcher(allowedHosts: ['example.com', '*.example.org']))->fetch($url);
    }

    public static function refusedUrlProvider(): iterable
    {
        foreach ([
            'file:///etc/passwd', 'ftp://example.com/a.png', 'https://user:secret@example.com/a.png',
            'https://other.test/a.png', 'https://notexample.com/a.png', 'https://example.org/a.png',
            'https://evil-example.org/a.png', 'https://example.com\\@other.test/a.png', 'https://exa%6dple.org/a.png',
        ] as $url) {
            yield $url => [$url];
        }
    }

    #[Test]
    public function errorsDoNotShowSecrets(): void
    {
        $this->expectExceptionMessage('Could not download image https://example.com/a.png: ');

        (new HttpImageFetcher())->fetch('https://user:secret@example.com/a.png?token=secret');
    }
}
