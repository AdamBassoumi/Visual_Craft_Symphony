<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\User;
use App\Form\ProductType;
use App\Form\ReviewType;
use App\Picture\PictureStore;
use App\Security\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class ProductController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PictureStore $pictures,
    ) {
    }

    #[Route('/products/{id<\d+>}', name: 'product', methods: 'GET')]
    public function show(Product $product, #[CurrentUser] ?User $user): Response
    {
        $canReview = $user && $product->shop->owner !== $user;

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'form' => $canReview ? $this->createForm(ReviewType::class, $product->getReviewBy($user), [
                'action' => $this->generateUrl('review', ['id' => $product->id]),
            ]) : null,
        ]);
    }

    #[Route('/products/{id<\d+>}/download', name: 'product_download', methods: 'GET')]
    public function download(Product $product): Response
    {
        $name = (new AsciiSlugger())->slug($product->name)->lower();

        return $this->file($this->pictures->path($product->picture->file), $name.'.webp');
    }

    #[Route('/my-shop/products/new', name: 'product_new')]
    public function new(Request $request, #[CurrentUser] User $user): Response
    {
        return $user->shop
            ? $this->edit($request, new Product($user->shop))
            : $this->redirectToRoute('my_shop');
    }

    #[Route('/my-shop/products/{id<\d+>}', name: 'product_edit')]
    #[IsGranted(OwnerVoter::CHANGE, 'product')]
    public function edit(Request $request, Product $product): Response
    {
        $form = $this->createForm(ProductType::class, $product)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $previous = $product->picture;
            $upload = $form->get('picture')->getData();
            if ($upload) {
                $product->picture = $this->pictures->add($upload->getPathname());
            }
            $this->em->persist($product);
            $this->em->flush();
            if ($upload && $previous) {
                $this->pictures->remove($previous);
            }
            $this->addFlash('done', "“{$product->name}” is saved.");

            return $this->redirectToRoute('product', ['id' => $product->id]);
        }

        return $this->render('product/form.html.twig', ['product' => $product, 'form' => $form]);
    }

    #[Route('/my-shop/products/{id<\d+>}/delete', name: 'product_delete', methods: 'POST')]
    #[IsGranted(OwnerVoter::CHANGE, 'product')]
    #[IsCsrfTokenValid('delete')]
    public function delete(Product $product): Response
    {
        $this->em->remove($product);
        $this->em->flush();
        $this->addFlash('done', "“{$product->name}” is deleted.");

        return $this->redirectToRoute('shop', ['id' => $product->shop->id]);
    }
}
