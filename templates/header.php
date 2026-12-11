<?php
// templates/header.php : début de page HTML commun. Variable attendue : $titre (facultative).
$flash = lireFlash(); // message éventuel posé avant une redirection
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'E-Stock Pro') ?> - E-Stock Pro</title>
    <!-- Thème C « Bordeaux & Crème » : choix du mode avant l'affichage (anti-flash) -->
    <script>
    (function () {
        var t = null;
        try { t = localStorage.getItem('estock-theme-c'); } catch (e) {}
        if (t !== 'dark' && t !== 'light') {
            t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="index.php">E-Stock Pro</a>
    <?php if (isset($_SESSION['user'])): ?>
        <div class="nav-right">
            <span><?= e($_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom']) ?>
                <span class="badge"><?= e($_SESSION['user']['role']) ?></span></span>
            <a href="logout.php">Déconnexion</a>
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="Basculer le mode sombre"><span data-theme-label>Mode sombre</span></button>
        </div>
    <?php else: ?>
        <div class="nav-right">
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="Basculer le mode sombre"><span data-theme-label>Mode sombre</span></button>
        </div>
    <?php endif; ?>
</nav>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
