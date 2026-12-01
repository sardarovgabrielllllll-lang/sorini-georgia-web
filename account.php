<?php
session_start();
include 'db.php';

// Verify.ge API Key - ჩასვით თქვენი Verify.ge API გასაღები აქ
if (!defined('VERIFY_GE_API_KEY')) {
    define('VERIFY_GE_API_KEY', 'otps_gN6ZEfSRj0gPW2DGbsiZyvvKJBw2wvzG');
}

$error   = '';
$success = '';

/* ── Logout ── */
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['phone_verified']);
    header('Location: account.php');
    exit;
}

/* ── OTP Backend AJAX Proxy (Verify.ge) ── */
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'otp_send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];
        $phone = trim($data['phoneNumber'] ?? '');

        if (!$phone) {
            echo json_encode(['success' => false, 'error' => 'ტელეფონის ნომერი სავალდებულოა']);
            exit;
        }

        $apiKey = defined('VERIFY_GE_API_KEY') ? VERIFY_GE_API_KEY : 'your_api_key_here';

        $ch = curl_init('https://api.verify.ge/api/v1/otp/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'X-API-Key: ' . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'phoneNumber' => $phone,
                'channel' => 'SMS',
                'length' => 6,
                'ttl' => 300
            ]),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            echo json_encode(['success' => false, 'error' => 'სერვერთან კავშირის შეცდომა: ' . $curlErr]);
            exit;
        }

        http_response_code($httpCode ?: 200);
        echo $response;
        exit;
    }

    if ($_GET['action'] === 'otp_verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];
        $requestId = trim($data['requestId'] ?? '');
        $otpCode = trim($data['code'] ?? $data['otpCode'] ?? '');

        if (!$requestId || !$otpCode) {
            echo json_encode(['success' => false, 'error' => 'კოდი და requestId სავალდებულოა']);
            exit;
        }

        $apiKey = defined('VERIFY_GE_API_KEY') ? VERIFY_GE_API_KEY : 'your_api_key_here';

        $ch = curl_init('https://api.verify.ge/api/v1/otp/verify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'X-API-Key: ' . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'requestId' => $requestId,
                'code' => $otpCode,
                'otpCode' => $otpCode
            ]),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            echo json_encode(['success' => false, 'error' => 'სერვერთან კავშირის შეცდომა: ' . $curlErr]);
            exit;
        }

        $resData = json_decode($response, true);
        if ($httpCode === 200 && (!empty($resData['success']) || !empty($resData['data']['verified']))) {
            $_SESSION['phone_verified'] = true;
        }

        http_response_code($httpCode ?: 200);
        echo $response;
        exit;
    }
}

