<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Contraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: "users")]
#[UniqueEntity(field: ['email'], message: 'Email already registered.')]
#[UniqueEntity(field: ['id'], message: 'Id exists, Try again.')]

class User{

    #[ORM\Id]
    #[ORM\Column(length: 50, type: 'string', unique: true)]
    private ?string $id = null;

    #[ORM\Column(length: 225)]
    private ?string $name = null;

    #[ORM\Column(length: 150, unique: true)]
    private ?string $email = null;

    #[ORM\Column (length: 500)]
    private ?string $password = null;

    public function getId(): ?string { return $this->id;}
    public function getName(): ?string { return $this->name;}
    public function getEmail(): ?string { return $this->email;}
    public function getPassword(): ?string { return $this->password;}

    public function setId(string $id): static{ return $this->id = $id;}
    public function setName(string $name): ?string {return $this->name = $name;}
    public function setEmail(string $email): ?string { return $this->email = $email;}
    public function setPassword(string $password): ?string {return $this->password = $password;}

}