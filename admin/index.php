<?php
session_start();
include '../db.php';

$correctPasswordHash = '$2a$13$ifH.riQ9nNCnZ./jIjop5uwWMrzIoot3FPhz1NZV8ItUci.ler2zi';
$msg = '';

/* ── Auth ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pass'])) {
    if (password_verify($_POST['pass'], $correctPasswordHash)){
        $_SESSION['admin'] = true;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $loginError = "პაროლი არასწორია.";
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin']);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ── Handle POST actions (only when logged in) ── */
if (isset($_SESSION['admin'])) {

    /* Delete order */
    if (isset($_POST['delete_id'])) {
        $did  = (int)$_POST['delete_id'];
        $conn->query("DELETE FROM order_items WHERE order_id = $did");
        $conn->query("DELETE FROM orders WHERE id = $did");
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    /* Update status */
    if (isset($_POST['update_status'], $_POST['order_id'])) {
        $allowed = ['pending','processing','shipped','delivered','cancelled'];
        $status  = $_POST['update_status'];
        $oid     = (int)$_POST['order_id'];
        if (in_array($status, $allowed, true)) {
            $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
            $stmt->bind_param("si", $status, $oid);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "#order-$oid");
        exit;
    }
}

/* ── Fetch orders ── */
$orders = [];
if (isset($_SESSION['admin'])) {
    $res = $conn->query(
        "SELECT o.id, o.status, o.total, o.created_at,
                o.ship_name, o.ship_phone, o.ship_street, o.ship_city, o.ship_zip, o.notes, o.delivery_type,
                u.name AS u_name, u.email, u.phone AS u_phone
         FROM orders o
         JOIN users u ON u.id = o.user_id
         ORDER BY o.created_at DESC"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            /* prefer shipping snapshot; fall back to user profile */
            $row['display_name']   = $row['ship_name']   ?: $row['u_name'];
            $row['display_phone']  = $row['ship_phone']  ?: $row['u_phone'];

            /* fetch items */
            $oid   = (int)$row['id'];
            $ires  = $conn->query(
                "SELECT product_name, qty, unit_price FROM order_items WHERE order_id = $oid"
            );
            $row['items'] = $ires ? $ires->fetch_all(MYSQLI_ASSOC) : [];

            $orders[] = $row;
        }
    }
}

