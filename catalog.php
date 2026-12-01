<?php
session_start();

require_once __DIR__ . '/db.php';

$categoriesList = [
    'კანფეტი',
    'ვაფლის და ფენოვანის ნაწარმი',
    'კრეკერი, ბლითი და ორცხობილა',
    'ზეფირი და მარმალადი',
    'სასაჩუქრე და შოკოლადის ნაკრები',
    'ბისკვიტი, რულეტი და კრუასანები',
    'შოკოლადის და ვაფლის ტორტები',
    'შოკოლადი, ბატონჩიკები, შოკოლადის პასტა',
    'ხალვა და გოზინაყი',
    'დიაბეტური პროდუქცია',
    'სამარხვო და ვეგანური პროდუქცია'
];

$selectedCategories = isset($_GET['category']) ? (array) $_GET['category'] : [];
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;

$sql = "SELECT id, name, price, description, image_url, category FROM products WHERE 1=1";
$params = [];
$types  = "";

if (!empty($selectedCategories)) {
    $placeholders = implode(',', array_fill(0, count($selectedCategories), '?'));
    $sql .= " AND category IN ($placeholders)";
    foreach ($selectedCategories as $cat) {
        $params[] = $cat;
        $types   .= "s";
    }
}

if ($minPrice !== null) {
    $sql .= " AND price >= ?";
    $params[] = $minPrice;
    $types   .= "d";
}

if ($maxPrice !== null) {
    $sql .= " AND price <= ?";
    $params[] = $maxPrice;
    $types   .= "d";
}

$sql .= " ORDER BY id ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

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
        $cartCount += max(0, (int) ($item['qty'] ?? 0));
    }
}
?>
<!DOCTYPE html>
<html lang="ka">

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
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Configure Custom Theme Colors -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        choco: {
                            50: '#fdf8f6',
                            100: '#f2e8e5',
                            200: '#eaddd7',
                            300: '#e0cec7',
                            400: '#d2bab0',
                            500: '#a18072',
                            600: '#8a6453',
                            700: '#6d4c41', // Primary rich brown
                            800: '#4e342e', // Darker brown
                            900: '#3e2723', // Darkest chocolate
                        }
                    },
                    fontFamily: {
                        serif: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        /* Keep the navigation in flow so it cannot cover the catalog toolbar. */
        .header_section .container-fluid {
            position: relative;
        }

        .header_section {
            flex-shrink: 0;
        }

        .catalog-actions a,
        .catalog-actions a:hover {
            color: #6d4c41;
        }

        @media (min-width: 992px) {
            .custom_nav-container.navbar-expand-lg .navbar-nav .nav-link {
                padding: 10px 14px;
            }
        }

        /* Bootstrap and Tailwind both define collapse; preserve Bootstrap's menu. */
        #navbarSupportedContent.collapse {
            visibility: visible;
        }

        /* Custom styles for checkboxes to match theme */
        input[type="checkbox"] {
            accent-color: #4e342e;
        }

        /* Smooth transitions for interactive elements */
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(78, 52, 46, 0.15);
        }
    </style>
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
</head>

