<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Order\ShippingCalculator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Données de démo : php bin/console doctrine:fixtures:load.
 *
 * Comptes : admin@boutique.test / Admin1234 — client@boutique.test / Client1234
 */
final class AppFixtures extends Fixture
{
    public const ADMIN_EMAIL = 'admin@boutique.test';
    public const ADMIN_PASSWORD = 'Admin1234';
    public const CUSTOMER_EMAIL = 'client@boutique.test';
    public const CUSTOMER_PASSWORD = 'Client1234';

    /** [catégorie => [[nom, sous-titre, prix en centimes, stock, mis en avant], ...]] */
    private const CATALOG = [
        'Vêtements' => [
            ['Marinière en coton bio', 'Rayures bleu marine, tricotée en Bretagne', 5900, 24, true],
            ['Pull col rond en laine mérinos', 'Maille fine, fabriqué dans l\'Aube', 8900, 12, false],
            ['Chemise Oxford blanche', 'Coton tissé et cousu dans les Vosges', 7500, 18, false],
            ['Veste de travail en moleskine', 'La veste bleue des ateliers, version 2026', 14900, 6, true],
            ['T-shirt épais en jersey', 'Coton 220 g/m², coupe droite', 3500, 40, false],
            ['Jean brut selvedge', 'Toile denim confectionnée à Marseille', 12900, 3, false],
        ],
        'Chaussures' => [
            ['Baskets en cuir blanc', 'Semelle caoutchouc, montées à Romans-sur-Isère', 13900, 10, true],
            ['Espadrilles en toile', 'Corde de jute tressée au Pays basque', 3900, 30, false],
            ['Bottines chelsea en daim', 'Cuir tanné en Dordogne', 18900, 4, false],
            ['Chaussons en feutre de laine', 'Parfaits pour l\'hiver', 4500, 22, false],
        ],
        'Accessoires' => [
            ['Sac cabas en toile de lin', 'Lin cultivé et tissé en Normandie', 4900, 15, true],
            ['Ceinture en cuir pleine fleur', 'Boucle en laiton massif', 5500, 20, false],
            ['Bonnet en laine côtelée', 'Tricoté dans le Tarn', 2900, 35, false],
            ['Montre automatique', 'Assemblée dans le Doubs, bracelet cuir', 34900, 2, true],
            ['Portefeuille en cuir', 'Six emplacements, cousu main', 6500, 0, false],
        ],
        'Maison' => [
            ['Bougie parfumée figuier', 'Cire végétale coulée à Grasse', 3200, 50, true],
            ['Plaid en laine des Pyrénées', '130 × 180 cm, tissé à Lavelanet', 11900, 8, false],
            ['Mug en grès émaillé', 'Tourné à la main en Bourgogne', 2400, 26, false],
            ['Linge de lit en lin lavé', 'Housse de couette 240 × 220 cm', 18900, 5, false],
            ['Couteau de poche pliant', 'Lame inox forgée à Thiers', 6900, 14, true],
        ],
        'Épicerie fine' => [
            ['Coffret de thés bio', 'Six mélanges assemblés à Paris', 3400, 40, false],
            ['Miel de lavande', 'Pot de 500 g, récolté en Provence', 1490, 60, false],
            ['Huile d\'olive vierge extra', 'Moulin de la vallée des Baux', 2290, 25, true],
            ['Caramels au beurre salé', 'Boîte en métal de 250 g', 990, 80, false],
        ],
        'Beauté' => [
            ['Savon de Marseille à l\'huile d\'olive', 'Cuit au chaudron, 72 % d\'huile', 690, 100, false],
            ['Crème mains au lait d\'ânesse', 'Tube de 75 ml', 1590, 45, false],
            ['Eau de Cologne aux agrumes', 'Flacon de 100 ml, distillée à Grasse', 4900, 12, true],
        ],
    ];

