<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Model\Concerns;

use Dokicasa\Scanner\Enum\CatastoType;

/**
 * Letture comode di un'unita' immobiliare.
 *
 * @phpstan-require-extends \Dokicasa\Scanner\Model\AbstractModel
 */
trait UnitHelpers
{
    /** Fabbricati o terreni. */
    public function getCatastoType(): ?CatastoType
    {
        return CatastoType::tryFrom(strtoupper((string) $this->getCatasto()));
    }

    /** L'unita' non esiste piu' (partita "soppressa"). */
    public function isSuppressed(): bool
    {
        return strtolower((string) $this->getPartita()) === 'soppressa';
    }

    /** Foglio, particella e subalterno in una riga: "Fg. 123 Part. 45 Sub. 7". */
    public function getCadastralReference(): string
    {
        $parts = [];
        foreach (['Fg.' => $this->getFoglio(), 'Part.' => $this->getParticella(), 'Sub.' => $this->getSubalterno()] as $label => $value) {
            if ($value !== null) {
                $parts[] = "{$label} {$value}";
            }
        }

        return implode(' ', $parts);
    }

    /** Ha i proprietari (ricerca con with_owners). */
    public function hasOwners(): bool
    {
        return $this->getOwners() !== [];
    }
}
