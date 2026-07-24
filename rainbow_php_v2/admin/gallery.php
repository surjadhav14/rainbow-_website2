<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $imageUrl = trim($_POST['image_url'] ?? '');
    // If a new file was uploaded, use its URL
    if (!empty($_POST['uploaded_image_url'])) {
        $imageUrl = trim($_POST['uploaded_image_url']);
    }
    $data = [
        'title'      => trim($_POST['title'] ?? ''),
        'image_url'  => $imageUrl,
        'category'   => trim($_POST['category'] ?? ''),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'is_active'  => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($id) {
        $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
        $pdo->prepare("UPDATE gallery SET $set WHERE id=?")->execute(array_merge(array_values($data), [$id]));
    } else {
        $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
        $vals = implode(',', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO gallery ($cols) VALUES ($vals)")->execute(array_values($data));
    }
    header('Location: gallery.php?saved=1'); exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM gallery WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: gallery.php?deleted=1'); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
$images = $pdo->query("SELECT * FROM gallery ORDER BY sort_order")->fetchAll();
$pageTitle = 'Gallery';
include 'layout.php';
?>

<?php include '_uploader_styles.php'; ?>

<div class="admin-header-row">
  <div><h1>Gallery</h1><p>Manage gallery images displayed on the website.</p></div>
  <a href="gallery.php?edit=new" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> Add Image</a>
</div>

<?php if (isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Image saved.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Image removed.</div><?php endif; ?>

<?php if (isset($_GET['edit'])): ?>
<div class="table-card" style="padding:28px;">
  <h3 style="margin-bottom:20px;"><?= $editing ? 'Edit Image' : 'Add Gallery Image' ?></h3>
  <form method="POST" id="mainForm">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>
    <input type="hidden" name="uploaded_image_url" id="uploadedImageUrl" value="" />
    <div class="form-grid-2">
      <div class="sf-group">
        <label>Image Title</label>
        <input type="text" name="title" value="<?= htmlspecialchars($editing['title'] ?? '') ?>" />
      </div>
      <div class="sf-group">
        <label>Category</label>
        <input type="text" name="category" value="<?= htmlspecialchars($editing['category'] ?? '') ?>" placeholder="e.g. Products, Process, Architecture" />
      </div>

      <!-- IMAGE UPLOAD WIDGET -->
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Image</label>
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
          <!-- Fallback URL input -->
          <div style="margin-top:10px;">
            <label style="font-size:0.78rem;color:var(--muted);">Or paste an image URL</label>
            <input type="url" name="image_url" id="imageUrlInput" value="<?= htmlspecialchars($existingUrl) ?>" placeholder="https://..." style="width:100%;margin-top:4px;" />
          </div>
        </div>
      </div>

      <div class="sf-group">
        <label>Sort Order</label>
        <input type="number" name="sort_order" value="<?= $editing['sort_order'] ?? 0 ?>" />
      </div>
      <div class="sf-group">
        <label><input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> /> Active</label>
      </div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Save Image</button>
      <a href="gallery.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i> Cancel</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="gallery-admin-grid">
  <?php foreach ($images as $g): ?>
  <div class="gallery-admin-card">
    <div class="gac-img">
      <img src="<?= htmlspecialchars($g['image_url']) ?>" alt="<?= htmlspecialchars($g['title'] ?? '') ?>" loading="lazy" />
      <?= !$g['is_active'] ? '<div class="gac-inactive">Hidden</div>' : '' ?>
    </div>
    <div class="gac-info">
      <strong><?= htmlspecialchars($g['title'] ?: 'Untitled') ?></strong>
      <span class="badge read"><?= htmlspecialchars($g['category'] ?: '—') ?></span>
    </div>
    <div class="gac-actions">
      <a href="gallery.php?edit=<?= $g['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
      <a href="gallery.php?delete=<?= $g['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Remove this image?"><i class="fas fa-trash"></i></a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include '_uploader_script.php'; ?>
<?php include 'layout_end.php'; ?>
