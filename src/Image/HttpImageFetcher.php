<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

/**
 * Downloads images over http(s).
 *
 * URLs may come from users, who must not be able to reach internal services
 * through this server. So every address, also after a redirect, is checked
 * before connecting, and the connection is made to exactly the checked address.
 */
final readonly class HttpImageFetcher implements ImageFetcher
{
    private const MAX_REDIRECTS = 3;

    /**
     * @param list<string> $allowedHosts "example.com" or "*.example.com"; empty allows every host
     * @param bool $allowPrivateNetworks also allow addresses that are not public, e.g. 10.0.0.5 or localhost
     * @param int $timeout seconds for the whole download
     */
    public function __construct(
        private array $allowedHosts = [],
        private bool $allowPrivateNetworks = false,
        private int $timeout = 5,
        private int $maxBytes = 5_000_000,
    ) {
        if (!\extension_loaded('curl')) {
            throw new \LogicException('Downloading images requires the PHP curl extension.');
        }
        if ($timeout < 1 || $maxBytes < 1) {
            throw new \InvalidArgumentException('The timeout and maximum size must be at least 1.');
        }
    }

    public function fetch(string $url): string
    {
        $deadline = microtime(true) + $this->timeout;
        $current = $url;

        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $remaining = (int) (($deadline - microtime(true)) * 1000);
            if ($remaining < 1) {
                throw $this->error($url, 'it took too long');
            }

            [$body, $redirect] = $this->request($url, $current, $remaining);
            if ($redirect === null) {
                return $body;
            }
            $current = $redirect;
        }

        throw $this->error($url, 'there are too many redirects');
    }

    /** @return array{0: string, 1: ?string} the body, and the URL it redirects to */
    private function request(string $originalUrl, string $url, int $timeoutMs): array
    {
        [$url, $resolve] = $this->target($originalUrl, $url);

        $body = '';
        $tooLarge = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            \CURLOPT_PROTOCOLS => \CURLPROTO_HTTP | \CURLPROTO_HTTPS,
            \CURLOPT_FOLLOWLOCATION => false,
            // Connect to the checked addresses: a second lookup may give another answer.
            \CURLOPT_RESOLVE => $resolve,
            \CURLOPT_PROXY => '',
            \CURLOPT_TIMEOUT_MS => $timeoutMs,
            \CURLOPT_USERAGENT => 'receipt-printer',
            \CURLOPT_HTTPHEADER => ['Accept: image/png, image/jpeg, image/gif, image/bmp, image/webp'],
            \CURLOPT_WRITEFUNCTION => function (\CurlHandle $curl, string $chunk) use (&$body, &$tooLarge): int {
                if (\strlen($body) + \strlen($chunk) > $this->maxBytes) {
                    $tooLarge = true;

                    return 0;
                }
                $body .= $chunk;

                return \strlen($chunk);
            },
        ]);

        $success = curl_exec($curl);
        $status = curl_getinfo($curl, \CURLINFO_RESPONSE_CODE);
        $redirect = curl_getinfo($curl, \CURLINFO_REDIRECT_URL);

        if ($tooLarge) {
            throw $this->error($originalUrl, sprintf('it is larger than %d bytes', $this->maxBytes));
        }
        if ($success === false) {
            throw $this->error($originalUrl, curl_error($curl));
        }
        if ($status >= 300 && $status < 400 && \is_string($redirect) && $redirect !== '') {
            return ['', $redirect];
        }
        if ($status !== 200) {
            throw $this->error($originalUrl, sprintf('the server responded with status %d', $status));
        }

        return [$body, null];
    }

    /** @return array{0: string, 1: list<string>} the URL to request, and the addresses to use for its host */
    private function target(string $originalUrl, string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (!\in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw $this->error($originalUrl, 'only http and https URLs without a user name are allowed');
        }
        if (!$this->isAllowedHost($host)) {
            throw $this->error($originalUrl, sprintf('host "%s" is not allowed', $host));
        }

        $literal = trim($host, '[]');
        $isAddress = filter_var($literal, \FILTER_VALIDATE_IP) !== false;
        if (!$isAddress && preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/D', $host) !== 1) {
            throw $this->error($originalUrl, 'the host name is not valid');
        }

        $addresses = $isAddress ? [$literal] : $this->resolve($host);
        if ($addresses === []) {
            throw $this->error($originalUrl, sprintf('host "%s" was not found', $host));
        }
        foreach ($addresses as $address) {
            if (!$this->allowPrivateNetworks && !self::isPublic($address)) {
                throw $this->error($originalUrl, sprintf('host "%s" is not on the public internet', $host));
            }
        }

        // Build the URL from the checked parts, so curl cannot read another host in it.
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return [
            sprintf('%s://%s:%d%s%s', $scheme, $host, $port, $parts['path'] ?? '/', $query),
            $isAddress ? [] : [sprintf('%s:%d:%s', $host, $port, implode(',', $addresses))],
        ];
    }

    private function isAllowedHost(string $host): bool
    {
        if ($this->allowedHosts === []) {
            return true;
        }

        foreach ($this->allowedHosts as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || (str_starts_with($allowed, '*.') && str_ends_with($host, substr($allowed, 1)))) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function resolve(string $host): array
    {
        $addresses = gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, \DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        return $addresses;
    }

    private static function isPublic(string $address): bool
    {
        if (filter_var($address, \FILTER_VALIDATE_IP, \FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }
        $bytes = (string) inet_pton($address);

        if (\strlen($bytes) === 4) {
            return \ord($bytes[0]) < 224; // no multicast
        }

        // Only global unicast (2000::/3), without 6to4 and Teredo: those can wrap a private IPv4 address.
        return (\ord($bytes[0]) & 0xE0) === 0x20
            && !str_starts_with($bytes, "\x20\x02")
            && !str_starts_with($bytes, "\x20\x01\x00\x00");
    }

    private function error(string $url, string $reason): \RuntimeException
    {
        // The query string and user name may hold a secret.
        $name = preg_replace('#//[^/]*@#', '//', (string) strtok($url, '?'));

        return new \RuntimeException(sprintf('Could not download image %s: %s.', $name, $reason));
    }
}
