<?php
// logout.php : déconnexion
require_once __DIR__ . '/config/database.php';

$_SESSION = [];                                   // vide les données de session
if (ini_get('session.use_cookies')) {             // supprime aussi le cookie PHPSESSID du navigateur
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();                                // détruit la session côté serveur
header('Location: login.php');
exit;
