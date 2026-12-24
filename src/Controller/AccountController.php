<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfileType;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwords,
    ) {
    }

    #[Route('/login', name: 'login')]
    public function login(Request $request, AuthenticationUtils $attempt): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('home');
        }

        return $this->render('account/login.html.twig', [
            'email' => $attempt->getLastUsername(),
            'error' => $attempt->getLastAuthenticationError(),
            'product' => $request->query->getInt('product'),
        ]);
    }

    #[Route('/register', name: 'register')]
    public function register(Request $request, Security $security): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('home');
        }
        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->passwordHash = $this->passwords->hashPassword($user, $form->get('password')->getData());
            $this->em->persist($user);
            $this->em->flush();
            $security->login($user, 'form_login');
            $this->addFlash('done', "Welcome, {$user->name}.");

            return $this->redirectToRoute('home');
        }

        return $this->render('account/register.html.twig', ['form' => $form]);
    }

    #[Route('/account', name: 'account')]
    public function profile(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ProfileType::class, $user)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($password = $form->get('newPassword')->getData()) {
                $user->passwordHash = $this->passwords->hashPassword($user, $password);
            }
            $this->em->flush();
            $this->addFlash('done', 'Your account is saved.');

            return $this->redirectToRoute('account');
        }
        $response = $this->render('account/profile.html.twig', ['form' => $form]);
        if ($form->isSubmitted()) {
            // Refused values must not stay on the logged-in user.
            $this->em->refresh($user);
        }

        return $response;
    }
}
