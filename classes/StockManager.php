<?php
declare(strict_types=1);

// DAO : TOUT l'accès à la base passe par cette classe. Les pages n'écrivent jamais de SQL.
class StockManager
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        // Si aucune connexion fournie, on prend le singleton.
        $this->pdo = $pdo ?? ConnexionBDD::getInstance();
    }

    // Transforme une ligne SQL (tableau) en objet Produit.
    private function hydrater(array $l): Produit
    {
        return new Produit(
            (int)$l['id'], $l['libelle'], (float)$l['prix'], (int)$l['quantite'],
            (int)$l['seuil_alerte'],
            $l['categorie_id'] !== null ? (int)$l['categorie_id'] : null,
            $l['categorie']
        );
    }

    // Liste des catégories (pour le filtre et les formulaires).
    public function getCategories(): array
    {
        // query() est sans danger ici : aucune donnée utilisateur dans la requête.
        return $this->pdo->query('SELECT id, libelle FROM categories ORDER BY libelle')->fetchAll();
    }

    // Liste des produits avec filtres optionnels.
    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        $sql = 'SELECT p.*, c.libelle AS categorie
                FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE 1=1';                       // astuce : permet d'ajouter des "AND ..." librement
        $params = [];
        if ($categorieId !== null) {
            $sql .= ' AND p.categorie_id = :cat';
            $params[':cat'] = $categorieId;
        }
        if ($recherche !== null && $recherche !== '') {
            $sql .= ' AND p.libelle LIKE :rech';
            $params[':rech'] = '%' . $recherche . '%'; // les % font partie de la VALEUR, pas du SQL
        }
        $sql .= ' ORDER BY p.libelle';

        $stmt = $this->pdo->prepare($sql);  // 1) MySQL compile le modèle de requête
        $stmt->execute($params);            // 2) on envoie les valeurs séparément
        $produits = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $produits[] = $this->hydrater($ligne);
        }
        return $produits;
    }

    // Un produit par son id (ou null s'il n'existe pas).
    public function getProduitById(int $id): ?Produit
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.libelle AS categorie
             FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null; // fetch() renvoie false si rien trouvé
    }

    // 3 KPIs calculés en SQL (agrégation).
    public function getStatistiques(): array
    {
        // COALESCE : si la table est vide, SUM vaut NULL => on remplace par 0.
        $sql = 'SELECT COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                       COUNT(*) AS nb_references,
                       COUNT(CASE WHEN quantite <= seuil_alerte THEN 1 END) AS nb_alertes
                FROM produits';
        return $this->pdo->query($sql)->fetch();
    }

    public function ajouterProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
             VALUES (:libelle, :prix, :quantite, :seuil, :cat)'
        );
        return $stmt->execute([
            ':libelle'  => $p->getLibelle(),
            ':prix'     => $p->getPrix(),
            ':quantite' => $p->getQuantite(),
            ':seuil'    => $p->getSeuilAlerte(),
            ':cat'      => $p->getCategorieId(),
        ]);
    }

    public function modifierProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produits
             SET libelle = :libelle, prix = :prix, quantite = :quantite,
                 seuil_alerte = :seuil, categorie_id = :cat
             WHERE id = :id'
        );
        return $stmt->execute([
            ':libelle'  => $p->getLibelle(),
            ':prix'     => $p->getPrix(),
            ':quantite' => $p->getQuantite(),
            ':seuil'    => $p->getSeuilAlerte(),
            ':cat'      => $p->getCategorieId(),
            ':id'       => $p->getId(),
        ]);
    }

    // Ajoute (delta = +1) ou retire (delta = -1) du stock, sans jamais descendre sous 0.
    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produits SET quantite = GREATEST(quantite + :delta, 0) WHERE id = :id'
        );
        $stmt->bindValue(':delta', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function supprimerProduit(int $idProduit): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Retrouve un utilisateur par email (pour la connexion).
    public function getUtilisateurByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $l = $stmt->fetch();
        if (!$l) {
            return null;
        }
        return new Utilisateur((int)$l['id'], $l['nom'], $l['prenom'], $l['email'], $l['mot_de_passe'], $l['role']);
    }

    // Génère et envoie le CSV. À appeler AVANT toute sortie HTML.
    public function exporterStockCSV(string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $sortie = fopen('php://output', 'w');   // flux de sortie = le navigateur
        fwrite($sortie, "\xEF\xBB\xBF");        // BOM UTF-8 : Excel affiche correctement les accents
        fputcsv($sortie, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';');

        foreach ($this->getAllProduits() as $p) {
            fputcsv($sortie, [
                $p->getId(),
                $p->getLibelle(),
                number_format($p->getPrix(), 2, '.', ''),
                $p->getQuantite(),
                $p->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK',
                $p->getCategorie() ?? 'Sans catégorie',
            ], ';');
        }
        fclose($sortie);
    }
}
