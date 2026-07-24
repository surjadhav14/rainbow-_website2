<?php
require_once __DIR__ . '/includes/functions.php';
$s = getAllSettings();
pageHead('About Us');
?>
<?php renderHeader('about'); ?>

<section class="page-hero">
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <p class="breadcrumb"><a href="index.php">HOME</a> / <span class="bc-current">ABOUT US</span></p>
    <div class="rainbow-divider"></div>
    <h1>WHO WE ARE &amp;<br>WHAT DRIVES <span class="rainbow-word-1">US</span></h1>
    <p>A legacy of quality aluminium manufacturing from<br>the heart of Ahilyanagar, Maharashtra.</p>
  </div>
  <div class="page-hero-image">
    <img src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=900&q=80" alt="About RainBow Colours" />
  </div>
</section>

<section class="about-section">
  <div class="about-content">
    <p class="section-eyebrow">ABOUT US</p>
    <div class="rainbow-divider"></div>
    <h2><?= htmlspecialchars($s['company_name'] ?? 'RainBow Colours') ?></h2>
    <div class="about-text">
      <?= nl2br(htmlspecialchars($s['about_text'] ?? '')) ?>
    </div>
    <div class="about-stats">
      <div class="astat"><span class="counter" data-target="500" data-suffix="+">0</span><p>Projects</p></div>
      <div class="astat"><span class="counter" data-target="15" data-suffix="+">0</span><p>Years Experience</p></div>
      <div class="astat"><span class="counter" data-target="200" data-suffix="+">0</span><p>Clients</p></div>
      <div class="astat"><span class="counter" data-target="100" data-suffix="%">0</span><p>Quality Assured</p></div>
    </div>
    <a href="contact.php" class="btn-outline" style="margin-top:32px;">GET IN TOUCH <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="about-image">
    <img src="https://images.unsplash.com/photo-1504328345606-18bbc8c9d7d1?w=700&q=80" alt="Manufacturing" />
    <div class="about-badge"><i class="fas fa-award"></i><span>Est. 2009</span></div>
  </div>
</section>

<section class="values-section">
  <p class="section-eyebrow center">OUR VALUES</p>
  <div class="rainbow-divider center"></div>
  <h2 class="center">What Sets Us Apart</h2>
  <div class="values-grid">
    <div class="value-card"><div class="value-icon red"><i class="fas fa-medal"></i></div><h4>Premium Quality</h4><p>Every product undergoes rigorous quality checks to meet international standards and exceed customer expectations.</p></div>
    <div class="value-card"><div class="value-icon orange"><i class="fas fa-lightbulb"></i></div><h4>Innovation</h4><p>We continuously invest in the latest technology and processes to stay ahead in aluminium manufacturing.</p></div>
    <div class="value-card"><div class="value-icon green"><i class="fas fa-leaf"></i></div><h4>Sustainability</h4><p>Committed to eco-friendly manufacturing practices and minimising our environmental footprint.</p></div>
    <div class="value-card"><div class="value-icon blue"><i class="fas fa-handshake"></i></div><h4>Customer First</h4><p>We build long-term relationships through transparency, reliability and exceptional after-sales support.</p></div>
  </div>
</section>

<?php renderFooter(); pageEnd(); ?>
