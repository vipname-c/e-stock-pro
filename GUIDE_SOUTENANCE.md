# E-Stock Pro : guide d'étude et de soutenance

## 1. Installation (5 minutes)
1. Copier le dossier `e-stock-pro/` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. phpMyAdmin > onglet **SQL** > coller le contenu de `database/schema.sql` > Exécuter.
3. Vérifier `config/database.php` (utilisateur `root`, mot de passe vide par défaut).
4. Ouvrir `http://localhost/e-stock-pro/login.php`.
5. Comptes : `admin@estock.ma` (ADMIN) et `stock@estock.ma` (GESTIONNAIRE), mot de passe `password`.

## 2. Scénario de démonstration
1. Connexion en GESTIONNAIRE : KPIs, recherche « souris », filtre catégorie, boutons + / -, export CSV. Aucun bouton Ajouter/Modifier/Supprimer.
2. Taper `…/ajouter.php` dans l'URL : accès refusé (contrôle serveur).
3. Déconnexion, connexion en ADMIN : ajouter (essayer un prix négatif pour montrer `$erreurs`), modifier, supprimer.
4. Ajouter un produit nommé `<script>alert(1)</script>` : il s'affiche comme texte (XSS bloqué par `e()`).
5. Après un ajout, F5 : rien ne se duplique (PRG).

## 3. Carte du code (qui fait quoi)
| Fichier | Rôle |
|---|---|
| `config/database.php` | session, autoload, `ConnexionBDD` (Singleton), `e()`, contrôle d'accès, messages flash |
| `classes/Personne.php` | classe abstraite (nom, prénom, email) |
| `classes/Utilisateur.php` | hérite de `Personne` + hash du mot de passe + rôle |
| `classes/Produit.php` | entité encapsulée, setters validés, `estEnAlerte()`, `__toString()` |
| `classes/StockManager.php` | tout le SQL (DAO) + export CSV |
| `login.php` / `logout.php` | authentification / fin de session |
| `index.php` | KPIs, filtres, catalogue |
| `quantite.php` | boutons + / - |
| `ajouter.php` / `modifier.php` / `supprimer.php` | CRUD ADMIN |
| `export.php` | déclenche le CSV |

Chaque ligne importante est commentée dans le code. Lisez les fichiers dans cet ordre : `database.php`, `Personne`, `Utilisateur`, `Produit`, `StockManager`, `login.php`, `index.php`, puis le reste.

## 4. Concepts clés avec exemples

**Encapsulation.** Les attributs de `Produit` sont `private`.
`$p->prix = -5;` provoque une erreur, alors que `$p->setPrix(-5);` lance une exception « Le prix doit être positif ». L'objet ne peut donc jamais être dans un état invalide.

**Héritage.** `Utilisateur extends Personne` : un `Utilisateur` a gratuitement `getNom()`, `getEmail()`. `parent::__construct(...)` appelle le constructeur de la mère.

**Polymorphisme.** `Personne::__toString()` appelle `getDescription()`, qui est abstraite. Chaque fille la définit à sa façon. Si on ajoutait `Client extends Personne`, `echo $client` donnerait un autre texte sans toucher à `Personne`.

**Méthodes magiques.** `__construct` (création), `__toString` (affichage `echo`), `__clone` privé (interdit de copier le Singleton).

**Singleton.** Constructeur privé + `static getInstance()` : une seule connexion PDO pour toute la requête.

**Requête préparée (anti-injection SQL).**
Danger : `"SELECT * FROM utilisateurs WHERE email = '$email'"` avec `$email = ' OR 1=1 --` renvoie tous les utilisateurs.
Sûr : `prepare('... WHERE email = :email')` puis `execute([':email' => $email])`. Le SQL et les données voyagent séparément : la donnée ne peut jamais être interprétée comme du SQL. Avec `EMULATE_PREPARES => false`, c'est MySQL lui-même qui prépare.

**XSS et `e()`.** Un nom de produit `<script>…</script>` sans échappement s'exécute dans le navigateur de tous les visiteurs. `htmlspecialchars` le transforme en `&lt;script&gt;`, qui s'affiche comme du texte.

**Validation serveur.** `required` et `type="number"` se contournent en 10 secondes (outils du navigateur, `curl`). Les vraies vérifications sont dans `$erreurs` côté PHP.

**Sessions et rôles.** À la connexion : `session_regenerate_id(true)` puis `$_SESSION['user']`. Chaque page protégée appelle `exigerConnexion()` ou `exigerAdmin()` en première ligne. Cacher un bouton ne suffit pas, c'est le serveur qui bloque.

**PRG (Post/Redirect/Get).** Après un INSERT : `header('Location: …'); exit;`. Le navigateur fait alors un GET ; F5 ne renvoie plus le POST, donc pas de doublon. `exit` est indispensable : sans lui, le script continue de s'exécuter.

