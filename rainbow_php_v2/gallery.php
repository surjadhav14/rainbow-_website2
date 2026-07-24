<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();
$gallery = $pdo->query("SELECT * FROM gallery WHERE is_active=1 ORDER BY sort_order")->fetchAll();
$cats = array_unique(array_column($gallery, 'category'));
pageHead('Gallery');
?>
<?php renderHeader('gallery'); ?>

<section class="page-hero">
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <p class="breadcrumb"><a href="index.php">HOME</a> / <span class="bc-current">GALLERY</span></p>
    <div class="rainbow-divider"></div>
    <h1>OUR WORK &amp;<br><span class="rainbow-word-1">PROJECTS</span></h1>
    <p>A showcase of our finest aluminium work<br>across industries and applications.</p>
  </div>
  <div class="page-hero-image">
    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=900&q=80" alt="Gallery" />
  </div>
</section>

<section class="services-section">
  <p class="section-eyebrow center">GALLERY</p>
  <div class="rainbow-divider center"></div>
  <h2 class="center">Our Portfolio</h2>

  <div class="product-filter-tabs">
    <button class="filter-btn active" data-filter="all">All</button>
    <?php foreach ($cats as $cat): ?>
    <button class="filter-btn" data-filter="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="gallery-grid">
    <?php foreach ($gallery as $g): ?>
    <div class="gallery-item" data-cat="<?= htmlspecialchars($g['category']) ?>">
      <img src="<?= htmlspecialchars($g['image_url']) ?>" alt="<?= htmlspecialchars($g['title'] ?? '') ?>" loading="lazy" />
      <?php if (!empty($g['title'])): ?>
      <div class="gallery-caption"><?= htmlspecialchars($g['title']) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<script>
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const f = btn.dataset.filter;
    document.querySelectorAll('.gallery-item').forEach(c => {
      c.style.display = (f==='all' || c.dataset.cat===f) ? '' : 'none';
    });
  });
});
// Lightbox
document.querySelectorAll('.gallery-item img').forEach(img => {
  img.style.cursor = 'pointer';
  img.addEventListener('click', () => {
    const overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.92);z-index:9999;display:flex;align-items:center;justify-content:center;cursor:pointer;';
    const i = document.createElement('img');
    i.src = img.src;
    i.style.cssText = 'max-width:90vw;max-height:90vh;object-fit:contain;border-radius:4px;';
    overlay.appendChild(i);
    overlay.addEventListener('click', () => overlay.remove());
    document.body.appendChild(overlay);
  });
});
</script>

<?php renderFooter(); pageEnd(); ?>
