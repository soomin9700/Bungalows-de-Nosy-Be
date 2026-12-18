<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class SejourMinimal
{
    public static function nuitsMinimum(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            $date = Dates::lire($nuit);
            if ($date === null) {
                throw new InvalidArgumentException('Chaque nuit doit être une date valide au format AAAA-MM-JJ.');
            }

            $moisJour = $date->format('m-d');
            if (($moisJour >= '12-24' && $moisJour <= '12-31') || $moisJour === '01-01') {
                return 5;
            }
            if (Saisons::coefficient($nuit) === 150) {
                $minimum = 3;
            }
        }

        return $minimum;
    }
}
