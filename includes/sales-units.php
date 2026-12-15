<?php
declare(strict_types=1);

/** Validate sale quantity in grams (weight) or whole packages (package). */
function sale_quantity(string $value, string $unit, int $stepGrams): ?int {
    if ($unit === 'package') {
        return preg_match('/^[1-9][0-9]{0,3}$/D', $value) && (int)$value <= 1000 ? (int)$value : null;
    }
    if ($unit !== 'weight' || $stepGrams < 1 || $stepGrams > 1000000 || !preg_match('/^(?:0|[1-9][0-9]{0,3})(?:\.[0-9]{1,3})?$/D', $value)) { return null; }
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    $grams = (int)$whole * 1000 + (int)str_pad($fraction, 3, '0');
    return $grams >= $stepGrams && $grams <= 1000000 && $grams % $stepGrams === 0 ? $grams : null;
}

/** The price is in sen per kg for weight, or sen per package for package. */
function sale_total_sen(int $priceSen, int $quantity, string $unit): int {
    if ($priceSen < 0 || $quantity < 1 || !in_array($unit, ['weight', 'package'], true)) { throw new InvalidArgumentException('Invalid sale amount.'); }
    return $unit === 'package' ? $priceSen * $quantity : intdiv($priceSen * $quantity + 500, 1000);
}
