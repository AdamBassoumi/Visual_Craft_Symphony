<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /** @return list<Product> the newest first */
    public function search(string $words = '', ?Category $category = null, string $hue = ''): array
    {
        $query = $this->createQueryBuilder('product')
            ->addSelect('shop', 'review')
            ->join('product.shop', 'shop')
            ->leftJoin('product.reviews', 'review')
            ->orderBy('product.id', 'DESC');
        foreach (preg_split('/\s+/', $words, flags: PREG_SPLIT_NO_EMPTY) as $index => $word) {
            $query->andWhere("LOWER(CONCAT(product.name, ' ', product.description, ' ', shop.name)) LIKE :word$index")
                ->setParameter("word$index", '%'.addcslashes(mb_strtolower($word), '%_').'%');
        }
        if ($category) {
            $query->andWhere('product.category = :category')->setParameter('category', $category);
        }
        if ($hue) {
            $query->andWhere('product.picture.hues LIKE :hue')->setParameter('hue', '%'.$hue.'%');
        }

        return $query->getQuery()->getResult();
    }
}
