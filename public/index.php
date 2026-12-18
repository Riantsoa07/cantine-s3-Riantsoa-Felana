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
    $pdo = Database::connexion();
    // 1. Récupérer les données du formulaire
    $client = trim($_POST['client'] ?? '');
    $menu = trim($_POST['menu'] ?? '');
    $couvertsTexte = trim($_POST['couverts'] ?? '');
    $dateDebut = trim($_POST['date_debut'] ?? '');
    $dateFin = trim($_POST['date_fin'] ?? '');
    $dateJour = trim($_POST['date_jour'] ?? '');

    $message = null;
    $type = 'succes';


    // 2. Vérification R1

    // Vérifier le nom du client
    if (preg_match('/\A.{1,40}\z/us', $client) != 1) {
        $message = "R1 : Le nom doit contenir entre 1 et 40 caractères.";
    }
    // Vérifier le nombre de couverts
    if ($message == null) {
        $nombre = filter_var($couvertsTexte, FILTER_VALIDATE_INT);
        if ($nombre === false) {
            $message = "R1 : Le nombre de couverts doit être un entier.";
        }
        if ($message == null) {
            if ($nombre < 1) {
                $message = "R1 : Minimum 1 couvert.";
            }

            if ($nombre > 50) {
                $message = "R1 : Maximum 50 couverts.";
            }
        }
    }

    // Verifier si le menu existe
