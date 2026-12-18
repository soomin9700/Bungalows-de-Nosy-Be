<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Tarification
{
    public static function prixNuit(int $prixBase, string $date): int
    {
        $jour = Dates::lire($date);
        if ($jour === null) {
            throw new InvalidArgumentException('La date doit être au format AAAA-MM-JJ.');
        }

        $jourSemaine = (int) $jour->format('N');
        $coefficientWeekend = $jourSemaine === 5 || $jourSemaine === 6 ? 120 : 100;
        $pourcentage = Saisons::coefficient($date) * $coefficientWeekend;

        return (int) round(
            $prixBase * $pourcentage / 10000,
            0,
            PHP_ROUND_HALF_UP
        );
    }
}
