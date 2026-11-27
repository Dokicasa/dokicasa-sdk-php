<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * 403 PARTNER_PRICING_REQUIRED: il partner non ha un listino per questo tipo di ricerca.
 */
class PartnerPricingRequiredException extends PermissionException
{
    public function scannerType(): ?string
    {
        $value = is_array($this->body) ? ($this->body['scanner_type'] ?? null) : null;

        return is_string($value) ? $value : null;
    }
}
