<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Support;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Client PSR-18 finto: ogni richiesta passa dall'handler e resta registrata in $calls.
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var list<RecordedRequest> */
    public array $calls = [];

    /** @var \Closure(RecordedRequest): ResponseInterface */
    private \Closure $handler;

    /**
     * @param callable(RecordedRequest): ResponseInterface $handler
     */
    public function __construct(callable $handler)
    {
        $this->handler = \Closure::fromCallable($handler);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $recorded = RecordedRequest::from($request);
        $this->calls[] = $recorded;

        return ($this->handler)($recorded);
    }

    public function last(): RecordedRequest
    {
        $last = end($this->calls);
        if ($last === false) {
            throw new \LogicException('Nessuna chiamata');
        }

        return $last;
    }

    public function call(int $index): RecordedRequest
    {
        return $this->calls[$index] ?? throw new \LogicException("Chiamata {$index} assente");
    }

    /**
     * @return list<RecordedRequest>
     */
    public function byMethod(string $method): array
    {
        return array_values(array_filter($this->calls, static fn (RecordedRequest $c): bool => $c->method === $method));
    }
}