/* ── Handle POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ── Register ── */
    if (isset($_POST['register'])) {
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $phone   = trim($_POST['phone']   ?? '');
        $otp_code = $_POST['otp_code']    ?? '';
        $phone_verified = !empty($_POST['phone_verified']) || !empty($_SESSION['phone_verified']);
        $pass    = $_POST['password']     ?? '';
        $confirm = $_POST['confirm_pass'] ?? '';

        if (!$name || !$email || !$pass) {
            $error = 'სახელი, ელ-ფოსტა და პაროლი სავალდებულოა.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'ელ-ფოსტის ფორმატი არასწორია.';
        } elseif (strlen($pass) < 6) {
            $error = 'პაროლი მინიმუმ 6 სიმბოლო უნდა იყოს.';
        } elseif ($pass !== $confirm) {
            $error = 'პაროლები არ ემთხვევა.';
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'ამ ელ-ფოსტით მომხმარებელი უკვე არსებობს.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins  = $conn->prepare(
                    "INSERT INTO users (name, email, phone, password_hash)
                     VALUES (?, ?, ?, ?)"
                );
                $ins->bind_param("ssss", $name, $email, $phone, $hash);
                if ($ins->execute()) {
                    $success = 'რეგისტრაცია წარმატებით დასრულდა! შეგიძლიათ შეხვიდეთ.';
                } else {
                    $error = 'შეცდომა. სცადეთ ხელახლა.';
                }
            }
            $stmt->close();
        }
    }

    /* ── Login ── */
    if (isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password']   ?? '';

        if (!$email || !$pass) {
            $error = 'შეიყვანეთ ელ-ფოსტა და პაროლი.';
        } else {
            $stmt = $conn->prepare("SELECT id, name, password_hash FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->bind_result($uid, $uname, $uhash);
            if ($stmt->fetch() && password_verify($pass, $uhash)) {
                $_SESSION['user_id']   = $uid;
                $_SESSION['user_name'] = $uname;
                header('Location: account.php');
                exit;
            } else {
                $error = 'ელ-ფოსტა ან პაროლი არასწორია.';
            }
            $stmt->close();
        }
    }

    /* ── Update profile ── */
    if (isset($_POST['update_profile']) && isset($_SESSION['user_id'])) {
        $name   = trim($_POST['name']   ?? '');
        $phone  = trim($_POST['phone']  ?? '');



        $uid    = (int)$_SESSION['user_id'];

        $stmt = $conn->prepare(
            "UPDATE users SET name=?, phone=? WHERE id=?"
        );
        $stmt->bind_param("ssi", $name, $phone, $uid);
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $success = 'პროფილი განახლდა.';
        } else {
            $error = 'შეცდომა. სცადეთ ხელახლა.';
        }
        $stmt->close();
    }
}

/* ── Fetch logged-in user data ── */
$user   = null;
$orders = [];
if (isset($_SESSION['user_id'])) {
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, name, email, phone FROM users WHERE id=?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    /* fetch last 10 orders if orders table exists */
    $check = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($check && $check->num_rows > 0) {
        $ostmt = $conn->prepare(
            "SELECT id, status, total, created_at FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 10"
        );
        $ostmt->bind_param("i", $uid);
        $ostmt->execute();
        $ores   = $ostmt->get_result();
        $orders = $ores->fetch_all(MYSQLI_ASSOC);
        $ostmt->close();
    }
}

/* cart count for header badge */
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) $cartCount += $item['qty'];
}

