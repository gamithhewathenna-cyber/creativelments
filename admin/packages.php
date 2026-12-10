<?php
$adminTitle = 'Packages';
require_once 'admin-auth.php';
require_once '../includes/csrf.php';
require_once '../includes/packages-data.php';

$tableReady = packagesTableExists($db);
$formError  = '';
$editPkg    = null;
$uploadDir  = '../uploads/packages/';

function deletePackageIcon($uploadDir, $file) {
    if ($file !== '' && basename($file) === $file && is_file($uploadDir . $file)) {
        @unlink($uploadDir . $file);
    }
}

if ($tableReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        if ($action === 'reorder') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'message' => 'Session expired — reload the page.']);
            exit;
        }
        $formError = 'Your session expired. Please reload the page and try again.';
    }

    // Drag-and-drop ordering (sent by the script at the bottom of this page)
    elseif ($action === 'reorder') {
        $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
        $upd = $db->prepare("UPDATE packages SET sort_order=? WHERE id=?");
        foreach ($ids as $i => $pkgId) {
            $upd->execute([$i + 1, $pkgId]);
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    elseif ($action === 'delete') {
        $stmt = $db->prepare("SELECT icon_image FROM packages WHERE id=?");
        $stmt->execute([intval($_POST['id'] ?? 0)]);
        deletePackageIcon($uploadDir, (string) $stmt->fetchColumn());
        $db->prepare("DELETE FROM packages WHERE id=?")->execute([intval($_POST['id'] ?? 0)]);
        header('Location: /admin/packages.php?msg=deleted');
        exit;
    }

    elseif ($action === 'toggle') {
        $db->prepare("UPDATE packages SET active = 1 - active WHERE id=?")->execute([intval($_POST['id'] ?? 0)]);
        header('Location: /admin/packages.php');
        exit;
    }

    // Save (add or edit)
    else {
        $id          = intval($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $slug        = strtolower(trim($_POST['slug'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = str_replace([',', ' '], '', trim($_POST['price'] ?? ''));
        $currency    = trim($_POST['currency'] ?? '');
        $billingType = $_POST['billing_type'] ?? 'monthly';
        $features    = array_values(array_filter(array_map('trim', preg_split('/\R/', $_POST['features'] ?? ''))));
        $note        = trim($_POST['note'] ?? '');
        $ctaLabel    = trim($_POST['cta_label'] ?? '') ?: 'Talk to Our Team';
        $icon        = $_POST['icon'] ?? 'website';
        $active      = !empty($_POST['active']) ? 1 : 0;
        $removeIcon  = !empty($_POST['remove_icon']);

        if ($slug === '') {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        }
        if (!isset(PACKAGE_ICON_CHOICES[$icon])) $icon = 'website';

        if ($name === '') {
            $formError = 'Please enter a package name.';
        } elseif (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
            $formError = 'The URL key can only use lowercase letters, numbers and hyphens (e.g. google-ads).';
        } elseif (in_array($slug, ['custom', 'not-sure'], true)) {
            $formError = '"' . $slug . '" is reserved by the enquiry form — please choose another URL key.';
        } elseif ($priceRaw === '' || !is_numeric($priceRaw) || $priceRaw < 0) {
            $formError = 'Please enter a valid price, e.g. 999 or 1499.50.';
        } elseif (mb_strlen($currency) > 10) {
            $formError = 'Currency should be short, e.g. $, AUD or LKR.';
        } elseif (!isset(PACKAGE_BILLING_TYPES[$billingType])) {
            $formError = 'Please choose Monthly or One-time.';
        } elseif (!$features) {
            $formError = 'Please add at least one feature (one per line).';
        } else {
            $dupe = $db->prepare("SELECT COUNT(*) FROM packages WHERE slug=? AND id<>?");
            $dupe->execute([$slug, $id]);
            if ($dupe->fetchColumn()) $formError = 'Another package already uses the URL key "' . $slug . '".';
        }

        // Optional uploaded icon (replaces the preset icon on the website)
        $newIcon = '';
        if (!$formError && !empty($_FILES['icon_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['icon_image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'])) {
                $formError = 'Icon must be a PNG, JPG or WEBP file.';
            } elseif ($_FILES['icon_image']['size'] > 1024 * 1024) {
                $formError = 'Icon must be smaller than 1 MB.';
            } elseif (!@getimagesize($_FILES['icon_image']['tmp_name'])) {
                $formError = 'That file is not a valid image.';
            } elseif (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                $formError = 'Upload folder "uploads/packages" is missing or not writable on the server. Create it and set permissions to 755.';
            } else {
                $newIcon = uniqid('pkg_') . '.' . $ext;
                if (!move_uploaded_file($_FILES['icon_image']['tmp_name'], $uploadDir . $newIcon)) {
                    $formError = 'Icon upload failed. Please try again.';
                    $newIcon = '';
                }
            }
        }

        if (!$formError) {
            $featuresJson = json_encode($features, JSON_UNESCAPED_UNICODE);
            $fields = [$slug, $name, $description, $icon, $priceRaw, $currency, $billingType, $featuresJson, $note, $ctaLabel, $active];

            if ($id) {
                $old = $db->prepare("SELECT icon_image FROM packages WHERE id=?");
                $old->execute([$id]);
                $oldIcon = (string) $old->fetchColumn();
                $iconImage = $newIcon !== '' ? $newIcon : ($removeIcon ? '' : $oldIcon);
                if ($iconImage !== $oldIcon) deletePackageIcon($uploadDir, $oldIcon);

                $db->prepare("UPDATE packages SET slug=?, name=?, description=?, icon=?, price=?, currency=?, billing_type=?, features=?, note=?, cta_label=?, active=?, icon_image=? WHERE id=?")
                   ->execute(array_merge($fields, [$iconImage, $id]));
            } else {
                $nextSort = (int) $db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM packages")->fetchColumn();
                $db->prepare("INSERT INTO packages (slug, name, description, icon, price, currency, billing_type, features, note, cta_label, active, icon_image, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                   ->execute(array_merge($fields, [$newIcon, $nextSort]));
            }
            header('Location: /admin/packages.php?msg=saved');
            exit;
        }

        // Validation failed — redisplay the form with what was typed
        $editPkg = compact('id', 'name', 'slug', 'description', 'currency', 'note', 'icon', 'active', 'features')
                 + ['price' => $priceRaw, 'billing_type' => $billingType, 'cta_label' => $ctaLabel, 'icon_image' => ''];
        if ($id) {
            $cur = $db->prepare("SELECT icon_image FROM packages WHERE id=?");
            $cur->execute([$id]);
            $editPkg['icon_image'] = (string) $cur->fetchColumn();
        }
    }
}

if ($tableReady && isset($_GET['edit']) && !$editPkg) {
    $stmt = $db->prepare("SELECT * FROM packages WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $editPkg = $stmt->fetch() ?: null;
    if ($editPkg) $editPkg['features'] = json_decode($editPkg['features'] ?? '[]', true) ?: [];
}

$packages = $tableReady ? getPackages($db, false) : [];
require_once 'admin-header.php';
?>

<style>
.pkg-admin-grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem}
.pkg-help{color:#8892A4;display:block;margin-top:.35rem;font-size:.78rem}
.pkg-check{display:flex;align-items:center;gap:.5rem;font-size:.88rem;font-weight:500;color:#374151;cursor:pointer}
.pkg-check input{width:auto!important}
.pkg-drag{cursor:grab;color:#94A3B8;font-size:1.1rem;user-select:none;text-align:center;width:40px}
tr.pkg-dragging td{background:#F3E8F7!important;opacity:.7}
.pkg-icon-cell{width:44px;height:44px;border-radius:10px;background:rgba(255,146,67,.1);color:#ff9243;display:grid;place-items:center}
.pkg-icon-cell img{width:26px;height:26px;object-fit:contain}
.pkg-actions{display:flex;gap:.5rem;align-items:center}
.pkg-actions form{display:inline}
.pkg-order-status{font-size:.8rem;color:#065F46;font-weight:600}
@media(max-width:900px){.pkg-admin-grid3{grid-template-columns:1fr}}
</style>

<?php if (!$tableReady): ?>
<div class="alert alert-error">
  <strong>One-time setup needed:</strong> the <code>packages</code> database table doesn't exist yet.
  Open phpMyAdmin, select your database, go to the <strong>SQL</strong> tab and run the contents of
  <code>sql/packages.sql</code> (in the website files). Until then, the Packages page shows the built-in default packages.
</div>
<?php require_once 'admin-footer.php'; exit; endif; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success"><?= $_GET['msg'] === 'deleted' ? 'Package deleted.' : 'Package saved successfully.' ?></div>
<?php endif; ?>
<?php if ($formError): ?>
<div class="alert alert-error"><?= htmlspecialchars($formError) ?></div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div class="card">
  <div class="card-header">
    <h2><?= !empty($editPkg['id']) ? 'Edit Package: ' . sanitize($editPkg['name']) : 'Add New Package' ?></h2>
    <a href="/packages/" target="_blank" class="btn btn-outline btn-sm">View Packages Page</a>
  </div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= intval($editPkg['id'] ?? 0) ?>">

      <div class="form-row">
        <div class="form-group">
          <label>Package Name *</label>
          <input name="name" required maxlength="150" value="<?= sanitize($editPkg['name'] ?? '') ?>" placeholder="e.g. Website">
        </div>
        <div class="form-group">
          <label>URL Key</label>
          <input name="slug" maxlength="100" value="<?= sanitize($editPkg['slug'] ?? '') ?>" placeholder="Leave blank to create from the name">
          <small class="pkg-help">Lowercase letters, numbers and hyphens, e.g. <code>google-ads</code>. Identifies the package in enquiries.</small>
        </div>
      </div>

      <div class="form-group">
        <label>Short Description</label>
        <textarea name="description" maxlength="500" style="min-height:70px" placeholder="One or two sentences shown under the package name"><?= sanitize($editPkg['description'] ?? '') ?></textarea>
      </div>

      <div class="pkg-admin-grid3">
        <div class="form-group">
          <label>Price *</label>
          <input name="price" required inputmode="decimal" value="<?= isset($editPkg['price']) ? sanitize(formatPackagePrice($editPkg['price'])) : '' ?>" placeholder="e.g. 999">
        </div>
        <div class="form-group">
          <label>Currency</label>
          <input name="currency" maxlength="10" value="<?= sanitize($editPkg['currency'] ?? '') ?>" placeholder="e.g. $ or AUD">
          <small class="pkg-help">Shown before the price. Leave blank to show no currency.</small>
        </div>
        <div class="form-group">
          <label>Billing *</label>
          <select name="billing_type">
            <?php foreach (PACKAGE_BILLING_TYPES as $value => $label): ?>
            <option value="<?= $value ?>" <?= ($editPkg['billing_type'] ?? 'monthly') === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
          <small class="pkg-help">Monthly shows "/ month" after the price. One-time shows "one-time".</small>
        </div>
      </div>

      <div class="form-group">
        <label>Features * <span style="font-weight:400;color:#8892A4">(one per line)</span></label>
        <textarea name="features" required placeholder="Custom one-page website&#10;Mobile-responsive design&#10;Hosting and SSL certificate"><?= sanitize(implode("\n", $editPkg['features'] ?? [])) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Note</label>
          <input name="note" maxlength="255" value="<?= sanitize($editPkg['note'] ?? '') ?>" placeholder="e.g. Advertising budget is not included.">
          <small class="pkg-help">Optional small print shown under the features.</small>
        </div>
        <div class="form-group">
          <label>Button Label</label>
          <input name="cta_label" maxlength="100" value="<?= sanitize($editPkg['cta_label'] ?? 'Talk to Our Team') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Icon</label>
          <select name="icon">
            <?php foreach (PACKAGE_ICON_CHOICES as $value => $label): ?>
            <option value="<?= $value ?>" <?= ($editPkg['icon'] ?? 'website') === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Or Upload Your Own Icon</label>
          <input type="file" name="icon_image" accept=".png,.jpg,.jpeg,.webp">
          <small class="pkg-help">PNG, JPG or WEBP, under 1 MB. A square image with a transparent background works best. Replaces the icon chosen on the left.</small>
          <?php if (!empty($editPkg['icon_image'])): ?>
          <div style="display:flex;align-items:center;gap:.75rem;margin-top:.6rem">
            <span class="pkg-icon-cell"><img src="<?= SITE_URL ?>/uploads/packages/<?= sanitize($editPkg['icon_image']) ?>" alt=""></span>
            <label class="pkg-check"><input type="checkbox" name="remove_icon" value="1"> Remove uploaded icon</label>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="form-group">
        <label class="pkg-check"><input type="checkbox" name="active" value="1" <?= ($editPkg['active'] ?? 1) ? 'checked' : '' ?>> Show this package on the website</label>
      </div>

      <button type="submit" class="btn btn-primary">Save Package</button>
      <?php if ($editPkg): ?><a href="/admin/packages.php" class="btn btn-outline" style="margin-left:.5rem">Cancel</a><?php endif; ?>
    </form>
  </div>
</div>

<!-- Packages Table -->
<div class="card">
  <div class="card-header">
    <h2>All Packages (<?= count($packages) ?>)</h2>
    <span class="pkg-order-status" id="pkgOrderStatus"><?= count($packages) > 1 ? '<span style="color:#8892A4;font-weight:500">Drag ⋮⋮ to change the order</span>' : '' ?></span>
  </div>
  <table>
    <thead><tr><th></th><th>Icon</th><th>Package</th><th>Price</th><th>Features</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody id="pkgRows">
    <?php foreach ($packages as $p): ?>
    <tr draggable="true" data-id="<?= intval($p['id']) ?>">
      <td class="pkg-drag" title="Drag to reorder">⋮⋮</td>
      <td>
        <span class="pkg-icon-cell">
          <?php if (!empty($p['icon_image'])): ?><img src="<?= SITE_URL ?>/uploads/packages/<?= sanitize($p['icon_image']) ?>" alt=""><?php else: ?><?= pkgIcon($p['icon'], 22) ?><?php endif; ?>
        </span>
      </td>
      <td><strong><?= sanitize($p['name']) ?></strong><br><small style="color:#8892A4"><?= sanitize($p['slug']) ?></small></td>
      <td>
        <strong><?= sanitize(pkgAmountLabel($p)) ?></strong>
        <span class="pill <?= $p['billing_type'] === 'one_time' ? 'pill-yellow' : 'pill-blue' ?>" style="margin-left:.35rem"><?= PACKAGE_BILLING_TYPES[$p['billing_type']] ?? 'Monthly' ?></span>
      </td>
      <td><?= count($p['features']) ?></td>
      <td><span class="pill <?= $p['active'] ? 'pill-green' : 'pill-red' ?>"><?= $p['active'] ? 'Active' : 'Hidden' ?></span></td>
      <td>
        <div class="pkg-actions">
          <a href="?edit=<?= intval($p['id']) ?>" class="btn btn-outline btn-sm">Edit</a>
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= intval($p['id']) ?>">
            <button type="submit" class="btn btn-outline btn-sm"><?= $p['active'] ? 'Hide' : 'Show' ?></button>
          </form>
          <form method="POST" onsubmit="return confirm('Delete the <?= sanitize(addslashes($p['name'])) ?> package? This cannot be undone.')">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= intval($p['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Del</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$packages): ?><tr><td colspan="7" style="text-align:center;color:#313131;padding:2rem">No packages yet. Add your first one above.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// Drag-and-drop ordering: drop a row in its new place, and the new order saves automatically.
(() => {
  const tbody  = document.getElementById('pkgRows');
  const status = document.getElementById('pkgOrderStatus');
  let dragged = null;

  tbody.addEventListener('dragstart', (e) => {
    dragged = e.target.closest('tr[data-id]');
    if (!dragged) return;
    dragged.classList.add('pkg-dragging');
    e.dataTransfer.effectAllowed = 'move';
  });

  tbody.addEventListener('dragover', (e) => {
    if (!dragged) return;
    e.preventDefault();
    const target = e.target.closest('tr[data-id]');
    if (!target || target === dragged) return;
    const box = target.getBoundingClientRect();
    const after = e.clientY > box.top + box.height / 2;
    tbody.insertBefore(dragged, after ? target.nextSibling : target);
  });

  tbody.addEventListener('dragend', async () => {
    if (!dragged) return;
    dragged.classList.remove('pkg-dragging');
    dragged = null;

    const body = new FormData();
    body.append('action', 'reorder');
    body.append('csrf_token', <?= json_encode(csrfToken()) ?>);
    tbody.querySelectorAll('tr[data-id]').forEach((row) => body.append('ids[]', row.dataset.id));

    status.textContent = 'Saving order…';
    try {
      const res  = await fetch('/admin/packages.php', { method: 'POST', body });
      const data = await res.json();
      status.textContent = data.ok ? 'Order saved ✓' : (data.message || 'Could not save the order.');
    } catch {
      status.textContent = 'Could not save the order — please try again.';
    }
  });
})();
</script>

<?php require_once 'admin-footer.php'; ?>
