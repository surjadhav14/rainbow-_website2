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
        'icon'        => trim($_POST['icon'] ?? 'fas fa-gear'),
        'description' => trim($_POST['description'] ?? ''),
        'specs'       => trim($_POST['specs'] ?? ''),
        'image_url'   => $imageUrl,
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($id) {
        $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
        $pdo->prepare("UPDATE services SET $set WHERE id=?")->execute(array_merge(array_values($data), [$id]));
    } else {
        $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
        $vals = implode(',', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO services ($cols) VALUES ($vals)")->execute(array_values($data));
    }
    header('Location: services.php?saved=1'); exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM services WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: services.php?deleted=1'); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
$services = $pdo->query("SELECT * FROM services ORDER BY sort_order")->fetchAll();
$pageTitle = 'Services';
include 'layout.php';
?>

<?php include '_uploader_styles.php'; ?>

<div class="admin-header-row">
  <div><h1>Services</h1><p>Manage your service offerings — live on website instantly.</p></div>
  <a href="services.php?edit=new" class="btn-sm btn-primary-sm"><i class="fas fa-plus"></i> Add Service</a>
</div>

<?php if (isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> Service saved.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-danger"><i class="fas fa-trash"></i> Service deleted.</div><?php endif; ?>

<?php if (isset($_GET['edit'])): ?>
<div class="table-card" style="padding:28px;">
  <h3 style="margin-bottom:20px;"><?= $editing ? 'Edit Service' : 'Add New Service' ?></h3>
  <form method="POST" id="mainForm">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>" /><?php endif; ?>
    <input type="hidden" name="uploaded_image_url" id="uploadedImageUrl" value="" />
    <div class="form-grid-2">
      <div class="sf-group">
        <label>Service Name *</label>
        <input type="text" name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required />
      </div>
      <div class="sf-group">
        <label>Icon Class (FontAwesome)</label>
        <input type="text" name="icon" value="<?= htmlspecialchars($editing['icon'] ?? 'fas fa-gear') ?>" placeholder="fas fa-tools" />
      </div>
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Description</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
      </div>
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Specs (pipe-separated)</label>
        <input type="text" name="specs" value="<?= htmlspecialchars($editing['specs'] ?? '') ?>" placeholder="Feature 1|Feature 2|Feature 3" />
      </div>
      <div class="sf-group">
        <label>Sort Order</label>
        <input type="number" name="sort_order" value="<?= $editing['sort_order'] ?? 0 ?>" />
      </div>

      <!-- IMAGE UPLOAD WIDGET -->
      <div class="sf-group" style="grid-column:1/-1;">
        <label>Service Image <span style="font-size:0.78rem;color:var(--muted);">(optional)</span></label>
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
        <label><input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> /> Active</label>
      </div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button type="submit" class="btn-sm btn-primary-sm"><i class="fas fa-save"></i> Save Service</button>
      <a href="services.php" class="btn-sm btn-outline-sm"><i class="fas fa-times"></i> Cancel</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="table-card">
  <div class="table-header-row"><h3>Services (<?= count($services) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Order</th><th>Icon</th><th>Service Name</th><th>Image</th><th>Description</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($services as $sv): ?>
      <tr>
        <td><?= $sv['sort_order'] ?></td>
        <td style="font-size:1.2rem;"><i class="<?= htmlspecialchars($sv['icon']) ?>" style="color:var(--blue);"></i></td>
        <td><strong><?= htmlspecialchars($sv['name']) ?></strong></td>
        <td><?= $sv['image_url'] ? '<img src="'.htmlspecialchars($sv['image_url']).'" style="width:60px;height:45px;object-fit:cover;border-radius:4px;" />' : '—' ?></td>
        <td style="max-width:240px;color:var(--muted);font-size:0.83rem;"><?= htmlspecialchars(substr($sv['description'] ?? '', 0, 80)) ?>…</td>
        <td><?= $sv['is_active'] ? '<span class="badge replied">Yes</span>' : '<span class="badge closed">No</span>' ?></td>
        <td>
          <div class="action-btns">
            <a href="services.php?edit=<?= $sv['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
            <a href="services.php?delete=<?= $sv['id'] ?>" class="icon-btn danger" title="Delete" data-confirm="Delete this service?"><i class="fas fa-trash"></i></a>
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
