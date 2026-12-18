<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Afficher la page d'accueil
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02'
    ]);
});


// Enregistrer une réservation
Flight::route('POST /reserver', function () {

    // 1. Connexion à la base de données
    $pdo = Database::connexion();

    // 2. Récupérer les données du formulaire
    $client = trim($_POST['client'] ?? '');
    $menu = trim($_POST['menu'] ?? '');
    $couverts = (int) ($_POST['couverts'] ?? 0);
    $dateDebut = trim($_POST['date_debut'] ?? '');
    $dateFin = trim($_POST['date_fin'] ?? '');
    $dateJour = trim($_POST['date_jour'] ?? '');

    // 3. Préparer la requête SQL
    $sql = "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin,
             montant, statut, date_reservation, remboursement)
            VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin,
             0, 'confirmee', :date_reservation, 0)";

    $requete = $pdo->prepare($sql);
    // 4. Exécuter la requête avec les valeurs du formulaire
    $requete->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateJour
    ]);
    // 5. Préparer le message de résultat
    $message = "Réservation enregistrée avec succès.";
    $type = 'succes';
    // 6. Réafficher la page avec les nouvelles réservations
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => [
            'client' => $client,
            'menu' => $menu,
            'couverts' => (string) $couverts,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ],
        'dateJour' => $dateJour
    ]);
});

Flight::start();