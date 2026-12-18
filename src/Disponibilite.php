<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationIgnoree = null
    ): bool {
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM (
                SELECT r.id
                FROM reservation r
                WHERE r.id_bungalow = :id_reservation
                  AND r.statut = 'CONFIRMEE'
                  AND r.arrivee < :depart_reservation
                  AND r.depart > :arrivee_reservation
                  AND (:ignorer_aucune = 1 OR r.id <> :id_a_ignorer)
                UNION ALL
                SELECT f.id
                FROM fermeture f
                WHERE f.id_bungalow = :id_fermeture
                  AND f.debut < :depart_fermeture
                  AND f.fin > :arrivee_fermeture
            ) AS conflits"
        );
        $requete->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer_aucune' => $reservationIgnoree === null ? 1 : 0,
            'id_a_ignorer' => $reservationIgnoree ?? 0,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }
}
