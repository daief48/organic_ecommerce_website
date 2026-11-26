<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\File;

class Logo
{
    /**
     * Trim the white margin around a logo image and install it as public/images/logo.png.
     *
     * @throws DomainException when the file is not a readable image
     */
    public static function install(string $source): string
    {
        $image = @imagecreatefromstring((string) @file_get_contents($source));
        if (! $image) {
            throw new DomainException('লোগো ফাইলটি পড়া যাচ্ছে না।');
        }
        imagepalettetotruecolor($image);

        [$width, $height] = [imagesx($image), imagesy($image)];
        [$left, $top, $right, $bottom] = [$width, $height, 0, 0];

        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $rgb = imagecolorat($image, $x, $y);
                $alpha = ($rgb >> 24) & 0x7F;
                $isInk = $alpha < 100 && min(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF) < 232;
                if ($isInk) {
                    [$left, $top] = [min($left, $x), min($top, $y)];
                    [$right, $bottom] = [max($right, $x), max($bottom, $y)];
                }
            }
        }

        if ($right > $left && $bottom > $top) {
            $pad = (int) round(($right - $left) * 0.03);
            [$left, $top] = [max(0, $left - $pad), max(0, $top - $pad)];
            $image = imagecrop($image, [
                'x' => $left,
                'y' => $top,
                'width' => min($width - $left, $right - $left + $pad + 1),
                'height' => min($height - $top, $bottom - $top + $pad + 1),
            ]);
        }

        if (imagesx($image) > 700) {
            $image = imagescale($image, 700);
        }

        File::ensureDirectoryExists(public_path('images'));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $target = public_path('images/logo.png');
        imagepng($image, $target);

        return $target;
    }
}
