<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController{
    #[Route('/dashboard', name:'app_dashboard')]
    public function dashboard(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
        $userId  = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_login');
        }

        $user = $userRepository->find($userId);

        if (!$user) {
            $session->invalidate();
            return $this->redirectToRoute('app_login');
        }

        return $this->render('home/dashboard.html.twig', [
            'user' => $user, 
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['POST'])]
    public function logout(Request $request): Response
    {
        if ($this->isCsrfTokenValid('logout', (string) $request->request->get('_token'))) {
            $request->getSession()->invalidate();
        }

        return $this->redirectToRoute('app_login');
    }

}