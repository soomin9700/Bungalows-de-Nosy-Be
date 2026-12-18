<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class RemiseLongueDuree
{
    /**
     * @return array{pourcentage: int, montant: int}
     */
    public static function calculer(int $nombreNuits, int $sousTotal): array
    {
        if ($nombreNuits < 0 || $sousTotal < 0) {
            throw new InvalidArgumentException('Le nombre de nuits et le sous-total ne peuvent pas être négatifs.');
        }

        if ($nombreNuits >= 14) {
            $pourcentage = 15;
        } elseif ($nombreNuits >= 7) {
            $pourcentage = 10;
        } else {
            $pourcentage = 0;
        }

        return [
            'pourcentage' => $pourcentage,
            'montant' => intdiv($sousTotal * $pourcentage + 50, 100),
        ];
    }
}
