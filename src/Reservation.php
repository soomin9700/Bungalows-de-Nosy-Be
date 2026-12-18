<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;
use Throwable;

final class Reservation
{
    public static function reserver(PDO $db, array $saisie, string $jour): array
    {
        $transactionOuverte = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $devis = CalculDevis::calculer($db, $saisie, $jour);
            if ($devis['erreurs'] !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;

                return [
                    'erreurs' => $devis['erreurs'],
                    'devis' => $devis,
                    'id' => null,
                ];
            }

            $requete = $db->prepare(
                'INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                    net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                    :net, :taxe, :verse, :cree_le
                )'
            );
            $requete->execute([
                'id_bungalow' => $saisie['id_bungalow'],
                'nom_client' => $saisie['nom_client'],
                'email' => $saisie['email'],
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
                'enfants' => $saisie['enfants'],
                'net' => $devis['remise']['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $transactionOuverte = false;

            return [
                'erreurs' => [],
                'devis' => $devis,
                'id' => $id,
            ];
        } catch (PDOException $exception) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }

            if (self::estVerrouillee($exception)) {
                return [
                    'erreurs' => ['Une réservation est en cours. Veuillez réessayer.'],
                    'devis' => null,
                    'id' => null,
                ];
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }

            throw $exception;
        }
    }

    private static function estVerrouillee(PDOException $exception): bool
    {
        return \in_array((int) ($exception->errorInfo[1] ?? 0), [5, 6], true);
    }
}