$tab = $_GET['tab'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="ka">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Sorini Georgia – ანგარიში</title>

  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.css" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />

  <style>
    body { background: #faf8f5; }

    /* ── page wrapper ── */
    body.sub_page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}
/* ── page wrapper ── */
.account-wrapper {
  flex: 1;
  width: 100%;
  max-width: 960px;
  margin: 120px auto 60px;
  padding: 0 24px;
}

    .page-title {
      font-family: 'Playfair Display', serif;
      font-size: 2rem;
      color: #1a1a1a;
      margin-bottom: 32px;
    }

    /* ── card ── */
    .acc-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      padding: 36px 40px;
      margin-bottom: 32px;
    }

    /* ── tabs (login / register) ── */
    .acc-tabs {
      display: flex;
      gap: 0;
      border-bottom: 2px solid #f0ebe5;
      margin-bottom: 28px;
    }

    .acc-tab {
      padding: 10px 28px;
      cursor: pointer;
      font-weight: 600;
      font-size: .95rem;
      color: #888;
      border-bottom: 2px solid transparent;
      margin-bottom: -2px;
      transition: color .2s, border-color .2s;
    }

    .acc-tab.active {
      color: #69351b;
      border-bottom-color: #69351b;
    }

    /* ── forms ── */
    .acc-form-group {
      margin-bottom: 18px;
    }

    .acc-form-group label {
      display: block;
      font-size: .83rem;
      font-weight: 600;
      color: #555;
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: .4px;
    }

    .acc-form-group input {
      width: 100%;
      border: 1.5px solid #e0d8d0;
      border-radius: 10px;
      padding: 11px 14px;
      font-size: .95rem;
      background: #faf8f5;
      color: #1a1a1a;
      transition: border-color .2s;
      outline: none;
    }

    .acc-form-group input:focus { border-color: #69351b; background: #fff; }

    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    .btn-primary-acc {
      background: #69351b;
      color: #fff;
      border: none;
      border-radius: 50px;
      padding: 13px 40px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s;
      margin-top: 8px;
    }
    .btn-primary-acc:hover { background: #4d2614; }

    .btn-otp-action {
      background: #69351b;
      color: #fff;
      border: none;
      border-radius: 10px;
      padding: 10px 16px;
      font-size: .88rem;
      font-weight: 600;
      cursor: pointer;
      transition: all .2s;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .btn-otp-action:hover { background: #4d2614; }
    .btn-otp-action:disabled { background: #c2b5ab; cursor: not-allowed; opacity: .8; }
    .btn-otp-action.verified { background: #166534; cursor: default; }
    .otp-status-msg {
      margin-top: 6px;
      font-size: .82rem;
      font-weight: 500;
      line-height: 1.3;
    }

    /* ── alerts ── */
    .acc-alert {
      border-radius: 10px;
      padding: 12px 18px;
      margin-bottom: 20px;
      font-size: .9rem;
      font-weight: 500;
    }
    .acc-alert.error   { background: #fde8e8; color: #b91c1c; }
    .acc-alert.success { background: #dcfce7; color: #166534; }

    /* ── dashboard ── */
    .dashboard-header {
      display: flex;
      align-items: center;
      gap: 20px;
      margin-bottom: 32px;
    }

    .avatar {
      width: 64px;
      height: 64px;
      border-radius: 50%;
      background: #69351b;
      color: #fff;
      font-size: 1.8rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .dashboard-header h2 {
      font-family: 'Playfair Display', serif;
      font-size: 1.5rem;
      margin: 0 0 4px;
      color: #1a1a1a;
    }

    .dashboard-header p { margin: 0; color: #888; font-size: .9rem; }

    .btn-logout {
      margin-left: auto;
      background: transparent;
      border: 1.5px solid #ddd;
      color: #888;
      border-radius: 50px;
      padding: 8px 20px;
      font-size: .85rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: border-color .2s, color .2s;
    }
    .btn-logout:hover { border-color: #b91c1c; color: #b91c1c; }

    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem;
      color: #1a1a1a;
      margin-bottom: 20px;
    }

    /* ── orders table ── */
    .orders-table {
      width: 100%;
      border-collapse: collapse;
    }

    .orders-table th {
      text-align: left;
      padding: 10px 14px;
      font-size: .8rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .4px;
      color: #888;
      border-bottom: 2px solid #f0ebe5;
    }

    .orders-table td {
      padding: 14px;
      border-bottom: 1px solid #f5f0eb;
      font-size: .92rem;
      color: #333;
    }

    .orders-table tr:last-child td { border-bottom: none; }

    .badge-status {
      display: inline-block;
      padding: 3px 12px;
      border-radius: 50px;
      font-size: .75rem;
      font-weight: 700;
    }
    .badge-status.pending    { background: #fef3c7; color: #92400e; }
    .badge-status.processing { background: #dbeafe; color: #1e40af; }
    .badge-status.shipped    { background: #ede9fe; color: #6d28d9; }
    .badge-status.delivered  { background: #dcfce7; color: #166534; }
    .badge-status.cancelled  { background: #fee2e2; color: #b91c1c; }

    .empty-orders {
      text-align: center;
      padding: 40px 20px;
      color: #aaa;
    }
    .empty-orders .material-icons { font-size: 48px; display: block; margin-bottom: 10px; color: #ddd; }

    @media (max-width: 600px) {
      .acc-card { padding: 24px 18px; }
      .form-row-2 { grid-template-columns: 1fr; }
      .account-wrapper { margin-top: 90px; }
      .dashboard-header { flex-wrap: wrap; }
      .btn-logout { margin-left: 0; }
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
          data-target="#navbarSupportedContent" aria-expanded="false">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
            <ul class="navbar-nav">
              <li class="nav-item"><a class="nav-link" href="index.php">მთავარი გვერდი</a></li>
              <li class="nav-item"><a class="nav-link" href="about.php">ჩვენს შესახებ</a></li>
              <li class="nav-item"><a class="nav-link" href="catalog.php">კატალოგი</a></li>
              <li class="nav-item"><a class="nav-link" href="contact.php">დაგვიკავშირდით</a></li>
              <li class="nav-item active">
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

<div class="account-wrapper">
  <h1 class="page-title">ანგარიში</h1>

  <?php if ($error): ?>
    <div class="acc-alert error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="acc-alert success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <?php if ($user): /* ══ LOGGED IN ══ */ ?>

    <div class="acc-card">
      <div class="dashboard-header">
        <div class="avatar"><?= mb_strtoupper(mb_substr($user['name'], 0, 1)) ?></div>
        <div>
          <h2><?= htmlspecialchars($user['name']) ?></h2>
          <p><?= htmlspecialchars($user['email']) ?></p>
        </div>
        <a class="btn-logout" href="account.php?action=logout">გამოსვლა</a>
      </div>

      <h3 class="section-title">პროფილის რედაქტირება</h3>
      <form method="POST" action="account.php">
        <div class="form-row-2">
          <div class="acc-form-group">
            <label>სახელი და გვარი</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
          </div>
          <div class="acc-form-group">
            <label>ტელეფონი</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
          </div>
        </div>
        <button type="submit" name="update_profile" class="btn-primary-acc">შენახვა</button>
      </form>
    </div>

    <!-- ── Orders ── -->
    <div class="acc-card">
      <h3 class="section-title">ჩემი შეკვეთები</h3>
      <?php if (empty($orders)): ?>
        <div class="empty-orders">
          <span class="material-icons">receipt_long</span>
          <p>შეკვეთები ჯერ არ გაქვთ.</p>
        </div>
      <?php else: ?>
        <table class="orders-table">
          <thead>
            <tr>
              <th>#</th>
              <th>თარიღი</th>
              <th>სტატუსი</th>
              <th>სულ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
              <td><?= (int)$o['id'] ?></td>
              <td><?= htmlspecialchars(date('d.m.Y', strtotime($o['created_at']))) ?></td>
              <td>
                <span class="badge-status <?= htmlspecialchars($o['status']) ?>">
                  <?= htmlspecialchars($o['status']) ?>
                </span>
              </td>
              <td>₾<?= number_format($o['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  <?php else: /* ══ GUEST — login / register ══ */ ?>

    <div class="acc-card">
      <div class="acc-tabs">
        <div class="acc-tab <?= $tab !== 'register' ? 'active' : '' ?>"
             onclick="switchTab('login')">შესვლა</div>
        <div class="acc-tab <?= $tab === 'register' ? 'active' : '' ?>"
             onclick="switchTab('register')">რეგისტრაცია</div>
      </div>

      <!-- Login form -->
      <div id="tab-login" style="display:<?= $tab !== 'register' ? 'block' : 'none' ?>">
        <form method="POST" action="account.php">
          <div class="acc-form-group">
            <label>ელ-ფოსტა</label>
            <input type="email" name="email" autocomplete="email" required>
          </div>
          <div class="acc-form-group">
            <label>პაროლი</label>
            <input type="password" name="password" autocomplete="current-password" required>
          </div>
          <button type="submit" name="login" class="btn-primary-acc">შესვლა</button>
        </form>
      </div>

      <!-- Register form -->
      <div id="tab-register" style="display:<?= $tab === 'register' ? 'block' : 'none' ?>">
        <form method="POST" action="account.php">
          <div class="form-row-2">
            <div class="acc-form-group">
              <label>სახელი *</label>
              <input type="text" name="name" required>
            </div>
            <div class="acc-form-group">
              <label>ტელეფონი</label>
              <div style="display: flex; gap: 8px;">
                <input type="tel" name="phone" id="phone_input" placeholder="5XXXXXXXX" required>
                <button type="button" id="btn-otp" class="btn-otp-action" onclick="handleOtpFlow()">კოდის გაგზავნა</button>
              </div>
              <div id="otp-input-wrap" style="display: none; margin-top: 10px;">
                <label style="font-size: .78rem; color: #666; margin-bottom: 4px;">SMS კოდი</label>
                <input type="text" name="otp_code" id="otp_code_input" placeholder="6-ნიშნა კოდი" maxlength="6" autocomplete="one-time-code" style="letter-spacing: 3px; font-weight: 600;">
              </div>
              <div id="otp-status" class="otp-status-msg"></div>
              <input type="hidden" name="phone_verified" id="phone_verified" value="0">
            </div>
          </div>
          <div class="acc-form-group">
            <label>ელ-ფოსტა *</label>
            <input type="email" name="email" autocomplete="email" required>
          </div>
          <div class="form-row-2">
            <div class="acc-form-group">
              <label>პაროლი * (მინ. 6 სიმბ.)</label>
              <input type="password" name="password" autocomplete="new-password" required>
            </div>
            <div class="acc-form-group">
              <label>პაროლის დადასტურება *</label>
              <input type="password" name="confirm_pass" autocomplete="new-password" required>
            </div>
          </div>
          <button type="submit" name="register" class="btn-primary-acc">რეგისტრაცია</button>
        </form>
      </div>
    </div>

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
function switchTab(name) {
  document.getElementById('tab-login').style.display    = name === 'login'    ? 'block' : 'none';
  document.getElementById('tab-register').style.display = name === 'register' ? 'block' : 'none';
  document.querySelectorAll('.acc-tab').forEach(function(t, i) {
    t.classList.toggle('active', (i === 0 && name === 'login') || (i === 1 && name === 'register'));
  });
}

function getErrorMessage(data, fallback) {
  if (!data) return fallback;
  let msg = '';
  if (typeof data.error === 'string') msg = data.error;
  else if (data.error && typeof data.error.message === 'string') msg = data.error.message;
  else if (typeof data.message === 'string') msg = data.message;

  if (msg) {
    if (msg.includes('FREE tier can only send')) {
      return 'უფასო ტარიფით კოდი იგზავნება მხოლოდ Verify.ge-ზე რეგისტრირებულ ნომერზე';
    }
    if (msg.includes('Invalid OTP')) {
      return 'არასწორი SMS კოდი. სცადეთ ხელახლა.';
    }
    if (msg.includes('OTP request not found')) {
      return 'მოთხოვნა ვერ მოიძებნა ან ვადა გაუვიდა.';
    }
    return msg;
  }
  return fallback;
}

let currentRequestId = '';
let otpState = 'idle'; // 'idle' | 'sent' | 'verified'

function formatGeorgianPhone(raw) {
  let p = raw.replace(/[^\d+]/g, '');
  if (p.startsWith('+995')) return p;
  if (p.startsWith('995')) return '+' + p;
  if (p.startsWith('5') && p.length === 9) return '+995' + p;
  if (p.length === 9) return '+995' + p;
  return p;
}

// When phone number is changed after sending, reset OTP state
const phoneEl = document.getElementById('phone_input');
if (phoneEl) {
  phoneEl.addEventListener('input', function() {
    if (otpState === 'sent') {
      otpState = 'idle';
      currentRequestId = '';
      const btn = document.getElementById('btn-otp');
      btn.textContent = 'კოდის გაგზავნა';
      btn.disabled = false;
      document.getElementById('otp-input-wrap').style.display = 'none';
      const statusEl = document.getElementById('otp-status');
      statusEl.textContent = '';
    }
  });
}

// When user writes the OTP code, ensure button text says "დადასტურება"
const otpInputEl = document.getElementById('otp_code_input');
if (otpInputEl) {
  otpInputEl.addEventListener('input', function() {
    if (otpState === 'sent') {
      const btn = document.getElementById('btn-otp');
      btn.textContent = 'დადასტურება';
    }
  });
  otpInputEl.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      handleOtpFlow();
    }
  });
}

async function handleOtpFlow() {
  const phoneInput = document.getElementById('phone_input');
  const otpWrap = document.getElementById('otp-input-wrap');
  const otpCodeInput = document.getElementById('otp_code_input');
  const otpBtn = document.getElementById('btn-otp');
  const statusEl = document.getElementById('otp-status');

  if (otpState === 'verified') return;

  if (otpState === 'idle') {
    let phone = phoneInput.value.trim();
    if (!phone) {
      statusEl.style.color = '#dc2626';
      statusEl.textContent = 'გთხოვთ შეიყვანოთ ტელეფონის ნომერი';
      phoneInput.focus();
      return;
    }

    phone = formatGeorgianPhone(phone);
    phoneInput.value = phone;

    otpBtn.disabled = true;
    otpBtn.textContent = 'იგზავნება...';
    statusEl.style.color = '#666';
    statusEl.textContent = 'კოდი იგზავნება...';

    try {
      const response = await fetch('account.php?action=otp_send', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ phoneNumber: phone })
      });
      const data = await response.json();

      if (response.ok && (data.success || data.data?.requestId || data.requestId)) {
        currentRequestId = data.data?.requestId || data.requestId;
        otpState = 'sent';
        otpWrap.style.display = 'block';
        otpBtn.disabled = false;
        otpBtn.textContent = 'დადასტურება';
        statusEl.style.color = '#16a34a';
        statusEl.textContent = 'SMS კოდი გაგზავნილია. შეიყვანეთ კოდი.';
        otpCodeInput.focus();
      } else {
        otpBtn.disabled = false;
        otpBtn.textContent = 'კოდის გაგზავნა';
        statusEl.style.color = '#dc2626';
        statusEl.textContent = getErrorMessage(data, 'კოდის გაგზავნა ვერ მოხერხდა');
      }
    } catch (err) {
      otpBtn.disabled = false;
      otpBtn.textContent = 'კოდის გაგზავნა';
      statusEl.style.color = '#dc2626';
      statusEl.textContent = 'სერვერთან კავშირის შეცდომა';
    }
  } else if (otpState === 'sent') {
    const code = otpCodeInput.value.trim();
    if (!code) {
      statusEl.style.color = '#dc2626';
      statusEl.textContent = 'შეიყვანეთ მიღებული SMS კოდი';
      otpCodeInput.focus();
      return;
    }

    otpBtn.disabled = true;
    otpBtn.textContent = 'მოწმდება...';
    statusEl.style.color = '#666';
    statusEl.textContent = 'კოდი მოწმდება...';

    try {
      const response = await fetch('account.php?action=otp_verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          requestId: currentRequestId,
          code: code,
          otpCode: code
        })
      });
      const data = await response.json();

      if (response.ok && (data.success === true || data.data?.verified === true)) {
        otpState = 'verified';
        otpBtn.disabled = true;
        otpBtn.textContent = 'დადასტურებულია ✓';
        otpBtn.classList.add('verified');
        phoneInput.readOnly = true;
        otpCodeInput.readOnly = true;
        document.getElementById('phone_verified').value = '1';
        statusEl.style.color = '#16a34a';
        statusEl.textContent = 'ტელეფონის ნომერი წარმატებით დადასტურდა!';
      } else {
        otpBtn.disabled = false;
        otpBtn.textContent = 'დადასტურება';
        statusEl.style.color = '#dc2626';
        statusEl.textContent = getErrorMessage(data, 'არასწორი ან ვადაგასული კოდი');
      }
    } catch (err) {
      otpBtn.disabled = false;
      otpBtn.textContent = 'დადასტურება';
      statusEl.style.color = '#dc2626';
      statusEl.textContent = 'სერვერთან კავშირის შეცდომა';
    }
  }
}
</script>
</body>
</html>