    private Generator $faker;

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly SluggerInterface $slugger,
        private readonly ShippingCalculator $shipping,
    ) {
        $this->faker = Factory::create('fr_BE');
        $this->faker->seed(2026);
    }

    public function load(ObjectManager $manager): void
    {
        $products = $this->loadCatalog($manager);
        $customers = $this->loadUsers($manager);
        $manager->flush();

        $this->loadOrders($manager, $customers, $products);
        $manager->flush();
    }

    /** @return list<Product> */
    private function loadCatalog(ObjectManager $manager): array
    {
        $products = [];
        $daysAgo = 0;

        foreach (self::CATALOG as $categoryName => $items) {
            $category = (new Category())
                ->setName($categoryName)
                ->setSlug($this->slug($categoryName));
            $manager->persist($category);

            foreach ($items as [$name, $subtitle, $price, $stock, $featured]) {
                $product = (new Product())
                    ->setName($name)
                    ->setSlug($this->slug($name))
                    ->setSubtitle($subtitle)
                    ->setDescription($this->description($name, $subtitle))
                    ->setPrice($price)
                    ->setStock($stock)
                    ->setIsFeatured($featured)
                    ->setCategory($category);
                $this->setCreatedAt($product, new \DateTimeImmutable(\sprintf('-%d days', $daysAgo += 2)));

                $manager->persist($product);
                $products[] = $product;
            }
        }

        return $products;
    }

    /** @return list<User> */
    private function loadUsers(ObjectManager $manager): array
    {
        $admin = $this->createUser('Camille', 'Martin', self::ADMIN_EMAIL, self::ADMIN_PASSWORD, ['ROLE_ADMIN']);
        $manager->persist($admin);

        $customers = [$this->createUser('Lucas', 'Dubois', self::CUSTOMER_EMAIL, self::CUSTOMER_PASSWORD)];
        for ($i = 0; $i < 18; ++$i) {
            $firstname = $this->faker->firstName();
            $lastname = $this->faker->lastName();
            $email = $this->slug($firstname.'.'.$lastname).$i.'@exemple.be';
            $customers[] = $this->createUser($firstname, $lastname, str_replace('-', '.', $email), 'Password123');
        }

        foreach ($customers as $customer) {
            $manager->persist($customer);
        }

        return $customers;
    }

    /**
     * @param list<User>    $customers
     * @param list<Product> $products
     */
    private function loadOrders(ObjectManager $manager, array $customers, array $products): void
    {
        $available = array_values(array_filter($products, static fn (Product $p): bool => $p->getStock() > 0));

        foreach ($customers as $index => $customer) {
            $orderCount = 0 === $index ? 3 : $this->faker->numberBetween(0, 3);

            for ($i = 0; $i < $orderCount; ++$i) {
                /** @var list<Product> $picked */
                $picked = $this->faker->randomElements($available, $this->faker->numberBetween(1, 4));
                $subtotal = 0;
                $lines = [];
                foreach ($picked as $product) {
                    $quantity = $this->faker->numberBetween(1, 2);
                    $lines[] = [$product, $quantity];
                    $subtotal += $product->getPrice() * $quantity;
                }

                $order = new Order($customer, $this->address($customer), $this->shipping->calculate($subtotal));
                foreach ($lines as [$product, $quantity]) {
                    $order->addItem($product, $quantity);
                }

                $status = $this->faker->randomElement([OrderStatus::Paid, OrderStatus::Paid, OrderStatus::Shipped, OrderStatus::Shipped, OrderStatus::Pending, OrderStatus::Cancelled]);
                if (OrderStatus::Pending !== $status && OrderStatus::Cancelled !== $status) {
                    $order->markAsPaid();
                }
                $order->setStatus($status);
                $this->setCreatedAt($order, \DateTimeImmutable::createFromMutable($this->faker->dateTimeBetween('-60 days', '-1 day')));

                $manager->persist($order);
            }
        }
    }

    /** @param list<string> $roles */
    private function createUser(string $firstname, string $lastname, string $email, string $password, array $roles = []): User
    {
        $user = (new User())
            ->setFirstname($firstname)
            ->setLastname($lastname)
            ->setEmail($email)
            ->setRoles($roles);

        return $user->setPassword($this->hasher->hashPassword($user, $password));
    }

    private function address(User $user): string
    {
        return implode("\n", [
            $user->getFullName(),
            $this->faker->streetAddress(),
            $this->faker->postcode().' '.$this->faker->city(),
            'Belgique',
        ]);
    }

    private function description(string $name, string $subtitle): string
    {
        return \sprintf(
            "%s — %s.\n\nFabriqué en France par un atelier indépendant que nous avons sélectionné pour la qualité de son savoir-faire. Chaque pièce est contrôlée avant expédition.\n\n%s",
            $name,
            $subtitle,
            $this->faker->randomElement([
                'Conçu pour durer : matières robustes, finitions soignées et réparabilité pensée dès la conception.',
                'Une production en petites séries, pour limiter les invendus et garantir une qualité constante.',
                'Livré dans un emballage recyclé et sans plastique.',
            ]),
        );
    }

    private function slug(string $text): string
    {
        return $this->slugger->slug($text)->lower()->toString();
    }

    /** Antidate une entité (date de création privée, sans setter public). */
    private function setCreatedAt(object $entity, \DateTimeImmutable $date): void
    {
        (new \ReflectionProperty($entity, 'createdAt'))->setValue($entity, $date);
    }
}
