<?php

/* ── Raw Gmail SMTP sender ─────────────────────────────────────────────────
 *  Requires SMTP_USER and SMTP_PASS defined in db.php.
 *  SMTP_PASS must be a Gmail App Password (not your login password).
 *  Generate one at: Google Account → Security → 2-Step Verification → App passwords
 * ──────────────────────────────────────────────────────────────────────── */
function smtpSend(string $to, string $subject, string $htmlBody, string $replyTo = ''): bool
{
  $host = 'smtp.gmail.com';
  $port = 587;
  $user = SMTP_USER;
  $pass = SMTP_PASS;

  $socket = fsockopen("tcp://{$host}", $port, $errno, $errstr, 15);
  if (!$socket)
    return false;

  stream_set_timeout($socket, 15);

  $read = function () use ($socket): string {
    $out = '';
    while ($line = fgets($socket, 512)) {
      $out .= $line;
      if (isset($line[3]) && $line[3] === ' ')
        break;
    }
    return $out;
  };

  $send = static function (string $cmd) use ($socket): void {
    fwrite($socket, $cmd . "\r\n");
  };

  $read();                        // 220 greeting
  $send("EHLO localhost");
  $read();
  $send("STARTTLS");
  $read();

  stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

  $send("EHLO localhost");
  $read();
  $send("AUTH LOGIN");
  $read();
  $send(base64_encode($user));
  $read();
  $send(base64_encode($pass));
  $authResp = $read();

  if (strpos($authResp, '235') === false) {
    fclose($socket);
    return false;
  }

  $send("MAIL FROM:<{$user}>");
  $read();
  $send("RCPT TO:<{$to}>");
  $read();
  $send("DATA");
  $read();                        // 354

  $enc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
  $replyHdr = $replyTo ? "Reply-To: {$replyTo}\r\n" : '';

  $message = "From: Sorini Georgia <{$user}>\r\n"
    . "To: {$to}\r\n"
    . "Subject: {$enc}\r\n"
    . "MIME-Version: 1.0\r\n"
    . "Content-Type: text/html; charset=UTF-8\r\n"
    . $replyHdr
    . "\r\n"
    . str_replace("\r\n.", "\r\n..", $htmlBody); // dot-stuffing

  fwrite($socket, $message . "\r\n.\r\n");
  $read();                        // 250

  $send("QUIT");
  fclose($socket);
  return true;
}

/* ── Order notification email ──────────────────────────────────────────── */
function sendOrderNotification(int $orderId, mysqli $conn): void
{
  if (!defined('ADMIN_EMAIL') || !ADMIN_EMAIL)
    return;



  $stmt = $conn->prepare(
    "SELECT o.id, o.total, o.created_at, o.notes,
                o.ship_name, o.ship_phone, o.ship_street, o.ship_city, o.ship_zip, o.delivery_type,
                u.name AS u_name, u.email AS u_email, u.phone AS u_phone
         FROM orders o
         JOIN users u ON u.id = o.user_id
         WHERE o.id = ?"
  );
  $stmt->bind_param("i", $orderId);
  $stmt->execute();
  $order = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$order)
    return;

  $iStmt = $conn->prepare(
    "SELECT product_name, qty, unit_price FROM order_items WHERE order_id = ?"
  );
  $iStmt->bind_param("i", $orderId);
  $iStmt->execute();
  $items = $iStmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $iStmt->close();

  $name = htmlspecialchars($order['ship_name'] ?: $order['u_name'], ENT_QUOTES);
  $phone = htmlspecialchars($order['ship_phone'] ?: $order['u_phone'], ENT_QUOTES);
  $email = htmlspecialchars($order['u_email'], ENT_QUOTES);
  $street = htmlspecialchars($order['ship_street'], ENT_QUOTES);
  $city = htmlspecialchars($order['ship_city'], ENT_QUOTES);
  $zip = htmlspecialchars($order['ship_zip'], ENT_QUOTES);
  $notes = htmlspecialchars($order['notes'] ?? '', ENT_QUOTES);
  $deliveryLabel = $order['delivery_type'] === 'pickup' ? 'თავად წაღება' : 'მიტანა';
  $addressBlock = $order['delivery_type'] === 'pickup'
    ? '<p style="margin:0 0 24px;font-size:14px;color:#444;">თვითგატანა: პეკინის გამზირი 25</p>'
    : "<p style=\"margin:0 0 24px;font-size:14px;color:#444;\"><strong>მისამართი:</strong> {$street}, {$city} {$zip}</p>";
  $total = number_format((float) $order['total'], 2);
  $date = $order['created_at'];
  $oid = (int) $order['id'];

  $itemRows = '';
  foreach ($items as $it) {
    $sub = number_format($it['qty'] * $it['unit_price'], 2);
    $pn = htmlspecialchars($it['product_name'], ENT_QUOTES);
    $up = number_format((float) $it['unit_price'], 2);
    $itemRows .= "
        <tr>
          <td style='padding:10px 14px;border-bottom:1px solid #f0ebe5;font-size:14px;color:#1a1a1a;'>{$pn}</td>
          <td style='padding:10px 14px;border-bottom:1px solid #f0ebe5;font-size:14px;text-align:center;color:#555;'>{$it['qty']}</td>
          <td style='padding:10px 14px;border-bottom:1px solid #f0ebe5;font-size:14px;text-align:right;color:#555;'>&#x20BE;{$up}</td>
          <td style='padding:10px 14px;border-bottom:1px solid #f0ebe5;font-size:14px;text-align:right;font-weight:700;color:#69351b;'>&#x20BE;{$sub}</td>
        </tr>";
  }

  $notesBlock = $notes
    ? "<p style='margin:16px 0 0;font-size:14px;color:#555;'><strong>შენიშვნა:</strong> {$notes}</p>"
    : '';

  $body = <<<HTML
