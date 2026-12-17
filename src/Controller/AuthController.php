<?php 

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;
use Throwable;
use App\Controller\DashboardController;

class AuthController extends AbstractController{

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response{
        
        if($request->isMethod('GET')){
            return $this->render('home/register.html.twig', [
                'errors' => [],
                'data' => []
            ]);
        }
        
        $id = uniqid();
        $timeStamp = new \DateTimeImmutable();
        $name = trim((string) $request->request->get('name', ''));
        $email = strtolower(trim((string) $request->request->get('email', '')));
        $password = (string) $request->request->get('password', '');
        $token = $request->request->get('_token');

        if (!is_string($token) || !$this->isCsrfTokenValid('register', $token)) {
            $this->addFlash('error', 'Unable to complete, Please try again');
            return $this->redirectToRoute('app_register');
        }

        if($name === ''){
            $errors['name'] = "Field must not be empty.";
        }elseif(strlen($name) < 2){
            $errors['name'] = "Name must be at least 2 characters.";
        }
        
        if($email === ''){
            $errors['email'] = 'Field must not be empty.';

        }elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $errors['email'] = 'Please enter a valid email address.';

        }elseif($userRepository->emailExists($email)){
            $errors['email'] = 'This email is already registered.'; 
        }

        if($password === ''){
            $errors['password'] = 'Field must not be empty';

        }elseif(!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)){
            $errors['password'] = 'Password must include a letter and a number';

        }elseif(strlen($password) < 8){
            $errors['password'] = 'Password must be atleast 8 characters';
        }

        if(!empty($errors)){
            return $this->render('home/register.html.twig', [
                'errors' => $errors,
                'data' => ['name' => $name, 'email' => $email, 'password' => $password]
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $user = new User();
        $user->setId($id);
        $user->setName($name);
        $user->setEmail($email);
        $user->setPassword($passwordHash);
        $user->setCreatedAt($timeStamp);
        $user->setUpdatedAt($timeStamp);

        $entityManager->persist($user);
        $entityManager->flush();

        $this->addFlash('success', 'Account created. Please log in.');

        return $this->redirectToRoute('app_login');

    }

    #[Route ('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request, UserRepository $userRepository,SessionInterface $session, LoggerInterface $logger, mailerInterface $mailer): Response{
        
        if($request->isMethod('GET')){
            return $this->render('home/login.html.twig', [
                'error' => [],
                'data' => []
            ]);
        }

        $error = [];

        $email = strtolower(trim((string) $request->request->get('email', '')));
        $password = (string) $request->request->get('password', '');
        $token = $request->request->get('_token');

        if (!is_string($token) || !$this->isCsrfTokenValid('login', $token)) {
            $this->addFlash('error', 'Session expired, Please login');
            return $this->redirectToRoute('app_login');
        }

        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $error['email'] = "Please enter a valid email address";
        }

        if($password === ''){
            $error['password'] = 'Please enter your password.';
        }
        
        $user = $userRepository->findOneByEmail($email);
        $passwordHash = password_verify($password, $user->getPassword());
            
        if(!$user || !$passwordHash){
            $logger->warning('Failed login attempt', [
                'email' => $email,
                'ip' => $request->getClientIp(),
            ]);

            $this->addFlash('error', 'Invalid email or password.');
            $error['password'] = 'Invalid email or password.';
        }

        if(!empty($error)){
            return $this->render('home/login.html.twig', [
                'error' => $error,
                'data' => ['email' => $email]
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $verificationToken = random_int(100000, 999999);
        $request->getSession()->migrate(true);
        $request->getSession()->set('email_verification', 
            [
                'user_id' => $user->getId(),
                'email' => $user->getEmail(),
                'token_hash' => password_hash($verificationToken, PASSWORD_DEFAULT),
                'expires_at' => time() + 600,
                'attempts' => 0
        ]);

        $emailVerification = (new Email())
            ->from('adekelvin369@gmail.com')
            ->to($user->getEmail())
            ->subject('Your Login Verification Code')
            ->text("Your verification code is: {$verificationToken}\n\nThis code expires in 10 minutes.");

            try {
                $mailer->send($emailVerification);
            } catch (Throwable $e) {
                $session->remove('email_verification');
                $logger->error('Failed to send email verification', [
                    'email' => $user->getEmail(),
                    'error' => $e->getMessage(),
                ]);

                $this->addFlash('error', 'Could not send verification email. Please try again.');
                return $this->redirectToRoute('app_login');
            }

            $this->addFlash('info', 'A 6-digit verification code has been sent to your email.');
            return $this->redirectToRoute('app_verify_login');
        }

    #[Route('/verify_login', name: 'app_verify_login', methods: ['GET', 'POST'])]
    public function verifyLogin(Request $request, LoggerInterface $logger): Response{
        $session = $request->getSession();
        $verification = $session->get('email_verification');

        if ($request->isMethod('GET')) {
            return $this->render('home/verifyLogin.html.twig', ['error' => []]);
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('verify_login', $token)) {
            $this->addFlash('error', 'Invalid or expired security token.');
            return $this->redirectToRoute('app_verify_login');
        }

        if (time() > $verification['expires_at']) {
            $session->remove('email_verification');
            $this->addFlash('error', 'Verification code expired. Please log in again.');
            return $this->redirectToRoute('app_login');
        }

        $tokenVerification = trim((string) $request->request->get('token', ''));
        if(!password_verify($tokenVerification, $verification['token_hash'])){
            $verification[attempts] + 1;

            if($verification[attempts] >= 3){
                $session->remove('email_verification');
                $logger->warning('email verification limit reached', ['user_id' => $pending['user_id']]);
                $this->addFlash('error', 'Too many failed attempts. Please log in again.');
                return $this->redirectToRoute('app_login');
            }

            $session->set('email_verification', $verification);
            $this->addFlash('error', 'Invalid verification code.');
            return $this->render('home/verify_login.html.twig', [
                'error' => ['code' => 'Incorrect code. Please check your email and try again.']
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $userId = $verification['user_id'];
        $session->remove('email_verification');
        $session->migrate(true);
        $session->set('user_id', $userId);
        $session->set('last_activity', time());
        
        $this->addFlash('success', 'Login successful! Welcome back.');
        return $this->redirectToRoute('app_dashboard');
    }
}