**CSV.** `header()` doit précéder toute sortie, sinon « headers already sent ». C'est pourquoi `export.php` n'a aucun HTML et aucun espace avant `<?php`. `fputcsv($flux, $ligne, ';')` gère guillemets et séparateurs.

## 5. Questions orales probables (avec réponses courtes)
1. **Pourquoi `ConnexionBDD` est un Singleton ?** Pour n'ouvrir qu'une seule connexion, réutilisée partout.
2. **Différence `private` / `protected` ?** `protected` est visible dans les classes filles ; `private` uniquement dans la classe elle-même. D'où `protected` dans `Personne`, `private` dans `Produit`.
3. **Pourquoi `Personne` est abstraite ?** Une « personne » générique n'a pas de sens seule ; elle impose `getDescription()` aux filles.
4. **Pourquoi `password_hash` et pas MD5 ?** MD5 est rapide donc cassable ; bcrypt est lent, salé et prévu pour les mots de passe. On vérifie avec `password_verify`, on ne déchiffre jamais.
5. **Pourquoi le même message d'erreur pour email faux ou mot de passe faux ?** Pour ne pas révéler quels emails existent.
6. **`bindValue` vs `execute([...])` ?** Équivalents pour la sécurité ; `bindValue` permet de typer (`PDO::PARAM_INT`).
7. **Pourquoi `WHERE 1=1` ?** Pour pouvoir ajouter des `AND …` conditionnels sans se demander si c'est le premier filtre.
8. **Pourquoi les `%` du LIKE sont dans la valeur ?** Ils font partie de la donnée, pas de la structure SQL, donc restent sous protection de la requête préparée.
9. **Pourquoi la suppression est en POST ?** Un lien GET peut être déclenché par un robot, un préchargement ou une image piégée. Une action qui modifie des données se fait en POST.
10. **Que se passe-t-il si un GESTIONNAIRE tape `supprimer.php` ?** `exigerAdmin()` le redirige avec un message d'erreur, avant tout traitement.
11. **À quoi sert `GREATEST(quantite + :delta, 0)` ?** Empêche une quantité négative.
12. **Que signifie le code 1062 ?** Violation de contrainte UNIQUE (doublon), lu dans `$e->errorInfo[1]`.
13. **Pourquoi `COALESCE` dans les KPIs ?** `SUM` d'une table vide vaut NULL ; on veut afficher 0.
14. **Pourquoi `session_regenerate_id(true)` ?** Contre la fixation de session : l'identifiant d'avant la connexion devient inutilisable.

## 6. Exercices (pour être sûr de comprendre)
1. Dans `Produit`, ajoutez `getValeurStock()` (prix × quantité) et affichez-la dans une colonne du tableau. Sans `e()` : que se passe-t-il si le libellé contient `"` ?
2. Ajoutez le tri par prix (`?tri=prix`). Piège : on ne peut pas mettre un nom de colonne dans un paramètre `:x`. Solution : liste blanche `in_array($tri, ['prix','libelle'], true)`.
3. Créez `Client extends Personne` avec sa propre `getDescription()` et testez `echo`.
4. Empêchez la suppression d'un produit dont la quantité est > 0 (règle métier dans `supprimer.php`).
5. Ajoutez un jeton CSRF (`bin2hex(random_bytes(16))` en session + champ caché) sur les formulaires POST. Amélioration non exigée mais appréciée.
6. Migration MVC (atout) : créez `Controller` (méthodes `render`, `redirect`, `requireRole`), déplacez la logique de `ajouter.php` dans `ProduitController::ajouter()` et ne laissez dans la vue que du HTML.

## 7. Pièges fréquents
- Espace ou ligne vide avant `<?php` : l'export CSV échoue.
- Oublier `exit` après `header('Location')`.
- Afficher une donnée sans `e()`.
- Oublier que `header.php` envoie du HTML : tout traitement avec redirection doit être AVANT son inclusion (c'est le cas dans toutes les pages du projet).
- Mot de passe du compte de test : `password`.

## 8. Thème visuel « Bordeaux & Crème » (Thème C)

Cette version change uniquement l'apparence : fond crème, bordeaux profond et accents dorés, titres en Fraunces et texte en Inter. Le bouton « Mode sombre / Mode clair » dans la barre de navigation bascule entre les deux modes ; le choix est mémorisé dans le navigateur (`localStorage`) et la préférence système est respectée à la première visite. Techniquement, tout passe par des variables CSS (`:root` et `[data-theme="dark"]` dans `assets/css/style.css`) : aucune page PHP, aucune classe, aucune requête SQL n'a été modifiée. À la soutenance, vous pouvez le dire ainsi : « Le thème est découplé de la logique : changer les couleurs ne touche ni aux classes ni à la base de données. »
