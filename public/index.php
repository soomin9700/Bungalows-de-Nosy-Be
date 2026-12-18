<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculDevis;
use Bungalows\Dates;
use Bungalows\PenaliteAnnulation;
use Bungalows\Reservation;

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
    $jour = jourDuFormulaire();
    $devis = CalculDevis::calculer($db, $saisie, $jour);
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $devis['resultat'],
        'message' => $devis['erreurs'] === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $reservation = Reservation::reserver(Base::ouvrir(), $saisie, $jour);

    if ($reservation['erreurs'] !== []) {
        $devis = $reservation['devis'];
        $resultat = $devis['resultat'] ?? [
            'erreurs' => $reservation['erreurs'],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ];
        $resultat['reservable'] = false;
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => $resultat,
        ]);
        return;
    }

    $montantVerse = number_format($reservation['devis']['acompte'], 0, ',', ' ');
    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => "Réservation n° {$reservation['id']} confirmée. Acompte de {$montantVerse} Ar enregistré comme versé.",
        ],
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