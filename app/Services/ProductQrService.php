<?php

namespace App\Services;

use App\Models\Product;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Renders a product's QR code (pointing at its permanent /q/{token} link)
 * as SVG for print shops or as a high-resolution PNG.
 */
class ProductQrService
{
    public const FORMATS = ['svg', 'png'];

    public function render(Product $product, string $format = 'svg'): string
    {
        $options = new QROptions([
            'outputType' => $format === 'png' ? QROutputInterface::GDIMAGE_PNG : QROutputInterface::MARKUP_SVG,
            // High error correction: still scans if the sticker gets scratched or slightly torn.
            'eccLevel' => EccLevel::H,
            'outputBase64' => false,
            'quietzoneSize' => 2,
            'scale' => 24,               // PNG: ~33 modules x 24px ≈ 800px+, crisp when printed at 3–4 cm
            'drawLightModules' => false,
            'svgAddXmlHeader' => true,
            'imageTransparent' => false,
            'bgColor' => [255, 255, 255],
        ]);

        return (new QRCode($options))->render($product->qrUrl());
    }

    public function mimeType(string $format): string
    {
        return $format === 'png' ? 'image/png' : 'image/svg+xml';
    }

    public function filename(Product $product, string $format): string
    {
        return "mathi-qr-{$product->slug}.{$format}";
    }
}
