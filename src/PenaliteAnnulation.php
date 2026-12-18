<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use UnexpectedValueException;

final class PenaliteAnnulation
{
    public static function calculer(
        int $net,
        int $verse,
        string $arrivee,
        string $dateAnnulation
    ): array {
        if (Dates::lire($arrivee) === null || Dates::lire($dateAnnulation) === null) {
            throw new InvalidArgumentException('Les dates doivent être valides au format AAAA-MM-JJ.');
        }

        $hauteSaison = Saisons::coefficient($arrivee) === 150;
        $joursAvantArrivee = Dates::ecartJours($dateAnnulation, $arrivee);
        foreach (self::paliers($hauteSaison) as [$joursMin, $joursMax, $taux]) {
            if ($joursAvantArrivee >= $joursMin
                && ($joursMax === null || $joursAvantArrivee <= $joursMax)) {
                $pourcentage = $taux;
                break;
            }
        }

        if (!isset($pourcentage)) {
            throw new UnexpectedValueException('Aucun palier de pénalité ne correspond au délai.');
        }
        $penalite = (int) round($net * $pourcentage / 100, 0, PHP_ROUND_HALF_UP);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    private static function paliers(bool $hauteSaison): array
    {
        if ($hauteSaison) {
            return [
                [-4000000, 3, 100],
                [4, 13, 70],
                [14, 27, 30],
                [28, null, 0],
            ];
        }

        return [
            [-4000000, 1, 100],
            [2, 6, 70],
            [7, 13, 30],
            [14, null, 0],
        ];
    }
}
