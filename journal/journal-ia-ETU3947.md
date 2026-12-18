# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAMANAMPISOA Miantsa Sarindra
**Numéro étudiant :** ETU3947
**Binôme avec :** RAKOTONDRABEARISON Tendry Mbola Nekena (ETU3942)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12 12h04–13h02 | ChatGPT, modèle non précisé | Comprendre R2 et organiser les cas de disponibilité à noter dans `NOTES.md`. | Explication et proposition de code gardées comme point de départ, puis relues. | J'ai demandé à limiter les changements à R2, puis des explications plus simples pour les notes; j'ai vérifié les bornes arrivée incluse, départ exclu. | Cas de chevauchement, arrivée le jour du départ précédent, fermeture et réservation annulée. | `6a9a478`, `e21253f`, `f6cf663`, `be7747a` |
| 2 | 18/12 14h11–15h02 | ChatGPT, modèle non précisé | M'aider à avancer étape par étape sur les remises R8, R9 et leur choix en R10. | Les explications et propositions de code ont été utilisées puis vérifiées; R10 applique une seule remise et privilégie la durée en cas d'égalité. | J'ai demandé des explications sur les seuils et sur le non-cumul, puis comparé les résultats aux exemples du TP. | R8 : 6, 7, 13 et 14 nuits, avec arrondi; R9 : Rakoto et Faly; R10 : exemples A, C, D et D2, égalité et arrondi. | `8d9c155`, `c5f4516`, `a6408ba`, `50462a4` |
| 3 | 18/12 15h06–15h11 | ChatGPT, modèle non précisé | Comprendre pourquoi le dimanche recevait la majoration de week-end en R6. | L'explication a été précisée après mes questions : `format('N')` donne 7 le dimanche; la correction finale garde seulement vendredi et samedi. | J'ai signalé que le résultat du dimanche ne correspondait pas au TP et demandé la correction. | Nuits du 15 au 18 juillet 2027 : 180 000, 216 000, 216 000 et 180 000 Ar; exemple C conforme après correction. | `136753a`, `6acb9eb` |
| 4 | 18/12 15h22–15h42 | ChatGPT, modèle non précisé | M'aider à calculer la taxe de séjour en R11 et l'acompte en R12, puis à les intégrer au devis. | Les propositions ont été reprises après vérification des règles et des montants du TP. | J'ai vérifié que la taxe concerne les adultes et au plus 7 nuits, et que l'acompte est basé sur le net hors taxe. | R11 : exemples A, D et F; R12 : exemples A, F et G, seuil des 7 jours et plafonnement au net. | `2281bcb`, `0500bc6`, `5306840`, `834bff4` |
| 5 | 18/12 16h37–16h43 | ChatGPT, modèle non précisé | M'aider sur R15 : recalculer la demande et protéger la vérification de disponibilité et l'insertion avec une transaction. | La proposition de transaction `BEGIN IMMEDIATE`, de route `/reserver` et de script de concurrence a servi de base; les erreurs repérées ont été corrigées après relecture. | J'ai relu les changements, demandé des corrections et vérifié les scénarios avant de retenir la version finale. | R13/R14 : Rakoto (pénalité 136 800 Ar, remboursement 200 Ar), haute saison (1 020 600 Ar, reste dû 582 600 Ar), double annulation et départ terminé; R15 : réservation, doublon, rollback, test HTTP et `php concurrence.php`. | `5bbd2f3`, `ef13e9d`, `483cb07`, `0db9871`, `a79f9a4`, `ab285dc`, `31d7577`, `df4612b` |

## Bilan personnel

1. En R6, le dimanche était compté comme un jour majoré. J'ai vérifié le résultat avec l'énoncé, posé des questions sur `format('N')` et demandé la correction.
2. J'ai compris que R10 retient une seule remise et que la taxe de séjour et l'acompte ne se calculent pas sur la même base.
3. Je sais expliquer R15 : `BEGIN IMMEDIATE` protège la vérification de disponibilité et l'insertion; en cas d'erreur, la transaction est annulée.

## Déclaration

- [x] Ce journal présente les usages importants de l'IA qui ont influencé mon travail.
- [ ] Je peux expliquer l'ensemble du code livré.
