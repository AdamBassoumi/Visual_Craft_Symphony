<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Shop
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Give your shop a name.'), Assert\Length(max: 80)]
    public string $name = '';

    #[ORM\Column(length: 500)]
    #[Assert\Length(max: 500)]
    public string $description = '';

    /** @var Collection<int, Product> */
    #[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'shop', cascade: ['remove'])]
    #[ORM\OrderBy(['id' => 'DESC'])]
    public Collection $products;

    public function __construct(
        #[ORM\OneToOne(inversedBy: 'shop'), ORM\JoinColumn(nullable: false)]
        public User $owner,
    ) {
        $this->products = new ArrayCollection();
        $owner->shop = $this;
    }
}
