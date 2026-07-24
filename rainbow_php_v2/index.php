<?php
require_once __DIR__ . '/includes/functions.php';
$s = getAllSettings();
$pdo = getDB();
$featuredProducts = $pdo->query("SELECT * FROM products WHERE is_active=1 ORDER BY sort_order LIMIT 3")->fetchAll();
pageHead('Home');
?>
<body>
<?php renderHeader('index'); ?>

<!-- HERO -->
<section class="hero">
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <p class="hero-eyebrow">BUILDING TOMORROW WITH</p>
    <div class="rainbow-divider"></div>
    <h1 class="hero-title">
      <?php
      $lines = explode("\n", $s['hero_title'] ?? "STRENGTH,\nSTYLE &\nCOLOUR");
      foreach ($lines as $i => $line) {
        if ($i === count($lines)-1) echo '<span class="rainbow-text">' . htmlspecialchars(trim($line)) . '</span>';
        else echo htmlspecialchars(trim($line)) . '<br>';
      }
      ?>
    </h1>
    <p class="hero-desc"><?= nl2br(htmlspecialchars($s['hero_desc'] ?? '')) ?></p>
    <a href="products.php" class="btn-primary">EXPLORE PRODUCTS <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="hero-image-side">
    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=900&q=80" alt="Modern architecture" />
  </div>
</section>

<!-- FEATURES BAR -->
<section class="features-bar">
  <div class="feature"><div class="feature-icon"><i class="fas fa-medal"></i></div><div><strong>PREMIUM QUALITY</strong><p>High-grade aluminium with perfect finish</p></div></div>
  <div class="feature-divider"></div>
  <div class="feature"><div class="feature-icon"><i class="fas fa-shield-halved"></i></div><div><strong>DURABLE &amp; RELIABLE</strong><p>Corrosion resistant, built to last</p></div></div>
  <div class="feature-divider"></div>
  <div class="feature"><div class="feature-icon"><i class="fas fa-gem"></i></div><div><strong>MODERN DESIGN</strong><p>Enhances aesthetics of every space</p></div></div>
  <div class="feature-divider"></div>
  <div class="feature"><div class="feature-icon"><i class="fas fa-spray-can"></i></div><div><strong>ADVANCED FINISHES</strong><p>Powder coating &amp; anodising with perfection</p></div></div>
  <div class="feature-divider"></div>
  <div class="feature"><div class="feature-icon"><i class="fas fa-leaf"></i></div><div><strong>SUSTAINABLE</strong><p>Eco-friendly solutions for a better future</p></div></div>
</section>

<!-- PRODUCTS -->
<section class="products-section">
  <div class="products-left">
    <p class="section-eyebrow">OUR PRODUCTS</p>
    <div class="rainbow-divider"></div>
    <h2>Engineered Aluminium<br>for Every Need</h2>
    <a href="products.php" class="btn-outline">VIEW ALL PRODUCTS <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="products-grid">
    <?php foreach ($featuredProducts as $p): ?>
    <div class="product-card">
      <div class="product-img">
        <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy" />
      </div>
      <div class="product-info">
        <span><?= htmlspecialchars(strtoupper($p['name'])) ?></span>
        <a href="products.php" class="arrow-link"><i class="fas fa-arrow-right"></i></a>
      </div>
      <div class="card-rainbow-bar"></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- STATS SECTION -->
<section class="stats-section">
  <div class="stat-box"><span class="counter" data-target="500" data-suffix="+">0+</span><p>Projects Completed</p></div>
  <div class="stat-box"><span class="counter" data-target="15" data-suffix="+">0+</span><p>Years Experience</p></div>
  <div class="stat-box"><span class="counter" data-target="200" data-suffix="+">0+</span><p>Happy Clients</p></div>
  <div class="stat-box"><span class="counter" data-target="6" data-suffix="">0</span><p>Services Offered</p></div>
</section>

<!-- CTA -->
<section class="cta-banner">
  <div class="cta-inner">
    <div class="cta-left">
      <div class="cta-trophy"><i class="fas fa-trophy"></i></div>
      <div>
        <strong>Ready to Start Your Project?</strong>
        <p>Contact us for premium aluminium solutions tailored to your needs.</p>
      </div>
    </div>
    <a href="contact.php" class="btn-outline-light">GET IN TOUCH <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="cta-rainbow-corner"></div>
</section>

<?php renderFooter(); pageEnd(); ?>
