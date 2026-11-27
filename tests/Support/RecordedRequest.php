<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Support;

use Psr\Http\Message\RequestInterface;

final class RecordedRequest
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly string $path,
        public readonly string $query,
        public readonly array $headers,
        public readonly string $rawBody,
        public readonly mixed $body,
    ) {
    }

    public static function from(RequestInterface $request): self
    {
        $headers = [];
        foreach (array_keys($request->getHeaders()) as $name) {
            $headers[strtolower((string) $name)] = $request->getHeaderLine((string) $name);
        }
        $raw = (string) $request->getBody();
        $body = null;
        if ($raw !== '') {
            try {
                $body = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $body = $raw;
            }
        }

        return new self(
            $request->getMethod(),
            (string) $request->getUri(),
            $request->getUri()->getPath(),
            rawurldecode($request->getUri()->getQuery()),
            $headers,
            $raw,
            $body,
        );
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function queryParam(string $name): ?string
    {
        parse_str(parse_url($this->url, PHP_URL_QUERY) ?: '', $params);
        $value = $params[$name] ?? null;

        return is_string($value) ? $value : null;
    }
}
