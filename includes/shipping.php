<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/** Money is represented as integer sen. */
function default_shipping_rules(): array {
    return ['version'=>2, 'fee_sen'=>0, 'regions_enabled'=>false, 'west_fee_sen'=>0, 'east_fee_sen'=>0,
        'discounts_enabled'=>false, 'shipping_tiers'=>[], 'gifts_enabled'=>false, 'gift_tiers'=>[]];
}

/** Read old single-threshold settings without changing them or their behavior. */
function normalize_shipping_rules(array $rules): array {
    if (!isset($rules['version'])) {
        foreach (['fee_sen','free_enabled','free_min_sen','gift_enabled','gift_min_sen','gift_name'] as $key) {
            if (!array_key_exists($key, $rules)) { throw new RuntimeException('Shipping rules are invalid.'); }
        }
        if (!is_int($rules['fee_sen']) || !is_bool($rules['free_enabled']) || !is_int($rules['free_min_sen']) || !is_bool($rules['gift_enabled']) || !is_int($rules['gift_min_sen']) || !is_string($rules['gift_name'])) { throw new RuntimeException('Shipping rules are invalid.'); }
        $rules = ['version'=>2, 'fee_sen'=>$rules['fee_sen'], 'regions_enabled'=>false,
            'west_fee_sen'=>$rules['fee_sen'], 'east_fee_sen'=>$rules['fee_sen'],
            'discounts_enabled'=>$rules['free_enabled'],
            'shipping_tiers'=>[['min_sen'=>$rules['free_min_sen'], 'type'=>'free', 'discount_sen'=>0]],
            'gifts_enabled'=>$rules['gift_enabled'],
            'gift_tiers'=>$rules['gift_name'] !== '' ? [['min_sen'=>$rules['gift_min_sen'], 'name'=>$rules['gift_name']]] : []];
    }
    if (($rules['version'] ?? null) !== 2 || !isset($rules['fee_sen'],$rules['regions_enabled'],$rules['west_fee_sen'],$rules['east_fee_sen'],$rules['discounts_enabled'],$rules['shipping_tiers'],$rules['gifts_enabled'],$rules['gift_tiers'])) { throw new RuntimeException('Shipping rules are invalid.'); }
    foreach (['fee_sen','west_fee_sen','east_fee_sen'] as $key) {
        if (!is_int($rules[$key]) || $rules[$key] < 0 || $rules[$key] > 9999999999) { throw new RuntimeException('Shipping amount is invalid.'); }
    }
    foreach (['regions_enabled','discounts_enabled','gifts_enabled'] as $key) {
        if (!is_bool($rules[$key])) { throw new RuntimeException('Shipping option is invalid.'); }
    }
    if (!is_array($rules['shipping_tiers']) || !is_array($rules['gift_tiers']) || count($rules['shipping_tiers']) > 20 || count($rules['gift_tiers']) > 20) { throw new RuntimeException('Shipping tiers are invalid.'); }
    if (($rules['discounts_enabled'] && !$rules['shipping_tiers']) || ($rules['gifts_enabled'] && !$rules['gift_tiers'])) { throw new RuntimeException('Enabled promotions require tiers.'); }
    foreach ($rules['shipping_tiers'] as $tier) {
        if (!is_array($tier) || !isset($tier['min_sen'],$tier['type'],$tier['discount_sen']) || !is_int($tier['min_sen']) || $tier['min_sen'] < 0 || $tier['min_sen'] > 9999999999 || !in_array($tier['type'], ['fixed','free'], true) || !is_int($tier['discount_sen']) || $tier['discount_sen'] < 0 || $tier['discount_sen'] > 9999999999) { throw new RuntimeException('Shipping discount is invalid.'); }
    }
    foreach ($rules['gift_tiers'] as $tier) {
        if (!is_array($tier) || !isset($tier['min_sen'],$tier['name']) || !is_int($tier['min_sen']) || $tier['min_sen'] < 0 || $tier['min_sen'] > 9999999999 || !is_string($tier['name']) || !preg_match('/^.{1,150}$/us', trim($tier['name']))) { throw new RuntimeException('Gift tier is invalid.'); }
    }
    foreach (['shipping_tiers','gift_tiers'] as $key) {
        $thresholds = array_column($rules[$key], 'min_sen');
        if (count($thresholds) !== count(array_unique($thresholds))) { throw new RuntimeException('Promotion thresholds must be unique.'); }
        usort($rules[$key], static fn(array $a, array $b): int => $a['min_sen'] <=> $b['min_sen']);
    }
    return $rules;
}
function shipping_rules(?PDO $db = null, bool $lock = false): array {
    $db = $db ?? database();
    if ($lock) {
        $insert = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('shipping_rules', ?) ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key)");
        $insert->execute([json_encode(default_shipping_rules(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
    $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'shipping_rules'" . ($lock ? ' FOR UPDATE' : ''));
    $value = $stmt->fetchColumn();
    if ($value === false) { return default_shipping_rules(); }
    $rules = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($rules)) { throw new RuntimeException('Shipping rules are invalid.'); }
    return normalize_shipping_rules($rules);
}
function shipping_calculate(int $subtotal, array $rules, string $region): array {
    if ($rules['regions_enabled'] && !in_array($region, ['west','east'], true)) { throw new DomainException('请选择配送地区。'); }
    if (!$rules['regions_enabled'] && !in_array($region, ['', 'west', 'east'], true)) { throw new DomainException('配送地区无效。'); }
    $base = $rules['regions_enabled'] ? $rules[$region . '_fee_sen'] : $rules['fee_sen'];
    $selected = null;
    if ($rules['discounts_enabled']) {
        foreach ($rules['shipping_tiers'] as $tier) { if ($subtotal >= $tier['min_sen']) { $selected = $tier; } }
    }
    $discount = $selected ? ($selected['type'] === 'free' ? $base : min($base, $selected['discount_sen'])) : 0;
    $gift = null;
    if ($rules['gifts_enabled']) {
        foreach ($rules['gift_tiers'] as $tier) { if ($subtotal >= $tier['min_sen']) { $gift = $tier['name']; } }
    }
    return ['subtotal_sen'=>$subtotal, 'base_sen'=>$base, 'discount_sen'=>$discount,
        'shipping_sen'=>$base - $discount, 'total_sen'=>$subtotal + $base - $discount,
        'gift'=>$gift, 'free'=>$base > 0 && $discount === $base];
}
