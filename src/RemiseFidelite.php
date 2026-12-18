<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class RemiseFidelite
{
    /**
     * Retourne le pourcentage de remise fidelite applicable au sejour.
     *
     * @param list<string> $nuits
     */
    public static function pourcentage(PDO $db, string $email, string $jour, array $nuits): int
    {
        foreach ($nuits as $nuit) {
            if (Saisons::coefficient($nuit) === 150) {
                return 0;
            }
        }

        $requete = $db->prepare(
            "SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
              AND statut = 'CONFIRMEE'
              AND depart <= :jour"
        );
        $requete->execute([
            'email' => $email,
            'jour' => $jour,
        ]);
        $sejoursTermines = (int) $requete->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }

        if ($sejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }
}
