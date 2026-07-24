<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $imageUrl = trim($_POST['image_url'] ?? '');
    if (!empty($_POST['uploaded_image_url'])) {
        $imageUrl = trim($_POST['uploaded_image_url']);
    }
    $data = [
        'name'        => trim($_POST['name'] ?? ''),
        'category'    => trim($_POST['category'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'specs'       => trim($_POST['specs'] ?? ''),
        'badge'       => trim($_POST['badge'] ?? ''),
        'image_url'   => $imageUrl,
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($id) {
        $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
        $pdo->prepare("UPDATE products SET $set WHERE id=?")->execute(array_merge(array_values($data), [$id]));
    } else {
        $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
        $vals = implode(',', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO products ($cols) VALUES ($vals)")->execute(array_values($data));
    }
    header('Location: products.php?saved=1'); exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM products WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: products.php?deleted=1'); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
$products = $pdo->query("SELECT * FROM products ORDER BY sort_order")->fetchAll();
$pageTitle = 'Products';
include 'layout.php';
?>

<?php include '_uploader_styles.php'; ?>

<div class="admin-header-row">
  <div><h1>Products</h1><p>Manage your product catalogue — changes reflect live on the website.</p></div>
  <a href="products.php?edit=new" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> Add Product</a>
</div>

<?php if (isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Product saved successfully.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Product deleted.</div><?php endif; ?>

<?php if (isset($_GET['edit'])): ?>
<div class="table-card" style="padding:28px;">
  <h3 style="margin-bottom:20px;"><?= $editing ? 'Edit Product' : 'Add New Product' ?></h3>
  <form method="POST" id="mainForm">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>
    <input type="hidden" name="uploaded_image_url" id="uploadedImageUrl" value="" />
    <div class="form-grid-2">
      <div class="sf-group">
        <label>Product Name *</label>
        <input type="text" name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required />
      </div>
      <div class="sf-group">
        <label>Category</label>
        <select name="category">
          <?php foreach (['Sections & Profiles','Doors & Windows','Structural','Custom','General'] as $c): ?>
          <option <?= ($editing['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Description</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
      </div>
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Specs (pipe-separated, e.g. 200+ colours|UV resistant|Custom sizes)</label>
        <input type="text" name="specs" value="<?= htmlspecialchars($editing['specs'] ?? '') ?>" placeholder="Feature 1|Feature 2|Feature 3" />
      </div>
      <div class="sf-group">
        <label>Badge (e.g. Bestseller, Popular)</label>
        <input type="text" name="badge" value="<?= htmlspecialchars($editing['badge'] ?? '') ?>" />
      </div>
      <div class="sf-group">
        <label>Sort Order</label>
        <input type="number" name="sort_order" value="<?= $editing['sort_order'] ?? 0 ?>" />
      </div>

      <!-- IMAGE UPLOAD WIDGET -->
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Product Image</label>
        <?php $existingUrl = $editing['image_url'] ?? ''; ?>
        <div class="img-upload-widget" id="uploadWidget">
          <div class="iuw-preview" id="iuwPreview" style="<?= $existingUrl ? '' : 'display:none;' ?>">
            <img id="iuwPreviewImg" src="<?= htmlspecialchars($existingUrl) ?>" alt="Preview" />
            <button type="button" class="iuw-remove" onclick="removeImage()" title="Remove image"><i class="fas fa-times"></i></button>
          </div>
          <div class="iuw-drop" id="iuwDrop" style="<?= $existingUrl ? 'display:none;' : '' ?>">
            <i class="fas fa-cloud-upload-alt"></i>
            <p>Drag &amp; drop an image here, or</p>
            <label class="iuw-browse-btn" for="imageFileInput">Browse File</label>
            <input type="file" id="imageFileInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" />
            <p class="iuw-hint">JPG, PNG, WEBP or GIF · Max 5 MB</p>
          </div>
          <div class="iuw-progress" id="iuwProgress" style="display:none;">
            <div class="iuw-progress-bar" id="iuwBar"></div>
            <span id="iuwProgressText">Uploading…</span>
          </div>
          <div class="iuw-error" id="iuwError" style="display:none;"></div>
          <div style="margin-top:10px;">
            <label style="font-size:0.78rem;color:var(--muted);">Or paste an image URL</label>
            <input type="url" name="image_url" id="imageUrlInput" value="<?= htmlspecialchars($existingUrl) ?>" placeholder="https://..." style="width:100%;margin-top:4px;" />
          </div>
        </div>
      </div>

      <div class="sf-group">
        <label><input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> /> Active (visible on website)</label>
      </div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Save Product</button>
      <a href="products.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i> Cancel</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="table-card">
  <div class="table-header-row"><h3>Product List (<?= count($products) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Order</th><th>Image</th><th>Product Name</th><th>Category</th><th>Badge</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td><?= $p['sort_order'] ?></td>
        <td><?= $p['image_url'] ? '<img src="'.htmlspecialchars($p['image_url']).'" style="width:60px;height:45px;object-fit:cover;border-radius:4px;" />' : '—' ?></td>
        <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
        <td><span class="badge read"><?= htmlspecialchars($p['category']) ?></span></td>
        <td><?= $p['badge'] ? '<span class="badge new">'.htmlspecialchars($p['badge']).'</span>' : '—' ?></td>
        <td><?= $p['is_active'] ? '<span class="badge replied">Yes</span>' : '<span class="badge closed">No</span>' ?></td>
        <td>
          <div class="action-btns">
            <a href="products.php?edit=<?= $p['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
            <a href="products.php?delete=<?= $p['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete this product?"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include '_uploader_script.php'; ?>
<?php include 'layout_end.php'; ?>
