<?php 

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController{
    #[Route('/register', name: 'app_register')]
    public function register(): response{
        return $this->render('home/register.html.twig');

    }

    #[Route ('/login', name: 'app_login')]
    public function login(): response{
        return $this->render('home/login.html.twig');
    }

}