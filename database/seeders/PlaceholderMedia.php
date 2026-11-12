<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Storage;

/**
 * Draws stand-in images for development data.
 *
 * The seeder writes paths like `qr/aina-duitnow.png` into the database, and
 * without a file behind them every screen that shows a QR or a receipt renders
 * a broken image. Rather than commit binary fixtures, these are generated with
 * GD on the fly and skipped if they already exist.
 *
 * Nothing here runs in production: DatabaseSeeder only calls DevelopmentSeeder
 * in the local and testing environments.
 */
class PlaceholderMedia
{
    /**
     * A QR-looking square. Not a real DuitNow code — scanning it does nothing.
     * The pattern is derived from the label, so the same seller always gets
     * the same image and the screenshots in my report stay stable.
     */
    public static function qr(string $path, string $label): void
    {
        if (Storage::disk('public')->exists($path)) {
            return;
        }

        $modules = 25;          // a QR is a grid of square modules
        $scale   = 12;
        $quiet   = 4;           // the blank margin a real QR needs
        $size    = ($modules + $quiet * 2) * $scale;

        $image = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 22, 33, 15);

        imagefill($image, 0, 0, $white);

        // Deterministic pseudo-random fill, so the same label always draws the
        // same pattern.
        mt_srand(crc32($label));

        for ($x = 0; $x < $modules; $x++) {
            for ($y = 0; $y < $modules; $y++) {
                if (mt_rand(0, 1) === 1) {
                    self::module($image, $black, $x, $y, $scale, $quiet);
                }
            }
        }

        // The three finder squares in the corners, which is what makes it read
        // as a QR at a glance.
        foreach ([[0, 0], [$modules - 7, 0], [0, $modules - 7]] as [$ox, $oy]) {
            for ($x = 0; $x < 7; $x++) {
                for ($y = 0; $y < 7; $y++) {
                    $edge   = $x === 0 || $y === 0 || $x === 6 || $y === 6;
                    $centre = $x >= 2 && $x <= 4 && $y >= 2 && $y <= 4;

                    self::module(
                        $image,
                        ($edge || $centre) ? $black : $white,
                        $ox + $x, $oy + $y, $scale, $quiet
                    );
                }
            }
        }

        mt_srand();

        Storage::disk('public')->put($path, self::png($image));
    }

    /**
     * A stand-in for a banking app screenshot. Lives on the private disk,
     * because a receipt is evidence of a real transfer and is served only
     * through PaymentController::receipt().
     */
    public static function receipt(string $path, string $payer, string $amount): void
    {
        if (Storage::disk('local')->exists($path)) {
            return;
        }

        $width  = 420;
        $height = 640;

        $image  = imagecreatetruecolor($width, $height);
        $paper  = imagecolorallocate($image, 252, 249, 242);
        $ink    = imagecolorallocate($image, 22, 33, 15);
        $muted  = imagecolorallocate($image, 107, 120, 96);
        $forest = imagecolorallocate($image, 13, 99, 27);

        imagefill($image, 0, 0, $paper);
        imagefilledrectangle($image, 0, 0, $width, 70, $forest);

        $line = function (int $y, string $text, int $colour, int $font = 3) use ($image) {
            imagestring($image, $font, 30, $y, $text, $colour);
        };

        $line(28, 'DuitNow Transfer', imagecolorallocate($image, 255, 255, 255), 5);

        $line(120, 'SUCCESSFUL', $forest, 5);
        $line(160, 'Amount', $muted);
        $line(180, 'RM '.$amount, $ink, 5);

        $line(230, 'From', $muted);
        $line(250, $payer, $ink);

        $line(300, 'Reference', $muted);
        $line(320, 'SoSmart'.strtoupper(substr(md5($path), 0, 10)), $ink);

        $line(370, 'Date', $muted);
        $line(390, now()->format('d M Y, g:ia'), $ink);

        $line(560, 'Placeholder image for development only.', $muted, 2);

        Storage::disk('local')->put($path, self::png($image));
    }

    /** Fills one module of the grid. */
    private static function module($image, int $colour, int $x, int $y, int $scale, int $quiet): void
    {
        imagefilledrectangle(
            $image,
            ($x + $quiet) * $scale,
            ($y + $quiet) * $scale,
            ($x + $quiet + 1) * $scale - 1,
            ($y + $quiet + 1) * $scale - 1,
            $colour
        );
    }

    /** Renders to a PNG string and frees the handle. */
    private static function png($image): string
    {
        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();

        imagedestroy($image);

        return $binary;
    }
}
