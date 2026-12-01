<?php
session_start();
include 'db.php';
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

  <link rel="stylesheet" type="text/css"
    href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/assets/owl.carousel.min.css" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
  <link href="https://fonts.googleapis.com/css?family=Dosis:400,500|Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
</head>

<body>
  <div class="hero_area">
    <!-- header section -->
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
      <?php endif;?>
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
    <!-- end header section -->

    <!-- slider section -->
    <section class="slider_section position-relative">
      <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
        <div class="carousel-inner">
          <div class="carousel-item active">
            <div class="slider_item-box">
              <div class="slider_item-container">
                <div class="container">
                  <div class="row">
                    <div class="col-md-5">
                      <div class="slider_img-box">
                        <img src="images/item-1.jpg" alt="" />
                      </div>
                    </div>
                    <div class="col-md-7">
                      <div class="slider_item-detail">
                        <div>
                          <h1>კანფეტი</h1>
                          <p>consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna
                            aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco l</p>
                          <div class="d-flex">
                            <a href="" class="slider-btn1 mr-3">Read More</a>
                            <a href="" class="slider-btn2">Contact Us</a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="carousel-item">
            <div class="slider_item-box">
              <div class="slider_item-container">
                <div class="container">
                  <div class="row">
                    <div class="col-md-5">
                      <div class="slider_img-box">
                        <img src="images/item-2.jpg" alt="" />
                      </div>
                    </div>
                    <div class="col-md-7">
                      <div class="slider_item-detail">
                        <div>
                          <h1>კანფეტი</h1>
                          <p>consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna
                            aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco l</p>
                          <div class="d-flex">
                            <a href="" class="slider-btn1 mr-3">Read More</a>
                            <a href="" class="slider-btn2">Contact Us</a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="carousel-item">
            <div class="slider_item-box">
              <div class="slider_item-container">
                <div class="container">
                  <div class="row">
                    <div class="col-md-5">
                      <div class="slider_img-box">
                        <img src="images/item-3.jpg" alt="" />
                      </div>
                    </div>
                    <div class="col-md-7">
                      <div class="slider_item-detail">
                        <div>
                          <h1>კანფეტი</h1>
                          <p>consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna
                            aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco l</p>
                          <div class="d-flex">
                            <a href="" class="slider-btn1 mr-3">Read More</a>
                            <a href="" class="slider-btn2">Contact Us</a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="custom_carousel-control">
          <a class="carousel-control-prev" href="#carouselExampleControls" role="button" data-slide="prev">
            <span class="sr-only">Previous</span>
          </a>
          <a class="carousel-control-next" href="#carouselExampleControls" role="button" data-slide="next">
            <span class="sr-only">Next</span>
          </a>
        </div>
      </div>
    </section>
    <!-- end slider section -->
  </div>

  <div class="bg">

    <!-- about section -->
    <section class="about_section layout_padding">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-5 offset-md-2">
            <div class="about_detail-box">
              <h3 class="custom_heading">ჩვენს შესახებ</h3>
              <p style="font-size: 25px;">სორინი ჯორჯია არის ესა და ეს</p>
              <div>
                <a class="nav-link" href="about.php">დამატებით</a>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="about_img-box">
              <img src="images/about.jpg" alt="">
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- end about section -->

    <!-- brand section -->
    <section class="brand_section layout_padding2">
      <div class="container">
        <div class="brand_heading">
          <p class="font-weight-bold">საუკეთესო პროდუქცია</p>
        </div>
      </div>

      <div class="container-fluid brand_item-container">
        <?php
        $sql    = "SELECT id, name, price, image_url FROM products ORDER BY id ASC LIMIT 5";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
        ?>
        <div class="brand_item-box">
          <div class="brand_img-box" style="background-image: url('product_images/<?= htmlspecialchars($row['image_url']) ?>'); background-size: cover;">
            <a href="product-details.php?id=<?= $row['id'] ?>">
              მეტის ნახვა
            </a>
          </div>
          <div class="brand_detail-box">
            <h5>₾<span><?= number_format($row['price'], 2) ?></span></h5>
            <h6><?= htmlspecialchars($row['name']) ?></h6>
          </div>
        </div>
        <?php
            }
        } else {
            echo "<div class='container'><p>პროდუქცია ვერ მოიძებნა.</p></div>";
        }
        ?>
      </div>
    </section>
    <!-- end brand section -->

    <!-- why section -->
    <section class="why_section layout_padding">
      <div class="fullwidth-bg">
        <h3 class="custom_heading">რატომ ჩვენ</h3>
      </div>
      <div class="container">
        <div class="row">
          <div class="col-md-6">
            <div class="img_box"><img src="images/feature-1.png" alt=""></div>
            <div class="detail_box">
              <h5>სწრაფი მიწოდების სერვისი</h5>
              <p>variations of passages of Lorem Ipsum available, but the majority have suffered</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="img_box"><img src="images/feature-2.png" alt=""></div>
            <div class="detail_box">
              <h5>უფასო მიწოდება ₾50+</h5>
              <p>variations of passages of Lorem Ipsum available, but the majority have suffered</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="img_box"><img src="images/feature-3.png" alt=""></div>
            <div class="detail_box">
              <h5>საუკეთესო ხარისხი</h5>
              <p>variations of passages of Lorem Ipsum available, but the majority have suffered</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="img_box"><img src="images/feature-4.png" alt=""></div>
            <div class="detail_box">
              <h5>24x7 მხარდაჭერა</h5>
              <p>variations of passages of Lorem Ipsum available, but the majority have suffered</p>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- end why section -->
  </div>

  <!-- contact section -->
  <section class="contact_section layout_padding">
    <h2 class="custom_heading text-center">კონტაქტი</h2>
    <div class="container mt-5 pt-5">
      <form action="">
        <div><input type="text" placeholder="სახელი"></div>
        <div><input type="email" placeholder="ელექტრონული მისამართი"></div>
        <div><input type="text" placeholder="ტელეფონის ნომერი"></div>
        <div><input type="text" class="message-box" placeholder="წერილი"></div>
        <div class="d-flex justify-content-center mt-5 pt-5">
          <button>გაგზავნა</button>
        </div>
      </form>
    </div>
  </section>
  <!-- end contact section -->

  <!-- info section -->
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
        <a href="">
          <div class="item">
            <div class="img-box box-3"></div>
            <div class="detail-box"><p>georgiasorini@gmail.com</p></div>
          </div>
        </a>
      </div>
    </div>
  </section>
  <!-- end info section -->

  <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
</body>

</html>
