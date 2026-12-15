<?php
declare(strict_types=1);

/** Short, page-specific guidance; no account or business data is stored. */
$guidePages = [
    'login.php'=>['title'=>'管理员登录怎么用','intro'=>'使用管理员账号进入后台。', 'steps'=>[
        ['填写账号','在邮箱地址输入已设置的管理员邮箱，再输入密码。'],
        ['检查密码','点密码框右侧的“显示”可以检查输入，完成后再点“登录后台”。'],
        ['登录遇到问题','检查邮箱和密码；多次输错后需要稍等再试。仍无法登录时，请联系网站管理员。'],
    ]],
    'index.php'=>['title'=>'工作台怎么用','intro'=>'先从这里了解最近的订单和商品情况。','steps'=>[
        ['查看业务概况','顶部显示累计订单、待处理订单、订单总额和商品数量。订单总额是已提交金额，不代表已经收款。'],
        ['切换统计时间','在“订单概览”选择近 7 天、本月或今年；用上一个、下一个查看之前的时段。'],
        ['查看畅销商品','“商品购买排行”按包含该商品的订单数排序，并显示购买重量；订单数不等于客户人数。'],
        ['处理最近订单','在最近订单查看商品和客户资料，点“查看全部”前往订单管理。新订单需要在后台查看并主动联系客户。'],
    ]],
    'orders.php'=>['title'=>'订单管理怎么用','intro'=>'查看客户订单并更新处理进度。','steps'=>[
        ['找到订单','用上方状态筛选或搜索框查找订单编号、客户、电话、地址或商品名称。'],
        ['查看订单内容','点开商品名称，可查看商品重量、配送地址、地区、运费、赠礼及期望配送日期。'],
        ['联系客户确认','根据订单中的联系方式与客户确认付款和配送。订单提交不代表客户已付款，系统不会自动通知店主。'],
        ['更新处理状态','选择待处理、处理中或已完成，然后按旁边的“保存”，让订单状态更新。'],
        ['查看收据','点击“查看收据”检查订单明细，也可以打印或保存为 PDF。'],
    ]],
    'products.php'=>['title'=>'商品管理怎么用','intro'=>'在这里维护前台展示的商品。','steps'=>[
        ['查找商品','在搜索框输入商品名称或分类；超过 10 款时使用下方分页切换。'],
        ['新增商品','点“新增商品”，或用手机底部中间的加号，填写资料并保存。'],
        ['编辑和下架','点商品旁的“编辑”，可调整名称、分类、价格、照片和展示状态；下架后客户看不到该商品。'],
        ['管理分类','点击“管理分类”，可以新增或修改分类，也可批量转移商品。'],
        ['删除商品','点“删除”后会先显示确认页面。删除无法恢复，已有订单的商品名称、价格和重量会保留。'],
    ]],
    'product-form.php'=>['title'=>'商品资料怎么填写','intro'=>'填写完成后保存，前台商品资料会同步更新。','steps'=>[
        ['填写基本资料','输入商品名称和分类，选择按重量、按包装或同时提供两种销售方式，填写各自单价；按重量设置每次增减的克数，按包装可填写每包重量。'],
        ['选择展示状态','选择“展示中”让客户看到商品；选择“已下架”可暂时隐藏。'],
        ['选择商品照片','点击“选择照片”，可上传 JPG、PNG 或 WebP，大小不超过 2 MB。不选照片时，新增商品使用默认图，编辑时保留原图。'],
        ['保存资料','检查资料后点击“新增商品”或“保存修改”。若没有分类，请先返回商品管理新增分类。'],
    ]],
    'delete-product.php'=>['title'=>'删除商品前要知道','intro'=>'请先确认你选择的是正确的商品。','steps'=>[
        ['核对商品','检查页面上的商品名称和分类，确认是否要删除。'],
        ['了解删除影响','删除后商品会从商品列表及前台移除，无法恢复。已有订单中的商品记录仍会保留。'],
        ['确认或取消','确定后点“确认删除”；如果只是暂时不卖，可以返回编辑页面，将展示状态设为“已下架”。'],
    ]],
    'categories.php'=>['title'=>'分类管理怎么用','intro'=>'分类旁的数字包含已下架的商品。','steps'=>[
        ['新增或改名','输入分类名称并点“新增分类”；要改名时，展开分类旁的“修改名称”，填写后保存。'],
        ['查看分类商品','点“查看商品与调整分类”，可以看到商品照片和名称。'],
        ['批量转移商品','勾选要转移的商品，选择目标分类，再点“转移选中商品”；也可以选择全选。'],
        ['删除分类','空分类可以直接删除。有商品时，先选择其他分类转移商品，再执行删除；没有其他分类时需先新增。'],
    ]],
    'settings.php'=>['title'=>'运费设置怎么用','intro'=>'按区域和不同订单金额设置优惠。','steps'=>[
        ['设置基础运费','选择统一运费，或按西马和东马分别填写；完成后点本区的“保存基础运费”。'],
        ['设置满额运费优惠','开启“满额减运费 / 免运费”，填写商品合计门槛，选择减免金额或免运费；可添加多条规则。'],
        ['设置满额赠礼','开启“满额送礼品”，填写买满金额和礼品名称；不同门槛可以设置不同礼品。'],
        ['了解优惠计算','门槛按商品合计计算，不含运费。运费优惠和赠礼各只使用达到的最高门槛，两种优惠可以同时使用。'],
        ['分别保存每一区','每个区域都有自己的保存按钮，修改开关后也要保存。关闭优惠时，之前保存的规则会保留；新设置用于新订单。'],
    ]],
    'order-receipt.php'=>['title'=>'订单收据怎么用','intro'=>'核对客户提交订单时保存的资料。','steps'=>[
        ['查看客户及配送','查看联系人、电话、地址、配送地区和期望配送日期。没有指定日期会显示待确认。'],
        ['核对商品和金额','商品明细、运费及优惠都按下单时的记录显示；收据不代表已经付款。'],
        ['打印或保存','点击“打印 / 保存 PDF”，可在打印窗口选择打印机或另存 PDF。要修改状态请返回订单列表。'],
    ]],
];
$guideKey = basename($_SERVER['SCRIPT_NAME'] ?? '');
$guidePage = $guidePages[$guideKey] ?? null;
$guideTargets = [
    'login.php'=>['#email', '.password-wrap', '.login-help'],
    'index.php'=>['.stats-grid .stat-card', '.dashboard-periods', '.bestsellers-panel .panel-header', '.recent-panel .panel-header'],
    'orders.php'=>['.list-tools', '.order-table tbody [data-order-row] details summary|.list-panel .empty-results', '.order-table tbody [data-order-row] td:nth-child(2)|.list-panel .empty-results', '.order-admin-actions .order-status-form|.list-panel .empty-results', '.order-receipt-link|.list-panel .empty-results'],
    'products.php'=>['[data-product-search]', '.heading-actions a[href*="product-form.php"]', '.product-row-actions .edit-button|.list-panel .empty-results', '[data-open-categories]', '.product-row-actions .delete-product-link|.list-panel .empty-results'],
    'product-form.php'=>['.editor-grid', 'select[name="active"]', '[data-image-picker]', '.product-editor .settings-save'],
    'delete-product.php'=>['.delete-product-details', '.delete-product-panel h2', '.delete-product-actions'],
    'categories.php'=>['.category-create', '.category-detail>summary|.category-list-heading', '.category-move .category-transfer|.category-detail>summary|.category-list-heading', '.category-delete|.category-detail>summary|.category-list-heading'],
    'settings.php'=>['.shipping-mode-options', '#settings-shipping .promo-switch', '#settings-gift .promo-switch', '.shipping-settings>p.settings-note', '#settings-fee .section-save'],
    'order-receipt.php'=>['.admin-receipt-customer', '.admin-receipt-items', '[data-print-order]'],
];
function render_admin_guide_button(): void {
    global $guidePage;
    if (!$guidePage) { return; }
    ?><button class="admin-guide-trigger" type="button" data-guide-open aria-haspopup="dialog" aria-controls="admin-guide-dialog"><span aria-hidden="true">?</span> 使用教学</button><?php
}
function render_admin_guide_dialog(): void {
    global $guidePage, $guideTargets, $guideKey;
    if (!$guidePage) { return; }
    ?>
    <div class="admin-guide-spotlight" data-guide-spotlight aria-hidden="true" hidden><span>这里 ↘</span></div>
    <section class="admin-guide-dialog" id="admin-guide-dialog" role="dialog" aria-modal="false" tabindex="-1" aria-labelledby="admin-guide-title" aria-describedby="admin-guide-intro" hidden>
      <div class="admin-guide-heading"><div><span class="admin-guide-kicker">GETTING STARTED</span><h2 id="admin-guide-title"><?= e($guidePage['title']) ?></h2><p id="admin-guide-intro"><?= e($guidePage['intro']) ?></p></div><button class="admin-guide-close" type="button" data-guide-close aria-label="关闭使用教学">×</button></div>
      <div class="admin-guide-progress"><span>使用步骤</span><strong data-guide-count aria-live="polite">1 / <?= count($guidePage['steps']) ?></strong></div>
      <div class="admin-guide-track" aria-hidden="true"><span data-guide-progress></span></div>
      <div class="admin-guide-steps" aria-live="polite"><?php foreach ($guidePage['steps'] as $index=>$step): ?><section class="admin-guide-step" data-guide-step data-guide-target="<?= e($guideTargets[$guideKey][$index] ?? '') ?>"<?= $guideKey === 'categories.php' && $index >= 2 ? ' data-guide-reveal' : '' ?><?= $index > 0 ? ' hidden' : '' ?>><span class="admin-guide-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e($step[0]) ?></h3><p><?= e($step[1]) ?></p></section><?php endforeach; ?><p class="admin-guide-unavailable" data-guide-unavailable hidden>当前页面没有可指示的内容；有相关订单或商品时会显示在这里。</p></div>
      <div class="admin-guide-actions"><button class="admin-guide-prev" type="button" data-guide-previous disabled>上一步</button><button class="admin-guide-next" type="button" data-guide-next>下一步 <span aria-hidden="true">→</span></button></div>
    </section>
    <button class="admin-guide-toggle" type="button" data-guide-toggle aria-controls="admin-guide-dialog" aria-expanded="true" hidden><span aria-hidden="true">−</span><span data-guide-toggle-label>收起教学</span></button>
    <?php
}
