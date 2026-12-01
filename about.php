<?php
session_start();

$user = null;
if (!empty($_SESSION['user_id'])) {
    $user = [
        'id'   => $_SESSION['user_id'],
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

  <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/assets/owl.carousel.min.css" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
  <link href="https://fonts.googleapis.com/css?family=Dosis:400,500|Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
</head>
<style>
  .about_page_wrapper {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 120px 24px 80px;
  }

  .about_card {
    max-width: 1100px;
    width: 100%;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 10px 35px rgba(0, 0, 0, 0.06);
    padding: 48px 56px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 48px;
  }

  .about_card-content {
    flex: 1;
  }

  .about_card-content .custom_heading {
    margin-bottom: 24px;
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a1a;
  }

  .about_card-content p {
    font-size: 1.05rem;
    line-height: 1.8;
    color: #4a4a4a;
    margin-bottom: 16px;
  }

  .about_card-content p:last-child {
    margin-bottom: 0;
  }

  .about_card-img {
    width: 320px;
    height: 320px;
    flex-shrink: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(105, 53, 27, 0.15);
  }

  .about_card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  @media (max-width: 991px) {
    .about_page_wrapper {
      padding: 110px 20px 60px;
    }

    .about_card {
      flex-direction: column-reverse;
      padding: 36px 28px;
      gap: 32px;
      text-align: center;
    }

    .about_card-img {
      width: 240px;
      height: 240px;
    }
  }

  @media (max-width: 576px) {
    .about_page_wrapper {
      padding: 100px 16px 40px;
    }

    .about_card {
      padding: 28px 20px;
    }

    .about_card-content .custom_heading {
      font-size: 1.6rem;
    }

    .about_card-content p {
      font-size: 0.95rem;
      line-height: 1.7;
    }

    .about_card-img {
      width: 200px;
      height: 200px;
    }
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
    <section class="about_section about_page_wrapper">
      <div class="about_card">
        <div class="about_card-content">
          <h3 class="custom_heading">ჩვენს შესახებ</h3>
          <p>Lorem ipsum dolor sit amet. Ut consectetur inventore ut placeat repellat qui animi nihil. Hic ipsum saepe qui officia cupiditate quo assumenda accusamus et quia corrupti et perspiciatis dolor et fugit nihil. Rem maxime earum nam repellendus maiores hic tempora velit aut ipsa magni est culpa quasi ut expedita perspiciatis.</p>
          <p>Et officiis dolor ab assumenda atque ut consequatur rerum ut enim voluptas. Et commodi expedita aut tempora fugit 33 quas illo ab omnis natus ex distinctio accusantium eos mollitia aliquid. Quo quia tempora est voluptatem dolorem et sint harum ut illum esse At pariatur quam et aspernatur saepe. Ut voluptatem iusto vel dolor delectus aut quas error ea magnam perspiciatis ea beatae consequatur eos eius perferendis.</p>
        </div>
        <div class="about_card-img">
          <img src="images/about.jpg" alt="About Sorini Georgia">
        </div>
      </div>
    </section>
  </div>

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
        <a href="">
          <div class="item">
            <div class="img-box box-3"></div>
            <div class="detail-box"><p>georgiasorini@gmail.com</p></div>
          </div>
        </a>
      </div>
    </div>
  </section>

  <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
</body>

</html>
