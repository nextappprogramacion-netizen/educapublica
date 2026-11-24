<?php

namespace App\Modules\QrIdentification\Services;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

class QrGeneratorService
{
    /**
     * Format payload to encode inside the QR code.
     * Either an opaque token or an institutional URL containing the token.
     */
    public function formatPayload(string $token): string
    {
        $urlPattern = config('qr.url_pattern');

        if (! empty($urlPattern) && str_contains($urlPattern, '{token}')) {
            return str_replace('{token}', $token, $urlPattern);
        }

        return $token;
    }

    /**
     * Generate SVG vector markup for the QR code (Zero PHP-GD dependency).
     * Ideal for DomPDF and high-resolution printing.
     */
    public function generateSvgString(string $token, ?int $size = null, ?int $margin = null): string
    {
        $payload = $this->formatPayload($token);
        $size = $size ?? (int) config('qr.size', 300);
        $margin = $margin ?? (int) config('qr.margin', 10);

        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: $margin,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        $writer = new SvgWriter;
        $result = $writer->write($qrCode);

        return $result->getString();
    }

    /**
     * Generate SVG data URI (base64) for HTML embedding and DomPDF without requiring PHP-GD.
     */
    public function generateSvgDataUri(string $token, ?int $size = null, ?int $margin = null): string
    {
        $svg = $this->generateSvgString($token, $size, $margin);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Generate PNG image binary data for the QR code.
     * Falls back to SVG if PHP GD extension is not loaded in the runtime.
     */
    public function generatePngBinary(string $token, ?int $size = null, ?int $margin = null): string
    {
        $payload = $this->formatPayload($token);
        $size = $size ?? (int) config('qr.size', 300);
        $margin = $margin ?? (int) config('qr.margin', 10);

        if (! function_exists('imagecreatefrompng') && ! extension_loaded('gd')) {
            return $this->generateSvgString($token, $size, $margin);
        }

        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: $margin,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        $writer = new PngWriter;
        $result = $writer->write($qrCode);

        return $result->getString();
    }

    /**
     * Generate data URI for browser rendering and inline embedding.
     * Prioritizes SVG data URI to avoid GD dependency in PDF engines.
     */
    public function generateDataUri(string $token, ?int $size = null, ?int $margin = null): string
    {
        return $this->generateSvgDataUri($token, $size, $margin);
    }

    /**
     * Generate PNG data URI (base64).
     */
    public function generatePngDataUri(string $token, ?int $size = null, ?int $margin = null): string
    {
        if (! function_exists('imagecreatefrompng') && ! extension_loaded('gd')) {
            return $this->generateSvgDataUri($token, $size, $margin);
        }

        $binary = $this->generatePngBinary($token, $size, $margin);

        return 'data:image/png;base64,'.base64_encode($binary);
    }
}
