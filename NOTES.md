# Notes du binome

**Binome :** RAKOTONDRABEARISON Tendry Mbola Nekena (A) et ANDRIAMANAMPISOA Miantsa Sarindra (B), a completer
**Groupe / classe :** B - P18

## Repartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilite (R2) |
| 2 | Saisons, week-end et duree minimum (R5 a R7) | Remises, taxe et acompte (R8 a R12) |
| 3 | Annulation (R13, R14) | Reservation sure (R9, R15) |

## Architecture choisie

| Classe | Ce qu'elle fait |
|---|---|
| `Bungalows\Base` | Ouvre la base SQLite. Elle peut aussi preparer une base en memoire pour les tests. |
| `Bungalows\CalculDevis` | Refait les controles et calcule le devis pour une demande, reutilise par les routes devis et reservation. |
| `Bungalows\Dates` | Aide a lire les dates et a faire la liste des nuits. |
| `Bungalows\DemandeSejour` | Verifie les dates, les adultes, les enfants et la capacite (R1, R3, R4). |
| `Bungalows\Disponibilite` | Verifie en SQL si une reservation confirmee ou une fermeture bloque les dates (R2). |
| `Bungalows\Saisons` | Retourne le coefficient applicable selon la saison de chaque nuit (R5). |
| `Bungalows\Tarification` | Calcule le prix de chaque nuit avec saison et majoration du week-end (R5, R6). |
| `Bungalows\Saisons` | Calcule le coefficient de saison et le prix de chaque nuit (R5). |
| `Bungalows\RemiseLongueDuree` | Calcule la remise selon le nombre de nuits (R8). |
| `Bungalows\RemiseFidelite` | Calcule le pourcentage de fidelite selon les sejours termines et la saison du sejour demande (R9). |
| `Bungalows\RemiseSejour` | Choisit une seule remise et calcule le net (R10). |
| `Bungalows\TaxeSejour` | Calcule la taxe des adultes sur un maximum de 7 nuits (R11). |
| `Bungalows\Acompte` | Calcule le montant à verser en ligne selon le net et le délai avant l'arrivée (R12). |
| `Bungalows\SejourMinimal` | Determine la duree minimale selon les nuits de fete et la haute saison (R7). |
| `Bungalows\PenaliteAnnulation` | Choisit le palier defini dans sa fonction de configuration et calcule les montants associes (R13, R14). |
| `Bungalows\Reservation` | Recalcule le devis, verifie la disponibilite et enregistre la reservation dans une transaction `BEGIN IMMEDIATE` (R15). |

## Cas limites

