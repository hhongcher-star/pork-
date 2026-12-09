<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shipping.php';
require_admin();
$displayMoney = static fn(int $sen): string => number_format($sen / 100, 2, '.', '');
$toForm = static fn(array $rules): array => [
    'fee'=>$displayMoney($rules['fee_sen']), 'regions_enabled'=>$rules['regions_enabled'],
    'west_fee'=>$displayMoney($rules['west_fee_sen']), 'east_fee'=>$displayMoney($rules['east_fee_sen']),
    'discounts_enabled'=>$rules['discounts_enabled'], 'gifts_enabled'=>$rules['gifts_enabled'],
    'shipping_tiers'=>array_map(static fn(array $t): array => ['min'=>number_format($t['min_sen']/100,2,'.',''), 'type'=>$t['type'], 'discount'=>number_format($t['discount_sen']/100,2,'.','')], $rules['shipping_tiers']),
    'gift_tiers'=>array_map(static fn(array $t): array => ['min'=>number_format($t['min_sen']/100,2,'.',''), 'name'=>$t['name']], $rules['gift_tiers']),
];
$form = $toForm(shipping_rules());
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) {
        http_response_code(403);
        if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false, 'message'=>'页面已过期，请刷新后重试。'], JSON_UNESCAPED_UNICODE); }
        else { echo '请求已过期，请刷新后重试。'; }
        exit;
    }
    $section = $_POST['save_section'] ?? 'all';
    $db = database();
    try {
        if (!is_string($section) || !in_array($section, ['fee','shipping','gift','all'], true)) { throw new DomainException('请选择有效的设置部分。'); }
        $db->beginTransaction();
        $saved = shipping_rules($db, true);
        $form = $toForm($saved);
        $parseMoney = static function(string $value): int {
            if (!preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/D', $value)) { throw new DomainException('请输入有效金额，最多保留两位小数。'); }
            return (int)round((float)$value * 100);
        };
        $readArray = static function(string $name): array {
            $values = $_POST[$name] ?? [];
            if (!is_array($values)) { throw new DomainException('优惠规则格式无效。'); }
            foreach ($values as $value) { if (!is_string($value)) { throw new DomainException('优惠规则格式无效。'); } }
            return array_map('trim', array_values($values));
        };
        if ($section === 'fee' || $section === 'all') {
            $mode = $_POST['shipping_mode'] ?? null;
            if ($mode !== null && (!is_string($mode) || !in_array($mode, ['unified','regional'], true))) { throw new DomainException('请选择有效的运费方式。'); }
            if ($section === 'fee' && $mode === null) { throw new DomainException('请选择运费方式。'); }
            if ($mode === 'unified' && !array_key_exists('fee', $_POST)) { throw new DomainException('请填写统一运费。'); }
            if ($mode === 'regional' && (!array_key_exists('west_fee', $_POST) || !array_key_exists('east_fee', $_POST))) { throw new DomainException('请填写西马和东马运费。'); }
            $form['regions_enabled'] = $mode === null ? (($_POST['regions_enabled'] ?? null) === '1') : $mode === 'regional';
            $saved['regions_enabled'] = $form['regions_enabled'];
            foreach (['fee'=>'fee_sen','west_fee'=>'west_fee_sen','east_fee'=>'east_fee_sen'] as $key=>$target) {
                if (array_key_exists($key, $_POST)) { $form[$key] = is_string($_POST[$key]) ? trim($_POST[$key]) : ''; $saved[$target] = $parseMoney($form[$key]); }
            }
        }
        if ($section === 'shipping' || $section === 'all') {
            $form['discounts_enabled'] = ($_POST['discounts_enabled'] ?? null) === '1';
            $saved['discounts_enabled'] = $form['discounts_enabled'];
            $hasShipping = array_key_exists('shipping_min', $_POST) || array_key_exists('shipping_type', $_POST) || array_key_exists('shipping_discount', $_POST);
            if ($form['discounts_enabled'] || $hasShipping) {
                $mins=$readArray('shipping_min'); $types=$readArray('shipping_type'); $discounts=$readArray('shipping_discount');
                if (count($mins)>20 || count($mins)!==count($types) || count($mins)!==count($discounts)) { throw new DomainException('运费优惠最多 20 条规则，请检查填写内容。'); }
                $form['shipping_tiers']=[]; $saved['shipping_tiers']=[];
                foreach ($mins as $i=>$min) {
                    $form['shipping_tiers'][]=['min'=>$min,'type'=>$types[$i],'discount'=>$discounts[$i]];
                    if (!in_array($types[$i], ['fixed','free'], true)) { throw new DomainException('请选择有效的运费优惠方式。'); }
                    $saved['shipping_tiers'][]=['min_sen'=>$parseMoney($min),'type'=>$types[$i],'discount_sen'=>$types[$i] === 'free' && $discounts[$i] === '' ? 0 : $parseMoney($discounts[$i])];
                }
            }
        }
        if ($section === 'gift' || $section === 'all') {
            $form['gifts_enabled'] = ($_POST['gifts_enabled'] ?? null) === '1';
            $saved['gifts_enabled'] = $form['gifts_enabled'];
            $hasGifts = array_key_exists('gift_min', $_POST) || array_key_exists('gift_name', $_POST);
            if ($form['gifts_enabled'] || $hasGifts) {
                $mins=$readArray('gift_min'); $names=$readArray('gift_name');
                if (count($mins)>20 || count($mins)!==count($names)) { throw new DomainException('赠礼优惠最多 20 条规则，请检查填写内容。'); }
                $form['gift_tiers']=[]; $saved['gift_tiers']=[];
                foreach ($mins as $i=>$min) {
                    $form['gift_tiers'][]=['min'=>$min,'name'=>$names[$i]];
                    if (!preg_match('/^.{1,150}$/us', $names[$i])) { throw new DomainException('每条赠礼规则都需要填写礼品名称（最多 150 字）。'); }
                    $saved['gift_tiers'][]=['min_sen'=>$parseMoney($min),'name'=>$names[$i]];
                }
            }
        }
        if (($saved['discounts_enabled'] && !$saved['shipping_tiers']) || ($saved['gifts_enabled'] && !$saved['gift_tiers'])) { throw new DomainException('开启优惠后，请至少添加一条对应的规则。'); }
        foreach (['shipping_tiers','gift_tiers'] as $key) {
            $thresholds = array_column($saved[$key], 'min_sen');
            if (count($thresholds) !== count(array_unique($thresholds))) { throw new DomainException('同一种优惠的门槛不能重复。'); }
        }
        $saved = normalize_shipping_rules($saved);
        $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'shipping_rules'");
        $stmt->execute([json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        $db->commit();
        $message = ['fee'=>'基础运费已保存。','shipping'=>'运费优惠已保存。','gift'=>'赠礼设置已保存。','all'=>'运费设置已保存，前台会按新规则计算。'][$section];
        if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>true,'message'=>$message], JSON_UNESCAPED_UNICODE); exit; }
        $_SESSION['admin_flash'] = $message;
        $_SESSION['admin_flash_section'] = $section;
        header('Location: ' . url('admin/settings.php') . ($section !== 'all' ? '#settings-' . $section : ''), true, 303); exit;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        $error = $exception instanceof DomainException ? $exception->getMessage() : '保存失败，请稍后重试。';
        if (!$exception instanceof DomainException) { error_log('Shipping settings save failed: ' . $exception->getMessage()); }
        if ($ajax) { http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>$error], JSON_UNESCAPED_UNICODE); exit; }
    }
}
function shipping_tier_fields(array $tier): void { ?>
  <div class="promo-rule" data-tier data-rule-type="shipping"><div class="promo-rule-fields"><label>当商品合计满 <span>RM</span><input type="number" name="shipping_min[]" min="0" max="99999999.99" step="0.01" value="<?= e($tier['min']) ?>" placeholder="例如 100" required></label><label>给客户的优惠<select name="shipping_type[]" data-discount-type><option value="fixed"<?= $tier['type'] === 'fixed' ? ' selected' : '' ?>>运费减免</option><option value="free"<?= $tier['type'] === 'free' ? ' selected' : '' ?>>免运费</option></select></label><label data-discount-field>减多少运费 <span>RM</span><input type="number" name="shipping_discount[]" min="0" max="99999999.99" step="0.01" value="<?= e($tier['discount']) ?>" placeholder="例如 5"></label><button type="button" data-remove-tier aria-label="移除这条运费优惠规则">移除</button></div><p class="promo-rule-preview" data-rule-preview>例如：商品满 RM 100，运费减 RM 5。</p></div>
<?php }
function gift_tier_fields(array $tier): void { ?>
  <div class="promo-rule" data-tier data-rule-type="gift"><div class="promo-rule-fields promo-gift-fields"><label>当商品合计满 <span>RM</span><input type="number" name="gift_min[]" min="0" max="99999999.99" step="0.01" value="<?= e($tier['min']) ?>" placeholder="例如 200" required></label><label>赠送什么礼品<input name="gift_name[]" maxlength="150" value="<?= e($tier['name']) ?>" placeholder="例如：保冷袋" required></label><button type="button" data-remove-tier aria-label="移除这条赠礼规则">移除</button></div><p class="promo-rule-preview" data-rule-preview>例如：商品满 RM 200，赠送保冷袋。</p></div>
<?php }
$adminPage = 'settings'; $adminTitle = '运费设置';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">DELIVERY SETTINGS <span></span></div><h1>运费设置</h1><p>调整不同地区运费和多档优惠，保存后应用于新订单。</p></div></div>
<?php if ($error !== ''): ?><p class="admin-flash admin-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php $flash = $_SESSION['admin_flash'] ?? ''; $flashSection = $_SESSION['admin_flash_section'] ?? 'all'; unset($_SESSION['admin_flash'], $_SESSION['admin_flash_section']); ?>
<?php if ($flash !== '' && $flashSection === 'all'): ?><p class="admin-flash" role="status"><?= e($flash) ?></p><?php endif; ?>
<div class="shipping-settings">
  <form class="panel shipping-panel" id="settings-fee" method="post" action="<?= e(url('admin/settings.php')) ?>" data-settings-form><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="save_section" value="fee"><div class="settings-heading"><span class="settings-icon"><?= admin_icon('delivery') ?></span><div><h2>基础运费</h2><p>先选择收费方式，再填写对应运费。</p></div></div>
    <fieldset class="shipping-mode"><legend>运费方式</legend><div class="shipping-mode-options"><label><input type="radio" name="shipping_mode" value="unified"<?= !$form['regions_enabled'] ? ' checked' : '' ?>> <span><strong>统一运费</strong><small>西马和东马使用相同运费</small></span></label><label><input type="radio" name="shipping_mode" value="regional"<?= $form['regions_enabled'] ? ' checked' : '' ?>> <span><strong>按地区设置</strong><small>西马和东马使用不同运费</small></span></label></div></fieldset>
    <div data-shipping-fee-unified><label class="settings-field">统一运费 <span>RM</span><input name="fee" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($form['fee']) ?>" required></label><p class="settings-note">每笔订单使用相同运费。</p></div>
    <div data-shipping-fee-regional><div class="settings-fields"><label class="settings-field">西马运费 <span>RM</span><input name="west_fee" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($form['west_fee']) ?>" required></label><label class="settings-field">东马运费 <span>RM</span><input name="east_fee" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($form['east_fee']) ?>" required></label></div><p class="settings-note">客户结账时选择配送地区，系统会按对应运费计算。</p></div>
    <div class="section-save"><span class="section-save-status" data-settings-status role="status" aria-live="polite"><?= $flashSection === 'fee' ? e($flash) : '' ?></span><button class="primary-button" type="submit">保存基础运费</button></div>
  </form>
  <form class="panel shipping-panel promo-panel" id="settings-shipping" method="post" action="<?= e(url('admin/settings.php')) ?>" data-settings-form data-promo="shipping"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="save_section" value="shipping"><div class="settings-heading"><span class="settings-icon">✦</span><div><h2>满额减运费 / 免运费</h2><p>客户买满你设置的金额后，自动减少或免除运费。</p></div><label class="promo-switch"><input type="checkbox" name="discounts_enabled" value="1" role="switch" aria-label="满额运费优惠" data-promo-toggle<?= $form['discounts_enabled'] ? ' checked' : '' ?>><span class="promo-switch-track" aria-hidden="true"></span><span class="promo-switch-text" data-promo-state><?= $form['discounts_enabled'] ? '已开启' : '已关闭' ?></span></label></div><div class="promo-off-note" data-promo-off hidden><strong>运费优惠未开启</strong><span>开启后，可以设置“买满多少钱，减多少运费或免运费”。关闭时会保留上次保存的规则。</span></div><div data-promo-content><div class="tier-list" data-tier-list="shipping"><?php foreach ($form['shipping_tiers'] as $tier) { shipping_tier_fields($tier); } ?></div><button class="tier-add" type="button" data-add-tier="shipping">＋ 添加一条运费优惠</button><p class="settings-note">可以设置不同金额的优惠，只按客户达到的最高金额计算，减免不会超过原运费。</p></div><div class="section-save"><span class="section-save-status" data-settings-status role="status" aria-live="polite"><?= $flashSection === 'shipping' ? e($flash) : '' ?></span><button class="primary-button" type="submit">保存运费优惠</button></div></form>
  <form class="panel shipping-panel promo-panel" id="settings-gift" method="post" action="<?= e(url('admin/settings.php')) ?>" data-settings-form data-promo="gift"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="save_section" value="gift"><div class="settings-heading"><span class="settings-icon">🎁</span><div><h2>满额送礼品</h2><p>客户买满你设置的金额后，随订单赠送指定礼品。</p></div><label class="promo-switch"><input type="checkbox" name="gifts_enabled" value="1" role="switch" aria-label="满额赠礼优惠" data-promo-toggle<?= $form['gifts_enabled'] ? ' checked' : '' ?>><span class="promo-switch-track" aria-hidden="true"></span><span class="promo-switch-text" data-promo-state><?= $form['gifts_enabled'] ? '已开启' : '已关闭' ?></span></label></div><div class="promo-off-note" data-promo-off hidden><strong>赠礼优惠未开启</strong><span>开启后，可以设置“买满多少钱，送什么礼品”。关闭时会保留上次保存的规则。</span></div><div data-promo-content><div class="tier-list" data-tier-list="gift"><?php foreach ($form['gift_tiers'] as $tier) { gift_tier_fields($tier); } ?></div><button class="tier-add" type="button" data-add-tier="gift">＋ 添加一条赠礼规则</button><p class="settings-note">可以设置不同金额赠送不同礼品，只赠送客户达到的最高金额对应的礼品，也可以同时享有运费优惠。</p></div><div class="section-save"><span class="section-save-status" data-settings-status role="status" aria-live="polite"><?= $flashSection === 'gift' ? e($flash) : '' ?></span><button class="primary-button" type="submit">保存赠礼设置</button></div></form>
  <p class="settings-note">所有门槛按商品合计计算，不包含运费。</p>
</div>
<template id="shipping-tier-template"><?php shipping_tier_fields(['min'=>'', 'type'=>'fixed', 'discount'=>'']); ?></template>
<template id="gift-tier-template"><?php gift_tier_fields(['min'=>'', 'name'=>'']); ?></template>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
