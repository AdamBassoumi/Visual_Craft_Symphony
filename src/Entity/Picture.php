<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** A stored picture, with the colours found in it. */
#[ORM\Embeddable]
class Picture
{
    /**
     * @param list<string> $colors the main colours, such as "#1f6fb2", the most common first
     * @param list<string> $hues   their names in the palette, such as "blue"
     */
    public function __construct(
        #[ORM\Column]
        public string $file,
        #[ORM\Column]
        public int $width,
        #[ORM\Column]
        public int $height,
        #[ORM\Column]
        public array $colors,
        #[ORM\Column(type: 'simple_array', nullable: true)]
        public array $hues,
    ) {
    }
}