| N° | Regle | Exemple | Decision | Comment on a verifie |
|---|---|---|---|---|
| 1 | R2 | Une reservation Ylang va du 10 au 14 janvier. La demande va du 13 au 15 janvier. | Refuser, car il y a une nuit en commun. | Test de `Disponibilite` avec une base en memoire : conflit trouve. |
| 2 | R2 | Une reservation finit le 16 janvier et la nouvelle demande commence le 16 janvier. | Accepter si rien d'autre ne bloque. Le jour du depart n'est pas une nuit. | Test de `Disponibilite` avec une base en memoire : libre. |
| 3 | R2 | Vanille est ferme du 1er au 8 mars. Demande du 2 au 4 mars. | Refuser, les dates sont dans la fermeture. | Test avec une base en memoire : fermeture trouvee. |
| 4 | R2 | Demande du 27 fevrier au 1er mars, juste avant la fermeture. | Accepter, car le 1er mars est le jour du depart. | Test avec une base en memoire : libre. |
| 5 | R2 | Demande du 8 au 10 mars, jour de la reouverture. | Accepter, car le 8 mars n'est plus dans la fermeture. | Test avec une base en memoire : libre. |
| 6 | R2 | Une reservation avec le statut `ANNULEE` a les memes dates que la demande. | Accepter, une reservation annulee ne bloque pas. | Test avec une base en memoire : libre. |
| 7 | R2 | On ignore une reservation pendant le controle de ses dates. Une autre reservation peut aussi etre presente. | Ignorer seulement la reservation demandee. L'autre doit encore bloquer si elle chevauche. | Test avec une base en memoire : exclusion testee avec et sans autre conflit. |
| 8 | R1 | Arrivee le 30 fevrier, arrivee dans le passe, ou depart le meme jour que l'arrivee. | Refuser une date impossible, une arrivee passee ou un depart qui n'est pas apres l'arrivee. Une arrivee a la date du jour est acceptee. | Tests de `DemandeSejour` avec le 30 fevrier, une arrivee passee et un sejour commencant le jour meme. |
| 9 | R3 | Vanille a 4 places : 2 adultes et 4 enfants, puis 2 adultes et 5 enfants. | Accepter le premier cas (2 + ceil(4/2) = 4 places) et refuser le second (2 + ceil(5/2) = 5 places). | Tests de `DemandeSejour` aux deux limites de capacite. |
| 10 | R4 | Sejour de 30 nuits puis sejour de 31 nuits; demande avec 0 adulte. | Accepter la limite de 30 nuits, refuser 31 nuits et refuser toute demande sans adulte. | Tests de `DemandeSejour` pour les deux durees et l'absence d'adulte. |
| 11 | R5 | Nuits du 5 et 6 janvier, du 14 et 15 juillet, et du 30 novembre et 1er decembre. | Appliquer respectivement les coefficients 150 %, 100 %, 120 %, 150 %, 120 % et 100 %. | Tests de `Saisons::coefficient` sur les bornes des saisons. |
| 12 | R6 | Nuits du jeudi 15, vendredi 16, samedi 17 et dimanche 18 juillet 2027. | Sur une base de 120 000 Ar, calculer 180 000 Ar jeudi, 216 000 Ar vendredi et samedi, puis 180 000 Ar dimanche. Le dimanche ne recoit pas la majoration week-end. | Tests de `Tarification::prixNuit` sur les jours de semaine, le dimanche et l'arrondi au ariary entier. |
| 12 | R8 | Sejours de 6, 7, 13 et 14 nuits. | Aucune remise a 6 nuits, 10 % de 7 a 13 nuits et 15 % a partir de 14 nuits. | A tester avec `RemiseLongueDuree::calculer`; verifier aussi l'arrondi sur un sous-total de 1 005 Ar a 10 % (remise de 101 Ar). |
| 13 | R7 | Sejour du 31 decembre au 2 janvier, ou sejour du 15 au 17 juillet. | Exiger respectivement 5 nuits pour la periode de fete et 3 nuits pour la haute saison. Hors haute saison, le minimum est 1 nuit. | Tests de `SejourMinimal::nuitsMinimum` avec ces periodes et une nuit de basse saison. |
| 14 | R9 | Client avec 2 ou 5 sejours termines, courriel en majuscules avec espaces, sejour futur ou annule, ou nuit de haute saison. | Donner 5 % a partir de 2 sejours et 8 % a partir de 5. Ignorer les sejours futurs et annules, et ne pas donner la remise si une nuit demandee est en haute saison. | Tests de `RemiseFidelite::pourcentage` sur une base en memoire : Rakoto 5 %, Faly 8 %, variations de courriel, sejours non termines et haute saison. |
| 15 | R10 | Faly a 7 nuits : duree 10 %, fidelite 8 %. Faly a 5 nuits : duree 0 %, fidelite 8 %. | Garder seulement la duree dans le premier cas et la fidelite dans le second. En cas d'egalite, garder la duree. | Tests de `RemiseSejour::choisir` pour C, D, D2, aucune remise, l'egalite et l'arrondi : reussis. Apres la correction de R6, le devis HTTP C donne le sous-total attendu de 1 332 000 Ar; le test HTTP D donne aussi les valeurs attendues. |
| 16 | R11 | 2 adultes pendant 3 nuits, puis 14 nuits (exemple F). | Taxer les 3 nuits (12 000 Ar) puis au plus 7 nuits (28 000 Ar). Les enfants ne sont pas transmis au calcul et ne paient pas cette taxe. | Tests de `TaxeSejour::calculer` pour 3, 7 et plus de 7 nuits reussis. Devis HTTP de l'exemple F : sous-total 3 700 000 Ar, remise 555 000 Ar, net 3 145 000 Ar, taxe 28 000 Ar, total 3 173 000 Ar. |
| 17 | R12 | Exemples A, F et G du TP. | Acompte de 184 000 Ar pour A, 944 000 Ar pour F; dans G, l'arrivee est dans 3 jours, donc acompte egal au net de 2 340 000 Ar. | Tests HTTP des exemples A, F et G : acomptes conformes. Tests unitaires supplementaires pour le seuil de 7 jours et le plafonnement au net. |
| 18 | R13, R14 | Arrivee hors saison 7 jours plus tard; arrivee en haute saison 4 jours plus tard; arrivee deja passee. | Appliquer respectivement 30 %, 70 % et 100 % du net; calculer le remboursement et le reste dû selon le montant verse. | 9 cas executes sur `PenaliteAnnulation::calculer`, couvrant les 4 paliers des deux saisons, l'arrivee depassee et l'arrondi de 0,5 vers le haut. |
| 19 | R15 | Deux connexions controlent le meme bungalow et les memes dates avant d'inserer. | Sans verrou, les deux verifications passent et les insertions creent un doublon. Avec `BEGIN IMMEDIATE`, la seconde demande est refusee pendant la transaction; apres le commit, le controle de disponibilite la refuse aussi. | `php concurrence.php` montre les deux cas. Test de `Reservation::reserver` : insertion valide, doublon refuse et rollback sur exception. |

