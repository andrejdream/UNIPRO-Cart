<?php
if (!defined('DATALIFEENGINE')) die('Hacking attempt!');

class UniproCart {
    private $db;
    private $session_id;
    private $user_id;

    public function __construct() {
        global $db, $member_id;
        $this->db = $db;
        $this->session_id = session_id();
        if (empty($this->session_id)) {
            $this->session_id = md5($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT'] . time());
        }
        $this->user_id = (int)($member_id['user_id'] ?? 0);
    }

    // Settings: admin value (engine/data/) > config.php > hard default.
    // Empty admin value counts as a real value (so "Telegram off" sticks).
    private function setting($key) {
        global $config;
        $fromConfig = $config->get('unipro_' . $key);
        if ($fromConfig !== null && $fromConfig !== '') return $fromConfig;
        $file = __DIR__ . '/config.php';
        if (is_file($file)) {
            $c = include $file;
            if (isset($c[$key])) return $c[$key];
        }
        $defaults = ['admin_email' => '', 'tg_token' => '', 'tg_chat_id' => '', 'order_min_sum' => 0];
        return $defaults[$key] ?? null;
    }

    public function adminEmail()  { return $this->setting('admin_email'); }
    public function tgToken()     { return $this->setting('tg_token'); }
    public function tgChatId()    { return $this->setting('tg_chat_id'); }
    public function minOrderSum() { return (float)$this->setting('order_min_sum'); }

    // Basket lines for the current visitor.
    public function getItems() {
        $where = $this->user_id > 0
            ? "user_id = {$this->user_id}"
            : "session_id = '" . $this->db->safesql($this->session_id) . "'";
        $rows = [];
        $this->db->query("SELECT * FROM " . PREFIX . "_unipro_cart WHERE {$where} ORDER BY id ASC");
        while ($r = $this->db->get_row()) $rows[] = $r;
        $this->db->free();
        return $rows;
    }

    public function total() {
        $sum = 0;
        foreach ($this->getItems() as $i) $sum += $i['price'] * $i['qty'];
        return $sum;
    }

    public function count() {
        $c = 0;
        foreach ($this->getItems() as $i) $c += $i['qty'];
        return $c;
    }

    // Add or increment. $qty is clamped to 1..1000.
    public function add($news_id, $title, $articul, $price, $qty = 1) {
        $news_id = (int)$news_id;
        $qty = max(1, min(1000, (int)$qty));
        $price = (float)$price;
        $title = $this->db->safesql(mb_substr($title, 0, 255));
        $articul = $this->db->safesql(mb_substr($articul, 0, 64));
        $where = $this->user_id > 0
            ? "user_id = {$this->user_id} AND news_id = {$news_id}"
            : "session_id = '" . $this->db->safesql($this->session_id) . "' AND news_id = {$news_id}";
        $this->db->query("SELECT id, qty FROM " . PREFIX . "_unipro_cart WHERE {$where} LIMIT 1");
        if ($row = $this->db->get_row()) {
            $newQty = min(1000, $row['qty'] + $qty);
            $this->db->query("UPDATE " . PREFIX . "_unipro_cart SET qty = {$newQty} WHERE id = " . (int)$row['id']);
        } else {
            $this->db->query("INSERT INTO " . PREFIX . "_unipro_cart (session_id, user_id, news_id, title, articul, price, qty)
                VALUES ('" . $this->db->safesql($this->session_id) . "', {$this->user_id}, {$news_id}, '{$title}', '{$articul}', {$price}, {$qty})");
        }
        $this->db->free();
        return true;
    }

    // Change line quantity; 0 removes the line.
    public function changeQty($cartId, $qty) {
        $cartId = (int)$cartId;
        $qty = max(0, min(1000, (int)$qty));
        if ($qty === 0) return $this->remove($cartId);
        $this->db->query("UPDATE " . PREFIX . "_unipro_cart SET qty = {$qty} WHERE id = {$cartId}");
        return true;
    }

    public function remove($cartId) {
        $this->db->query("DELETE FROM " . PREFIX . "_unipro_cart WHERE id = " . (int)$cartId);
        return true;
    }

    // Empty the basket after an order is placed.
    public function clear() {
        $where = $this->user_id > 0
            ? "user_id = {$this->user_id}"
            : "session_id = '" . $this->db->safesql($this->session_id) . "'";
        $this->db->query("DELETE FROM " . PREFIX . "_unipro_cart WHERE {$where}");
    }

    // Orders for the admin page: $status = 'all' | 'new' | 'processing' | 'done'.
    public function getOrders($status = 'all', $limit = 50) {
        $where = '';
        $allowed = ['new', 'processing', 'done'];
        if ($status !== 'all' && in_array($status, $allowed, true)) {
            $where = "WHERE status = '" . $this->db->safesql($status) . "'";
        }
        $rows = [];
        $this->db->query("SELECT * FROM " . PREFIX . "_unipro_orders {$where} ORDER BY id DESC LIMIT " . (int)$limit);
        while ($r = $this->db->get_row()) $rows[] = $r;
        $this->db->free();
        return $rows;
    }

    // Change order status; $notify=true re-sends the manager e-mail.
    public function setOrderStatus($orderId, $status, $notify = false) {
        $orderId = (int)$orderId;
        $allowed = ['new', 'processing', 'done'];
        if (!in_array($status, $allowed, true)) return false;
        $this->db->query("UPDATE " . PREFIX . "_unipro_orders SET status = '" . $this->db->safesql($status) . "' WHERE id = {$orderId}");
        if ($notify && $orderRow = $this->db->super_query("SELECT * FROM " . PREFIX . "_unipro_orders WHERE id = {$orderId} LIMIT 1")) {
            $subj = 'Заказ UNIPRO #' . $orderId . ' - статус: ' . $status;
            $body = "Статус заказа #{$orderId} изменён на: {$status}\nИмя: {$orderRow['name']}\nТелефон: {$orderRow['phone']}\nИтого: " . number_format($orderRow['total'], 0, '', ' ') . " руб";
            @mail($this->adminEmail(), $subj, $body, "From: {$this->adminEmail()}\r\nContent-Type: text/plain; charset=utf-8");
        }
        return true;
    }
}