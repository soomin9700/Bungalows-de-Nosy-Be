<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Saisons
{
    public static function coefficient(string $date): int
    {
        $jour = Dates::lire($date);
        if ($jour === null) {
            throw new InvalidArgumentException('La date doit être au format AAAA-MM-JJ.');
        }

        $moisJour = $jour->format('m-d');
        if (($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05') {
            return 150;
        }

        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public static function prixNuit(int $prixBase, string $date): int
    {
        return (int) round(
            $prixBase * self::coefficient($date) / 100,
            0,
            PHP_ROUND_HALF_UP
        );
    }
}
