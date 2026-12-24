<?php

namespace App\Tests;

use App\Entity\Product;
use App\Entity\Shop;
use App\Entity\User;
use App\Picture\PictureStore;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** Uses the site like a visitor does, on a fresh copy of the demo. */
final class SiteTest extends WebTestCase
{
    private KernelBrowser $browser;

    protected function setUp(): void
    {
        $folder = dirname(__DIR__).'/var';
        @unlink("$folder/test.db");
        array_map('unlink', glob("$folder/test-pictures/*"));

        $this->browser = self::createClient();
        $demo = new CommandTester((new Application(self::$kernel))->find('app:demo'));
        self::assertSame(0, $demo->execute([]), $demo->getDisplay());
        self::getContainer()->get('cache.rate_limiter')->clear();
    }

    public function testSearchesByColourCategoryAndWords(): void
    {
        self::assertCount(9, $this->names('/'));
        self::assertSame(['One-page résumé'], $this->names('/?color=green&search=margin'));
        self::assertSame(['Ribbed vase'], $this->names('/?search=POLYHEDRA+printed'));
        self::assertSame([], $this->names('/?search=100%25'));
        self::assertCount(9, $this->names('/?color=nonsense&category=99'));
    }

    public function testRegistersAndOpensAShopWithAProduct(): void
    {
        $this->browser->followRedirects();
        $this->browser->request('GET', '/register');
        $this->browser->submitForm('Create it', [
            'registration[name]' => 'Lou', 'registration[email]' => 'demo@example.com', 'registration[password]' => 'short',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'This email already has an account.');
        self::assertSelectorTextContains('main', 'Use at least 8 characters.');

        $this->browser->submitForm('Create it', [
            'registration[name]' => 'Lou', 'registration[email]' => 'lou@example.com', 'registration[password]' => 'long-enough',
        ]);
        $this->browser->clickLink('Open a shop');
        $this->browser->submitForm('Save', ['shop[name]' => 'Lou Paints']);
        $this->browser->clickLink('Add the first one');

        $fields = ['product[name]' => 'Blue', 'product[description]' => 'Just blue.', 'product[priceInCents]' => '3.50', 'product[category]' => '1'];
        $this->browser->submitForm('Save', ['product[picture]' => __FILE__] + $fields);
        self::assertSelectorTextContains('main', 'Choose a PNG, JPEG or WebP picture.');

        $this->browser->submitForm('Save', ['product[picture]' => $this->bluePicture()] + $fields);
        self::assertSelectorTextContains('h1', 'Blue');
        self::assertSelectorTextContains('.amount', '$3.50');
        self::assertContains('Blue', $this->names('/?color=blue'));
    }

    public function testOnlyTheOwnerOrAnAdminChangesAProduct(): void
    {
        $vase = $this->product('Ribbed vase');
        $edit = "/my-shop/products/$vase->id";

        $this->browser->request('GET', $edit);
        self::assertResponseRedirects('/login');
        foreach (['omar@example.com' => 403, 'ines@example.com' => 200, 'admin@example.com' => 200] as $email => $status) {
            $this->logIn($email);
            $this->browser->request('GET', $edit);
            self::assertResponseStatusCodeSame($status, $email);
        }

        $this->logIn('omar@example.com');
        $this->browser->request('POST', "$edit/delete");
        self::assertNotNull($this->product('Ribbed vase'));
        $this->browser->request('POST', '/my-shop/'.$vase->shop->id.'/delete');
        self::assertNotNull($this->product('Ribbed vase'));
    }

    public function testDeletingNeedsTheHiddenTokenAndRemovesThePicture(): void
    {
        $vase = $this->product('Ribbed vase');
        $picture = self::getContainer()->get(PictureStore::class)->path($vase->picture->file);
        $this->logIn('ines@example.com');

        $this->browser->request('POST', "/my-shop/products/$vase->id/delete");
        self::assertNotNull($this->product('Ribbed vase'));
        self::assertFileExists($picture);

        $this->browser->request('GET', "/products/$vase->id");
        $this->browser->submitForm('Delete');
        self::assertNull($this->product('Ribbed vase'));
        self::assertFileDoesNotExist($picture);
    }

    public function testReplacesTheFirstReviewWithTheSecond(): void
    {
        $this->browser->followRedirects();
        $id = $this->product('Ring stack')->id;
        $this->logIn('demo@example.com');
        foreach ([['2', 'It wobbles.'], ['5', 'It is meant to wobble.']] as [$stars, $text]) {
            $this->browser->request('GET', "/products/$id");
            $this->browser->submitForm('Publish', ['review[rating]' => $stars, 'review[text]' => $text]);
        }
        self::assertSelectorCount(1, '.reviews article');
        self::assertSelectorTextContains('.reviews', 'It is meant to wobble.');

        $this->logIn('ines@example.com');
        $this->browser->request('POST', "/products/$id/review");
        self::assertResponseStatusCodeSame(403);
    }

    public function testChangesTheAccountOnlyWithTheCurrentPassword(): void
    {
        $this->logIn('demo@example.com');
        $this->browser->request('GET', '/account');
        $change = ['profile[name]' => 'Sam', 'profile[email]' => 'sam@example.com', 'profile[newPassword]' => 'brand-new-one'];
        $this->browser->submitForm('Save', $change + ['profile[currentPassword]' => 'wrong']);
        self::assertResponseStatusCodeSame(422);
        $this->browser->submitForm('Save', $change + ['profile[currentPassword]' => 'demo-demo']);
        self::assertResponseRedirects('/account');

        $this->browser->restart();
        self::assertSame('/login', $this->pathAfterLogIn('sam@example.com', 'demo-demo'));
        self::assertSame('/', $this->pathAfterLogIn('sam@example.com', 'brand-new-one'));
    }

    public function testStopsGuessingPasswords(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->pathAfterLogIn('demo@example.com', "guess-$i");
        }
        self::assertSelectorTextContains('.error', 'Too many failed login attempts');
        self::assertSame('/login', $this->pathAfterLogIn('demo@example.com', 'demo-demo'));
    }

