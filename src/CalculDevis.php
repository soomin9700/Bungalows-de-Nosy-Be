<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class CalculDevis
{
    public static function calculer(PDO $db, array $saisie, string $jour): array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $saisie['id_bungalow']]);
        $bungalow = $requete->fetch() ?: null;

        $erreurs = DemandeSejour::erreurs($saisie, $bungalow, $jour);
        $nuits = [];
        if ($erreurs === []) {
            $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $minimum = SejourMinimal::nuitsMinimum($nuits);
            if (\count($nuits) < $minimum) {
                $erreurs[] = "Ce séjour doit durer au moins $minimum nuits.";
            }
            if (!Disponibilite::estDisponible(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )) {
                $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
            }
        }

        $detail = [];
        $sousTotal = 0;
        $nombreNuits = 0;
        $remiseFinale = ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0, 'net' => 0];
        $taxe = 0;
        $total = 0;
        $acompte = 0;
        if ($erreurs === []) {
            foreach ($nuits as $nuit) {
                $prix = Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
                $detail[] = [$nuit, $prix];
                $sousTotal += $prix;
            }
            $nombreNuits = \count($detail);
            $remiseDuree = RemiseLongueDuree::calculer($nombreNuits, $sousTotal);
            $pourcentageFidelite = RemiseFidelite::pourcentage(
                $db,
                $saisie['email'],
                $jour,
                $nuits
            );
            $remiseFinale = RemiseSejour::choisir(
                $sousTotal,
                $remiseDuree['pourcentage'],
                $pourcentageFidelite
            );
            $taxe = TaxeSejour::calculer($saisie['adultes'], $nombreNuits);
            $total = $remiseFinale['net'] + $taxe;
            $joursAvantArrivee = Dates::ecartJours($jour, $saisie['arrivee']);
            $acompte = Acompte::calculer($remiseFinale['net'], $joursAvantArrivee);
        }

        $resultat = [
            'erreurs' => $erreurs,
            'lignes' => $erreurs === []
                ? [
                    ['Nombre de nuits', $nombreNuits . ' nuits'],
                    ['Sous-total', $sousTotal],
                    [
                        'Remise retenue',
                        $remiseFinale['pourcentage'] > 0
                            ? $remiseFinale['type'] . ' (' . $remiseFinale['pourcentage'] . ' %)'
                            : 'Aucune',
                    ],
                    ['Montant de la remise', $remiseFinale['montant']],
                    ['Net', $remiseFinale['net']],
                    ['Taxe de séjour (payée sur place)', $taxe],
                    ['Total', $total],
                    ['Acompte à verser en ligne', $acompte],
                ]
                : [],
            'detail' => $detail,
            'reservable' => $erreurs === [],
        ];

        return [
            'bungalow' => $bungalow,
            'erreurs' => $erreurs,
            'resultat' => $resultat,
            'nombre_nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'remise' => $remiseFinale,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }
}
