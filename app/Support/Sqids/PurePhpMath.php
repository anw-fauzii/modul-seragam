<?php

namespace App\Support\Sqids;

use Sqids\Math\MathInterface;

/**
 * Implementasi pure-PHP dari MathInterface untuk bilangan bulat non-negatif
 * sebagai fallback saat ekstensi bcmath/gmp belum aktif pada PHP.
 */
class PurePhpMath implements MathInterface
{
    public function add($a, $b): string
    {
        $a = $this->normalize((string) $a);
        $b = $this->normalize((string) $b);

        $i = strlen($a) - 1;
        $j = strlen($b) - 1;
        $carry = 0;
        $result = '';

        while ($i >= 0 || $j >= 0 || $carry > 0) {
            $digitA = $i >= 0 ? (int) $a[$i--] : 0;
            $digitB = $j >= 0 ? (int) $b[$j--] : 0;
            $sum = $digitA + $digitB + $carry;
            $result = (string) ($sum % 10).$result;
            $carry = intdiv($sum, 10);
        }

        return $this->normalize($result);
    }

    public function multiply($a, $b): string
    {
        $a = $this->normalize((string) $a);
        $b = $this->normalize((string) $b);

        if ($a === '0' || $b === '0') {
            return '0';
        }

        $lenA = strlen($a);
        $lenB = strlen($b);
        $digits = array_fill(0, $lenA + $lenB, 0);

        for ($i = $lenA - 1; $i >= 0; $i--) {
            for ($j = $lenB - 1; $j >= 0; $j--) {
                $mul = ((int) $a[$i]) * ((int) $b[$j]);
                $p1 = $i + $j;
                $p2 = $i + $j + 1;
                $sum = $mul + $digits[$p2];

                $digits[$p2] = $sum % 10;
                $digits[$p1] += intdiv($sum, 10);
            }
        }

        return $this->normalize(implode('', $digits));
    }

    public function divide($a, $b): string
    {
        [$quotient] = $this->divMod((string) $a, (string) $b);

        return $quotient;
    }

    public function mod($n, $d): string
    {
        [, $remainder] = $this->divMod((string) $n, (string) $d);

        return $remainder;
    }

    public function greaterThan($a, $b): bool
    {
        return $this->compare($this->normalize((string) $a), $this->normalize((string) $b)) > 0;
    }

    public function intval($a): int
    {
        return (int) $a;
    }

    public function strval($a): string
    {
        return $this->normalize((string) $a);
    }

    public function get($a): string
    {
        return $this->normalize((string) $a);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function divMod(string $dividend, string $divisor): array
    {
        $dividend = $this->normalize($dividend);
        $divisor = $this->normalize($divisor);

        if ($divisor === '0') {
            throw new \DivisionByZeroError('Division by zero in PurePhpMath.');
        }

        if ($this->compare($dividend, $divisor) < 0) {
            return ['0', $dividend];
        }

        $quotient = '';
        $remainder = '0';
        $length = strlen($dividend);

        for ($i = 0; $i < $length; $i++) {
            $remainder = $this->normalize($remainder.$dividend[$i]);
            $count = 0;

            while ($this->compare($remainder, $divisor) >= 0) {
                $remainder = $this->subtract($remainder, $divisor);
                $count++;
            }

            $quotient .= (string) $count;
        }

        return [$this->normalize($quotient), $this->normalize($remainder)];
    }

    private function subtract(string $a, string $b): string
    {
        $i = strlen($a) - 1;
        $j = strlen($b) - 1;
        $borrow = 0;
        $result = '';

        while ($i >= 0) {
            $digitA = (int) $a[$i--] - $borrow;
            $digitB = $j >= 0 ? (int) $b[$j--] : 0;

            if ($digitA < $digitB) {
                $digitA += 10;
                $borrow = 1;
            } else {
                $borrow = 0;
            }

            $result = (string) ($digitA - $digitB).$result;
        }

        return $this->normalize($result);
    }

    private function compare(string $a, string $b): int
    {
        $lenA = strlen($a);
        $lenB = strlen($b);

        if ($lenA !== $lenB) {
            return $lenA <=> $lenB;
        }

        return $a <=> $b;
    }

    private function normalize(string $value): string
    {
        $trimmed = ltrim($value, '0');

        return $trimmed === '' ? '0' : $trimmed;
    }
}

