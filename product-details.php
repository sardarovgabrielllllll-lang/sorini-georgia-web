<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $pid  = (int)$_POST['product_id'];
    $qty  = max(1, (int)$_POST['qty']);

    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$pid] = [
            'name'  => htmlspecialchars($_POST['product_name']),
            'price' => (float)$_POST['product_price'],
            'image' => htmlspecialchars($_POST['product_image']),
            'qty'   => $qty,
        ];
    }

    header('Location: product-details.php?id=' . $pid . '&added=1');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$justAdded = isset($_GET['added']);

$user = null;
if (!empty($_SESSION['user_id'])) {
    $user = [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? 'User'
    ];
}
?>
<!DOCTYPE html>
<html lang="ka">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Sorini Georgia – პროდუქტი</title>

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

.pd-wrapper,
.not-found {
    flex: 1;
}
    /* ── Toast notification ── */
    .toast-msg {
      position: fixed;
      bottom: 32px;
      right: 32px;
      background: #1a1a1a;
      color: #fff;
      padding: 14px 24px;
      border-radius: 50px;
      font-size: .9rem;
      font-weight: 500;
      z-index: 9999;
      display: flex;
      align-items: center;
      gap: 10px;
      box-shadow: 0 8px 24px rgba(0,0,0,.2);
      animation: slideUp .3s ease;
    }
    @keyframes slideUp {
      from { opacity:0; transform: translateY(20px); }
      to   { opacity:1; transform: translateY(0); }
    }

    /* ── Layout ── */
    .pd-wrapper {
      max-width: 1200px;
      margin: 120px auto 80px;
      padding: 0 24px;
      display: grid;
      grid-template-columns: 88px 1fr 1fr;
      gap: 32px;
      align-items: start;
    }

    /* ── Thumbnail strip ── */
    .thumb-strip { display: flex; flex-direction: column; gap: 12px; }

    .thumb {
      width: 78px; height: 78px;
      border-radius: 12px; overflow: hidden;
      cursor: pointer;
      border: 2px solid transparent;
      transition: border-color .2s, box-shadow .2s;
      background: #fff;
    }
    .thumb img { width:100%; height:100%; object-fit:cover; }
    .thumb.active, .thumb:hover {
      border-color: #69351b;
      box-shadow: 0 4px 14px rgba(105,53,27,.2);
    }

    /* ── Main image ── */
    .main-image-box {
      border-radius: 20px; overflow: hidden;
      background: #fff;
      box-shadow: 0 8px 32px rgba(0,0,0,.07);
      aspect-ratio: 1/1;
      display: flex; align-items: center; justify-content: center;
    }
    .main-image-box img {
      width:100%; height:100%; object-fit:cover;
      transition: transform .4s ease;
    }
    .main-image-box:hover img { transform: scale(1.03); }

    /* ── Info panel ── */
    .pd-info { padding-top: 8px; }

    .product-name {
      font-family: 'Playfair Display', serif;
      font-size: 2rem; color: #1a1a1a;
      margin-bottom: 6px; line-height: 1.2;
    }
    .product-price {
      font-size: 1.5rem; font-weight: 700;
      color: #69351b; margin-bottom: 24px;
    }

    .feature-badges { display:flex; gap:20px; margin-bottom:28px; flex-wrap:wrap; }
    .badge-item { display:flex; align-items:center; gap:8px; font-size:.8rem; color:#555; line-height:1.3; }
    .badge-item .material-icons { font-size:22px; color:#69351b; }

    .pd-divider { border:none; border-top:1px solid #e8e0d8; margin:20px 0; }

    /* ── Quantity + cart row ── */
    .purchase-row { display:flex; gap:16px; align-items:center; margin-bottom:16px; }

    .qty-control {
      display:flex; align-items:center;
      border: 1.5px solid #ddd; border-radius:50px;
      overflow:hidden; background:#fff;
    }
    .qty-control button {
      background:none; border:none;
      width:40px; height:48px; font-size:1.2rem;
      cursor:pointer; color:#333;
      transition: background .15s;
    }
    .qty-control button:hover { background:#f5ede6; }
    .qty-control input {
      width:44px; text-align:center;
      border:none;
      border-left:1.5px solid #ddd;
      border-right:1.5px solid #ddd;
      height:48px; font-size:1rem; font-weight:600;
      outline:none; background:#fff;
    }
    .qty-control input::-webkit-inner-spin-button,
    .qty-control input::-webkit-outer-spin-button { -webkit-appearance:none; }
    .qty-control input[type=number] { -moz-appearance:textfield; }

    .btn-add-cart {
      flex:1; background:#1a1a1a; color:#fff;
      border:none; border-radius:50px; height:48px;
      font-size:.95rem; font-weight:600; letter-spacing:.5px;
      cursor:pointer; transition: background .2s, transform .1s;
    }
    .btn-add-cart:hover { background:#69351b; transform:translateY(-1px); }

    .btn-buy-now {
      width:100%; background:transparent; color:#1a1a1a;
      border:1.5px solid #1a1a1a; border-radius:50px; height:48px;
      font-size:.95rem; font-weight:600; cursor:pointer;
      transition: background .2s, color .2s; margin-bottom:28px;
    }
    .btn-buy-now:hover { background:#1a1a1a; color:#fff; }

    /* ── Description accordion ── */
    .desc-accordion { border-top:1px solid #e8e0d8; }
    .desc-accordion summary {
      list-style:none; display:flex;
      justify-content:space-between; align-items:center;
      padding:16px 0; font-weight:600; font-size:.95rem;
      cursor:pointer; color:#1a1a1a; user-select:none;
    }
    .desc-accordion summary::-webkit-details-marker { display:none; }
    .desc-accordion summary .toggle-icon {
      font-size:1.4rem; transition:transform .3s; color:#69351b;
    }
    .desc-accordion[open] summary .toggle-icon { transform:rotate(45deg); }
    .desc-accordion .desc-body {
      padding-bottom:16px; color:#555;
      font-size:.92rem; line-height:1.75;
    }

    /* ── Delivery perks ── */
    .delivery-perks {
      display:flex; flex-direction:column; gap:14px;
      margin-top:24px; padding-top:20px;
      border-top:1px solid #e8e0d8;
    }
    .perk-item { display:flex; align-items:center; gap:12px; font-size:.88rem; color:#444; }
    .perk-item .material-icons { font-size:20px; color:#69351b; }

    /* ── Not found ── */
    .not-found { text-align:center; padding:120px 20px; color:#888; }

    /* ── Responsive ── */
    @media (max-width: 900px) {
      .pd-wrapper { grid-template-columns:1fr; margin-top:100px; }
      .thumb-strip { flex-direction:row; order:2; }
      .main-image-box { order:1; aspect-ratio:4/3; }
      .pd-info { order:3; }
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
          data-target="#navbarSupportedContent">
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
                  <?php
                    // Show cart item count badge if cart has items
                    $cartCount = 0;
                    if (!empty($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $item) {
                            $cartCount += $item['qty'];
                        }
                    }
                    if ($cartCount > 0) {
                        echo '<span style="background:#69351b;color:#fff;border-radius:50%;
                              font-size:.65rem;padding:1px 5px;vertical-align:top;
                              margin-left:-6px;">' . $cartCount . '</span>';
                    }
                  ?>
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


<?php
if ($id <= 0) {
    echo '<div class="not-found"><h2>პროდუქტი ვერ მოიძებნა</h2><a href="catalog.php">კატალოგში დაბრუნება</a></div>';
} else {

    $stmt = $conn->prepare(
        "SELECT id, name, price, description, image_url FROM products WHERE id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if (!$product) {
        echo '<div class="not-found"><h2>პროდუქტი ვერ მოიძებნა</h2><a href="catalog.php">კატალოგში დაბრუნება</a></div>';
    } else {
        $name        = htmlspecialchars($product['name']);
        $price       = number_format((float)$product['price'], 2);
        $description = nl2br(htmlspecialchars($product['description'] ?? 'აღწერა მალე დაემატება.'));
        $image       = htmlspecialchars($product['image_url']);
?>

<div class="pd-wrapper">

  <!-- COLUMN 1: Thumbnails -->
  <div class="thumb-strip">
    <div class="thumb active" onclick="swapImage(this, 'product_images/<?= $image ?>')">
      <img src="product_images/<?= $image ?>" alt="<?= $name ?>">
    </div>
  </div>

  <!-- COLUMN 2: Main image -->
  <div class="main-image-box">
    <img id="mainProductImage"
         src="product_images/<?= $image ?>"
         alt="<?= $name ?>">
  </div>

  <!-- COLUMN 3: Info -->
  <div class="pd-info">
    <h1 class="product-name"><?= $name ?></h1>
    <div class="product-price">₾<?= $price ?></div>


    <hr class="pd-divider">

    <!--
      This is a real HTML form that POSTs to the same page.
      PHP catches it at the TOP of the file (before HTML output).
      Hidden inputs carry the product data to PHP.
    -->
    <form method="POST" action="product-details.php?id=<?= $product['id'] ?>">
      <input type="hidden" name="product_id"    value="<?= $product['id'] ?>">
      <input type="hidden" name="product_name"  value="<?= $name ?>">
      <input type="hidden" name="product_price" value="<?= (float)$product['price'] ?>">
      <input type="hidden" name="product_image" value="<?= $image ?>">

      <div class="purchase-row">
        <div class="qty-control">
          <button type="button" onclick="changeQty(-1)">&#8722;</button>
          <input type="number" id="qty" name="qty" value="1" min="1" max="99">
          <button type="button" onclick="changeQty(1)">&#43;</button>
        </div>
        <button type="submit" class="btn-add-cart">კალათაში დამატება</button>
      </div>
    </form>

    <button class="btn-buy-now">ყიდვა</button>

    <details class="desc-accordion">
      <summary>
        დამატებითი ინფორმაცია
        <span class="material-icons toggle-icon">add</span>
      </summary>
      <div class="desc-body"><?= $description ?></div>
    </details>

    <div class="delivery-perks">
      <div class="perk-item">
        <span class="material-icons">local_shipping</span>
        <span>მიწოდება საქართველოს მასშტაბით</span>
      </div>
      <div class="perk-item">
        <span class="material-icons">lock</span>
        <span>უსაფრთხო გადახდის სისტემა</span>
      </div>
      <div class="perk-item">
        <span class="material-icons">replay</span>
        <span>14 დღიანი თაბზის დაბრუნების გარანტია</span>
      </div>
    </div>

  </div>
</div>

<?php
    }
}
?>

<!-- ── Toast: shown after successful add-to-cart ── -->
<?php if ($justAdded): ?>
<div class="toast-msg" id="toast">
  <span class="material-icons">check_circle</span>
  პროდუქტი კალათაში დაემატა!
</div>
<script>
  setTimeout(() => {
    const t = document.getElementById('toast');
    if (t) t.style.opacity = '0';
    setTimeout(() => t && t.remove(), 400);
  }, 2800);
</script>
<?php endif; ?>

<!-- ── Info & Footer ── -->
<section class="info_section layout_padding">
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
function changeQty(delta) {
  const input = document.getElementById('qty');
  let val = parseInt(input.value) + delta;
  input.value = Math.min(99, Math.max(1, val));
}

function swapImage(thumbEl, src) {
  document.getElementById('mainProductImage').src = src;
  document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
  thumbEl.classList.add('active');
}
</script>
</body>
</html>