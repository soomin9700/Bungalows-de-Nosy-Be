<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class TaxeSejour
{
    private const MONTANT_PAR_ADULTE_PAR_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;

    public static function calculer(int $adultes, int $nombreNuits): int
    {
        if ($adultes < 0 || $nombreNuits < 0) {
            throw new InvalidArgumentException('Le nombre d’adultes et de nuits ne peut pas être négatif.');
        }

        $nuitsTaxees = min($nombreNuits, self::NUITS_TAXEES_MAX);
        return $adultes * $nuitsTaxees * self::MONTANT_PAR_ADULTE_PAR_NUIT;
    }
}
