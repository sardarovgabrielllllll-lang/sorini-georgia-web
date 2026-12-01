<?php
session_start();
include 'db.php';
include 'mailer.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php');
    exit;
}

/* ── Handle success redirect (PRG pattern) — must come before cart check ── */
$error   = '';
$success = false;
$newOid  = null;

if (isset($_GET['done'], $_SESSION['last_order_id'])) {
    $newOid  = (int)$_SESSION['last_order_id'];
    $success = true;
    unset($_SESSION['last_order_id']);
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart) && !$success) {
    header('Location: cart.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$user = [
    'id'   => $uid,
    'name' => $_SESSION['user_name'] ?? 'User'
];

$total     = 0;
$cartCount = 0;
foreach ($cart as $item) {
    $total     += $item['price'] * $item['qty'];
    $cartCount += $item['qty'];
}

/* ── Fetch user for pre-fill ── */
$stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* Keep fulfillment details on this order, never on the user profile. */
$deliveryType = $_POST['delivery_type'] ?? 'delivery';
if (!is_string($deliveryType)) {
    $deliveryType = '';
}

/* ── Handle POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$success) {
    $shipName   = trim($_POST['ship_name']   ?? '');
    $shipPhone  = trim($_POST['ship_phone']  ?? '');
    $shipStreet = trim($_POST['ship_street'] ?? '');
    $shipCity   = trim($_POST['ship_city']   ?? '');
    $shipZip    = trim($_POST['ship_zip']    ?? '');
    $notes      = trim($_POST['notes']       ?? '');

    if ($deliveryType === 'pickup') {
        $shipStreet = $shipCity = $shipZip = '';
    }

    if (!in_array($deliveryType, ['delivery', 'pickup'], true)
        || !$shipName || !$shipPhone
        || ($deliveryType === 'delivery' && (!$shipStreet || !$shipCity))) {
        $error = 'გთხოვთ შეავსოთ ყველა სავალდებულო ველი (*).';
    } else {
        $conn->begin_transaction();
        try {
            $ins = $conn->prepare(
                "INSERT INTO orders (user_id, status, total, ship_name, ship_phone, ship_street, ship_city, ship_zip, notes, delivery_type)
                 VALUES (?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->bind_param("idsssssss", $uid, $total, $shipName, $shipPhone, $shipStreet, $shipCity, $shipZip, $notes, $deliveryType);
            $ins->execute();
            $oid = (int)$conn->insert_id;
            $ins->close();

            $iIns = $conn->prepare(
                "INSERT INTO order_items (order_id, product_name, qty, unit_price) VALUES (?, ?, ?, ?)"
            );
            foreach ($cart as $item) {
                $pname = $item['name'];
                $qty   = (int)$item['qty'];
                $price = (float)$item['price'];
                $iIns->bind_param("isid", $oid, $pname, $qty, $price);
                $iIns->execute();
            }
            $iIns->close();

            $conn->commit();

            sendOrderNotification($oid, $conn);

            $_SESSION['cart']          = [];
            $_SESSION['last_order_id'] = $oid;
            header('Location: checkout.php?done=1');
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $error = 'შეცდომა შეკვეთის განთავსებისას. სცადეთ ხელახლა.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ka">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Sorini Georgia – გამოწერა</title>

  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.css" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />

  <style>
    body { background: #faf8f5; }
    body.sub_page { min-height: 100vh; display: flex; flex-direction: column; }
    body.sub_page .checkout-wrapper { flex: 1; }

    .checkout-wrapper {
      max-width: 1000px;
      margin: 120px auto 60px;
      padding: 0 24px;
    }

    .checkout-title {
      font-family: 'Playfair Display', serif;
      font-size: 2rem;
      color: #1a1a1a;
      margin-bottom: 32px;
    }

    .checkout-grid {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 28px;
      align-items: start;
    }

    @media (max-width: 768px) {
      .checkout-grid { grid-template-columns: 1fr; }
      .checkout-wrapper { margin-top: 100px; }
    }

    /* ── Form card ── */
    .form-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      padding: 32px;
    }

    .form-card h3 {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem;
      color: #1a1a1a;
      margin: 0 0 22px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f0ebe5;
    }

    .delivery-options, #shipping-address { border: 0; padding: 0; margin: 0 0 20px; min-width: 0; }
    .delivery-options legend { font-size: 14px; font-weight: 600; margin-bottom: 10px; }
    .delivery-options label { display: inline-flex; align-items: center; gap: 8px; margin-right: 20px; cursor: pointer; }
    .delivery-options input { accent-color: #69351b; }
    #shipping-address[hidden], #pickup-info[hidden] { display: none; }
    #pickup-info { margin-bottom: 20px; color: #69351b; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } }

    .form-group { margin-bottom: 18px; }

    .form-group label {
      display: block;
      font-size: .82rem;
      font-weight: 600;
      color: #555;
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: .4px;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      border: 1.5px solid #e0d8d0;
      border-radius: 10px;
      padding: 11px 14px;
      font-size: .95rem;
      outline: none;
      transition: border-color .2s;
      background: #faf8f5;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    .form-group input:focus,
    .form-group textarea:focus { border-color: #69351b; background: #fff; }

    .form-group textarea { resize: vertical; min-height: 80px; }

    .req { color: #c0392b; }

    .alert-error {
      background: #fee2e2;
      color: #b91c1c;
      border-radius: 10px;
      padding: 12px 16px;
      margin-bottom: 20px;
      font-size: .9rem;
    }

    /* ── Summary card ── */
    .summary-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      padding: 28px;
    }

    .summary-card h3 {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem;
      color: #1a1a1a;
      margin: 0 0 20px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f0ebe5;
    }

    .summary-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      font-size: .9rem;
      color: #555;
    }

    .summary-item span:first-child { flex: 1; padding-right: 12px; }
    .summary-item span:last-child  { font-weight: 600; color: #1a1a1a; white-space: nowrap; }

    .summary-qty {
      display: inline-block;
      background: #f0ebe5;
      color: #69351b;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      font-size: .7rem;
      font-weight: 700;
      text-align: center;
      line-height: 20px;
      margin-right: 6px;
    }

    .summary-total {
      display: flex;
      justify-content: space-between;
      font-size: 1.15rem;
      font-weight: 700;
      color: #1a1a1a;
      border-top: 2px solid #f0ebe5;
      padding-top: 16px;
      margin-top: 8px;
    }

    .summary-total span:last-child { color: #69351b; }

    .btn-place {
      width: 100%;
      background: #1a1a1a;
      color: #fff;
      border: none;
      border-radius: 50px;
      height: 52px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      margin-top: 22px;
      transition: background .2s;
      letter-spacing: .3px;
    }
    .btn-place:hover { background: #69351b; }

    /* ── Success state ── */
    .success-box {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      padding: 60px 40px;
      text-align: center;
      max-width: 560px;
      margin: 0 auto;
    }

    .success-box .material-icons {
      font-size: 72px;
      color: #22c55e;
      display: block;
      margin-bottom: 16px;
    }

    .success-box h2 {
      font-family: 'Playfair Display', serif;
      font-size: 1.8rem;
      color: #1a1a1a;
      margin-bottom: 12px;
    }

    .success-box p { color: #666; font-size: .95rem; line-height: 1.6; }

    .success-box .order-num {
      display: inline-block;
      background: #f0ebe5;
      color: #69351b;
      border-radius: 50px;
      padding: 6px 20px;
      font-weight: 700;
      font-size: 1rem;
      margin: 14px 0 22px;
    }

    .btn-continue {
      display: inline-block;
      background: #69351b;
      color: #fff;
      border-radius: 50px;
      padding: 13px 36px;
      font-weight: 700;
      font-size: .95rem;
      text-decoration: none;
      transition: background .2s;
      margin-top: 8px;
    }
    .btn-continue:hover { background: #4d2614; color: #fff; }
  </style>
</head>

<body class="sub_page">

<!-- ── HEADER ── -->
<div class="hero_area">
  <header class="header_section">
    <div class="container-fluid">
      <nav class="navbar navbar-expand-lg custom_nav-container pt-3">
        <a class="navbar-brand" href="index.php"><span>Sorini Georgia</span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse"
          data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
          aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
            <ul class="navbar-nav">
              <li class="nav-item"><a class="nav-link" href="index.php">მთავარი გვერდი</a></li>
              <li class="nav-item"><a class="nav-link" href="about.php">ჩვენს შესახებ</a></li>
              <li class="nav-item"><a class="nav-link" href="catalog.php">კატალოგი</a></li>
              <li class="nav-item"><a class="nav-link" href="contact.php">დაგვიკავშირდით</a></li>
              <li class="nav-item">
                <a class="nav-link d-flex flex-column align-items-center" href="account.php" style="line-height: 1.1; padding-top: 5px;">
                  <span class="material-icons">account_circle</span>
                  <?php if (!empty($user['name'])): ?>
                    <span style="font-size: 0.72rem; max-width: 75px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                      <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  <?php else: ?>
                    <span style="font-size: 0.72rem; max-width: 75px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                      guest
                    </span>
                  <?php endif; ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="cart.php">
                  <span class="material-icons">shopping_cart</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  </header>
</div>
<!-- ── END HEADER ── -->

<div class="checkout-wrapper">

<?php if ($success): ?>

  <div class="success-box">
    <span class="material-icons">check_circle</span>
    <h2>შეკვეთა განთავსდა!</h2>
    <div class="order-num">შეკვეთა #<?= $newOid ?></div>
    <p>
      გმადლობთ შეძენისთვის. თქვენი შეკვეთა მიღებულია და<br>
      მალე დაგიკავშირდებით დასადასტურებლად.
    </p>
    <a href="catalog.php" class="btn-continue">კატალოგში დაბრუნება</a>
  </div>

<?php else: ?>

  <h1 class="checkout-title">გამოწერა</h1>

  <?php if ($error): ?>
    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="checkout.php">
    <div class="checkout-grid">

      <!-- ── Shipping form ── -->
      <div class="form-card">
        <h3>მიწოდების ინფო</h3>

        <div class="form-row">
          <div class="form-group">
            <label>სახელი და გვარი <span class="req">*</span></label>
            <input type="text" name="ship_name" required
                   value="<?= htmlspecialchars($_POST['ship_name'] ?? $user['name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>ტელეფონი <span class="req">*</span></label>
            <input type="tel" name="ship_phone" required
                   value="<?= htmlspecialchars($_POST['ship_phone'] ?? $user['phone'] ?? '') ?>">
          </div>
        </div>

        <fieldset class="delivery-options">
          <legend>მიღების მეთოდი <span class="req">*</span></legend>
          <label><input type="radio" name="delivery_type" value="delivery" required
            <?= $deliveryType !== 'pickup' ? 'checked' : '' ?>> მიტანა</label>
          <label><input type="radio" name="delivery_type" value="pickup" required
            <?= $deliveryType === 'pickup' ? 'checked' : '' ?>> თავად წავიღებ</label>
        </fieldset>
        <p id="pickup-info" <?= $deliveryType !== 'pickup' ? 'hidden' : '' ?>>თვითგატანა: პეკინის გამზირი 25</p>

        <fieldset id="shipping-address" <?= $deliveryType === 'pickup' ? 'hidden disabled' : '' ?>>
        <legend class="sr-only">მიწოდების მისამართი</legend>
        <div class="form-group">
          <label>ქუჩა / მისამართი <span class="req">*</span></label>
          <input type="text" name="ship_street" required
                 value="<?= htmlspecialchars($_POST['ship_street'] ?? '') ?>">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>ქალაქი <span class="req">*</span></label>
            <input type="text" name="ship_city" required
                   value="<?= htmlspecialchars($_POST['ship_city'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>საფოსტო ინდექსი</label>
            <input type="text" name="ship_zip"
                   value="<?= htmlspecialchars($_POST['ship_zip'] ?? '') ?>">
          </div>
        </div>

        </fieldset>

        <div class="form-group">
          <label>შენიშვნა (სურვილისამებრ)</label>
          <textarea name="notes"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- ── Order summary ── -->
      <div class="summary-card">
        <h3>შეკვეთის სულ</h3>

        <?php foreach ($cart as $item): ?>
          <div class="summary-item">
            <span>
              <span class="summary-qty"><?= (int)$item['qty'] ?></span>
              <?= htmlspecialchars($item['name']) ?>
            </span>
            <span>₾<?= number_format($item['price'] * $item['qty'], 2) ?></span>
          </div>
        <?php endforeach; ?>

        <div class="summary-total">
          <span>სულ</span>
          <span>₾<?= number_format($total, 2) ?></span>
        </div>

        <button type="submit" class="btn-place">შეკვეთის განთავსება</button>
      </div>

    </div>
  </form>

<?php endif; ?>
</div>

<!-- ── Info bar ── -->
<section class="info_section">
  <div class="container">
    <div class="info_items">
      <a href="https://www.google.com/maps/place/Sorini+Georgia/@41.7247553,44.7701345,18.5z/data=!4m6!3m5!1s0x404473b025e7af4d:0x6bde22d14842b0cc!8m2!3d41.7246019!4d44.7715!16s%2Fg%2F11vpl7tjd0?entry=ttu&g_ep=EgoyMDI2MTAxOS4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer">
          <div class="item">
            <div class="img-box box-1"></div>
            <div class="detail-box"><p>Pekini Avenue 25</p></div>
          </div>
        </a>
      <a href="tel:+995592780066"><div class="item"><div class="img-box box-2"></div><div class="detail-box"><p>+995 592 78 00 66</p></div></div></a>
      <a href=""><div class="item"><div class="img-box box-3"></div><div class="detail-box"><p>georgiasorini@gmail.com</p></div></div></a>
    </div>
  </div>
</section>

<script>
(() => {
  const address = document.getElementById('shipping-address');
  const pickupInfo = document.getElementById('pickup-info');
  if (!address) return;

  const updateDelivery = () => {
    const pickup = document.querySelector('input[name="delivery_type"]:checked')?.value === 'pickup';
    address.hidden = pickup;
    address.disabled = pickup;
    pickupInfo.hidden = !pickup;
    address.querySelectorAll('[name="ship_street"], [name="ship_city"]').forEach(input => {
      input.required = !pickup;
    });
  };
  document.querySelectorAll('input[name="delivery_type"]').forEach(input => {
    input.addEventListener('change', updateDelivery);
  });
  window.addEventListener('pageshow', updateDelivery);
  updateDelivery();
})();
</script>
<script src="js/jquery-3.4.1.min.js"></script>
<script src="js/bootstrap.js"></script>
</body>
</html>
