<?php

namespace App\Services;

class NumberToWordsService
{
    private const ONES = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
        10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
        14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen',
        17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
    ];

    private const TENS = [
        2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
        6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
    ];

    /**
     * Convert a numeric amount into Indian Rupees and Paise words.
     * Example: 124560.50 -> "Rupees One Lakh Twenty Four Thousand Five Hundred Sixty and Fifty Paise Only"
     */
    public function toIndianRupees(float|int|string $amount): string
    {
        $numeric = round((float) $amount, 2);
        $isNegative = $numeric < 0;
        $formatted = number_format(abs($numeric), 2, '.', '');
        [$rupeesPart, $paisePart] = explode('.', $formatted);

        $rupees = (int) $rupeesPart;
        $paise = (int) $paisePart;

        if ($rupees === 0 && $paise === 0) {
            return 'Rupees Zero Only';
        }

        $parts = [];

        if ($rupees > 0) {
            $parts[] = 'Rupees ' . $this->convertInteger($rupees);
        }

        if ($paise > 0) {
            $prefix = $rupees > 0 ? 'and ' : '';
            $parts[] = $prefix . $this->convertTwoDigits($paise) . ' Paise';
        }

        $result = implode(' ', $parts) . ' Only';

        return $isNegative ? 'Minus ' . $result : $result;
    }

    private function convertInteger(int $number): string
    {
        $segments = [];

        $crores = intdiv($number, 10000000);
        if ($crores > 0) {
            $segments[] = $this->convertInteger($crores) . ' Crore';
            $number %= 10000000;
        }

        $lakhs = intdiv($number, 100000);
        if ($lakhs > 0) {
            $segments[] = $this->convertTwoDigits($lakhs) . ' Lakh';
            $number %= 100000;
        }

        $thousands = intdiv($number, 1000);
        if ($thousands > 0) {
            $segments[] = $this->convertTwoDigits($thousands) . ' Thousand';
            $number %= 1000;
        }

        $hundreds = intdiv($number, 100);
        if ($hundreds > 0) {
            $segments[] = self::ONES[$hundreds] . ' Hundred';
            $number %= 100;
        }

        if ($number > 0) {
            $segments[] = $this->convertTwoDigits($number);
        }

        return implode(' ', $segments);
    }

    private function convertTwoDigits(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $ten = intdiv($number, 10);
        $one = $number % 10;

        return trim(self::TENS[$ten] . ' ' . self::ONES[$one]);
    }
}