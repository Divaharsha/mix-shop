<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Builds the "scan & pay" details shown at checkout from the store's UPI ID.
 * The QR encodes a standard upi://pay link (NPCI deep-link format) with the
 * amount filled in, so GPay / PhonePe / Paytm / BHIM open ready to pay.
 */
class UpiQrService
{
    public function __construct(private readonly SettingService $settings) {}

    public function payeeName(): string
    {
        return $this->settings->get('upi_payee_name') ?: (string) $this->settings->get('store_name');
    }

    /** upi://pay?pa=…&pn=…&am=…&cu=INR&tn=… or null when no UPI ID is configured. */
    public function paymentUri(float $amount, ?string $note = null): ?string
    {
        $upiId = (string) $this->settings->get('upi_id');
        if ($upiId === '') {
            return null;
        }

        $params = [
            'pa' => $upiId,
            'pn' => mb_substr($this->payeeName(), 0, 50),
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => mb_substr($note ?: $this->settings->get('store_name').' order', 0, 50),
        ];

        return 'upi://pay?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /** Everything the checkout page needs to show the payment panel. */
    public function details(float $amount): array
    {
        $uri = $this->paymentUri($amount);

        return [
            'upi_id' => $this->settings->get('upi_id') ?: null,
            'payee_name' => $this->payeeName(),
            'amount' => round($amount, 2),
            'uri' => $uri,
            // The store's own QR (from its bank app) wins: it is what the shopkeeper already trusts.
            'qr_image_url' => $this->settings->imageUrl('upi_qr_image'),
            'qr_svg' => $uri ? $this->svgDataUri($uri) : null,
        ];
    }

    private function svgDataUri(string $content): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'eccLevel' => EccLevel::M,
            'outputBase64' => true,
            'quietzoneSize' => 2,
            'svgAddXmlHeader' => true,
        ]);

        return (new QRCode($options))->render($content);
    }
}
