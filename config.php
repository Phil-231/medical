<?php
// Configuration de la base de données pour Infomaniak
define('DB_HOST', 'ey2f55.myd.infomaniak.com');
define('DB_NAME', 'ey2f55_sante');
define('DB_USER', 'ey2f55_lesne');
define('DB_PASS', 'Lccr231!');  // ⚠️ REMPLACEZ PAR VOTRE MOT DE PASSE

// Connexion à la base de données
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        )
    );
} catch(PDOException $e) {
    // En production, ne pas afficher les détails de l'erreur
    die("Erreur de connexion à la base de données");
}

// Fuseau horaire (Belgique)
date_default_timezone_set('Europe/Brussels');

// Désactiver l'affichage des erreurs en production
error_reporting(0);
ini_set('display_errors', 0);
?>