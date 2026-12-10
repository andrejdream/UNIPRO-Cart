<?php
if (!defined('DATALIFEENGINE')) die('Hacking attempt!');

$cart = new UniproCart();
$adminEmail = $cart->adminEmail();
$tgToken    = $cart->tgToken();
$tgChatId   = $cart->tgChatId();
$minSum     = $cart->minOrderSum();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_submit'])) {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    $errors = [];
    if (mb_strlen($name) < 2)  $errors[] = 'Укажите имя (минимум 2 символа)';
    if (!preg_match('/^\+?[0-9\s\-()]{7,}$/', $phone)) $errors[] = 'Укажите корректный телефон';
    if (mb_strlen($address) < 5) $errors[] = 'Укажите адрес доставки (минимум 5 символов)';
    $items = $cart->getItems();
    if (empty($items)) $errors[] = 'Корзина пуста';
    $total = $cart->total();
    if ($minSum > 0 && $total < $minSum) {
        $errors[] = 'Минимальная сумма заказа — ' . number_format($minSum, 0, '', ' ') . ' руб';
    }

    if (empty($errors)) {
        // 1. E-mail to manager (skipped if admin_email is empty).
        $subj = 'Новый заказ UNIPRO #' . date('Ymd') . '-' . rand(100, 999);
        $body  = "Новый заказ с сайта UNIPRO\n\n";
        $body .= "Имя: {$name}\nТелефон: {$phone}\nАдрес: {$address}\nКомментарий: {$comment}\n\n";
        $body .= "Состав заказа:\n";
        foreach ($items as $i) {
            $body .= " - {$i['title']} (арт. {$i['articul']}) x {$i['qty']} = " . number_format($i['price'] * $i['qty'], 0, '', ' ') . " руб\n";
        }
        $body .= "\nИтого: " . number_format($total, 0, '', ' ') . " руб\n";
        if ($adminEmail !== '') {
            @mail($adminEmail, $subj, $body, "From: {$adminEmail}\r\nContent-Type: text/plain; charset=utf-8");
        }

        // 2. Telegram notification (only if token and chat id are filled).
        if ($tgToken !== '' && $tgChatId !== '') {
            $tg = "🛒 *Новый заказ UNIPRO*\n";
            $tg .= "Имя: {$name}\nТелефон: {$phone}\nАдрес: {$address}\n";
            foreach ($items as $i) {
                $tg .= "• {$i['title']} x {$i['qty']} — " . number_format($i['price'] * $i['qty'], 0, '', ' ') . " руб\n";
            }
            $tg .= "\nИтого: " . number_format($total, 0, '', ' ') . " руб";
            $url = 'https://api.telegram.org/bot' . urlencode($tgToken) . '/sendMessage';
            $data = http_build_query(['chat_id' => $tgChatId, 'text' => $tg, 'parse_mode' => 'Markdown']);
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $data]]);
            @file_get_contents($url, false, $ctx);
        }

        // 3. Write order to DB (for admin page + history).
        global $db;
        $db->query("INSERT INTO " . PREFIX . "_unipro_orders (name, phone, address, comment, items, total)
            VALUES (
                '" . $db->safesql($name) . "',
                '" . $db->safesql($phone) . "',
                '" . $db->safesql($address) . "',
                '" . $db->safesql($comment) . "',
                '" . $db->safesql(json_encode($items, JSON_UNESCAPED_UNICODE)) . "',
                {$total}
            )");

        // 4. Empty the basket, show confirmation.
        $cart->clear();
        echo '<div class="order-ok">Заказ оформлен. Мы свяжемся с вами по телефону.</div>';
    } else {
        foreach ($errors as $e) echo '<div class="order-err">' . htmlspecialchars($e) . '</div>';
    }
}

include __DIR__ . '/templates/order_form.tpl';