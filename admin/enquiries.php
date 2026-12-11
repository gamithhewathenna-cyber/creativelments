<?php
$adminTitle = 'Enquiries';
require_once 'admin-auth.php';

// Handle actions that may redirect — must run before any HTML is printed
$enq = null;
if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM enquiries WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $enq = $stmt->fetch();
    if ($enq && $enq['status'] === 'new') {
        $db->prepare("UPDATE enquiries SET status='read' WHERE id=?")->execute([$enq['id']]);
    }
    if ($enq && isset($_POST['mark_replied'])) {
        $db->prepare("UPDATE enquiries SET status='replied' WHERE id=?")->execute([$enq['id']]);
        header('Location: /admin/enquiries.php');
        exit;
    }
} elseif (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM enquiries WHERE id=?")->execute([$_GET['delete']]);
    header('Location: /admin/enquiries.php?deleted=1');
    exit;
}

// Package enquiries are marked source='packages' (needs sql/enquiries-packages.sql).
// Before that column exists, they're recognised by their "Package: …" service.
$isPackageEnquiry = function ($e) {
    if (isset($e['source'])) return $e['source'] === 'packages';
    return strncmp($e['service'] ?? '', 'Package: ', 9) === 0;
};

require_once 'admin-header.php';

// View single
if (isset($_GET['id'])) {
    if ($enq):
        $fromPackages = $isPackageEnquiry($enq); ?>
    <a href="/admin/enquiries.php<?= $fromPackages ? '?source=packages' : '' ?>" class="btn btn-outline btn-sm" style="margin-bottom:1.5rem">← Back</a>
    <div class="card">
      <div class="card-header">
        <h2>Enquiry from <?= sanitize($enq['name']) ?>
          <?php if ($fromPackages): ?><span class="pill pill-blue" style="margin-left:.5rem;vertical-align:middle">Packages</span><?php endif; ?>
        </h2>
        <span class="pill <?= $enq['status']==='replied'?'pill-green':($enq['status']==='new'?'pill-red':'pill-yellow') ?>">
          <?= ucfirst($enq['status']) ?>
        </span>
      </div>
      <div class="card-body">
        <div class="form-row">
          <div><strong>Name:</strong><br><?= sanitize($enq['name']) ?></div>
          <div><strong>Email:</strong><br><a href="mailto:<?= sanitize($enq['email']) ?>"><?= sanitize($enq['email']) ?></a></div>
        </div>
        <div class="form-row" style="margin-top:1rem">
          <div><strong>Phone:</strong><br><?= sanitize($enq['phone'] ?: '—') ?></div>
          <?php if ($fromPackages && !empty($enq['package'])): ?>
          <div><strong>Package:</strong><br><?= sanitize($enq['package']) ?><?php if (!empty($enq['package_price'])): ?> <span style="color:#8892A4">(<?= sanitize($enq['package_price']) ?>)</span><?php endif; ?></div>
          <?php else: ?>
          <div><strong><?= $fromPackages ? 'Package' : 'Service' ?>:</strong><br><?= sanitize(($fromPackages ? substr($enq['service'], 9) : $enq['service']) ?: '—') ?></div>
          <?php endif; ?>
        </div>
        <?php if ($fromPackages && isset($enq['business_name'])): ?>
        <div class="form-row" style="margin-top:1rem">
          <div><strong>Business Name:</strong><br><?= sanitize($enq['business_name'] ?: '—') ?></div>
          <div><strong>Country:</strong><br><?= sanitize($enq['country'] ?: '—') ?></div>
        </div>
        <div class="form-row" style="margin-top:1rem">
          <div><strong>Website:</strong><br>
            <?php if (!empty($enq['website'])):
                $siteUrl = preg_match('~^https?://~i', $enq['website']) ? $enq['website'] : 'https://' . $enq['website']; ?>
              <a href="<?= sanitize($siteUrl) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= sanitize($enq['website']) ?></a>
            <?php else: ?>—<?php endif; ?>
          </div>
          <div><strong>Received:</strong><br><?= date('d M Y, g:i a', strtotime($enq['created_at'])) ?></div>
        </div>
        <?php endif; ?>
        <div style="margin-top:1.25rem">
          <strong><?= $fromPackages ? 'Additional Requirements:' : 'Message:' ?></strong>
          <p style="margin-top:.5rem;background:#F8FAFC;padding:1rem;border-radius:8px;font-size:.92rem;line-height:1.7"><?= $enq['message'] !== '' ? nl2br(sanitize($enq['message'])) : '<span style="color:#8892A4">None given.</span>' ?></p>
        </div>
        <div style="margin-top:1.5rem;display:flex;gap:1rem">
          <a href="mailto:<?= sanitize($enq['email']) ?>" class="btn btn-primary">Reply via Email</a>
          <form method="POST" style="display:inline">
            <button name="mark_replied" class="btn btn-outline">Mark as Replied</button>
          </form>
        </div>
      </div>
    </div>
    <?php else: ?>
    <p>Enquiry not found.</p>
    <?php endif;
} else {
    $allEnquiries = $db->query("SELECT * FROM enquiries ORDER BY created_at DESC")->fetchAll();
    $source = in_array($_GET['source'] ?? '', ['packages', 'contact'], true) ? $_GET['source'] : 'all';
    $packageCount = count(array_filter($allEnquiries, $isPackageEnquiry));
    $counts = ['all' => count($allEnquiries), 'packages' => $packageCount, 'contact' => count($allEnquiries) - $packageCount];
    $enquiries = $source === 'all' ? $allEnquiries : array_values(array_filter($allEnquiries,
        fn($e) => $isPackageEnquiry($e) === ($source === 'packages')));
    $tabs = ['all' => 'All', 'packages' => 'Packages', 'contact' => 'Contact Form'];
    if (isset($_GET['deleted'])): ?><div class="alert alert-success">Enquiry deleted.</div><?php endif; ?>
    <div class="card">
      <div class="card-header">
        <h2><?= $source === 'packages' ? 'Package Enquiries' : ($source === 'contact' ? 'Contact Form Enquiries' : 'All Enquiries') ?></h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
          <?php foreach ($tabs as $key => $label): ?>
          <a href="/admin/enquiries.php<?= $key === 'all' ? '' : '?source=' . $key ?>" class="btn btn-sm <?= $source === $key ? 'btn-primary' : 'btn-outline' ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
          <?php endforeach; ?>
        </div>
      </div>
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Service / Package</th><th>From</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($enquiries as $e):
            $fromPackages = $isPackageEnquiry($e); ?>
        <tr>
          <td><strong><?= sanitize($e['name']) ?></strong><?php if (!empty($e['business_name'])): ?><br><small style="color:#8892A4"><?= sanitize($e['business_name']) ?></small><?php endif; ?></td>
          <td><?= sanitize($e['email']) ?></td>
          <td><?= sanitize($fromPackages ? (($e['package'] ?? '') ?: substr($e['service'], 9)) : ($e['service'] ?: '—')) ?></td>
          <td><span class="pill <?= $fromPackages ? 'pill-blue' : 'pill-yellow' ?>"><?= $fromPackages ? 'Packages' : 'Contact' ?></span></td>
          <td><span class="pill <?= $e['status']==='new'?'pill-red':($e['status']==='replied'?'pill-green':'pill-yellow') ?>"><?= ucfirst($e['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($e['created_at'])) ?></td>
          <td style="display:flex;gap:.5rem">
            <a href="?id=<?= $e['id'] ?>" class="btn btn-outline btn-sm">View</a>
            <a href="?delete=<?= $e['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this enquiry?')">Del</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$enquiries): ?><tr><td colspan="7" style="text-align:center;color:#313131;padding:2rem">No enquiries yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
<?php } ?>

<?php require_once 'admin-footer.php'; ?>