<!DOCTYPE html>
<html lang="ka">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#faf8f5;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf8f5;padding:40px 0;">
    <tr><td align="center">
      <table width="600" cellpadding="0" cellspacing="0"
             style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);max-width:600px;">

        <tr>
          <td style="background:#69351b;padding:28px 32px;">
            <h1 style="margin:0;color:#fff;font-size:22px;">Sorini Georgia</h1>
            <p style="margin:6px 0 0;color:#f0dec7;font-size:14px;">ახალი შეკვეთა #{$oid}</p>
          </td>
        </tr>

        <tr><td style="padding:28px 32px;">

          <h2 style="margin:0 0 14px;font-size:14px;color:#69351b;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #f0ebe5;padding-bottom:10px;">მყიდველის ინფო</h2>
          <p style="margin:0 0 6px;font-size:14px;color:#444;"><strong>სახელი:</strong> {$name}</p>
          <p style="margin:0 0 6px;font-size:14px;color:#444;"><strong>ელ-ფოსტა:</strong> {$email}</p>
          <p style="margin:0 0 6px;font-size:14px;color:#444;"><strong>ტელეფონი:</strong> {$phone}</p>
          <p style="margin:0 0 6px;font-size:14px;color:#444;"><strong>მიღების მეთოდი:</strong> {$deliveryLabel}</p>
          {$addressBlock}

          <h2 style="margin:0 0 12px;font-size:14px;color:#69351b;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #f0ebe5;padding-bottom:10px;">შეკვეთილი პროდუქტები</h2>
          <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
            <thead>
              <tr style="background:#f8f4f0;">
                <th style="padding:10px 14px;text-align:left;font-size:12px;color:#888;font-weight:700;text-transform:uppercase;">პროდუქტი</th>
                <th style="padding:10px 14px;text-align:center;font-size:12px;color:#888;font-weight:700;text-transform:uppercase;">რაოდ.</th>
                <th style="padding:10px 14px;text-align:right;font-size:12px;color:#888;font-weight:700;text-transform:uppercase;">ფასი</th>
                <th style="padding:10px 14px;text-align:right;font-size:12px;color:#888;font-weight:700;text-transform:uppercase;">ჯამი</th>
              </tr>
            </thead>
            <tbody>{$itemRows}</tbody>
          </table>

          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding:16px 14px;text-align:right;">
                <span style="font-size:20px;font-weight:700;color:#69351b;">სულ: &#x20BE;{$total}</span>
              </td>
            </tr>
          </table>

          {$notesBlock}

          <p style="margin:24px 0 0;font-size:12px;color:#bbb;border-top:1px solid #f0ebe5;padding-top:14px;">შეკვეთის თარიღი: {$date}</p>

        </td></tr>

        <tr>
          <td style="background:#f8f4f0;padding:16px 32px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#aaa;">Sorini Georgia &middot; Pekini Avenue 25 &middot; +995 592 78 00 66</p>
          </td>
        </tr>

      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

  smtpSend(
    ADMIN_EMAIL,
    "ახალი შეკვეთა #{$oid} – Sorini Georgia",
    $body,
    $order['u_email']
  );



  $apiToken = "9162335488:AAEe9g2aUuqE68_BBfE77otARspb9jjOnXI";
  $data = [
    'chat_id' => '8060745002',
    'text' => "ახალი შეკვეთა! ID:{$oid}"
  ];

  $url = "https://api.telegram.org/bot$apiToken/sendMessage?" . http_build_query($data);
  $response = file_get_contents($url);

  if ($response === FALSE) {
    echo "Failed to send message.";
  } else {
    echo "Sent!";
  }

}
