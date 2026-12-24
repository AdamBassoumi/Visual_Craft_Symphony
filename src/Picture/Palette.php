<?php

namespace App\Picture;

/** Finds the main colours of a picture, and the name of each one. */
final class Palette
{
    /** The paints on the home page, in order. */
    public const HUES = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'pink', 'dark'];

    private const SAMPLE = 48;
    private const LONGEST = 5;

    /** @return list<string> */
    public static function of(\GdImage $picture): array
    {
        $small = imagecreatetruecolor(self::SAMPLE, self::SAMPLE);
        imagecopyresampled($small, $picture, 0, 0, 0, 0, self::SAMPLE, self::SAMPLE, imagesx($picture), imagesy($picture));

        // Similar pixels go in the same bucket, and a bucket stands for their average.
        $buckets = [];
        for ($i = 0; $i < self::SAMPLE ** 2; ++$i) {
            $pixel = imagecolorat($small, $i % self::SAMPLE, intdiv($i, self::SAMPLE));
            $rgb = [$pixel >> 16 & 255, $pixel >> 8 & 255, $pixel & 255];
            $bucket = &$buckets[implode('-', array_map(fn (int $value) => $value >> 5, $rgb))];
            $bucket ??= [0, 0, 0, 0];
            foreach ([1, ...$rgb] as $index => $value) {
                $bucket[$index] += $value;
            }
            unset($bucket);
        }
        rsort($buckets);

        $colors = [];
        foreach ($buckets as [$count, $red, $green, $blue]) {
            $color = [intdiv($red, $count), intdiv($green, $count), intdiv($blue, $count)];
            $isRare = $count < self::SAMPLE ** 2 * 0.01;
            if (count($colors) === self::LONGEST || $isRare) {
                break;
            }
            foreach ($colors as $known) {
                if (hypot(hypot($color[0] - $known[0], $color[1] - $known[1]), $color[2] - $known[2]) < 75) {
                    continue 2;
                }
            }
            $colors[] = $color;
        }

        return array_map(fn (array $color) => sprintf('#%02x%02x%02x', ...$color), $colors);
    }

    /** The paint a colour belongs to, or null for whites, greys and pale tints. */
    public static function hue(string $color): ?string
    {
        [$red, $green, $blue] = array_map(fn (string $part) => hexdec($part) / 255, str_split(substr($color, 1), 2));
        $max = max($red, $green, $blue);
        $range = $max - min($red, $green, $blue);
        if ($max < 0.25) {
            return 'dark';
        }
        if ($range < 0.12 || $range / $max < 0.35) {
            return null;
        }
        $angle = 60 * match ($max) {
            $red => fmod(($green - $blue) / $range + 6, 6),
            $green => ($blue - $red) / $range + 2,
            default => ($red - $green) / $range + 4,
        };

        return match (true) {
            $angle < 16, $angle >= 345 => 'red',
            $angle < 40 => 'orange',
            $angle < 66 => 'yellow',
            $angle < 175 => 'green',
            $angle < 240 => 'blue',
            $angle < 290 => 'purple',
            default => 'pink',
        };
    }
}
