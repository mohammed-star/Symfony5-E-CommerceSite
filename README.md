# La Boutique Française — e-commerce Symfony 7

![CI](https://github.com/VOTRE-PSEUDO/VOTRE-REPO/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.3-777bb4)
![Symfony](https://img.shields.io/badge/Symfony-7.4-000000)
![Tests](https://img.shields.io/badge/tests-48%20passing-2ea44f)

Boutique en ligne complète de produits fabriqués en France : catalogue, panier, commande, paiement **Stripe** (mode test), espace client et back-office **EasyAdmin**.

**🔗 Démo en ligne :** _à compléter après le déploiement_
**Comptes de démo :** client `client@boutique.test` / `Client1234` — admin `admin@boutique.test` / `Admin1234`

![Page d'accueil](docs/screenshots/accueil.png)

## Fonctionnalités

**Côté client**
- Catalogue paginé avec filtre par catégorie, recherche et tri (prix, nouveautés, nom)
- Fiche produit avec stock en temps réel et produits liés
- Panier en session : quantités plafonnées au stock, livraison offerte dès 50 €
- Inscription (mot de passe hashé, email de bienvenue, connexion automatique), connexion avec « rester connecté »
- Tunnel de commande : adresse de livraison → paiement Stripe Checkout → confirmation par email
- Espace client : historique et détail des commandes, reprise ou annulation d'une commande non payée

**Côté administration** (`/admin`)
- Tableau de bord : chiffre d'affaires, commandes, clients, alertes de stock faible
- Gestion des produits (upload d'images), catégories, commandes (changement de statut) et clients

## Stack technique

| | |
|---|---|
| Back-end | PHP 8.3, Symfony 7.4, Doctrine ORM 3 |
| Front-end | Twig, Bootstrap 5.3 (servi en local, sans CDN) |
| Back-office | EasyAdmin 5 |
| Paiement | Stripe Checkout + webhook |
| Base de données | SQLite (zéro configuration, fichier dans `var/`) |
| Qualité | PHPUnit 12 (48 tests), PHP-CS-Fixer, GitHub Actions |
| Déploiement | Docker (FrankenPHP) |

## Choix techniques

Quelques décisions dont je peux parler en entretien :

- **Prix en centimes (`int`)** plutôt qu'en `float`, pour éviter les erreurs d'arrondi (`0.1 + 0.2 !== 0.3`).
- **Les lignes de commande copient le nom et le prix** du produit au moment de l'achat : modifier ou supprimer un produit ne fausse pas l'historique.
- **Paiement derrière une interface** (`PaymentGatewayInterface`) : `StripePaymentGateway` en vrai, `FakePaymentGateway` quand aucune clé n'est configurée. La démo fonctionne donc de bout en bout sans compte Stripe, et un autre prestataire s'ajoute sans toucher aux contrôleurs.
- **Paiement vérifié côté serveur** : au retour de Stripe, on interroge l'API au lieu de faire confiance à l'URL. Un **webhook** couvre le cas où le client ferme son navigateur avant la redirection.
- **`OrderPaymentHandler` idempotent** : retour navigateur et webhook peuvent arriver tous les deux, le stock n'est décrémenté qu'une fois.
- **Sécurité** : voter pour qu'un client ne voie que ses commandes, CSRF sur toutes les actions du panier, limitation des tentatives de connexion (5/min), contrôle d'accès par rôle sur `/admin`.
- **Tests fonctionnels isolés** : chaque test tourne dans une transaction annulée à la fin (`dama/doctrine-test-bundle`), et la base de test est reconstruite à partir des migrations, qui sont donc testées elles aussi.

```
src/
├── Cart/            Panier en session (CartService, CartItem)
├── Controller/      Boutique, panier, commande, compte, webhook Stripe
│   └── Admin/       Back-office EasyAdmin
├── DataFixtures/    Catalogue et commandes de démo
├── Entity/          User, Category, Product, Order, OrderItem
├── Enum/            OrderStatus
├── Form/            Inscription, adresse de livraison
├── Mailer/          Emails transactionnels
├── Order/           OrderFactory, OrderPaymentHandler, ShippingCalculator
├── Payment/         Interface + passerelles Stripe et simulée
├── Security/        OrderVoter
└── Twig/            Filtre |price, compteur du panier
```

## Installation en local

Prérequis : PHP 8.3 avec les extensions `intl` et `pdo_sqlite`, et Composer.

```bash
git clone https://github.com/VOTRE-PSEUDO/VOTRE-REPO.git && cd VOTRE-REPO
composer install
php bin/console doctrine:migrations:migrate -n && php bin/console doctrine:fixtures:load -n
```

Puis lancez le serveur : `symfony serve` (avec la [CLI Symfony](https://symfony.com/download)) ou `php -S 127.0.0.1:8000 -t public`, et ouvrez http://127.0.0.1:8000.

### Activer le vrai paiement Stripe (optionnel)

Créez un fichier `.env.local` avec votre clé **de test** (tableau de bord Stripe → mode test → clés API) :

```dotenv
STRIPE_SECRET_KEY=sk_test_...
# Optionnel, pour le webhook (stripe listen --forward-to localhost:8000/paiement/stripe/webhook)
STRIPE_WEBHOOK_SECRET=whsec_...
```

Carte de test : `4242 4242 4242 4242`, n'importe quelle date future, n'importe quel CVC.

## Tests et qualité

```bash
composer test     # PHPUnit : 48 tests unitaires et fonctionnels
composer cs       # vérification du style de code
```

La CI GitHub Actions lance à chaque push : audit de sécurité des dépendances, lint du container, de Twig, du YAML et du mapping Doctrine, PHP-CS-Fixer et PHPUnit.

## Déploiement

Le `Dockerfile` construit une image de production avec FrankenPHP. Au démarrage, elle applique les migrations et charge les données de démo si la base est vide. Il fonctionne sur tout hébergeur qui accepte un Dockerfile (Render, Railway, Fly.io…).

Variables d'environnement à définir chez l'hébergeur :

| Variable | Valeur |
|---|---|
| `APP_SECRET` | une chaîne aléatoire de 32 caractères |
| `DEFAULT_URI` | l'URL publique, ex. `https://ma-boutique.onrender.com` |
| `STRIPE_SECRET_KEY` | optionnel, clé de test Stripe |

> La base SQLite vit dans le conteneur : sur un hébergement gratuit, elle est réinitialisée à chaque redéploiement, ce qui convient bien à une démo.

## Captures d'écran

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

## Pistes d'amélioration 

- Analyse statique avec PHPStan
- Gestion de plusieurs adresses par client et choix du transporteur
- Codes promo
- Envoi des emails en asynchrone avec Symfony Messenger
- Base PostgreSQL en production

---

