<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato di search-fiscal-code.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class PeopleResult extends AbstractModel
{
    /**
     * anagrafiche
     *
     * @return list<Person>
     */
    public function getAnagrafiche(): array
    {
        return $this->listOfModels(['anagrafiche'], Person::class);
    }
}
