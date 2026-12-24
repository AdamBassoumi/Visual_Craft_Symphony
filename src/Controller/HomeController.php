<?php

namespace App\Controller;

use App\Entity\Category;
use App\Picture\Palette;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: 'GET')]
    public function __invoke(Request $request, ProductRepository $products, EntityManagerInterface $em): Response
    {
        $categories = $em->getRepository(Category::class);
        $category = $categories->find((int) $request->query->getString('category'));
        $hue = $request->query->getString('color');
        $hue = in_array($hue, Palette::HUES, true) ? $hue : '';
        $search = trim($request->query->getString('search'));

        return $this->render('home.html.twig', [
            'products' => $products->search($search, $category, $hue),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'hues' => Palette::HUES,
            // What is chosen now, without the empty parts, so that a link can change one of them.
            'chosen' => array_filter(['color' => $hue, 'category' => $category?->id, 'search' => $search]),
        ]);
    }
}
