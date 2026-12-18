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

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 | ``| |
| 3 | | |
