<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDB();
$products = $pdo->query("SELECT * FROM products WHERE is_active=1 ORDER BY sort_order")->fetchAll();
$categories = array_unique(array_column($products, 'category'));
if (isset($_POST['submit_review'])) {

    $stmt = $pdo->prepare("INSERT INTO product_reviews (product_id, customer_name, rating, review) VALUES (?, ?, ?, ?)");

    $stmt->execute([
        $_POST['product_id'],
        $_POST['customer_name'],
        $_POST['rating'],
        $_POST['review']
    ]);

    header("Location: products.php");
    exit;
}
pageHead('Products');
?>
<?php renderHeader('products'); ?>

<section class="page-hero">
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <p class="breadcrumb"><a href="index.php">HOME</a> / <span class="bc-current">PRODUCTS</span></p>
    <div class="rainbow-divider"></div>
    <h1>ENGINEERED<br>ALUMINIUM FOR<br><span class="rainbow-word-1">EVERY NEED</span></h1>
    <p>Explore our full range of premium aluminium<br>products for modern architecture &amp; industry.</p>
  </div>
  <div class="page-hero-image">
    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=900&q=80" alt="Products" />
  </div>
</section>

<section class="services-section">
  <p class="section-eyebrow center">OUR PRODUCTS</p>
  <div class="rainbow-divider center"></div>
  <h2 class="center">Premium Aluminium Range</h2>
  <p class="section-desc center">From architectural profiles to custom extrusions — we manufacture high-grade aluminium products for every application.</p>

  <div class="product-filter-tabs">
    <button class="filter-btn active" data-filter="all">All Products</button>
    <?php foreach ($categories as $cat): ?>
    <button class="filter-btn" data-filter="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="services-grid products-grid-6">
    <?php foreach ($products as $p):
      $specs = array_filter(explode('|', $p['specs'] ?? ''));
    ?>
    <div class="service-card" data-cat="<?= htmlspecialchars($p['category']) ?>">
      <div class="service-img">
        <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy" />
        <div class="service-icon-wrap"><i class="fas fa-cube"></i></div>
        <?php if (!empty($p['badge'])): ?>
        <div class="prod-badge"><?= htmlspecialchars($p['badge']) ?></div>
        <?php endif; ?>
      </div>
      <div class="service-body">
        <h3><?= htmlspecialchars(strtoupper($p['name'])) ?></h3>
        <p><?= htmlspecialchars($p['description']) ?></p>
        <?php if ($specs): ?>
        <ul class="prod-specs">
          <?php foreach ($specs as $spec): ?>
          <li><i class="fas fa-check"></i> <?= htmlspecialchars(trim($spec)) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
       <a href="contact.php" class="learn-more">Enquire Now <i class="fas fa-arrow-right"></i></a>
</div>

<div class="card-rainbow-bar"></div>

<div class="review-box">

<h4>⭐ Customer Reviews</h4>

<?php
$stmt = $pdo->prepare("SELECT * FROM product_reviews WHERE product_id=? ORDER BY created_at DESC");
$stmt->execute([$p['id']]);
$reviews = $stmt->fetchAll();
?>

<?php if(count($reviews)==0){ ?>

<p>No reviews yet.</p>

<?php } ?>

<?php foreach($reviews as $r){ ?>

<div class="single-review">

<strong><?= htmlspecialchars($r['customer_name']) ?></strong>

<br>

Rating :
<?= str_repeat("⭐",$r['rating']) ?>

<p><?= htmlspecialchars($r['review']) ?></p>

<hr>

</div>

<?php } ?>

<form method="POST">

<input
type="hidden"
name="product_id"
value="<?= $p['id'] ?>">

<input
type="text"
name="customer_name"
placeholder="Your Name"
required>

<br><br>

<select
name="rating"
required>

<option value="">Select Rating</option>

<option value="5">★★★★★</option>

<option value="4">★★★★☆</option>

<option value="3">★★★☆☆</option>

<option value="2">★★☆☆☆</option>

<option value="1">★☆☆☆☆</option>

</select>

<br><br>

<textarea

name="review"

rows="4"

placeholder="Write Review"

required>

</textarea>

<br><br>

<button
type="submit"
name="submit_review">

Submit Review

</button>

</form>

</div>

</div>

<?php endforeach; ?>
  </div>
</section>

<section class="cta-banner">
  <div class="cta-inner">
    <div class="cta-left">
      <div class="cta-trophy"><i class="fas fa-trophy"></i></div>
      <div><strong>Need a Custom Solution?</strong><p>Contact us and we'll engineer the perfect aluminium product for you.</p></div>
    </div>
    <a href="contact.php" class="btn-outline-light">GET IN TOUCH <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="cta-rainbow-corner"></div>
</section>

<script>
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const f = btn.dataset.filter;
    document.querySelectorAll('.service-card[data-cat]').forEach(c => {
      const show = f === 'all' || c.dataset.cat === f;
      c.style.display = show ? '' : 'none';
    });
  });
});
</script>

<?php renderFooter(); pageEnd(); ?>
