<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

final class Disponibilite
{
    public static function estDisponible( PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $idReservationIgnoree = null ): ?bool {
        $exclusion = '';
        $parametres = [
            'id_bungalow' => $idBungalow,
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ];

        if ($idReservationIgnoree !== null) {
            $exclusion = ' AND r.id <> :id_reservation_ignoree';
            $parametres['id_reservation_ignoree'] = $idReservationIgnoree;
        }

        $sql = '
            SELECT
                (SELECT COUNT(*) FROM bungalow WHERE id = :id_bungalow) AS bungalow_existe,
                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT r.id
                        FROM reservation r
                        WHERE r.id_bungalow = :id_reservation
                        AND r.statut = \'CONFIRMEE\'
                        AND r.arrivee < :depart_reservation
                        AND r.depart > :arrivee_reservation'
                        . $exclusion . '

                        UNION ALL

                        SELECT f.id
                        FROM fermeture f
                        WHERE f.id_bungalow = :id_fermeture
                        AND f.debut < :depart_fermeture
                        AND f.fin > :arrivee_fermeture
                    ) AS periodes_en_conflit
                ) AS nombre_conflits
        ';

        $requete = $db->prepare($sql);
        $requete->execute($parametres);
        $resultat = $requete->fetch(PDO::FETCH_ASSOC);

        if ($resultat === false) {
            throw new RuntimeException('Impossible de vérifier la disponibilité.');
        }

        if ((int) $resultat['bungalow_existe'] === 0) {
            return null;
        }

        return (int) $resultat['nombre_conflits'] === 0;
    }
}
