<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Give it a name.'), Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 2000)]
    #[Assert\NotBlank(message: 'Describe it in a sentence or two.'), Assert\Length(max: 2000)]
    public string $description = '';

    #[ORM\Column]
    #[Assert\NotNull(message: 'Enter a price.'), Assert\Range(min: 0, max: 1_000_000, notInRangeMessage: 'Enter a price between $0 and $10,000.')]
    public ?int $priceInCents = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choose a category.')]
    public ?Category $category = null;

    #[ORM\Embedded]
    public ?Picture $picture = null;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'product', cascade: ['remove'])]
    #[ORM\OrderBy(['writtenAt' => 'DESC', 'id' => 'DESC'])]
    public Collection $reviews;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'products'), ORM\JoinColumn(nullable: false)]
        public Shop $shop,
    ) {
        $this->reviews = new ArrayCollection();
    }

    public function getRating(): ?float
    {
        $ratings = $this->reviews->map(fn (Review $review) => $review->rating)->toArray();

        return $ratings ? array_sum($ratings) / count($ratings) : null;
    }

    public function getReviewBy(?User $user): ?Review
    {
        return $this->reviews->findFirst(fn (int $_, Review $review) => $review->author === $user);
    }
}
