<?php
session_start();

// Définition des constantes du site
define('SITE_URL', 'http://localhost/test_gestiondeSstock');
define('BASE_PATH', '/test_gestiondeSstock');
define('SITE_NAME', 'Gestion de Stock');

// Fuseau horaire
date_default_timezone_set('Europe/Paris');

// Fonction pour gérer les erreurs
function handleError($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    switch ($errno) {
        case E_USER_ERROR:
            echo "<b>ERREUR</b> [$errno] $errstr<br />";
            echo "  Erreur fatale sur la ligne $errline dans le fichier $errfile";
            echo ", PHP " . PHP_VERSION . " (" . PHP_OS . ")<br />";
            exit(1);
            break;

        case E_USER_WARNING:
            echo "<b>ATTENTION</b> [$errno] $errstr<br />";
            break;

        case E_USER_NOTICE:
            echo "<b>NOTICE</b> [$errno] $errstr<br />";
            break;
    }

    return true;
}

// Définir le gestionnaire d'erreur
set_error_handler("handleError");

?>
