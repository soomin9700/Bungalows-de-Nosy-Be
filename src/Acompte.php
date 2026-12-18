<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Acompte
{
    private const JOURS_PAIEMENT_TOTAL = 7;
    private const POURCENTAGE = 30;
    private const ARRONDI_A = 1000;

    public static function calculer(int $net, int $joursAvantArrivee): int
    {
        if ($net < 0 || $joursAvantArrivee < 0) {
            throw new InvalidArgumentException('Le net et le nombre de jours avant l’arrivée ne peuvent pas être négatifs.');
        }

        if ($joursAvantArrivee < self::JOURS_PAIEMENT_TOTAL) {
            return $net;
        }

        $denominateur = 100 * self::ARRONDI_A;
        $acompte = intdiv(
            $net * self::POURCENTAGE + $denominateur - 1,
            $denominateur
        ) * self::ARRONDI_A;

        return min($net, $acompte);
    }
}
