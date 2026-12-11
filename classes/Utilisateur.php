<?php
declare(strict_types=1);

// Utilisateur HÉRITE de Personne : il récupère nom, prénom, email et leurs getters.
class Utilisateur extends Personne
{
    private ?int $id; // integer or null 
    private string $motDePasse; // toujours le HASH, jamais le mot de passe en clair
    private string $role;       // 'ADMIN' ou 'GESTIONNAIRE'

    public const ROLES = ['ADMIN', 'GESTIONNAIRE'];

    public function __construct(?int $id, string $nom, string $prenom, string $email, string $motDePasseHache, string $role)
    {
        parent::__construct($nom, $prenom, $email); // appelle le constructeur de la classe mère
        if (!in_array($role, self::ROLES, true)) {   // validation du rôle
            throw new InvalidArgumentException("Rôle invalide : $role");
        }
        $this->id = $id;
        $this->motDePasse = $motDePasseHache;
        $this->role = $role;
    }

    // Fabrique : crée un utilisateur à partir d'un mot de passe EN CLAIR en le hachant.
    public static function creer(string $nom, string $prenom, string $email, string $mdpClair, string $role): self
    {
        return new self(null, $nom, $prenom, $email, password_hash($mdpClair, PASSWORD_DEFAULT), $role);
    }

    public function getId(): ?int { return $this->id; }
    public function getRole(): string { return $this->role; }
    public function estAdmin(): bool { return $this->role === 'ADMIN'; }

    // Compare le mot de passe saisi au hash stocké (bcrypt : on ne "déchiffre" jamais).
    public function verifierMotDePasse(string $mdpClair): bool
    {
        return password_verify($mdpClair, $this->motDePasse);
    }

    // Implémentation de la méthode abstraite de Personne.
    public function getDescription(): string
    {
        return $this->getNomComplet() . ' (' . $this->role . ')';
    }
}
