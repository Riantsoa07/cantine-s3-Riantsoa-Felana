# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |MAMIZO Ida Riantsoa| ETU004891 |Riantsoa07 |
| Étudiant B |RAFALIARISOA Felaniaina Lucie | ETU004911 |Felana42 |

Adresse du dépôt public : https://github.com/Riantsoa07/cantine-s3-Riantsoa-Felana.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

T1 : L'étudiant A a créé la route POST /reserver dans public/index.php pour récupérer les données du formulaire et enregistrer une réservation avec un montant initial de 0 Ariary.

T2 : L'étudiant A a ajouté les validations R1 et R2 dans public/index.php pour vérifier les informations du client, le nombre de couverts, le menu et les dates.

T3 : L'étudiant B est responsable des règles R3 et R4 concernant le délai minimum de réservation et la disponibilité des places.

Organisation : Nous avons choisi de garder les routes et les validations dans public/index.php pour conserver une structure simple et facile à comprendre.

Base de données : Nous utilisons PDO et des requêtes préparées pour communiquer avec SQLite.

Validation : Une réservation est enregistrée seulement si les validations précédentes sont correctes.

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur facilitent la saisie des informations, mais ils peuvent être contournés par l'utilisateur. Il faut donc vérifier les données aussi avec PHP avant de les enregistrer dans la base de données.
2. Une réservation annulée libère les places qui étaient réservées. Elle ne doit donc plus être comptée dans le total des couverts. Sinon, le système peut refuser une nouvelle réservation alors qu'il reste des places disponibles.
3. L'ordre fixe permet d'afficher une seule erreur, en commençant par la première règle non respectée. Par exemple, si le nom du client est vide et que le nombre de couverts est égal à zéro, le système affiche d'abord l'erreur R1 concernant le nom.

### Niveau 2

1. On garde l'argent en nombres entiers (Ariary) pour éviter les erreurs de calcul avec les nombres à virgule. En PHP, 0.1 + 0.2 == 0.3 donne false, car certains nombres décimaux ne sont pas représentés exactement en mémoire. Les entiers permettent donc d'avoir des montants plus fiables.
2. On marque une réservation comme « annulée » au lieu de supprimer la ligne pour conserver l'historique. Si on supprimait la réservation, on perdrait notamment le nom du client et le montant initial de la réservation. On perdrait aussi les informations sur la date d'annulation et le remboursement.
3. On passe la date du jour en paramètre pour ne pas dépendre de l'horloge du serveur. Cela présente deux avantages pour les tests : on peut toujours utiliser la même date de référence et obtenir les mêmes résultats, et on peut tester facilement plusieurs situations en changeant la date du jour.
