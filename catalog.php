<?php
session_start();
include 'db.php';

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
<<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />

  <link href="https://fonts.googleapis.com/css?family=Dosis:400,500|Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet" />
<link href="css/responsive.css" rel="stylesheet" />

<style>
body.sub_page {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.bg {
    flex: 1;
}
</style>
</head>

<body class="sub_page">
  <div class="hero_area">
    <header class="header_section">
      <div class="container-fluid">
        <nav class="navbar navbar-expand-lg custom_nav-container pt-3">
          <a class="navbar-brand" href="index.php">
            <span>
              Sorini Georgia
            </span>
          </a>
          <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>

          <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
              <ul class="navbar-nav">
                <li class="nav-item active">
                  <a class="nav-link" href="index.php">მთავარი გვერდი <span class="sr-only">(current)</span></a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="about.php"> ჩვენს შესახებ </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="catalog.php"> კატალოგი </a>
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
    <section class="brand_section layout_padding2">
      <div class="container">
        <div class="brand_heading">
          <h3 class="custom_heading">
             
          </h3>
          <p class="font-weight-bold">
            გაეცანით ჩვენი შოკოლადების პრემიუმ კოლექციას.
          </p>
        </div>
      </div>

      <div class="container-fluid brand_item-container">
        <?php
        $sql = "SELECT id, name, price, image_url FROM products";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) { 
                ?>
                <div class="brand_item-box">
                 <div class="brand_img-box" style="background-image: url('product_images/<?php echo $row['image_url']; ?>'); background-size: cover;">
                    <a href="product-details.php?id=<?php echo $row['id']; ?>">
                      მეტის ნახვა
                    </a>
                  </div>
                  <div class="brand_detail-box">
                    <h5>
                      $<span> <?php echo number_format($row['price'], 2); ?> </span>
                    </h5>
                    <h6>
                      <?php echo htmlspecialchars($row['name']); ?>
                    </h6>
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
    </div>

  <section class="info_section layout_padding">
    <div class="container">
      <div class="info_items">
        <a href="">
          <div class="item">
            <div class="img-box box-1"></div>
            <div class="detail-box">
              <p>Pekini Avenue 25</p>
            </div>
          </div>
        </a>
        <a href="">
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
              <p>demo@gmail.com</p>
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