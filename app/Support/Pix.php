<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;

/**
 * Pix "copia e cola" estático (BR Code, padrão EMV do Banco Central)
 * com valor e identificador já preenchidos, e o QR Code correspondente.
 */
class Pix
{
    public static function enabled(): bool
    {
        return filled(config('business.pix.key'));
    }

    public static function payload(int $amountCents, string $txid = '***'): string
    {
        $key = trim((string) config('business.pix.key'));
        $name = self::clean(config('business.pix.name'), 25);
        $city = self::clean(config('business.pix.city') ?: 'BRASIL', 15);
        $txid = substr(preg_replace('/[^A-Za-z0-9]/', '', $txid) ?: '***', 0, 25);

        $payload = self::field('00', '01')
            .self::field('26', self::field('00', 'br.gov.bcb.pix').self::field('01', $key))
            .self::field('52', '0000')
            .self::field('53', '986')
            .($amountCents > 0 ? self::field('54', number_format($amountCents / 100, 2, '.', '')) : '')
            .self::field('58', 'BR')
            .self::field('59', $name)
            .self::field('60', $city)
            .self::field('62', self::field('05', $txid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    /** QR Code em SVG (inline). */
    public static function qrSvg(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'svgAddXmlHeader' => false,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;

        for ($i = 0, $len = strlen($data); $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    private static function field(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private static function clean(?string $text, int $max): string
    {
        $text = strtoupper(Str::ascii((string) $text));

        return substr(trim(preg_replace('/[^A-Z0-9 ]/', '', $text)), 0, $max);
    }
}
