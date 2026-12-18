<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\CalculDevis;
use Bungalows\Reservation;

function insererSansVerrou(PDO $db, array $saisie, array $devis, string $jour): void
{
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
}

function verifierDevisValide(array $devis): void
{
    if ($devis['erreurs'] !== []) {
        throw new RuntimeException('Le jeu de concurrence doit commencer avec une demande valide.');
    }
}

$fichier = tempnam(sys_get_temp_dir(), 'bungalows-r15-');
if ($fichier === false) {
    throw new RuntimeException('Impossible de créer la base temporaire.');
}

$premiere = null;
$seconde = null;
$transactionOuverte = false;

try {
    $premiere = new PDO('sqlite:' . $fichier);
    $seconde = new PDO('sqlite:' . $fichier);
    foreach ([$premiere, $seconde] as $db) {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
    }
    $seconde->exec('PRAGMA busy_timeout = 0');

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Impossible de lire schema.sql.');
    }
    $premiere->exec($schema);
    $premiere->exec(
        "INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 120000)"
    );

    $jour = '2026-12-18';
    $sansVerrou1 = [
        'id_bungalow' => 1,
        'nom_client' => 'Client 1 sans verrou',
        'email' => 'client1@example.test',
        'arrivee' => '2027-02-01',
        'depart' => '2027-02-03',
        'adultes' => 2,
        'enfants' => 0,
    ];
    $sansVerrou2 = array_merge($sansVerrou1, [
        'nom_client' => 'Client 2 sans verrou',
        'email' => 'client2@example.test',
    ]);
    $devis1 = CalculDevis::calculer($premiere, $sansVerrou1, $jour);
    $devis2 = CalculDevis::calculer($seconde, $sansVerrou2, $jour);
    verifierDevisValide($devis1);
    verifierDevisValide($devis2);
    insererSansVerrou($premiere, $sansVerrou1, $devis1, $jour);
    insererSansVerrou($seconde, $sansVerrou2, $devis2, $jour);

    $nombreSansVerrou = (int) $premiere->query(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = 1 AND arrivee = '2027-02-01' AND depart = '2027-02-03'"
    )->fetchColumn();
    if ($nombreSansVerrou !== 2) {
        throw new RuntimeException('Le cas sans verrou n’a pas produit deux réservations.');
    }
    echo "Sans verrou : les deux contrôles passent avant les insertions, puis deux réservations identiques sont enregistrées.\n";

    $avecVerrou1 = array_merge($sansVerrou1, [
        'nom_client' => 'Client 1 avec verrou',
        'email' => 'client3@example.test',
        'arrivee' => '2027-02-05',
        'depart' => '2027-02-07',
    ]);
    $avecVerrou2 = array_merge($avecVerrou1, [
        'nom_client' => 'Client 2 avec verrou',
        'email' => 'client4@example.test',
    ]);

    $premiere->exec('BEGIN IMMEDIATE');
    $transactionOuverte = true;
    $devisVerrouille = CalculDevis::calculer($premiere, $avecVerrou1, $jour);
    verifierDevisValide($devisVerrouille);

    $refusPendantTransaction = Reservation::reserver($seconde, $avecVerrou2, $jour);
    if ($refusPendantTransaction['erreurs'] === []) {
        throw new RuntimeException('La seconde demande aurait dû être refusée pendant le verrou.');
    }
    echo "Avec BEGIN IMMEDIATE : la seconde demande est refusée pendant la transaction active.\n";

    insererSansVerrou($premiere, $avecVerrou1, $devisVerrouille, $jour);
    $premiere->exec('COMMIT');
    $transactionOuverte = false;

    $refusApresCommit = Reservation::reserver($seconde, $avecVerrou2, $jour);
    if ($refusApresCommit['erreurs'] === []) {
        throw new RuntimeException('La seconde demande aurait dû être refusée après le commit.');
    }
    echo "Après le commit : le contrôle de disponibilité de la méthode de réservation refuse le doublon.\n";
} finally {
    if ($transactionOuverte && $premiere instanceof PDO) {
        $premiere->exec('ROLLBACK');
    }
    $premiere = null;
    $seconde = null;
    foreach ([$fichier, $fichier . '-journal', $fichier . '-wal', $fichier . '-shm'] as $chemin) {
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}
