<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use App\Form\CategoryType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/categories', name: 'categories')]
    public function categories(Request $request): Response
    {
        return $this->saveCategory($request, new Category());
    }

    #[Route('/categories/{id<\d+>}', name: 'category_edit')]
    public function saveCategory(Request $request, Category $category): Response
    {
        $form = $this->createForm(CategoryType::class, $category)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($category);
            $this->em->flush();
            $this->addFlash('done', "“{$category->name}” is saved.");

            return $this->redirectToRoute('categories');
        }
        $rows = $this->em->createQuery(
            'SELECT category.id, category.name, COUNT(product.id) AS products
             FROM '.Category::class.' category LEFT JOIN '.Product::class.' product WITH product.category = category
             GROUP BY category.id, category.name ORDER BY category.name'
        )->getResult();

        return $this->render('admin/categories.html.twig', ['rows' => $rows, 'category' => $category, 'form' => $form]);
    }

    #[Route('/categories/{id<\d+>}/delete', name: 'category_delete', methods: 'POST')]
    #[IsCsrfTokenValid('delete')]
    public function deleteCategory(Category $category): Response
    {
        if ($this->em->getRepository(Product::class)->count(['category' => $category])) {
            $this->addFlash('refused', "“{$category->name}” still has products.");
        } else {
            $this->em->remove($category);
            $this->em->flush();
            $this->addFlash('done', "“{$category->name}” is deleted.");
        }

        return $this->redirectToRoute('categories');
    }

    #[Route('/people', name: 'people', methods: 'GET')]
    public function people(): Response
    {
        return $this->render('admin/people.html.twig', [
            'people' => $this->em->getRepository(User::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/people/{id<\d+>}/delete', name: 'person_delete', methods: 'POST')]
    #[IsCsrfTokenValid('delete')]
    public function deletePerson(User $person): Response
    {
        if ($person->isAdmin) {
            throw $this->createAccessDeniedException('An administrator cannot be deleted here.');
        }
        $this->em->remove($person);
        $this->em->flush();
        $this->addFlash('done', "{$person->name}'s account is deleted.");

        return $this->redirectToRoute('people');
    }
}
