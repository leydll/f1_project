<?php

namespace App\Controller;
use App\Entity\User;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/user')]
class UserController extends AbstractController
{
    #[Route('/create', name: 'create_user', methods: ['POST'])]
    public function createUser(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse
    {
        $content = json_decode($request->getContent(), true);

        if (!\is_array($content) || !isset($content['email']) || !isset($content['password'])) {
            return new JsonResponse(['message' => 'Champ email ou mot de passe manquant.'], Response::HTTP_BAD_REQUEST);
        }
        $user = new User();
        $user->setEmail($content['email']);

        $hashedPassword = $passwordHasher->hashPassword(
            $user,
            $content['password']
        );
        $user->setPassword($hashedPassword);
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);

        $entityManager->flush();

        return new JsonResponse([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
        ], Response::HTTP_CREATED);
    }
}
