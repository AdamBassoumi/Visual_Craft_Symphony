<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['product_id', 'author_id'])]
class Review
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Choose a number of stars.'), Assert\Range(min: 1, max: 5)]
    public ?int $rating = null;

    #[ORM\Column(length: 1000)]
    #[Assert\NotBlank(message: 'Write a few words.'), Assert\Length(max: 1000)]
    public string $text = '';

    #[ORM\Column]
    public \DateTimeImmutable $writtenAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'reviews'), ORM\JoinColumn(nullable: false)]
        public Product $product,
        #[ORM\ManyToOne(inversedBy: 'reviews'), ORM\JoinColumn(nullable: false)]
        public User $author,
    ) {
        $this->writtenAt = new \DateTimeImmutable();
    }
}
