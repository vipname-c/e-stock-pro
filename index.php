<?php
// index.php : tableau de bord (KPIs + filtres + catalogue)
require_once __DIR__ . '/config/database.php';
exigerConnexion(); // page protégée : redirige vers login si non connecté

$manager = new StockManager();
$stats = ['valeur_totale' => 0, 'nb_references' => 0, 'nb_alertes' => 0];
$produits = [];
$categories = [];

// Lecture des filtres (GET) avec validation : l'id catégorie doit être un entier valide.
$categorieId = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT);
$categorieId = ($categorieId === false || $categorieId === null) ? null : $categorieId;
$recherche = trim($_GET['recherche'] ?? '');

try {
    $stats = $manager->getStatistiques();
    $categories = $manager->getCategories();
    $produits = $manager->getAllProduits($categorieId, $recherche);
} catch (PDOException $e) {
    error_log($e->getMessage());
    definirFlash('erreur', 'Erreur lors du chargement des données.');
}

$titre = 'Tableau de bord';
require __DIR__ . '/templates/header.php';
?>
<h1>Tableau de bord</h1>

<!-- 3 cartes KPI -->
<section class="kpis">
    <div class="kpi">
        <div class="valeur"><?= e(number_format((float)$stats['valeur_totale'], 2, ',', ' ')) ?> DH</div>
        <div class="label">Valeur totale du stock</div>
    </div>
    <div class="kpi">
        <div class="valeur"><?= e((string)$stats['nb_references']) ?></div>
        <div class="label">Références</div>
    </div>
    <div class="kpi danger">
        <div class="valeur"><?= e((string)$stats['nb_alertes']) ?></div>
        <div class="label">Produits en alerte critique</div>
    </div>
</section>

<!-- Recherche + filtre (méthode GET : les filtres apparaissent dans l'URL) -->
<form class="toolbar" method="get" action="index.php">
    <input type="text" name="recherche" placeholder="Rechercher un produit..." value="<?= e($recherche) ?>">
    <select name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= e((string)$c['id']) ?>" <?= $categorieId === (int)$c['id'] ? 'selected' : '' ?>>
                <?= e($c['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filtrer</button>
    <a class="btn btn-gris" href="index.php">Réinitialiser</a>
    <a class="btn btn-vert" href="export.php">Exporter l'inventaire en CSV</a>
    <?php if (estAdmin()): ?>
        <a class="btn btn-orange" href="ajouter.php">+ Ajouter un produit</a>
    <?php endif; ?>
</form>

<table>
    <thead>
        <tr><th>ID</th><th>Libellé</th><th>Catégorie</th><th>Prix (DH)</th><th>Quantité</th><th>Seuil</th><th>Stock</th>
            <?php if (estAdmin()): ?><th>Actions</th><?php endif; ?></tr>
    </thead>
    <tbody>
    <?php if (empty($produits)): ?>
        <tr><td colspan="8" class="vide">Aucun produit trouvé.</td></tr>
    <?php endif; ?>
    <?php foreach ($produits as $p): ?>
        <tr class="<?= $p->estEnAlerte() ? 'alerte' : '' ?>">
            <td><?= e((string)$p->getId()) ?></td>
            <td><?= e($p->getLibelle()) ?></td>
            <td><?= e($p->getCategorie() ?? 'Sans catégorie') ?></td>
            <td><?= e(number_format($p->getPrix(), 2, ',', ' ')) ?></td>
            <td><strong><?= e((string)$p->getQuantite()) ?></strong></td>
            <td><?= e((string)$p->getSeuilAlerte()) ?></td>
            <td>
                <!-- Deux petits formulaires POST : - et + (la modification de données se fait toujours en POST) -->
                <?php foreach ([-1 => '-', 1 => '+'] as $delta => $symbole): ?>
                    <form class="inline" method="post" action="quantite.php">
                        <input type="hidden" name="id" value="<?= e((string)$p->getId()) ?>">
                        <input type="hidden" name="delta" value="<?= $delta ?>">
                        <input type="hidden" name="recherche" value="<?= e($recherche) ?>">
                        <input type="hidden" name="categorie" value="<?= e((string)$categorieId) ?>">
                        <button class="btn btn-mini <?= $delta < 0 ? 'btn-rouge' : 'btn-vert' ?>" type="submit"><?= $symbole ?></button>
                    </form>
                <?php endforeach; ?>
            </td>
            <?php if (estAdmin()): ?>
                <td>
                    <a class="btn btn-mini btn-orange" href="modifier.php?id=<?= e((string)$p->getId()) ?>">Modifier</a>
                    <form class="inline" method="post" action="supprimer.php"
                          onsubmit="return confirm('Supprimer ce produit ?');">
                        <input type="hidden" name="id" value="<?= e((string)$p->getId()) ?>">
                        <button class="btn btn-mini btn-rouge" type="submit">Supprimer</button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/templates/footer.php'; ?>
