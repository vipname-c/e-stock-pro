<?php
declare(strict_types=1);

// Classe ABSTRAITE : on ne peut pas faire "new Personne()", seulement hériter d'elle.
abstract class Personne
{
    // protected : accessible dans Personne ET dans ses classes filles, pas depuis l'extérieur.
    protected string $nom;
    protected string $prenom;
    protected string $email;

    public function __construct(string $nom, string $prenom, string $email)
    {
        $this->nom = $nom;       // $this = l'objet en cours de construction
        $this->prenom = $prenom;
        $this->email = $email;
    }

    // Accesseurs (getters) : lecture contrôlée des propriétés protégées.
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }

    public function getNomComplet(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    // Méthode abstraite : chaque classe fille DOIT l'implémenter (base du polymorphisme).
    abstract public function getDescription(): string;

    // Méthode magique : appelée quand on fait echo $personne.
    public function __toString(): string
    {
        return $this->getDescription(); // appel polymorphe : la version de la classe fille
    }
}
