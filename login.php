<?php
// login.php : authentification
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user'])) {        // déjà connecté ? inutile de revoir le formulaire
    header('Location: index.php');
    exit;
}

$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // formulaire soumis
    $email = trim($_POST['email'] ?? '');             // trim enlève les espaces autour
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    // Validation côté serveur (on ne fait pas confiance au HTML "required")
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez saisir un email valide.';
    }
    if ($motDePasse === '') {
        $erreurs[] = 'Le mot de passe est obligatoire.';
    }

    if (empty($erreurs)) {
        try {
            $manager = new StockManager();
            $utilisateur = $manager->getUtilisateurByEmail($email);   // requête préparée
            if ($utilisateur !== null && $utilisateur->verifierMotDePasse($motDePasse)) {
                session_regenerate_id(true);   // nouvel ID de session : empêche la fixation de session
                $_SESSION['user'] = [          // on ne stocke JAMAIS le hash en session
                    'id'     => $utilisateur->getId(),
                    'nom'    => $utilisateur->getNom(),
                    'prenom' => $utilisateur->getPrenom(),
                    'email'  => $utilisateur->getEmail(),
                    'role'   => $utilisateur->getRole(),
                ];
                header('Location: index.php'); // PRG
                exit;
            }
            // Message identique que l'email ou le mot de passe soit faux (ne révèle rien à un attaquant)
            $erreurs[] = 'Email ou mot de passe incorrect.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreurs[] = 'Erreur technique, réessayez plus tard.';
        }
    }
}

$titre = 'Connexion';
require __DIR__ . '/templates/header.php';
?>
<div class="card">
    <h2>Connexion</h2>
    <?php if ($erreurs): ?>
        <ul class="erreurs"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" action="login.php">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mot_de_passe" required>
        <p><button class="btn" type="submit">Se connecter</button></p>
    </form>
    <small>Comptes de test : admin@estock.ma / stock@estock.ma (mot de passe : <code>password</code>)</small>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