## Table pour les annulations

| Jours avant l'arrivee | Hors haute saison (`haute_saison = 0`) | Haute saison (`haute_saison = 1`) |
|---|---|---|
| 14 jours ou plus | 14 jours ou plus : 0 % | 28 jours ou plus : 0 % |
| De 7 a 13 jours | 7 a 13 jours : 30 % | De 14 a 27 jours : 30 % |
| De 2 a 6 jours | De 2 a 6 jours : 70 % | De 4 a 13 jours : 70 % |
| 0 ou 1 jour, ou arrivee deja passee | 0 ou 1 jour, ou arrivee deja passee : 100 % | 0 a 3 jours, ou arrivee deja passee : 100 % |

Les paliers des deux saisons sont regroupes dans la fonction `paliers` de `PenaliteAnnulation`; les seuils se modifient dans cette fonction.

## Reponses aux questions

1. Il y a un chevauchement si `debut existant < depart demande` et `fin existante > arrivee demandee`. Par exemple, du 10 au 14 et du 14 au 16 janvier ne se chevauchent pas. Mais du 10 au 14 et du 13 au 15 se chevauchent.
2. Dans un hotel, un client peut partir le matin et un autre arriver le meme jour plus tard. Le personnel nettoie la chambre entre les deux. Ils ne dorment pas dans le bungalow la meme nuit.
3. Dans l'exemple C, la remise fidelite peut s'appliquer, mais la remise longue duree est plus forte : 10 % au lieu de 8 %. On garde seulement la plus forte. Dans E, la remise fidelite ne s'applique pas du tout, car le sejour contient une nuit de haute saison.
4. La taxe compte seulement les 7 premieres nuits. Il y a 2 adultes : 2 adultes x 2 000 Ar x 7 nuits = 28 000 Ar.
5. Pour une arrivee le 14 juillet, on n'est pas encore en haute saison. Une annulation 13 jours avant donne 30 %. Pour une arrivee le 15 juillet, c'est la haute saison et les seuils sont doubles : 13 jours avant donne 70 %. C'est la nuit d'arrivee qui compte.
6. Si on efface la reservation, la gerante perd son historique. Elle ne voit plus la date et le statut de l'annulation, ni les montants verses et rembourses. Il faut garder la ligne et changer le statut en `ANNULEE`.
7. Sans verrou, A verifie que le bungalow est libre. B fait la meme verification avant que A ajoute sa reservation. A ajoute sa reservation, puis B ajoute aussi la sienne. Avec `BEGIN IMMEDIATE`, la premiere transaction prend le verrou avant la verification. La deuxieme ne peut donc pas faire son controle en meme temps ; elle doit ensuite voir le conflit ou gerer une erreur de verrou.

### Question bonus

Le declencheur SQL ajoute une protection si quelqu'un ajoute une reservation directement dans la base. Mais il ne remplace pas la transaction de l'application. `BEGIN IMMEDIATE` aide a faire la verification et l'ajout ensemble, sans qu'une autre reservation passe entre les deux. Les deux protections servent a des choses proches mais differentes.

## Bogue qui nous a appris quelque chose

- **Le probleme :** une demande libre affiche le bouton pour reserver alors que la route `/reserver` n'est pas encore ajoutee.
- **Pourquoi :** la variable `reservable` passe a `true` apres les controles, meme si le devis et la reservation ne sont pas encore faits.
- **Ce qu'on doit faire :** afficher le bouton seulement quand le devis et la route de reservation sont prets.
- **Comment verifier :** envoyer une demande libre avant d'ajouter la route, puis verifier que le bouton ne s'affiche plus apres la correction.
