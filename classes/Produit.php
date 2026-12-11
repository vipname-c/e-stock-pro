<?php
declare(strict_types=1);

// Entité Produit : attributs PRIVÉS = encapsulation (on passe obligatoirement par les getters/setters).
class Produit
{
    private ?int $id;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?int $categorieId;   // clé étrangère (sert aux formulaires et à l'INSERT)
    private ?string $categorie;  // libellé de la catégorie (sert à l'affichage)

    public function __construct(
        ?int $id, string $libelle, float $prix, int $quantite,
        int $seuilAlerte, ?int $categorieId = null, ?string $categorie = null
    ) {
        $this->id = $id;
        // On passe par les SETTERS (et non par $this->prix = ...) pour appliquer la validation.
        $this->setLibelle($libelle);
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->categorieId = $categorieId;
        $this->categorie = $categorie;
    }

    // ----- Getters -----
    public function getId(): ?int { return $this->id; }
    public function getLibelle(): string { return $this->libelle; }
    public function getPrix(): float { return $this->prix; }
    public function getQuantite(): int { return $this->quantite; }
    public function getSeuilAlerte(): int { return $this->seuilAlerte; }
    public function getCategorieId(): ?int { return $this->categorieId; }
    public function getCategorie(): ?string { return $this->categorie; }

    // ----- Setters avec validation -----
    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);
        if ($libelle === '') {
            throw new InvalidArgumentException('Le libellé est obligatoire.');
        }
        $this->libelle = $libelle;
    }

    public function setPrix(float $prix): void
    {
        if ($prix <= 0) { // le prix doit être strictement positif
            throw new InvalidArgumentException('Le prix doit être positif.');
        }
        $this->prix = $prix;
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) { // une quantité ne peut pas être négative
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        $this->quantite = $quantite;
    }

    public function setSeuilAlerte(int $seuil): void
    {
        if ($seuil < 0) {
            throw new InvalidArgumentException("Le seuil d'alerte ne peut pas être négatif.");
        }
        $this->seuilAlerte = $seuil;
    }

    public function setCategorieId(?int $categorieId): void { $this->categorieId = $categorieId; }

    // Vrai si le stock est au niveau d'alerte ou en dessous.
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    // Méthode magique : echo $produit affiche "Laptop (5200.00 DH) - Qté : 12".
    public function __toString(): string
    {
        return sprintf('%s (%.2f DH) - Qté : %d', $this->libelle, $this->prix, $this->quantite);
    }
}
