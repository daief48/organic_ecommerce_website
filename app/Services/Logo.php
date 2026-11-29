<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\File;

class Logo
{
    /**
     * Trim the white margin around a logo image and install it as public/images/logo.png.
     *
     * @throws DomainException when the file is not a readable image or shows nothing
     */
    public static function install(string $source): string
    {
        $image = @imagecreatefromstring((string) @file_get_contents($source));
        if (! $image) {
            throw new DomainException('লোগো ফাইলটি পড়া যাচ্ছে না।');
        }
        imagepalettetotruecolor($image);

        [$width, $height] = [imagesx($image), imagesy($image)];
        [$left, $top, $right, $bottom] = [$width, $height, -1, -1];

        // decided on the original corner: after trimming, the corner may already be part of the artwork
        $corner = imagecolorat($image, 0, 0);
        $transparentBackdrop = (($corner >> 24) & 0x7F) >= 100;
        $whiteBackdrop = ! $transparentBackdrop && min(($corner >> 16) & 0xFF, ($corner >> 8) & 0xFF, $corner & 0xFF) >= 240;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $alpha = ($rgb >> 24) & 0x7F;
                // on a transparent backdrop every visible pixel is artwork, white ones included
                $isInk = $alpha < 100 && ($transparentBackdrop || min(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF) < 232);
                if ($isInk) {
                    // plain comparisons: this runs up to nine million times
                    if ($x < $left) {
                        $left = $x;
                    }
                    if ($x > $right) {
                        $right = $x;
                    }
                    if ($y < $top) {
                        $top = $y;
                    }
                    $bottom = $y;
                }
            }
        }

        // a blank picture would silently replace the current logo with an invisible one
        if ($right < 0) {
            throw new DomainException('লোগো ছবিটি ফাঁকা (পুরোটা সাদা বা স্বচ্ছ)। অন্য ছবি দিন।');
        }

        $pad = (int) round(($right - $left) * 0.03);
        [$left, $top] = [max(0, $left - $pad), max(0, $top - $pad)];
        $image = imagecrop($image, [
            'x' => $left,
            'y' => $top,
            'width' => min($width - $left, $right - $left + $pad + 1),
            'height' => min($height - $top, $bottom - $top + $pad + 1),
        ]);

        if (imagesx($image) > 700) {
            // a very flat image must not be scaled to zero height
            $image = imagescale($image, 700, max(1, (int) round(imagesy($image) * 700 / imagesx($image))));
        }

        File::ensureDirectoryExists(public_path('images'));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        if ($whiteBackdrop) {
            self::clearWhiteBackground($image);
        }
        $target = public_path('images/logo.png');
        imagepng($image, $target);

        return $target;
    }

    /** Make a white backdrop transparent, with a soft edge so JPEG noise leaves no halo. */
    private static function clearWhiteBackground(\GdImage $image): void
    {
        $lightness = fn (int $rgb) => min(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);

        for ($y = 0; $y < imagesy($image); $y++) {
            for ($x = 0; $x < imagesx($image); $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $light = $lightness($rgb);
                if ($light <= 232) {
                    continue;
                }
                // never make an already see-through pixel more visible
                $alpha = max(($rgb >> 24) & 0x7F, (int) min(127, round(127 * ($light - 232) / 15)));
                imagesetpixel($image, $x, $y, ($alpha << 24) | ($rgb & 0xFFFFFF));
            }
        }
    }
}
