<?php $pageTitle = '关于我们'; require __DIR__ . '/includes/header.php'; ?>
<main class="about-page">
  <section class="about-hero"><div class="container about-hero-inner"><div class="about-hero-copy"><span class="about-tag">关于我们</span><h1>南马鲜肉批发</h1><p class="about-hero-en">SOUTHERN FRESH MEAT WHOLESALE</p><p class="about-registration" aria-label="公司注册号码 JM 0989636-W"><span>JM 0989636-W</span></p><p class="about-hero-intro">专注鲜猪肉与冷冻食品批发，<br>为餐饮业及批发客户提供用心的采购服务。</p><a class="about-hero-link" href="#our-factory">了解我们的服务 <i data-lucide="arrow-down" aria-hidden="true"></i></a></div></div></section>
  <section class="about-factory section" id="our-factory"><div class="container"><div class="about-factory-grid"><div class="about-factory-image"><img src="https://images.pexels.com/photos/16276465/pexels-photo-16276465.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1600" alt="亚洲肉品工作人员处理鲜肉" loading="lazy"></div><div class="about-factory-copy"><span class="section-kicker">OUR FACILITY & QUALITY</span><h2>我们的工厂与品质</h2><span class="about-heading-line"></span><p>南马鲜肉批发重视肉品处理、冷藏与供应环节，致力于为客户提供鲜肉及冷冻食品选择。我们希望以用心的服务，成为您长期采购的合作伙伴。</p><div class="about-quality-grid"><?php foreach ([['factory','加工处理','用心备货'],['shield-check','品质把关','重视卫生'],['snowflake','冷藏管理','注重保鲜'],['package-check','供应服务','满足采购需求']] as [$icon,$title,$desc]): ?><div class="about-quality"><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i><strong><?= e($title) ?></strong><span><?= e($desc) ?></span></div><?php endforeach; ?></div></div></div></div></section>
  <section class="about-advantages" aria-labelledby="advantages-title">
    <div class="container">
      <h2 class="advantages-heading" id="advantages-title">我们的优势</h2>
      <div class="about-advantages-grid">
        <?php foreach ([
          ['每日新鲜', '每日屠宰，现宰现供', 'https://images.pexels.com/photos/9091138/pexels-photo-9091138.jpeg?auto=compress&cs=tinysrgb&w=1000', '新鲜猪肉'],
          ['品质把关', '重视肉品处理与卫生', 'https://images.pexels.com/photos/7163990/pexels-photo-7163990.jpeg?auto=compress&cs=tinysrgb&w=1000', '肉品处理'],
          ['稳定供应', '满足日常及大量采购需求', 'https://images.pexels.com/photos/31028648/pexels-photo-31028648.jpeg?auto=compress&cs=tinysrgb&w=1000', '冷藏肉品'],
          ['源头直营', '批发价格，量大从优', 'https://images.pexels.com/photos/7163991/pexels-photo-7163991.jpeg?auto=compress&cs=tinysrgb&w=1000', '肉品备货'],
        ] as [$title, $desc, $image, $alt]): ?>
          <article class="about-advantage">
            <img src="<?= e($image) ?>" alt="<?= e($alt) ?>" loading="lazy">
            <h3><?= e($title) ?></h3>
            <p><?= e($desc) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php include __DIR__ . '/components/whatsapp-contact.php'; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
