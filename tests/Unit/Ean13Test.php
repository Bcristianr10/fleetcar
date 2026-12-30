<?php

namespace Tests\Unit;

use App\Helpers\Ean13;
use PHPUnit\Framework\TestCase;

class Ean13Test extends TestCase
{
    public function test_check_digit_matches_known_codes(): void
    {
        $this->assertSame(1, Ean13::checkDigit('400638133393'));
        $this->assertSame(7, Ean13::checkDigit('590123412345'));
        $this->assertSame(0, Ean13::checkDigit('000000000000'));
    }

    public function test_is_valid_requires_thirteen_digits_and_a_correct_check_digit(): void
    {
        $this->assertTrue(Ean13::isValid('4006381333931'));
        $this->assertFalse(Ean13::isValid('4006381333932'));
        $this->assertFalse(Ean13::isValid('400638133393'));
        $this->assertFalse(Ean13::isValid('40063813339311'));
        $this->assertFalse(Ean13::isValid('400638133393A'));
    }

    public function test_normalize_completes_twelve_digit_codes_only(): void
    {
        $this->assertSame('4006381333931', Ean13::normalize('400638133393'));
        $this->assertSame('4006381333931', Ean13::normalize('4006381333931'));
        $this->assertSame('ABC', Ean13::normalize('ABC'));
    }

    public function test_internal_codes_round_trip_the_id(): void
    {
        foreach ([1, 42, 99999999999] as $id) {
            $code = Ean13::fromId($id);

            $this->assertTrue(Ean13::isValid($code));
            $this->assertSame('2', $code[0]);
            $this->assertSame($id, Ean13::idFrom($code));
        }
    }

    public function test_id_from_rejects_external_or_invalid_codes(): void
    {
        $this->assertNull(Ean13::idFrom('4006381333931'));
        $this->assertNull(Ean13::idFrom('2000000000001'));
        $this->assertNull(Ean13::idFrom('not a code'));
    }

    public function test_svg_draws_the_code(): void
    {
        $svg = Ean13::svg('4006381333931');

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('EAN-13 4006381333931', $svg);
        $this->assertStringContainsString('<rect', $svg);
        // 95 módulos desplazados 11: las barras caben en ese rango y las de guarda inicial y final están siempre.
        preg_match_all('/<rect x="(\d+)"/', $svg, $bars);
        $positions = array_map('intval', $bars[1]);
        $this->assertSame(11, min($positions));
        $this->assertSame(11 + 94, max($positions));
        $this->assertContains(13, $positions);
        $this->assertContains(11 + 92, $positions);
    }
}
