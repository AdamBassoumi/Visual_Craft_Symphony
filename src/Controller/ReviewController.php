<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ReviewController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** One review per person and product: a second one replaces the first. */
    #[Route('/products/{id<\d+>}/review', name: 'review', methods: 'POST')]
    public function save(Request $request, Product $product, #[CurrentUser] User $user): Response
    {
        if ($product->shop->owner === $user) {
            throw $this->createAccessDeniedException('Nobody reviews their own product.');
        }
        $review = $product->getReviewBy($user) ?? new Review($product, $user);
        $form = $this->createForm(ReviewType::class, $review)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $review->writtenAt = new \DateTimeImmutable();
            $this->em->persist($review);
            $this->em->flush();
            $this->addFlash('done', 'Your review is online.');

            return $this->redirectToRoute('product', ['id' => $product->id]);
        }

        return $this->render('product/show.html.twig', ['product' => $product, 'form' => $form]);
    }

    #[Route('/reviews/{id<\d+>}/delete', name: 'review_delete', methods: 'POST')]
    #[IsCsrfTokenValid('delete')]
    public function delete(Review $review, #[CurrentUser] User $user): Response
    {
        if ($review->author !== $user && !$user->isAdmin) {
            throw $this->createAccessDeniedException();
        }
        $this->em->remove($review);
        $this->em->flush();
        $this->addFlash('done', 'The review is deleted.');

        return $this->redirectToRoute('product', ['id' => $review->product->id]);
    }
}
