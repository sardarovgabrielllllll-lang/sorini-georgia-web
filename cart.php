<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_id'])) {
        unset($_SESSION['cart'][(int)$_POST['remove_id']]);
    } elseif (isset($_POST['update_qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = max(1, (int)$qty);
            if (isset($_SESSION['cart'][$pid])) {
                $_SESSION['cart'][$pid]['qty'] = $qty;
            }
        }
    } elseif (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }
    header('Location: cart.php');
    exit;
}

$cart  = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['qty'];
}

$user = null;
if (!empty($_SESSION['user_id'])) {
    $user = [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? 'User'
    ];
}

$cartCount = 0;
foreach ($cart as $item) {
    $cartCount += $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="ka">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Sorini Georgia – კალათა</title>

  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.css" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />

  <style>
    body { background: #faf8f5; }

    body.sub_page {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    body.sub_page .cart-wrapper {
      flex: 1;
    }

    .cart-wrapper {
      max-width: 1100px;
      margin: 120px auto 60px;
      padding: 0 24px;
    }

    .cart-title {
      font-family: 'Playfair Display', serif;
      font-size: 2rem;
      color: #1a1a1a;
      margin-bottom: 32px;
    }

    /* ── Cart table ── */
    .cart-table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
    }

    .cart-table th {
      background: #69351b;
      color: #fff;
      padding: 14px 20px;
      text-align: left;
      font-weight: 600;
      font-size: .85rem;
      text-transform: uppercase;
      letter-spacing: .5px;
    }

    .cart-table td {
      padding: 18px 20px;
      border-bottom: 1px solid #f0ebe5;
      vertical-align: middle;
    }

    .cart-table tr:last-child td { border-bottom: none; }

    /* product cell */
    .cart-product {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .cart-product img {
      width: 72px;
      height: 72px;
      object-fit: cover;
      border-radius: 10px;
      background: #f0ebe5;
    }

    .cart-product-name {
      font-weight: 600;
      color: #1a1a1a;
      font-size: .95rem;
    }

    /* qty control */
    .qty-control {
      display: flex;
      align-items: center;
      border: 1.5px solid #ddd;
      border-radius: 50px;
      overflow: hidden;
      background: #fff;
      width: fit-content;
    }

    .qty-control button {
      background: none;
      border: none;
      width: 36px;
      height: 40px;
      font-size: 1.1rem;
      cursor: pointer;
      color: #333;
      transition: background .15s;
    }

    .qty-control button:hover { background: #f5ede6; }

    .qty-control input {
      width: 40px;
      text-align: center;
      border: none;
      border-left: 1.5px solid #ddd;
      border-right: 1.5px solid #ddd;
      height: 40px;
      font-size: .95rem;
      font-weight: 600;
      outline: none;
      background: #fff;
    }

    .qty-control input::-webkit-inner-spin-button,
    .qty-control input::-webkit-outer-spin-button { -webkit-appearance: none; }
    .qty-control input[type=number] { -moz-appearance: textfield; }

    /* remove btn */
    .btn-remove {
      background: none;
      border: none;
      color: #aaa;
      cursor: pointer;
      padding: 4px;
      transition: color .2s;
      line-height: 1;
    }
    .btn-remove:hover { color: #c0392b; }

    /* price col */
    .price-col { color: #69351b; font-weight: 700; font-size: 1rem; }

    /* ── Bottom row: clear + update + summary ── */
    .cart-actions {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-top: 28px;
      flex-wrap: wrap;
      gap: 24px;
    }

    .cart-left-btns { display: flex; gap: 12px; flex-wrap: wrap; }

    .btn-outline {
      background: transparent;
      border: 1.5px solid #1a1a1a;
      color: #1a1a1a;
      border-radius: 50px;
      padding: 10px 24px;
      font-size: .88rem;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s, color .2s;
      text-decoration: none;
      display: inline-block;
    }
    .btn-outline:hover { background: #1a1a1a; color: #fff; }

    .btn-update {
      background: #69351b;
      border: 1.5px solid #69351b;
      color: #fff;
      border-radius: 50px;
      padding: 10px 24px;
      font-size: .88rem;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s;
    }
    .btn-update:hover { background: #4d2614; }

    /* ── Order summary box ── */
    .order-summary {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      padding: 28px;
      min-width: 280px;
    }

    .order-summary h4 {
      font-family: 'Playfair Display', serif;
      font-size: 1.25rem;
      margin-bottom: 20px;
      color: #1a1a1a;
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      font-size: .9rem;
      color: #555;
      margin-bottom: 12px;
    }

    .summary-row.total {
      font-size: 1.1rem;
      font-weight: 700;
      color: #1a1a1a;
      border-top: 1px solid #e8e0d8;
      padding-top: 14px;
      margin-top: 8px;
    }

    .btn-checkout {
      width: 100%;
      background: #1a1a1a;
      color: #fff;
      border: none;
      border-radius: 50px;
      height: 50px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      margin-top: 20px;
      transition: background .2s;
    }
    .btn-checkout:hover { background: #69351b; }

    /* ── Empty state ── */
    .cart-empty {
      text-align: center;
      padding: 80px 20px;
      color: #888;
    }

    .cart-empty .material-icons {
      font-size: 72px;
      color: #ddd;
      display: block;
      margin-bottom: 16px;
    }

    .cart-empty h3 { color: #555; margin-bottom: 8px; }

    .cart-empty a {
      display: inline-block;
      margin-top: 24px;
      background: #69351b;
      color: #fff;
      border-radius: 50px;
      padding: 12px 32px;
      font-weight: 600;
      text-decoration: none;
      transition: background .2s;
    }
    .cart-empty a:hover { background: #4d2614; color: #fff; }

    @media (max-width: 768px) {
      .cart-wrapper { margin-top: 100px; }
      .cart-table th:nth-child(3),
      .cart-table td:nth-child(3) { display: none; }
      .cart-actions { flex-direction: column; }
      .order-summary { width: 100%; }
    }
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
                  <?php if ($cartCount > 0): ?>
                    <span style="background:#f0dec7;color:#69351b;border-radius:50%;
                          font-size:.65rem;padding:1px 5px;vertical-align:top;
                          margin-left:-6px;font-weight:700;"><?= $cartCount ?></span>
                  <?php endif; ?>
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

<div class="cart-wrapper">
  <h1 class="cart-title">კალათა</h1>

  <?php if (empty($cart)): ?>

    <div class="cart-empty">
      <span class="material-icons">shopping_cart</span>
      <h3>კალათა ცარიელია</h3>
      <p>დაამატეთ პროდუქტები კატალოგიდან.</p>
      <a href="catalog.php">კატალოგის ნახვა</a>
    </div>

  <?php else: ?>

    <form method="POST" action="cart.php">
      <table class="cart-table">
        <thead>
          <tr>
            <th>პროდუქტი</th>
            <th>ფასი</th>
            <th>რაოდენობა</th>
            <th>ჯამი</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cart as $pid => $item):
            $subtotal = $item['price'] * $item['qty'];
          ?>
          <tr>
            <td>
              <div class="cart-product">
                <img src="product_images/<?= htmlspecialchars($item['image']) ?>"
                     alt="<?= htmlspecialchars($item['name']) ?>"
                     onerror="this.style.visibility='hidden'">
                <span class="cart-product-name"><?= htmlspecialchars($item['name']) ?></span>
              </div>
            </td>
            <td class="price-col">₾<?= number_format($item['price'], 2) ?></td>
            <td>
              <div class="qty-control">
                <button type="button" onclick="changeQty(this, -1)">&#8722;</button>
                <input type="number" name="qty[<?= $pid ?>]"
                       value="<?= $item['qty'] ?>" min="1" max="99">
                <button type="button" onclick="changeQty(this, 1)">&#43;</button>
              </div>
            </td>
            <td class="price-col">₾<?= number_format($subtotal, 2) ?></td>
            <td>
              <button type="submit" name="remove_id" value="<?= $pid ?>"
                      class="btn-remove" title="წაშლა">
                <span class="material-icons">close</span>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="cart-actions">
        <div class="cart-left-btns">
          <a href="catalog.php" class="btn-outline">← კატალოგში დაბრუნება</a>
          <button type="submit" name="clear_cart" value="1" class="btn-outline"
                  onclick="return confirm('კალათა გასუფთავდეს?')">კალათის გასუფთავება</button>
          <button type="submit" name="update_qty" value="1" class="btn-update">განახლება</button>
        </div>

        <div class="order-summary">
          <h4>შეკვეთის სულ</h4>
          <div class="summary-row">
            <span>პროდუქტები (<?= $cartCount ?>)</span>
            <span>₾<?= number_format($total, 2) ?></span>
          </div>
          <div class="summary-row">
            <span>მიწოდება</span>
            <span>გამოთვლა გამოწერისას</span>
          </div>
          <div class="summary-row total">
            <span>სულ</span>
            <span>₾<?= number_format($total, 2) ?></span>
          </div>
          <button type="button" class="btn-checkout"
                  onclick="window.location='checkout.php'">გამოწერა</button>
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

<script src="js/jquery-3.4.1.min.js"></script>
<script src="js/bootstrap.js"></script>
<script>
function changeQty(btn, delta) {
  const input = btn.parentElement.querySelector('input');
  input.value = Math.min(99, Math.max(1, parseInt(input.value) + delta));
}
</script>
</body>
</html>
