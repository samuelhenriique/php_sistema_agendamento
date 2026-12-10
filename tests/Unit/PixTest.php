<?php

namespace Tests\Unit;

use App\Support\Pix;
use Tests\TestCase;

class PixTest extends TestCase
{
    public function test_crc16_matches_reference_value(): void
    {
        // Valor de referência do CRC-16/CCITT-FALSE para "123456789".
        $this->assertSame('29B1', Pix::crc16('123456789'));
    }

    public function test_payload_has_key_amount_name_city_and_valid_crc(): void
    {
        config([
            'business.pix.key' => 'fr@example.com',
            'business.pix.name' => 'FR Estética',
            'business.pix.city' => 'São José',
        ]);

        $payload = Pix::payload(13000, 'XUMEGD9G');

        $this->assertStringStartsWith('000201', $payload);
        $this->assertStringContainsString('0014br.gov.bcb.pix0114fr@example.com', $payload);
        $this->assertStringContainsString('5406130.00', $payload);
        $this->assertStringContainsString('5911FR ESTETICA', $payload);
        $this->assertStringContainsString('6008SAO JOSE', $payload);
        $this->assertStringContainsString('0508XUMEGD9G', $payload);
        $this->assertSame(Pix::crc16(substr($payload, 0, -4)), substr($payload, -4));
    }

    public function test_disabled_without_key(): void
    {
        config(['business.pix.key' => null]);

        $this->assertFalse(Pix::enabled());
    }
}
