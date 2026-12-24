<?php

namespace App\Controller;

use App\Entity\Shop;
use App\Entity\User;
use App\Form\ShopType;
use App\Security\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ShopController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/shops/{id<\d+>}', name: 'shop', methods: 'GET')]
    public function show(Shop $shop): Response
    {
        return $this->render('shop/show.html.twig', ['shop' => $shop]);
    }

    /** Opens a shop, or goes to the one this person already has. */
    #[Route('/my-shop', name: 'my_shop')]
    public function mine(Request $request, #[CurrentUser] User $user): Response
    {
        if ($user->shop) {
            return $this->redirectToRoute('shop', ['id' => $user->shop->id]);
        }
        $shop = new Shop($user);
        // The user only gets the shop once it is saved.
        $user->shop = null;

        return $this->edit($request, $shop);
    }

    #[Route('/my-shop/{id<\d+>}', name: 'shop_edit')]
    #[IsGranted(OwnerVoter::CHANGE, 'shop')]
    public function edit(Request $request, Shop $shop): Response
    {
        $form = $this->createForm(ShopType::class, $shop)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($shop);
            $this->em->flush();
            $this->addFlash('done', "“{$shop->name}” is saved.");

            return $this->redirectToRoute('shop', ['id' => $shop->id]);
        }

        return $this->render('shop/form.html.twig', ['shop' => $shop, 'form' => $form]);
    }

    #[Route('/my-shop/{id<\d+>}/delete', name: 'shop_delete', methods: 'POST')]
    #[IsGranted(OwnerVoter::CHANGE, 'shop')]
    #[IsCsrfTokenValid('delete')]
    public function delete(Shop $shop): Response
    {
        $shop->owner->shop = null;
        $this->em->remove($shop);
        $this->em->flush();
        $this->addFlash('done', "“{$shop->name}” is closed.");

        return $this->redirectToRoute('home');
    }
}
