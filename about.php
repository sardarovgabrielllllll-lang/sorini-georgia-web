<?php
session_start();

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

  <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/assets/owl.carousel.min.css" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
  <link href="https://fonts.googleapis.com/css?family=Dosis:400,500|Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
</head>
<style>
  .about_detail-box {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 60px;
    min-height: 50vh;
    padding: 40px;
  }

  .about_img-box {
    width: 300px;
    height: 300px;
    flex-shrink: 0;
    border-radius: 12%;
    overflow: hidden;
  }

  .about_img-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
</style>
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
                  <a class="nav-link" href="account.php">
                    <span class="material-icons">account_circle</span>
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

  <div class="bg">
    <section class="about_section layout_padding">
      <div class="container-fluid">
        <div class="about_detail-box">
          <div>
            <h3 class="custom_heading">ჩვენს შესახებ</h3>
            <p style="font-size: 25px;">სორინი ჯორჯია არის ესა და ეს</p>
          </div>
          <div class="about_img-box">
            <img src="images/about.jpg" alt="">
          </div>
        </div>
      </div>
    </section>
  </div>

  <section class="info_section">
    <div class="container">
      <div class="info_items">
        <a href="">
          <div class="item">
            <div class="img-box box-1"></div>
            <div class="detail-box"><p>Pekini Avenue 25</p></div>
          </div>
        </a>
        <a href="">
          <div class="item">
            <div class="img-box box-2"></div>
            <div class="detail-box"><p>+995 592 78 00 66</p></div>
          </div>
        </a>
        <a href="">
          <div class="item">
            <div class="img-box box-3"></div>
            <div class="detail-box"><p>demo@gmail.com</p></div>
          </div>
        </a>
      </div>
    </div>
  </section>

  <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
</body>

</html>
