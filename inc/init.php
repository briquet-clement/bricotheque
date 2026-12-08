<?php
// inclus en haut de CHAQUE page, avant tout HTML.
// Il démarre la session, se connecte à la base et charge les fonctions.
session_start();
// Les dates (retards, permanences)
date_default_timezone_set('Europe/Paris');
try {
    $pdo = new PDO('mysql:host=localhost;dbname=bricotheque;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    exit('Erreur de connexion à la base : ' . $e->getMessage());
}

require __DIR__ . '/fonctions.php';
// Le compte connecté est actualisé à partir de la base de données à chaque page : si un administrateur
// modifie son rôle ou supprime le compte, la modification est appliquée immédiatement.
if (isset($_SESSION['membre'])) {
    $compte = requete($pdo,
        'SELECT id, pseudo, est_benevole, est_admin FROM membres WHERE id = :id',
        ['id' => $_SESSION['membre']['id']]
    )->fetch();
    if ($compte) {
        $_SESSION['membre'] = $compte;
    } else {
        unset($_SESSION['membre']);   // Le compte a été supprimé : déconnexion
    }
}
