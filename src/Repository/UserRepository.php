<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;


class UserRepository extends ServiceEntityRepository{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmail(string $email): ?User{
      return $this->findOneBy(['email' => strtolower($email)]);
    }

    public function emailExists(string $email): bool{
        return $this->count(['email' => strtolower($email)]) > 0;
    }
    
    public function createUser(User $user){
        $query = 'INSERT INTO users (id, name, email, password, created_at, updated_at) VALUES (:id, :name, :email, :password, :createdAt, :updatedAt)';
        
        try {
            $stmt = $this->connection->prepare($query);
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':name', $name);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':password', $password);
            $stmt->bindValue(':createdAt', $createdAt);
            $stmt->bindValue(':updatedAt', $updatedAt);
            $stmt->executeStatement();

            return $user;
        } catch (DbalException $e) {
            error_log('Error creating User: ' . $e->getMessage());
            throw new \RuntimeException('Registration error');
        }
        
    }
}