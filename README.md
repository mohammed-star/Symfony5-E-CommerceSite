# La Boutique Française

![CI](https://github.com/mohammed-star/la-boutique-francaise/actions/workflows/ci.yml/badge.svg)

Une boutique en ligne en Symfony 7, avec des produits fabriqués en France.

Au départ, c'était un projet que j'avais commencé en Symfony 5 en suivant une formation, et que j'avais laissé de côté après l'inscription. Je l'ai repris pour en faire une boutique qui fonctionne vraiment, du catalogue jusqu'au paiement.



![Page d'accueil](docs/screenshots/accueil.png)

## Ce qu'on peut faire

- parcourir le catalogue, filtrer par catégorie, chercher et trier
- ajouter des produits au panier (la quantité ne peut pas dépasser le stock)
- créer un compte, se connecter
- passer commande et payer avec Stripe (en mode test)
- retrouver ses commandes dans son espace client
- côté admin : gérer les produits, les catégories, les commandes et les clients, avec un petit tableau de bord

Pour tester sans créer de compte :
- client : `client@boutique.test` / `Client1234`
- admin : `admin@boutique.test` / `Admin1234` (puis aller sur `/admin`)

Sans clé Stripe, le paiement est simulé, donc on peut faire tout le parcours d'achat sans configurer quoi que ce soit.

## Technos

PHP 8.3, Symfony 7.4, Doctrine, Twig, Bootstrap 5, EasyAdmin, Stripe, SQLite, PHPUnit, GitHub Actions.

## Ce que j'ai appris



- Les prix sont stockés en centimes (des entiers) et pas en float, pour éviter les erreurs d'arrondi.
- Quand on passe une commande, on copie le nom et le prix du produit dans la ligne de commande. Comme ça, si le prix change plus tard, l'historique reste juste.
- Le paiement passe par une interface, avec deux implémentations : une pour Stripe et une simulée. Le reste du code ne sait pas laquelle est utilisée.
- On ne fait pas confiance à l'URL de retour de Stripe : le serveur redemande à Stripe si la commande est vraiment payée.
- Un voter Symfony empêche un client de voir les commandes des autres.

## Lancer le projet

Il faut PHP 8.3 ou plus (avec les extensions `intl` et `pdo_sqlite`) et Composer.

```bash
git clone https://github.com/mohammed-star/la-boutique-francaise.git
cd la-boutique-francaise
composer install
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
php -S 127.0.0.1:8000 -t public
```

Puis ouvrir http://127.0.0.1:8000.

La base de données est un fichier SQLite dans `var/`, il n'y a pas de MySQL à installer.

Pour utiliser le vrai Stripe (mode test), il faut mettre sa clé dans un fichier `.env.local` :

```
STRIPE_SECRET_KEY=sk_test_...
```

Carte de test : 4242 4242 4242 4242, n'importe quelle date future et n'importe quel CVC.

## Tests

```bash
php bin/phpunit
```

Il y a des tests unitaires (panier, calcul de la livraison, commande) et des tests fonctionnels qui refont le parcours complet : inscription, panier, commande, paiement. La CI les lance à chaque push.

## Captures

## Captures

| Catalogue | Fiche produit |
|---|---|
| ![Catalogue](docs/screenshots/catalogue.png) | ![Produit](docs/screenshots/produit.png) |

| Panier | Paiement (mode démo) |
|---|---|
| ![Panier](docs/screenshots/panier.png) | ![Paiement](docs/screenshots/paiement.png) |

| Espace client | Mobile |
|---|---|
| ![Compte](docs/screenshots/compte.png) | ![Mobile](docs/screenshots/mobile.png) |

| Admin : tableau de bord | Admin : produits |
|---|---|
| ![Dashboard](docs/screenshots/admin-dashboard.png) | ![Produits](docs/screenshots/admin-produits.png) |
## La suite

- une API REST
- PHPStan
- des codes promo

---

Mohammed Boutebal, étudiant en bachelier informatique (orientation développement) à l'EAFC-Uccle.
[LinkedIn](https://www.linkedin.com/in/mohammed-boutebal/)