    public function testKeepsTheAdministrationForAdmins(): void
    {
        $this->logIn('ines@example.com');
        $this->browser->request('GET', '/admin/people');
        self::assertResponseStatusCodeSame(403);

        $this->browser->followRedirects();
        $this->logIn('admin@example.com');
        $this->browser->request('GET', '/admin/categories');
        self::assertSelectorNotExists('.rows .danger', 'A category with products cannot be deleted.');
        $this->browser->submitForm('Add', ['category[name]' => 'Fonts']);
        self::assertSelectorTextContains('.rows', 'Fonts');

        $ines = $this->em()->getRepository(User::class)->findOneBy(['email' => 'ines@example.com']);
        $page = $this->browser->request('GET', '/admin/people');
        $this->browser->submit($page->filter("form[action='/admin/people/$ines->id/delete']")->form());
        self::assertNull($this->em()->getRepository(Shop::class)->findOneBy(['name' => 'Polyhedra']));
        self::assertCount(5, $this->names('/'));
    }

    public function testDownloadsAPictureAndMissesPolitely(): void
    {
        $id = $this->product('One-page résumé')->id;
        $this->browser->request('GET', "/products/$id/download");
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=one-page-resume.webp');
        $this->browser->request('GET', '/products/999');
        self::assertResponseStatusCodeSame(404);
    }

    /** @return list<string> the names of the products on a page */
    private function names(string $url): array
    {
        return $this->browser->request('GET', $url)->filter('.gallery strong')->each(fn ($name) => $name->text());
    }

    private function em(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em;
    }

    private function product(string $name): ?Product
    {
        return $this->em()->getRepository(Product::class)->findOneBy(['name' => $name]);
    }

    private function logIn(string $email): void
    {
        $this->browser->loginUser($this->em()->getRepository(User::class)->findOneBy(['email' => $email]));
    }

    private function pathAfterLogIn(string $email, string $password): string
    {
        $this->browser->followRedirects();
        $this->browser->request('GET', '/login');
        $this->browser->submitForm('Log in', ['_username' => $email, '_password' => $password]);

        return $this->browser->getRequest()->getPathInfo();
    }

    private function bluePicture(): string
    {
        $picture = imagecreatetruecolor(300, 200);
        imagefill($picture, 0, 0, 0x2F6FDB);
        imagepng($picture, $path = tempnam(sys_get_temp_dir(), 'blue'));

        return $path;
    }
}