<body class="sub_page bg-choco-50 text-gray-800 font-sans min-h-screen flex flex-col">
    <div class="hero_area">
        <header class="header_section">
            <div class="container-fluid">
                <nav class="navbar navbar-expand-lg custom_nav-container pt-3">
                    <a class="navbar-brand" href="index.php">
                        <span>Sorini Georgia</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse"
                        data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                        aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
                            <ul class="navbar-nav">
                                <li class="nav-item">
                                    <a class="nav-link" href="index.php">მთავარი გვერდი</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="about.php">ჩვენს შესახებ</a>
                                </li>
                                <li class="nav-item active">
                                    <a class="nav-link" href="catalog.php" aria-current="page">კატალოგი</a>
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
                                <button class="btn my-2 my-sm-0 nav_search-btn" type="button" aria-label="Search"
                                    onclick="document.getElementById('catalog-search').focus()"></button>
                            </form>
                        </div>
                    </div>
                </nav>
            </div>
        </header>
    </div>



    <!-- Header & Navigation -->


    <!-- Page Header -->
    <div class="text-black py-12 px-4 text-center">
        <h1 class="text-4xl md:text-5xl font-serif mb-4">ჩვენი საუკეთესო პროდუქცია</h1>
    </div>

    <!-- Main Content Area (Layout with Sidebar and Grid) -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex flex-col md:flex-row gap-8">

        <!-- Mobile Filter Toggle (Visible only on small screens) -->
        <button id="mobile-filter-btn" type="button" aria-controls="sidebar-filters" aria-expanded="false"
            class="md:hidden flex items-center justify-center w-full py-3 bg-white border border-choco-200 rounded-lg text-choco-800 font-medium shadow-sm">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4">
                </path>
            </svg>
            ფილტრი
        </button>

        <!-- Left Sidebar (Filters) -->
        <aside id="sidebar-filters"
            class="hidden md:block w-full md:w-64 flex-shrink-0 bg-white p-6 rounded-xl border border-choco-100 shadow-sm h-fit">
            <form method="GET" action="catalog.php" id="filter-form">
                <?php if (!empty($_GET['search'])): ?>
                    <input type="hidden" name="search"
                        value="<?= htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-serif font-bold text-choco-900">ფილტრი</h2>
                    <a href="catalog.php"
                        class="text-sm text-choco-500 hover:text-choco-700 underline decoration-choco-200">გასუფთავება</a>
                </div>

                <!-- Filter Group: Category -->
                <div class="mb-8">
                    <h3 class="font-medium text-choco-800 mb-3 uppercase tracking-wider text-sm">Chocolate Type</h3>
                    <div class="space-y-3">
                        <?php foreach ($categoriesList as $cat): ?>
                            <label class="flex items-center group cursor-pointer">
                                <input type="checkbox" name="category[]"
                                    value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-4 h-4 text-choco-700 border-gray-300 rounded focus:ring-choco-500 cursor-pointer"
                                    <?= in_array($cat, $selectedCategories, true) ? 'checked' : '' ?>>
                                <span
                                    class="ml-3 text-gray-600 group-hover:text-choco-800 transition-colors"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Filter Group: Price -->
                <div class="mb-6">
                    <h3 class="font-medium text-choco-800 mb-3 uppercase tracking-wider text-sm">Price Range</h3>
                    <div class="flex items-center gap-2">
                        <input type="number" name="min_price" value="<?= $minPrice !== null ? htmlspecialchars((string)$minPrice, ENT_QUOTES, 'UTF-8') : '' ?>" placeholder="Min" step="0.01"
                            min="0"
                            class="w-full px-2 py-1.5 border border-choco-200 rounded-md focus:outline-none focus:ring-1 focus:ring-choco-500 text-sm">
                        <span class="text-gray-400">-</span>
                        <input type="number" name="max_price" value="<?= $maxPrice !== null ? htmlspecialchars((string)$maxPrice, ENT_QUOTES, 'UTF-8') : '' ?>" placeholder="Max" step="0.01"
                            min="0"
                            class="w-full px-2 py-1.5 border border-choco-200 rounded-md focus:outline-none focus:ring-1 focus:ring-choco-500 text-sm">
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full bg-choco-800 hover:bg-choco-700 text-white py-2 px-4 rounded-lg text-sm font-medium transition-colors">
                    გაფილტვრა
                </button>
            </form>
        </aside>

        <!-- Right Content (Product Grid) -->
        <section class="flex-1">
            <div class="relative w-full sm:w-auto flex-1 sm:flex-none sm:min-w-[300px]">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-choco-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input id="catalog-search" type="text" aria-label="Search products"
                    placeholder="Search truffles, bars, gifts..."
                    class="block w-full pl-10 pr-3 py-2 border border-choco-200 rounded-full leading-5 bg-choco-50 placeholder-choco-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-choco-500 focus:border-choco-500 transition-colors duration-200 sm:text-sm">
            </div>
            <br>
            <!-- Toolbar (Sorting & Meta) -->
            <div
                class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 pb-4 border-b border-choco-200 gap-4">
                <p class="text-gray-600"><span class="font-bold text-choco-800"><?= count($products) ?></span> products
                    found</p>
                <div class="flex items-center gap-3">
                    <label for="sort" class="text-sm text-gray-600">Sort by:</label>
                    <select id="sort"
                        class="border border-choco-200 rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-1 focus:ring-choco-500 bg-white">
                        <option>Recommended</option>
                        <option>Price: Low to High</option>
                        <option>Price: High to Low</option>
                        <option>Newest Arrivals</option>
                    </select>
                </div>
            </div>

            <!-- Grid Layout -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($products as $product): ?>
                    <div
                        class="group bg-white border border-choco-100 rounded-2xl overflow-hidden card-hover transition-all duration-300 flex flex-col">
                        <a href="product-details.php?id=<?= (int) $product['id'] ?>"
                            class="h-56 bg-choco-100 flex items-center justify-center relative overflow-hidden">
                            <img src="product_images/<?= htmlspecialchars($product['image_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                class="object-cover w-full h-full group-hover:scale-105 transition-transform duration-500">
                        </a>
                        <div class="p-5 flex flex-col flex-1">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="font-serif font-bold text-lg text-choco-900 leading-tight">
                                    <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            </div>
                            <p class="text-sm text-gray-500 mb-4 line-clamp-2">
                                <?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="mt-auto flex justify-between items-end">
                                <span
                                    class="font-bold text-xl text-choco-700">₾<?= number_format((float) $product['price'], 2) ?></span>
                                <a href="product-details.php?id=<?= (int) $product['id'] ?>"
                                    class="bg-choco-800 text-white hover:text-white px-4 py-2 rounded-lg hover:bg-choco-700 transition-colors text-sm font-medium flex items-center gap-2">მეტი</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <p class="col-span-full text-center text-gray-600">პროდუქცია ვერ მოიძებნა.</p>
                <?php endif; ?>
            </div>
            <!-- Pagination Placeholder -->
            <div class="mt-12 flex justify-center">
                <nav class="flex items-center gap-2">
                    <button
                        class="p-2 border border-choco-200 rounded-md text-gray-500 hover:bg-choco-50 disabled:opacity-50"
                        disabled>&larr;</button>
                    <button
                        class="px-4 py-2 border border-choco-800 bg-choco-800 text-white rounded-md font-medium">1</button>
                    <button
                        class="px-4 py-2 border border-choco-200 text-gray-600 hover:bg-choco-50 rounded-md font-medium">2</button>
                    <button
                        class="px-4 py-2 border border-choco-200 text-gray-600 hover:bg-choco-50 rounded-md font-medium">3</button>
                    <span class="px-2 text-gray-400">...</span>
                    <button
                        class="p-2 border border-choco-200 rounded-md text-gray-500 hover:bg-choco-50">&rarr;</button>
                </nav>
            </div>

        </section>
    </main>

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
                <a href="mailto:georgiasorini@gmail.com">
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

    <!-- Simple JS for Mobile Menu Toggle -->
    <script>
        const filterBtn = document.getElementById('mobile-filter-btn');
        const sidebar = document.getElementById('sidebar-filters');

        filterBtn.addEventListener('click', () => {
            const isHidden = sidebar.classList.toggle('hidden');
            filterBtn.setAttribute('aria-expanded', String(!isHidden));
        });
    </script>
</body>

</html>