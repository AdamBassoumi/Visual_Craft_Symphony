<?php

namespace App\Picture;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::postRemove, entity: Product::class)]
final class RemovePictureOfDeletedProduct
{
    public function __construct(private readonly PictureStore $pictures)
    {
    }

    public function __invoke(Product $product): void
    {
        $this->pictures->remove($product->picture);
    }
}
