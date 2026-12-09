<?php

namespace App\Helpers;

/** Utilidades EAN-13: dígito de control, normalización y dibujo del código como SVG. */
class Ean13
{
    private const LEFT = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];

    private const PARITY = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    public static function checkDigit(string $digits): int
    {
        $sum = collect(str_split($digits))->sum(fn (string $digit, int $index): int => (int) $digit * ($index % 2 === 0 ? 1 : 3));

        return (10 - $sum % 10) % 10;
    }

    public static function isValid(string $code): bool
    {
        return preg_match('/^\d{13}$/', $code) === 1 && self::checkDigit(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Completa el dígito de control de un código de 12 dígitos; otro valor se devuelve igual. */
    public static function normalize(string $code): string
    {
        return preg_match('/^\d{12}$/', $code) === 1 ? $code.self::checkDigit($code) : $code;
    }

    /** Código interno (prefijo 2, uso restringido en tienda) derivado del id cuando el artículo no tiene uno propio. */
    public static function fromId(int $id): string
    {
        return self::normalize('2'.str_pad((string) $id, 11, '0', STR_PAD_LEFT));
    }

    /** Id contenido en un código interno generado con fromId(), o null si no lo es. */
    public static function idFrom(string $code): ?int
    {
        return self::isValid($code) && $code[0] === '2' && self::fromId((int) substr($code, 1, 11)) === $code ? (int) substr($code, 1, 11) : null;
    }

    public static function svg(string $code): string
    {
        $parity = self::PARITY[(int) $code[0]];
        $modules = '101';

        foreach (str_split(substr($code, 1, 6)) as $index => $digit) {
            $left = self::LEFT[(int) $digit];
            $modules .= $parity[$index] === 'L' ? $left : strrev(strtr($left, '01', '10'));
        }

        $modules .= '01010';

        foreach (str_split(substr($code, 7)) as $digit) {
            $modules .= strtr(self::LEFT[(int) $digit], '01', '10');
        }

        $modules .= '101';
        $bars = '';

        foreach (str_split($modules) as $index => $module) {
            if ($module === '1') {
                $height = in_array($index, [0, 1, 2, 45, 46, 47, 48, 49, 92, 93, 94], true) ? 64 : 58;
                $bars .= '<rect x="'.($index + 11).'" y="0" width="1" height="'.$height.'"/>';
            }
        }

        $text = '<text x="4" y="70">'.$code[0].'</text>';
        foreach (str_split(substr($code, 1)) as $index => $digit) {
            $text .= '<text x="'.($index < 6 ? 11 + 3 + $index * 7 + 3.5 : 11 + 50 + ($index - 6) * 7 + 3.5).'" y="70" text-anchor="middle">'.$digit.'</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 116 74" role="img" aria-label="EAN-13 '.$code.'"><g fill="#000" shape-rendering="crispEdges">'.$bars.'</g><g fill="#000" font-family="monospace" font-size="9">'.$text.'</g></svg>';
    }
}
