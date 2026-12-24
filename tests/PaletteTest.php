<?php

namespace App\Tests;

use App\Picture\Palette;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PaletteTest extends TestCase
{
    public function testFindsTheMainColoursTheMostCommonFirst(): void
    {
        $picture = imagecreatetruecolor(100, 100);
        imagefilledrectangle($picture, 0, 0, 99, 99, 0x2F6FDB);
        imagefilledrectangle($picture, 0, 0, 99, 24, 0xFFFFFF);

        self::assertSame(['#2f6fdb', '#ffffff'], Palette::of($picture));
    }

    #[TestWith(['#e8372c', 'red'])]
    #[TestWith(['#f58a1f', 'orange'])]
    #[TestWith(['#ffc62e', 'yellow'])]
    #[TestWith(['#1e5140', 'green'])]
    #[TestWith(['#122a5d', 'blue'])]
    #[TestWith(['#6b4be0', 'purple'])]
    #[TestWith(['#ef5f9e', 'pink'])]
    #[TestWith(['#1c1b20', 'dark'])]
    #[TestWith(['#ffffff', null])]
    #[TestWith(['#6c6663', null])]
    public function testNamesAColour(string $color, ?string $hue): void
    {
        self::assertSame($hue, Palette::hue($color));
    }
}
