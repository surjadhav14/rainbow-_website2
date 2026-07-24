<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();
$services = $pdo->query("SELECT * FROM services WHERE is_active=1 ORDER BY sort_order")->fetchAll();
pageHead('Services');
?>
<?php renderHeader('services'); ?>

<section class="page-hero">
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <p class="breadcrumb"><a href="index.php">HOME</a> / <span class="bc-current">SERVICES</span></p>
    <div class="rainbow-divider"></div>
    <h1>COMPLETE SOLUTIONS<br>FOR <span class="rainbow-word-1">SUPERIOR</span> <span class="rainbow-word-2">RESULTS</span></h1>
    <p>Our integrated services ensure premium quality, precision<br>and long-lasting finishes for all aluminium solutions.</p>
  </div>
  <div class="page-hero-image">
    <img src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=900&q=80" alt="Services" />
  </div>
</section>

<section class="services-section">
  <p class="section-eyebrow center">OUR SERVICES</p>
  <div class="rainbow-divider center"></div>
  <h2 class="center">Excellence in Every Process</h2>
  <p class="section-desc center">From raw aluminium to finished products — our end-to-end services ensure perfection at every stage.</p>
  <div class="services-grid">
    <?php foreach ($services as $sv):
      $specs = array_filter(explode('|', $sv['specs'] ?? ''));
    ?>
    <div class="service-card">
      <div class="service-img">
        <img src="<?= htmlspecialchars($sv['image_url']) ?>" alt="<?= htmlspecialchars($sv['name']) ?>" loading="lazy" />
        <div class="service-icon-wrap"><i class="<?= htmlspecialchars($sv['icon']) ?>"></i></div>
      </div>
      <div class="service-body">
        <h3><?= htmlspecialchars(strtoupper($sv['name'])) ?></h3>
        <p><?= htmlspecialchars($sv['description']) ?></p>
        <?php if ($specs): ?>
        <ul class="prod-specs">
          <?php foreach ($specs as $spec): ?>
          <li><i class="fas fa-check"></i> <?= htmlspecialchars(trim($spec)) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <a href="contact.php" class="learn-more">Learn More <i class="fas fa-arrow-right"></i></a>
      </div>
      <div class="card-rainbow-bar"></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="process-section">
  <p class="section-eyebrow center">HOW WE WORK</p>
  <div class="rainbow-divider center"></div>
  <h2 class="center">Our Production Process</h2>
  <div class="process-steps">
    <div class="process-step"><div class="ps-num">01</div><div class="ps-icon"><i class="fas fa-comments"></i></div><h4>Consultation</h4><p>Discuss requirements, specifications and project goals.</p></div>
    <div class="process-arrow"><i class="fas fa-chevron-right"></i></div>
    <div class="process-step"><div class="ps-num">02</div><div class="ps-icon"><i class="fas fa-drafting-compass"></i></div><h4>Design &amp; Planning</h4><p>Engineers create optimised designs and production plans.</p></div>
    <div class="process-arrow"><i class="fas fa-chevron-right"></i></div>
    <div class="process-step"><div class="ps-num">03</div><div class="ps-icon"><i class="fas fa-industry"></i></div><h4>Manufacturing</h4><p>Precision manufacturing using high-grade aluminium.</p></div>
    <div class="process-arrow"><i class="fas fa-chevron-right"></i></div>
    <div class="process-step"><div class="ps-num">04</div><div class="ps-icon"><i class="fas fa-shield-halved"></i></div><h4>Quality Check</h4><p>Stringent multi-stage testing before delivery.</p></div>
    <div class="process-arrow"><i class="fas fa-chevron-right"></i></div>
    <div class="process-step"><div class="ps-num">05</div><div class="ps-icon"><i class="fas fa-truck-fast"></i></div><h4>Delivery</h4><p>Safe, timely delivery anywhere in Maharashtra and beyond.</p></div>
  </div>
</section>

<section class="cta-banner">
  <div class="cta-inner">
    <div class="cta-left"><div class="cta-trophy"><i class="fas fa-trophy"></i></div><div><strong>Quality. Precision. Perfection.</strong><p>That's our promise in every service we deliver.</p></div></div>
    <a href="contact.php" class="btn-outline-light">GET IN TOUCH <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="cta-rainbow-corner"></div>
</section>

<?php renderFooter(); pageEnd(); ?>
