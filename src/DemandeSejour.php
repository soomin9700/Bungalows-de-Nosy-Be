<?php
declare(strict_types=1);

namespace Bungalows;

final class DemandeSejour
{
    public static function erreurs(array $saisie, ?array $bungalow, string $jour): array
    {
        $arrivee = Dates::lire($saisie['arrivee']);
        $depart = Dates::lire($saisie['depart']);
        $dateDuJour = Dates::lire($jour);

        if ($arrivee === null || $depart === null || $dateDuJour === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $erreurs = [];
        if ($arrivee < $dateDuJour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } elseif ($arrivee->diff($depart)->days > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        $adultes = $saisie['adultes'];
        $enfants = $saisie['enfants'];
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }
        if ($bungalow === null) {
            $erreurs[] = "Le bungalow sélectionné n'existe pas.";
        } elseif ($adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return $erreurs;
    }
}
