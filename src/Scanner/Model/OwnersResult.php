<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato di intestatari-catasto.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class OwnersResult extends AbstractModel
{
    /**
     * intestatari
     *
     * @return list<Owner>
     */
    public function getIntestatari(): array
    {
        return $this->listOfModels(['intestatari'], Owner::class);
    }
}
