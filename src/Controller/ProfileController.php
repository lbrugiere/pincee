<?php

namespace App\Controller;

use App\Entity\User;
use App\Interface\UserManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\SecurityBundle\Security;

#[IsGranted('ROLE_MEMBER')]
final class ProfileController extends AbstractController
{
    #[Route('/profil', name: 'app_profile')]
    public function index(): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->render('admin/index.html.twig', [
                'user' => $user,
            ]);
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/profil/supprimer', name: 'app_profile_delete', methods: ['GET', 'POST'])]
    public function delete( Request $request, UserManagerInterface $userManager, UserPasswordHasherInterface $passwordHasher, Security $security
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('delete_account', $request->request->get('_token'))) {
                $this->addFlash('error', 'Une erreur est survenue. Veuillez réessayer.');

                return $this->redirectToRoute('app_profile_delete');
            }

            $password = $request->request->get('password');

            if (!is_string($password) || !$passwordHasher->isPasswordValid($user, $password)) {
                $this->addFlash('error', 'Le mot de passe saisi est incorrect.');

                return $this->redirectToRoute('app_profile_delete');
            }

            $userManager->delete($user);
            $response = $security->logout(false);
            $this->addFlash('success', 'Votre compte a bien été supprimé.');
            return $response ?? $this->redirect('/');
        }

        return $this->render('profile/delete.html.twig');
    }
}