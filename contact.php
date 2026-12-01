<?php
session_start();

$user = null;
if (!empty($_SESSION['user_id'])) {
  $user = [
    'id' => $_SESSION['user_id'],
    'name' => $_SESSION['user_name'] ?? 'User'
  ];
}

$cartCount = 0;
if (!empty($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $item) {
    $cartCount += $item['qty'];
  }
}
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="keywords" content="" />
  <meta name="description" content="" />
  <meta name="author" content="" />

  <title>Sorini Georgia</title>

  <link rel="stylesheet" type="text/css"
    href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/assets/owl.carousel.min.css" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
  <link href="https://fonts.googleapis.com/css?family=Dosis:400,500|Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
</head>

<body class="sub_page">
  <div class="hero_area">
    <header class="header_section">
      <div class="container-fluid">
        <nav class="navbar navbar-expand-lg custom_nav-container pt-3">
          <a class="navbar-brand" href="index.php">
            <span>Sorini Georgia</span>
          </a>
          <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>

          <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
              <ul class="navbar-nav">
                <li class="nav-item active">
                  <a class="nav-link" href="index.php">მთავარი გვერდი <span class="sr-only">(current)</span></a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="about.php">ჩვენს შესახებ</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="catalog.php">კატალოგი</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="contact.php">დაგვიკავშირდით</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link d-flex flex-column align-items-center" href="account.php"
                    style="line-height: 1.1; padding-top: 5px;">
                    <span class="material-icons">account_circle</span>
                    <?php if (!empty($user['name'])): ?>
                      <span
                        style="font-size: 0.72rem; max-width: 75px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                        <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    <?php else: ?>
                      <span
                        style="font-size: 0.72rem; max-width: 75px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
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
              <form class="form-inline my-2 my-lg-0 ml-0 ml-lg-4 mb-3 mb-lg-0">
                <button class="btn my-2 my-sm-0 nav_search-btn" type="submit"></button>
              </form>
            </div>
          </div>
        </nav>
      </div>
    </header>
  </div>

  <section class="contact_section layout_padding">
    <h2 class="custom_heading text-center">კონტაქტი</h2>
    <div class="container mt-5 pt-5">
      <form action="mailer_for_messages.php" method="POST">
        <div><input type="text" name="name" placeholder="სახელი"></div>
        <div><input type="email" name="email" placeholder="ელექტრონული მისამართი"></div>
        <div><input type="text" name="phone" placeholder="ტელეფონის ნომერი"></div>
        <div><input type="text" name="message" placeholder="წერილი"></div>

        <div class="d-flex justify-content-center mt-5 pt-5">
          <button type="submit">გაგზავნა</button>
        </div>
      </form>
    </div>
  </section>

  <section class="info_section">
    <div class="container">
      <div class="info_items">
        <a href="https://www.google.com/maps/place/Sorini+Georgia/@41.7247553,44.7701345,18.5z/data=!4m6!3m5!1s0x404473b025e7af4d:0x6bde22d14842b0cc!8m2!3d41.7246019!4d44.7715!16s%2Fg%2F11vpl7tjd0?entry=ttu&g_ep=EgoyMDI2MTAxOS4wIKXMDSoASAFQAw%3D%3D"
          target="_blank" rel="noopener noreferrer">
          <div class="item">
            <div class="img-box box-1"></div>
            <div class="detail-box">
              <p>Pekini Avenue 25</p>
            </div>
          </div>
        </a>
        <a href="tel:+995592780066">
          <div class="item">
            <div class="img-box box-2"></div>
            <div class="detail-box">
              <p>+995 592 78 00 66</p>
            </div>
          </div>
        </a>
        <a href="">
          <div class="item">
            <div class="img-box box-3"></div>
            <div class="detail-box">
              <p>georgiasorini@gmail.com</p>
            </div>
          </div>
        </a>
      </div>
    </div>
  </section>

  <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
</body>

</html>