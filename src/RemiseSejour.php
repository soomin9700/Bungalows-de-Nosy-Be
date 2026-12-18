<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class RemiseSejour
{
    /**
     * @return array{type: string, pourcentage: int, montant: int, net: int}
     */
    public static function choisir(int $sousTotal, int $pourcentageDuree, int $pourcentageFidelite): array
    {
        if ($sousTotal < 0 || $pourcentageDuree < 0 || $pourcentageDuree > 100 || $pourcentageFidelite < 0 || $pourcentageFidelite > 100) { 
            throw new InvalidArgumentException('Le sous-total et les pourcentages doivent être positifs et valides.');
        }

        if ($pourcentageDuree >= $pourcentageFidelite) {
            $pourcentage = $pourcentageDuree;
            $type = $pourcentage > 0 ? 'longue durée' : 'aucune';
        } else {
            $pourcentage = $pourcentageFidelite;
            $type = 'fidélité';
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
            'net' => $sousTotal - $montant,
        ];
    }
}
