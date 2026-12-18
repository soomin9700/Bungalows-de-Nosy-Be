# Journal de bord individuel (exemple rempli)

**Nom et prénom :** ANDRIAMANAMPISOA Miantsa Sarindra
**Numéro étudiant :** ETU3947
**Binôme avec :** RAKOTONDRABEARISON Tendry Mbola Nekena (ETU3942)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h40 | 1 | Condition de chevauchement entre deux périodes (R2) | `4e1f9a2` | Tableau à la main : 4 cas sur 4 | Dessin de deux segments en tete avant de coder |
| 2 | 18/12 13h14 | 1 | Requête SQL de disponibilité, réservations confirmées | `58eaf89` | Ylang 13 → 15 janvier : refus | |
| 3 | 18/12 13h26 | 1 | Fermetures dans la disponibilité | `58eaf89` | Vanille 8 → 10 mars : accepté | |
| 4 | 18/12 14h11 | 2 | Remise de longue durée et affichage dans le devis (R8) | `8d9c155` | 6 nuits : aucune remise ; 7 et 13 nuits : 10 % ; 14 nuits : 15 % ; arrondi de 1 005 Ar à 10 % : 101 Ar | La remise dépend du nombre total de nuits. |
| 5 | 18/12 14h41 | 2 | Calcul du pourcentage de fidélité (R9) | `c5f4516` | Rakoto (2 terminés) : 5 % ; Faly (5) : 8 % ; courriel avec majuscules et espaces : 5 % ; `mixed` (1 terminé + 1 futur) : 0 % ; `cancelled` (2 annulés) : 0 % ; départ le 18/12/2026 : compté ; Faly avec nuit du 15/07/2027 : 0 % | Tests de la méthode sur base mémoire ; intégré au devis avec R10 |
| 6 | 18/12 15h02 | 2 | Choix d'une seule remise (R10) | `50462a4` | Exemples A, C, D et D2 : A aucune ; C garde la durée 10 % plutôt que fidélité 8 % ; D fidélité 8 % ; D2 fidélité 5 %. Les tests de sélection passent. En HTTP, D donne les valeurs attendues ; après la correction de R6, C donne le sous-total attendu de 1 332 000 Ar. | Une seule remise est appliquée : la plus forte, avec priorité à la durée en cas d'égalité. |
| 7 | 18/12 15h24 | 2 | Calcul et ajout de la taxe de séjour au devis (R11) | `2281bcb`, `0500bc6` | Exemples A, D et F : taxe calculée à 12 000 Ar, 30 000 Ar et 28 000 Ar. Devis HTTP de l'exemple F : sous-total 3 700 000 Ar, remise 555 000 Ar, net 3 145 000 Ar, taxe 28 000 Ar, total 3 173 000 Ar. | La taxe concerne les adultes, au maximum les 7 premières nuits. Elle est ajoutée après la remise et payée sur place. |
| 8 | 18/12 15h33 | 2 | Calcul de l'acompte et affichage dans le devis (R12) | `5306840`, `834bff4` | Exemples A, F et G : acomptes de 184 000 Ar, 944 000 Ar et 2 340 000 Ar. Dans G, l'arrivée du 1er mars est dans 3 jours (date simulée : 26 février), donc le net entier est demandé. | L'acompte est calculé sur le net hors taxe, arrondi au millier supérieur, et plafonné au net. Les tests HTTP des trois exemples correspondent au TP. |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `91d2e6c` | Le contrôle de date mélange lecture et règle métier : séparer | `2a6b9c0` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `62af28a` |
| 2 | `niveau-2` | `38dc38e` |
| 3 | `niveau-3` | `05ec391` |
