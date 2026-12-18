# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RAKOTONDRABEARISON Tendry Mbola Nekena
**Numéro étudiant :** ETU003942
**Binôme avec :**  ANDRIAMANAMPISOA Miantsa Sarindra(ETU003947)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h46 | 1 | Validation des dates (R1) | `e3d19b0` | Départ = arrivée : refus | `2027-2-5` acceptée à tort, lecture stricte du format |
| 2 | 18/12 11h59 | 1 | Contrôle de capacité et d'adulte (R3, R4) | `3bbfe9f` | Vanille 2 / 5 enfants : refus | Arrondi supérieur oublié au premier essai |
| 3 | 18/12 12h05 | 1 | Route `POST /devis`, affichage des refus | `2a6b9c0` | 15 essais du niveau 1 | Tous réussis sauf la date invalide, testée avec `curl` |
| 4 | 18/12 13:53 | 2 | Saison de chaque nuit (R5) | `07f3ab0` | 1er mai, 14 juillet, 15 décembre | Haute saison de fin d'année : `ou`, pas `et` |
| 5 | 18/12 14:12 | 2 | Prix d'une nuit, week-end, arrondi entier (R6) | `136753a` | Vanille vendredi 5 février : 216 000 | Calcul en entiers, plus de `float` |
| 6 | 18/12 14h23 | 2 | Durée minimale de séjour selon les saisons (R7) | `174594e` | Période du 31/12 au 02/01 : minimum de 5 nuits; haute saison du 15 au 17 juillet : 3 nuits; basse saison : 1 nuit | Le minimum est déterminé à partir des nuits du séjour. |
| 7 | 18/12 16h22 | 3 | Annulation et calcul des pénalités selon R13 et R14 | `c8ce07e` | 9 cas sur `PenaliteAnnulation::calculer` : quatre paliers des deux saisons, arrivée dépassée et arrondi de 0,5 | Les seuils sont doublés en haute saison selon la nuit d'arrivée; pénalité calculée sur le net, avec remboursement et reste dû. |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 | | |
| 3 | | |
