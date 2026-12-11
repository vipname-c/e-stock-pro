<?php
// ============================================================
// config/database.php : connexion PDO (Singleton) + fonctions utilitaires
// ============================================================

// Démarre la session si elle n'est pas déjà démarrée (nécessaire pour $_SESSION).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload : quand PHP rencontre "new Produit", il appelle cette fonction
// qui charge automatiquement classes/Produit.php (plus besoin de require partout).
spl_autoload_register(function (string $classe): void {
    $fichier = __DIR__ . '/../classes/' . $classe . '.php'; // construit le chemin du fichier
    if (is_file($fichier)) {                                 // vérifie qu'il existe
        require_once $fichier;                               // le charge une seule fois
    }
});

// ----------- Classe ConnexionBDD (patron Singleton) -----------
class ConnexionBDD
{
    // Paramètres de connexion (à adapter à votre XAMPP / WAMP).
    private const HOTE = 'localhost';
    private const BASE = 'gestion_stock_db';
    private const UTILISATEUR = 'root';
    private const MOT_DE_PASSE = '';

    // Attribut statique : l'UNIQUE connexion partagée par toute l'application.
    private static ?PDO $instance = null;

    // Constructeur privé : personne ne peut faire "new ConnexionBDD()".
    private function __construct() {}

    // Clonage interdit : on ne peut pas dupliquer le singleton.
    private function __clone() {}

    // Point d'accès unique : crée la connexion la 1re fois, la réutilise ensuite.
    public static function getInstance(): PDO
    {
        if (self::$instance === null) { // pas encore connecté ?
            // DSN = adresse de la base : pilote, hôte, nom de base, encodage.
            $dsn = 'mysql:host=' . self::HOTE . ';dbname=' . self::BASE . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // erreurs SQL => exceptions (try/catch)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // lignes retournées en tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                   // vraies requêtes préparées côté MySQL
            ];
            try {
                self::$instance = new PDO($dsn, self::UTILISATEUR, self::MOT_DE_PASSE, $options);
            } catch (PDOException $e) {
                error_log($e->getMessage());                       // détail technique dans le journal serveur
                die('Erreur : connexion à la base impossible.');   // message neutre pour l'utilisateur
            }
        }
        return self::$instance; // renvoie toujours la même connexion
    }
}

// ----------- Helper anti-XSS -----------
// Transforme <, >, ", ' et & en entités HTML : un <script> affiché devient du texte inoffensif.
function e(?string $val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8'); # Kat-hmi mn les attaques XSS (ila chi wahed ktb <script>alert('hack')</script> f nom du produit, kat-hwwelo l-texte 3adi).
}

// ----------- Contrôle d'accès (sessions & rôles) -----------
// Redirige vers login.php si personne n'est connecté.
function exigerConnexion(): void
{
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit; // stoppe le script : rien de la page protégée ne s'exécute
    }
}

// Vrai si l'utilisateur connecté est ADMIN.
function estAdmin(): bool
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'ADMIN';
}

// Bloque côté serveur les pages réservées à l'ADMIN (même si on tape l'URL à la main).
function exigerAdmin(): void
{
    exigerConnexion();
    if (!estAdmin()) {
        definirFlash('erreur', "Accès refusé : action réservée à l'administrateur.");
        header('Location: index.php');
        exit;
    }
}

// ----------- Messages flash (affichés une seule fois après une redirection PRG) -----------
function definirFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Lit le message puis le supprime (il ne s'affiche donc qu'une fois).
function lireFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**flash() method is used to store a temporary message that can be displayed to the user, 
usually after an action such as login, logout, creating a product, or deleting a record.**/