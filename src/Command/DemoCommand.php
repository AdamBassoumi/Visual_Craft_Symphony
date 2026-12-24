<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Review;
use App\Entity\Shop;
use App\Entity\User;
use App\Picture\PictureStore;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand('app:demo', 'Fills an empty database with made-up shops')]
final class DemoCommand
{
    private const PASSWORD = 'demo-demo';

    /** File name => name, shop, category, price in cents, description. The last one is shown first. */
    private const PRODUCTS = [
        'pitch-deck' => ['Pitch deck', 'Margin Notes', 'Templates', 1800, 'Twelve slides for people who would rather talk than design. Charts included.'],
        'dune-field' => ['Dune field', 'Polyhedra', '3D models', 2400, 'A seamless desert to put something in the middle of.'],
        'citrus-pattern' => ['Citrus pattern', 'Studio Marea', 'Illustrations', 900, 'A repeating tile for wrapping paper, phone cases and kitchen walls.'],
        'one-page-resume' => ['One-page résumé', 'Margin Notes', 'Templates', 700, 'One page, two columns, room for a photo. Swap the green in one place.'],
        'ring-stack' => ['Ring stack', 'Polyhedra', '3D models', 1200, 'Four rings, four materials, slightly out of balance on purpose.'],
        'club-poster' => ['Club poster', 'Margin Notes', 'Templates', 1100, 'A3, two inks, and a spiral that can be read from across the street.'],
        'night-swim' => ['Night swim', 'Studio Marea', 'Illustrations', 1600, 'One swimmer, a full moon and nobody else on the beach.'],
        'low-poly-planet' => ['Low-poly planet', 'Polyhedra', '3D models', 1900, '1,280 faces, two oceans and one ice cap. Ready to spin.'],
        'ribbed-vase' => ['Ribbed vase', 'Polyhedra', '3D models', 1500, 'Sixty-four ribs that catch the light. Closed at the bottom, so it can be printed.'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PictureStore $pictures,
        private readonly UserPasswordHasherInterface $passwords,
        private readonly string $projectFolder,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if ('prod' === $this->environment) {
            $io->error('The demo accounts have a public password, so they are not for a real site.');

            return Command::FAILURE;
        }
        if (!is_dir($this->projectFolder.'/var')) {
            mkdir($this->projectFolder.'/var');
        }
        if ($this->em->getConnection()->createSchemaManager()->listTableNames()) {
            $io->error('The database is not empty. Nothing was changed.');

            return Command::FAILURE;
        }
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $shops = [
            'Polyhedra' => $this->shop('Ines', 'ines@example.com', 'Polyhedra', 'Small 3D models with visible corners.'),
            'Margin Notes' => $this->shop('Omar', 'omar@example.com', 'Margin Notes', 'Templates for paper and slides.'),
            'Studio Marea' => $this->shop('Vera', 'vera@example.com', 'Studio Marea', 'Pictures of summer, drawn in winter.'),
        ];
        $visitor = $this->person('Sam', 'demo@example.com');
        $this->person('Admin', 'admin@example.com')->isAdmin = true;

        $categories = [];
        foreach (['3D models', 'Illustrations', 'Templates'] as $name) {
            $this->em->persist($categories[$name] = new Category());
            $categories[$name]->name = $name;
        }
        $products = [];
        foreach (self::PRODUCTS as $file => [$name, $shop, $category, $price, $description]) {
            $this->em->persist($product = $products[$file] = new Product($shops[$shop]));
            $product->name = $name;
            $product->description = $description;
            $product->priceInCents = $price;
            $product->category = $categories[$category];
            $product->picture = $this->pictures->add("$this->projectFolder/demo/$file.webp");
            $this->em->flush();
        }
        $this->review($products['ribbed-vase'], $visitor, 5, 'Printed it twice, once by accident. Both are in the window.');
        $this->review($products['ribbed-vase'], $shops['Studio Marea']->owner, 4, 'Lovely ribs. I made the neck a little wider.');
        $this->review($products['night-swim'], $visitor, 5, 'It hangs in the bathroom, where it belongs.');
        $this->review($products['club-poster'], $shops['Polyhedra']->owner, 4, 'My neighbour asked who was playing.');
        $this->em->flush();

        $io->success('The demo is ready. Log in as demo@example.com, ines@example.com (has a shop) or admin@example.com. The password is '.self::PASSWORD.'.');

        return Command::SUCCESS;
    }

    private function person(string $name, string $email): User
    {
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->passwordHash = $this->passwords->hashPassword($user, self::PASSWORD);
        $this->em->persist($user);

        return $user;
    }

    private function shop(string $owner, string $email, string $name, string $description): Shop
    {
        $shop = new Shop($this->person($owner, $email));
        $shop->name = $name;
        $shop->description = $description;
        $this->em->persist($shop);

        return $shop;
    }

    private function review(Product $product, User $author, int $rating, string $text): void
    {
        $review = new Review($product, $author);
        $review->rating = $rating;
        $review->text = $text;
        $this->em->persist($review);
    }
}
