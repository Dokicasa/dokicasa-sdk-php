<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Risposta HTTP con esito di errore. getCode() restituisce lo stato HTTP.
 */
class ApiException extends DokicasaException
{
    /**
     * @param mixed $body corpo della risposta (JSON decodificato se possibile, altrimenti testo)
     */
    public function __construct(
        string $message,
        string $errorCode,
        public readonly int $status,
        public readonly mixed $body,
        public readonly string $method,
        public readonly string $url,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, $previous, $status);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getBody(): mixed
    {
        return $this->body;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * I messaggi per campo di un 422 in una riga: "foglio: formato non valido; comune: obbligatorio".
     * La richiesta doppia ha solo il suo messaggio.
     *
     * @param array<array-key, mixed> $obj
     */
    private static function fieldMessages(array $obj): string
    {
        $map = $obj['errors'] ?? $obj['data'] ?? null;
        if (!is_array($map)) {
            return '';
        }
        $parts = [];
        foreach ($map as $field => $messages) {
            $text = implode(' ', array_filter(is_array($messages) ? $messages : [$messages], 'is_string'));
            if ($text === '') {
                continue;
            }
            if ($field === 'duplicate') {
                return $text;
            }
            $parts[] = "{$field}: {$text}";
        }

        return implode('; ', $parts);
    }

    /**
     * Costruisce l'eccezione giusta da una risposta HTTP non riuscita
     * (stessa mappatura di errorFromResponse dell'SDK JavaScript).
     */
    public static function fromResponse(int $status, mixed $body, string $method, string $url, ?int $retryAfterSeconds = null): self
    {
        $obj = is_array($body) ? $body : [];
        $error = $obj['error'] ?? null;
        $code = is_string($error) && $error !== '' ? $error : 'HTTP_' . $status;

        $message = null;
        if (isset($obj['message']) && is_string($obj['message']) && $obj['message'] !== '') {
            $message = $obj['message'];
        } elseif (is_string($error) && $error !== '') {
            $message = $error;
        } elseif (($fields = self::fieldMessages($obj)) !== '') {
            // 422 della validazione: {"data": {"foglio": ["..."]}} -> "foglio: ..."
            $message = $fields;
        } elseif (is_string($body) && $body !== '') {
            $message = mb_substr($body, 0, 300);
        } else {
            $message = sprintf('Richiesta %s %s fallita con stato %d', $method, $url, $status);
        }

        return match (true) {
            $code === 'AMOUNT_NOT_ENOUGH' => new InsufficientFundsException($message, $code, $status, $body, $method, $url),
            $code === 'PENDING_CENSIMENTO' => new CensusInProgressException($message, $code, $status, $body, $method, $url),
            $code === 'PARTNER_PRICING_REQUIRED' => new PartnerPricingRequiredException($message, $code, $status, $body, $method, $url),
            in_array($code, ['SISTER_FORCE_BLOCK', 'SISTER_PROBLEM', 'SEARCH_FAILED'], true) || $status === 503
                => new ServiceUnavailableException($message, $code, $status, $body, $method, $url),
            $status === 401 => new AuthenticationException($message, $code, $status, $body, $method, $url),
            $status === 403 => new PermissionException($message, $code, $status, $body, $method, $url),
            $status === 404 => new NotFoundException($message, $code, $status, $body, $method, $url),
            // il 500 "Tax Data not valid" e' un codice fiscale / partita IVA non valido
            $code === 'Tax Data not valid' => new ValidationException(
                $message,
                'INVALID_TAX_CODE',
                $status,
                ['errors' => ['tax_code' => ['Codice fiscale o partita IVA non valido']]],
                $method,
                $url,
            ),
            $status === 422 => new ValidationException($message, $code, $status, $body, $method, $url),
            $status === 429 => new RateLimitException($message, $code, $status, $body, $method, $url, $retryAfterSeconds),
            $status >= 500 => new ServerException($message, $code, $status, $body, $method, $url),
            default => new self($message, $code, $status, $body, $method, $url),
        };
    }
}
