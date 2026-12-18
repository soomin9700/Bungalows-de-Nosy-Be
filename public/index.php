<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Acompte;
use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\DemandeSejour;
use Bungalows\Disponibilite;
use Bungalows\RemiseFidelite;
use Bungalows\SejourMinimal;
use Bungalows\Tarification;
use Bungalows\RemiseLongueDuree;
use Bungalows\RemiseSejour;
use Bungalows\Saisons;
use Bungalows\TaxeSejour;
use Bungalows\PenaliteAnnulation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    
    $db = Base::ouvrir();
    $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $requete->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch() ?: null;
    $jour = jourDuFormulaire();

    $erreurs = DemandeSejour::erreurs($saisie, $bungalow, $jour);
    $nuits = [];
    if ($erreurs === []) {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $minimum = SejourMinimal::nuitsMinimum($nuits);
        if (count($nuits) < $minimum) {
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
    $remiseDuree = ['pourcentage' => 0, 'montant' => 0];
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
        $nombreNuits = count($detail);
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
    page([
        'saisie' => $saisie,
        'resultat' => $resultat,
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $dateAnnulation = jourDuFormulaire();
    $message = null;
    $resultat = null;

    if (Dates::lire($dateAnnulation) === null) {
        $message = ['type' => 'erreur', 'texte' => 'La date d’annulation est invalide.'];
    } else {
        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => (int) $id]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            $message = ['type' => 'erreur', 'texte' => 'Réservation inconnue.'];
        } elseif ($reservation['statut'] !== 'CONFIRMEE') {
            $message = ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'];
        } elseif ($dateAnnulation >= $reservation['depart']) {
            $message = ['type' => 'erreur', 'texte' => 'Le séjour est terminé; il ne peut plus être annulé.'];
        } else {
            $calcul = PenaliteAnnulation::calculer(
                (int) $reservation['net'],
                (int) $reservation['verse'],
                $reservation['arrivee'],
                $dateAnnulation
            );
            $miseAJour = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE',
                     penalite = :penalite,
                     remboursement = :remboursement,
                     annulee_le = :annulee_le
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $miseAJour->execute([
                'penalite' => $calcul['penalite'],
                'remboursement' => $calcul['remboursement'],
                'annulee_le' => $dateAnnulation,
                'id' => (int) $id,
            ]);

            if ($miseAJour->rowCount() !== 1) {
                $message = ['type' => 'erreur', 'texte' => 'La réservation a déjà été annulée.'];
            } else {
                $message = ['type' => 'ok', 'texte' => 'Réservation annulée.'];
                $resultat = [
                    'erreurs' => [],
                    'lignes' => [
                        ['Taux de pénalité', $calcul['pourcentage'] . ' %'],
                        ['Pénalité', $calcul['penalite']],
                        ['Remboursement', $calcul['remboursement']],
                        ['Reste dû', $calcul['reste_du']],
                    ],
                    'detail' => [],
                    'reservable' => false,
                ];
            }
        }
    }

    page([
        'message' => $message,
        'resultat' => $resultat,
    ]);
});

Flight::start();