$statusLabels = [
    'pending'    => 'განხილვაში',
    'processing' => 'მუშავდება',
    'shipped'    => 'გზაშია',
    'delivered'  => 'მიწოდებულია',
    'cancelled'  => 'გაუქმებულია',
];
?>
<!DOCTYPE html>
<html lang="ka">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin – Sorini Georgia</title>

  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Poppins', sans-serif;
      background: #f5f1ec;
      color: #1a1a1a;
      min-height: 100vh;
    }

    /* ── top bar ── */
    .topbar {
      background: #1a1a1a;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 32px;
      height: 58px;
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .topbar-brand {
      font-family: 'Playfair Display', serif;
      font-size: 1.1rem;
      letter-spacing: .5px;
    }

    .topbar-brand span { color: #f0dec7; }

    .btn-logout-top {
      background: transparent;
      border: 1.5px solid #555;
      color: #ccc;
      border-radius: 50px;
      padding: 6px 18px;
      font-size: .8rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: border-color .2s, color .2s;
    }
    .btn-logout-top:hover { border-color: #f0dec7; color: #f0dec7; }

    /* ── main wrap ── */
    .wrap {
      max-width: 900px;
      margin: 48px auto 80px;
      padding: 0 20px;
    }

    /* ── login card ── */
    .login-card {
      max-width: 360px;
      margin: 100px auto;
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 6px 32px rgba(0,0,0,.1);
      padding: 44px 40px;
      text-align: center;
    }

    .login-card h2 {
      font-family: 'Playfair Display', serif;
      font-size: 1.6rem;
      margin-bottom: 28px;
      color: #1a1a1a;
    }

    .login-card input[type=password] {
      width: 100%;
      border: 1.5px solid #e0d8d0;
      border-radius: 10px;
      padding: 12px 16px;
      font-size: .95rem;
      margin-bottom: 16px;
      outline: none;
      font-family: inherit;
      background: #faf8f5;
      transition: border-color .2s;
    }
    .login-card input[type=password]:focus { border-color: #69351b; }

    .login-card button {
      width: 100%;
      background: #69351b;
      color: #fff;
      border: none;
      border-radius: 50px;
      padding: 13px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: background .2s;
    }
    .login-card button:hover { background: #4d2614; }

    .login-error {
      color: #b91c1c;
      font-size: .85rem;
      margin-top: 12px;
    }

    /* ── section title ── */
    .section-header {
      display: flex;
      align-items: baseline;
      gap: 12px;
      margin-bottom: 24px;
    }

    .section-header h1 {
      font-family: 'Playfair Display', serif;
      font-size: 1.8rem;
      color: #1a1a1a;
    }

    .order-count {
      font-size: .8rem;
      font-weight: 600;
      background: #f0dec7;
      color: #69351b;
      border-radius: 50px;
      padding: 2px 10px;
    }

    /* ── empty state ── */
    .empty-state {
      text-align: center;
      padding: 70px 20px;
      color: #aaa;
    }
    .empty-state .material-icons { font-size: 52px; display: block; margin-bottom: 12px; color: #ddd; }

    /* ── order row ── */
    .order-row {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
      margin-bottom: 12px;
      overflow: hidden;
      transition: box-shadow .2s;
    }
    .order-row:hover { box-shadow: 0 4px 20px rgba(0,0,0,.1); }

    /* summary bar */
    .order-bar {
      display: flex;
      align-items: center;
      padding: 16px 20px;
      gap: 16px;
      cursor: default;
    }

    .order-num {
      font-weight: 700;
      font-size: .9rem;
      color: #69351b;
      min-width: 48px;
    }

    .order-brief {
      flex: 1;
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 6px 18px;
      font-size: .875rem;
      color: #444;
    }

    .order-brief strong { color: #1a1a1a; font-weight: 600; }

    /* status badge */
    .badge {
      display: inline-block;
      padding: 2px 10px;
      border-radius: 50px;
      font-size: .72rem;
      font-weight: 700;
      white-space: nowrap;
    }
    .badge.pending    { background: #fef3c7; color: #92400e; }
    .badge.processing { background: #dbeafe; color: #1e40af; }
    .badge.shipped    { background: #ede9fe; color: #6d28d9; }
    .badge.delivered  { background: #dcfce7; color: #166534; }
    .badge.cancelled  { background: #fee2e2; color: #b91c1c; }

    /* action buttons on the right */
    .order-btns {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }

    .btn-expand {
      background: #f5f1ec;
      border: none;
      border-radius: 8px;
      width: 36px;
      height: 36px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #555;
      transition: background .15s, transform .2s;
    }
    .btn-expand:hover { background: #ece5dd; }
    .btn-expand.open .material-icons { transform: rotate(180deg); }
    .btn-expand .material-icons { transition: transform .2s; font-size: 20px; }

    .btn-delete {
      background: #fff0f0;
      border: none;
      border-radius: 8px;
      width: 36px;
      height: 36px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #e53e3e;
      transition: background .15s;
    }
    .btn-delete:hover { background: #fed7d7; }
    .btn-delete .material-icons { font-size: 18px; }

    /* ── expanded detail panel ── */
    .order-detail {
      display: none;
      padding: 0 20px 24px;
      border-top: 1px solid #f0ebe5;
    }

    .order-detail.open { display: block; }

    .detail-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px 32px;
      padding-top: 20px;
      margin-bottom: 20px;
    }

    .detail-section h4 {
      font-size: .7rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: #aaa;
      margin-bottom: 10px;
    }

    .detail-section p {
      font-size: .88rem;
      color: #333;
      line-height: 1.7;
    }

    /* items mini-table */
    .items-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 8px;
    }

    .items-table th {
      font-size: .72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .4px;
      color: #aaa;
      text-align: left;
      padding: 6px 10px;
      border-bottom: 1.5px solid #f0ebe5;
    }

    .items-table td {
      font-size: .87rem;
      padding: 8px 10px;
      border-bottom: 1px solid #f5f0eb;
      color: #333;
    }

    .items-table tr:last-child td { border-bottom: none; }

    .items-table .td-total {
      font-weight: 700;
      color: #69351b;
    }

    /* order total row */
    .order-total-row {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      font-size: .9rem;
      font-weight: 700;
      color: #1a1a1a;
      margin-top: 12px;
      padding-top: 10px;
      border-top: 1.5px solid #f0ebe5;
    }

    .order-total-row span:last-child { color: #69351b; }

    /* status form */
    .status-form {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px solid #f0ebe5;
      flex-wrap: wrap;
    }

    .status-form label {
      font-size: .8rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      color: #888;
      white-space: nowrap;
    }

    .status-select {
      border: 1.5px solid #e0d8d0;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: .88rem;
      font-family: inherit;
      background: #faf8f5;
      color: #1a1a1a;
      outline: none;
      cursor: pointer;
      transition: border-color .2s;
    }
    .status-select:focus { border-color: #69351b; }

    .btn-save-status {
      background: #69351b;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 8px 20px;
      font-size: .85rem;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: background .2s;
      white-space: nowrap;
    }
    .btn-save-status:hover { background: #4d2614; }

    /* notes */
    .notes-box {
      background: #faf8f5;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: .85rem;
      color: #555;
      font-style: italic;
      margin-top: 8px;
    }

    @media (max-width: 600px) {
      .detail-grid { grid-template-columns: 1fr; }
      .order-brief { font-size: .8rem; }
      .wrap { padding: 0 12px; }
    }
  </style>
</head>
<body>

<?php if (!isset($_SESSION['admin'])): /* ══ LOGIN ══ */ ?>

  <div class="login-card">
    <h2>Admin Panel</h2>
    <form method="POST">
      <input type="password" name="pass" placeholder="პაროლი" autofocus>
      <button type="submit">შესვლა</button>
    </form>
    <?php if (!empty($loginError)): ?>
      <p class="login-error"><?= htmlspecialchars($loginError) ?></p>
    <?php endif; ?>
  </div>

<?php else: /* ══ DASHBOARD ══ */ ?>

  <div class="topbar">
    <div class="topbar-brand">Sorini <span>Admin</span></div>
    <a class="btn-logout-top" href="?action=logout">გამოსვლა</a>
  </div>

  <div class="wrap">
    <div class="section-header">
      <h1>შეკვეთები</h1>
      <span class="order-count"><?= count($orders) ?></span>
    </div>

    <?php if (empty($orders)): ?>

      <div class="empty-state">
        <span class="material-icons">receipt_long</span>
        <p>შეკვეთები ჯერ არ არის.</p>
      </div>

    <?php else: ?>

      <?php foreach ($orders as $o):
        $sid = 'detail-' . $o['id'];
      ?>
      <div class="order-row" id="order-<?= $o['id'] ?>">

        <!-- ── summary bar ── -->
        <div class="order-bar">
          <div class="order-num">#<?= $o['id'] ?></div>
          <div class="order-brief">
            <strong><?= htmlspecialchars($o['display_name']) ?></strong>
            <span><?= htmlspecialchars($o['email']) ?></span>
            <span><?= date('d.m.Y', strtotime($o['created_at'])) ?></span>
            <span class="badge <?= $o['status'] ?>"><?= htmlspecialchars($statusLabels[$o['status']] ?? $o['status']) ?></span>
            <strong>₾<?= number_format($o['total'], 2) ?></strong>
          </div>
          <div class="order-btns">
            <button class="btn-expand" onclick="toggleDetail('<?= $sid ?>', this)" title="დეტალები">
              <span class="material-icons">expand_more</span>
            </button>
            <form method="POST" style="display:inline">
              <input type="hidden" name="delete_id" value="<?= $o['id'] ?>">
              <button type="submit" class="btn-delete"
                      onclick="return confirm('შეკვეთა #<?= $o['id'] ?> წაიშლება. დარწმუნებული ხართ?')"
                      title="წაშლა">
                <span class="material-icons">close</span>
              </button>
            </form>
          </div>
        </div>

        <!-- ── detail panel ── -->
        <div class="order-detail" id="<?= $sid ?>">
          <div class="detail-grid">

            <!-- customer info -->
            <div class="detail-section">
              <h4>მომხმარებელი</h4>
              <p>
                <strong><?= htmlspecialchars($o['display_name']) ?></strong><br>
                <?= htmlspecialchars($o['email']) ?><br>
                <?= htmlspecialchars($o['display_phone'] ?? '—') ?>
              </p>
            </div>

            <!-- delivery address -->
            <div class="detail-section">
              <h4>მიღების მეთოდი</h4>
              <p><?= $o['delivery_type'] === 'pickup' ? 'თავად წაღება — პეკინის გამზირი 25' : 'მიტანა' ?></p>
              <?php if ($o['delivery_type'] !== 'pickup'): ?>
              <h4>მიწოდების მისამართი</h4>
              <p>
                <?= htmlspecialchars($o['ship_street'] ?? '—') ?><br>
                <?= htmlspecialchars($o['ship_city']   ?? '') ?>
                <?php if (($o['ship_zip'] ?? '') !== ''): ?>
                  &nbsp;<?= htmlspecialchars($o['ship_zip']) ?>
                <?php endif; ?>
              </p>
              <?php endif; ?>
              <?php if (!empty($o['notes'])): ?>
                <div class="notes-box"><?= htmlspecialchars($o['notes']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <!-- order items -->
          <?php if (!empty($o['items'])): ?>
          <table class="items-table">
            <thead>
              <tr>
                <th>პროდუქტი</th>
                <th>რაოდ.</th>
                <th>ერთ. ფასი</th>
                <th>ჯამი</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($o['items'] as $item):
                $line = $item['qty'] * $item['unit_price'];
              ?>
              <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td><?= (int)$item['qty'] ?></td>
                <td>₾<?= number_format($item['unit_price'], 2) ?></td>
                <td class="td-total">₾<?= number_format($line, 2) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="order-total-row">
            <span>სულ:</span>
            <span>₾<?= number_format($o['total'], 2) ?></span>
          </div>
          <?php endif; ?>

          <!-- status update -->
          <form method="POST" class="status-form">
            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <label for="status-<?= $o['id'] ?>">სტატუსი:</label>
            <select name="update_status" id="status-<?= $o['id'] ?>" class="status-select">
              <?php foreach ($statusLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $o['status'] === $val ? 'selected' : '' ?>>
                  <?= $label ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-save-status">შენახვა</button>
          </form>

        </div><!-- /.order-detail -->
      </div><!-- /.order-row -->
      <?php endforeach; ?>

    <?php endif; ?>
  </div>

<?php endif; ?>

<script>
function toggleDetail(id, btn) {
  var panel = document.getElementById(id);
  var open  = panel.classList.toggle('open');
  btn.classList.toggle('open', open);
}

/* auto-open the panel that was just saved (anchor from redirect) */
(function () {
  var hash = window.location.hash; // e.g. #order-7
  if (!hash) return;
  var row = document.querySelector(hash);
  if (!row) return;
  var detailId = 'detail-' + hash.replace('#order-', '');
  var panel    = document.getElementById(detailId);
  var btn      = row.querySelector('.btn-expand');
  if (panel && btn) { panel.classList.add('open'); btn.classList.add('open'); }
  row.scrollIntoView({ behavior: 'smooth', block: 'start' });
})();
</script>
</body>
</html>
