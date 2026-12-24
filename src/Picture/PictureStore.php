<?php

namespace App\Picture;

use App\Entity\Picture;

/** Keeps the pictures of the products in one folder. */
final class PictureStore
{
    private const LONGEST_SIDE = 1600;

    public function __construct(private readonly string $picturesFolder)
    {
    }

    /** Draws the picture again as WebP: whatever else the file contained is left out. */
    public function add(string $path): Picture
    {
        $picture = @imagecreatefromstring(file_get_contents($path)) ?: throw new \InvalidArgumentException('Not a picture.');
        imagepalettetotruecolor($picture);
        $scale = min(1, self::LONGEST_SIDE / max(imagesx($picture), imagesy($picture)));
        if ($scale < 1) {
            $picture = imagescale($picture, (int) round(imagesx($picture) * $scale), (int) round(imagesy($picture) * $scale));
        }

        if (!is_dir($this->picturesFolder)) {
            mkdir($this->picturesFolder, recursive: true);
        }
        $file = bin2hex(random_bytes(12)).'.webp';
        imagewebp($picture, $this->path($file), 88);

        $colors = Palette::of($picture);
        $hues = array_values(array_unique(array_filter(array_map(Palette::hue(...), $colors))));

        return new Picture($file, imagesx($picture), imagesy($picture), $colors, $hues);
    }

    public function remove(Picture $picture): void
    {
        if (is_file($this->path($picture->file))) {
            unlink($this->path($picture->file));
        }
    }

    public function path(string $file): string
    {
        return $this->picturesFolder.'/'.$file;
    }
}
