<?php
if (!defined('DATALIFEENGINE')) die('Hacking attempt!');
header('Content-Type: application/json; charset=utf-8');

$cart = new UniproCart();
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $cart->add(
            (int)$_POST['news_id'],
            $_POST['title'] ?? '',
            $_POST['articul'] ?? '',
            (float)$_POST['price'],
            (int)$_POST['qty']
        );
        echo json_encode(['ok' => true, 'count' => $cart->count(), 'total' => $cart->total()]);
        break;

    case 'qty':
        $cart->changeQty((int)$_POST['cart_id'], (int)$_POST['qty']);
        echo json_encode(['ok' => true, 'count' => $cart->count(), 'total' => $cart->total()]);
        break;

    case 'remove':
        $cart->remove((int)$_POST['cart_id']);
        echo json_encode(['ok' => true, 'count' => $cart->count(), 'total' => $cart->total()]);
        break;

    case 'cart':
        $items = $cart->getItems();
        $html = '';
        foreach ($items as $i) {
            $html .= '<div class="cart-item" data-id="' . (int)$i['id'] . '">'
                   . '<span class="ci-name">' . htmlspecialchars($i['title']) . '</span>'
                   . '<span class="ci-art">арт. ' . htmlspecialchars($i['articul']) . '</span>'
                   . '<span class="ci-price">' . number_format($i['price'], 0, '', ' ') . ' руб x ' . (int)$i['qty'] . '</span>'
                   . '<button class="ci-qty" data-action="qty" data-cart-id="' . (int)$i['id'] . '" data-qty="' . ((int)$i['qty'] - 1) . '">−</button>'
                   . '<button class="ci-qty" data-action="qty" data-cart-id="' . (int)$i['id'] . '" data-qty="' . ((int)$i['qty'] + 1) . '">+</button>'
                   . '<button class="ci-remove" data-action="remove" data-cart-id="' . (int)$i['id'] . '">×</button>'
                   . '</div>';
        }
        echo json_encode(['ok' => true, 'html' => $html, 'count' => $cart->count(), 'total' => $cart->total()]);
        break;

    default:
        echo json_encode(['ok' => false, 'error' => 'unknown action']);
}