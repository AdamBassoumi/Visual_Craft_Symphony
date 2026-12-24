<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'account')]
#[UniqueEntity('email', message: 'This email already has an account.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Enter your name.'), Assert\Length(max: 80)]
    public string $name = '';

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Enter your email.'), Assert\Email(message: 'This is not an email address.'), Assert\Length(max: 180)]
    public string $email = '';

    #[ORM\Column]
    public string $passwordHash = '';

    #[ORM\Column]
    public bool $isAdmin = false;

    #[ORM\OneToOne(mappedBy: 'owner', cascade: ['remove'])]
    public ?Shop $shop = null;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'author', cascade: ['remove'])]
    public Collection $reviews;

    public function __construct()
    {
        $this->reviews = new ArrayCollection();
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getRoles(): array
    {
        return $this->isAdmin ? ['ROLE_USER', 'ROLE_ADMIN'] : ['ROLE_USER'];
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
