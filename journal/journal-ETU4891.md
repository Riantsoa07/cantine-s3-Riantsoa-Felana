# Journal de travail : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : MAMIZO Ida Riantsoa 
- **Numéro d'étudiant** : ETU4891
- **Rôle dans le binôme** : A 
- **Dépôt** :  https://github.com/Riantsoa07/cantine-s3-Riantsoa-Felana.git
- **Binôme** :  RAFALIARISOA Felaniaina Lucie (ETU004911)

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 18/12/2026|T1 : création de la route POST /reserver et enregistrement d'une réservation avec PDO | 93bfe89| | RAFALIARISOA Felaniaina Lucie : relecture de T1 et T2, aucune remarque.|
| 18/12/2026|T2 : ajout des validations R1 et R2 : nom du client, couverts, menu et dates|0957a91 | | RAFALIARISOA Felaniaina Lucie : relecture de T1 et T2, aucune remarque.|
| 18/12/2026|T6 : création de la route POST /annuler/@id et application de la règle R8 pour le remboursement | 2c089d1| | RAFALIARISOA Felaniaina Lucie : relecture de T1 et T2, aucune remarque.|

## Difficultés rencontrées

Lors de la vérification R1, la vérification de l'existence du menu était manquante. J'ai ajouté une requête préparée pour vérifier que le menu choisi existe dans la table menus.

Pour l'annulation, il fallait vérifier que la réservation existe et qu'elle est encore confirmée avant de calculer le remboursement.

Il faut également vérifier la présence de la colonne date_annulation dans la table reservations pour que la mise à jour fonctionne correctement.

## Apprentissages
J'ai appris à utiliser les routes POST de Flight pour enregistrer et annuler une réservation. J'ai aussi compris comment utiliser les requêtes préparées PDO pour lire et modifier les données dans SQLite. Enfin, j'ai appris à calculer un remboursement selon le nombre de jours entre la date d'annulation et la date de début de la réservation.