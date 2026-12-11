<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Model\Concerns;

use Dokicasa\Scanner\Enum\AttoStage;
use Dokicasa\Scanner\Model\Atto;

/**
 * Letture comode del risultato di atto-compravenduto.
 *
 * @phpstan-require-extends \Dokicasa\Scanner\Model\AbstractModel
 */
trait AttoCompravendutoHelpers
{
    /** La ricerca e' conclusa (stage DONE): found dice se l'atto c'e'. */
    public function isDone(): bool
    {
        return $this->getStage()?->isFinal() ?? false;
    }

    /**
     * L'atto trovato: quello col PDF del risultato, altrimenti il primo degli atti del mese
     * (l'API mette prima le compravendite). null se la ricerca non ha trovato niente o gira ancora.
     */
    public function getFoundAtto(): ?Atto
    {
        $atti = $this->getAtti();
        $pdfPath = $this->getPdfPath();
        if ($pdfPath !== null) {
            foreach ($atti as $atto) {
                if ($atto->getPdfPath() === $pdfPath) {
                    return $atto;
                }
            }
        }
        if ($this->getFound() !== true) {
            return null;
        }
        $first = reset($atti);

        return $first === false ? null : $first;
    }

    /** Avanzamento da 0 a 100 sui subalterni letti (0 finche' non si conosce il totale). */
    public function getProgress(): int
    {
        if ($this->getStage() === AttoStage::Done) {
            return 100;
        }
        $total = $this->getUnitsTotal();

        return $total > 0 ? (int) min(100, floor($this->getUnitsChecked() * 100 / $total)) : 0;
    }
}