if ($message == null) {
    $reqMenu = $pdo->prepare(
        'SELECT COUNT(*) FROM menus WHERE code = :menu'
    );

    $reqMenu->execute(['menu' => $menu]);

    if ($reqMenu->fetchColumn() == 0) {
        $message = "R1 : Le menu choisi n'existe pas.";
    }
}
    // 3. Vérification R2
    if ($message == null) {
        // Vérifier les dates
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);
        if ($debut === false) {
            $message = "R2 : Date de début invalide.";
        }
        if ($message == null) {
            if ($debut->format('Y-m-d') != $dateDebut) {
                $message = "R2 : Format de date de début invalide.";
            }
        }
        if ($message == null) {
            if ($fin === false) {
                $message = "R2 : Date de fin invalide.";
            }
        }
        if ($message == null) {
            if ($fin->format('Y-m-d') != $dateFin) {
                $message = "R2 : Format de date de fin invalide.";
            }
        }
        if ($message == null) {

            if ($fin < $debut) {
                $message = "R2 : La date de fin doit être après la date de début.";
            }
        }
        if ($message == null) {

            $difference = $debut->diff($fin);
            $nombreJours = $difference->days + 1;

            if ($nombreJours > 5) {
                $message = "R2 : La réservation ne doit pas dépasser 5 jours.";
            }
        }
    }

     // R3 : LA RESERVATION DOIT COMMENCER AU MOINS 2 JOURS APRES
     if ($message == null) {
        $dateMinimum = new DateTimeImmutable($dateJour);
        $dateMinimum = $dateMinimum->modify('+2 days');

        if ($debut < $dateMinimum) {
            $message = 'La réservation doit commencer au moins 2 jours après la date du jour.';
        }
    }

    // R4 : VERIFICATION DE LA CAPACITE DE LA CANTINE
    if ($message == null) {
        $nombreCouverts = (int)$couvertsTexte;
        $dateControle = $debut;

        while ($dateControle <= $fin) {
            $date = $dateControle->format('Y-m-d');
            $req = $pdo->prepare(
                "SELECT COALESCE(SUM(couverts), 0)
                 FROM reservations
                 WHERE statut = 'confirmee'
                 AND :date BETWEEN date_debut AND date_fin"
            );

            $req->execute(['date' => $date]);
            $couvertsExistants = (int)$req->fetchColumn();

            if ($couvertsExistants + $nombreCouverts > 120) {
                $message = 'La capacité maximale de 120 couverts est dépassée pour le ' . $date . '.';
                break;
            }

            $dateControle = $dateControle->modify('+1 day');
        }
    }

    $montant = 0;

    if ($message == null) {
    
        // Recuperer le prix du menu
        $reqPrix = $pdo->prepare(
            'SELECT prix FROM menus WHERE code = :menu'
        );
    
        $reqPrix->execute(['menu' => $menu]);
    
        $prixMenu = (int)$reqPrix->fetchColumn();
    
        // Calcul du nombre de jours
        $nombreJours = $debut->diff($fin)->days + 1;
    
        // Calcul du nombre total de repas
        $totalRepas = (int)$couvertsTexte * $nombreJours;
    
        // R5 : Calcul du montant de base
        $montant = $prixMenu * $totalRepas;
    
        // Calcul du delai avant la reservation
        $dateReservation = new DateTimeImmutable($dateJour);
        $delai = $dateReservation->diff($debut)->days;
    
        // R5 : Majoration de 10% si le delai est entre 2 et 4 jours
        if ($delai >= 2 and $delai <= 4) {
            $montant = $montant + ($montant * 10 / 100);
        }
    
        // R6 : Reduction de 10% si au moins 100 repas
        if ($totalRepas >= 100) {
            $montant = $montant - ($montant * 10 / 100);
        }
    
        // R7 : Arrondir au prochain 100 Ariary
        $montant = ceil($montant / 100) * 100;
    }
    // 4. Enregistrer la réservation si aucune erreur
    if ($message == null) {
        $sql = "INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin,
         montant, statut, date_reservation, remboursement)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin,
         :montant, 'confirmee', :date_reservation, 0)";
        $requete = $pdo->prepare($sql);
        $requete->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => $nombre,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
            ':montant' => $montant,
            ':date_reservation' => $dateJour
        ]);
        $message = "Réservation enregistrée avec succès.";
    } else {
        $type = 'erreur';
    }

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
            'couverts' => $couvertsTexte,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ],
        'dateJour' => $dateJour
    ]);
});
// T6 : ANNULER UNE RESERVATION
Flight::route('POST /annuler/@id', function ($id) {

    $pdo = Database::connexion();

    $message = null;
    $type = 'erreur';

    // Recuperer la date du jour
    $dateJour = trim($_POST['date_jour'] ?? '2026-03-02');

    // Verifier la date du jour
    $dateAnnulation = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);

    if ($dateAnnulation === false) {
        $message = "Date d'annulation invalide.";
    }

    if ($message == null) {
        if ($dateAnnulation->format('Y-m-d') != $dateJour) {
            $message = "Date d'annulation invalide.";
        }
    }

    // Recuperer la reservation
    if ($message == null) {
        $req = $pdo->prepare(
            'SELECT * FROM reservations WHERE id = :id'
        );

        $req->execute(['id' => $id]);

        $reservation = $req->fetch();

        if ($reservation === false) {
            $message = "Réservation introuvable.";
        }
    }

    if ($message == null) {

        // Verifier si la reservation est deja annulee
        if ($reservation['statut'] != 'confirmee') {
            $message = "Cette réservation est déjà annulée ou ne peut pas être annulée.";
        }
    }

    if ($message == null) {

        $dateDebut = new DateTimeImmutable($reservation['date_debut']);

        // Refuser si la reservation a deja commence
        if ($dateDebut < $dateAnnulation) {
            $message = "Impossible d'annuler : la réservation a déjà commencé.";
        } else {

            // Calculer le nombre de jours avant le debut
            $delai = $dateAnnulation->diff($dateDebut)->days;

            $montant = (int)$reservation['montant'];

            // R8 : Calculer le remboursement
            if ($delai >= 7) {
                $remboursement = $montant;
            } else {
                if ($delai >= 3) {
                    $remboursement = (int)($montant * 50 / 100);
                } else {
                    $remboursement = 0;
                }
            }

            // Mettre a jour la reservation
            $req = $pdo->prepare(
                "UPDATE reservations
                 SET statut = 'annulee',
                     date_annulation = :date_annulation,
                     remboursement = :remboursement
                 WHERE id = :id"
            );

            $req->execute([
                'date_annulation' => $dateJour,
                'remboursement' => $remboursement,
                'id' => $id
            ]);

            $message = "Réservation annulée. Remboursement : "
                     . $remboursement . " Ar.";

            $type = 'succes';
        }
    }
    // Reafficher la page d'accueil
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour
    ]);
});
Flight::start();