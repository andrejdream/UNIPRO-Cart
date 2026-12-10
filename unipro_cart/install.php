<?php
if (!defined('DATALIFEENGINE')) die('Hacking attempt!');

// 1. Basket table: one row per item, guest=session_id, member=user_id.
$db->query("CREATE TABLE IF NOT EXISTS `" . PREFIX . "_unipro_cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL DEFAULT '',
  `user_id` int(11) NOT NULL DEFAULT '0',
  `news_id` int(11) NOT NULL DEFAULT '0',
  `title` varchar(255) NOT NULL DEFAULT '',
  `articul` varchar(64) NOT NULL DEFAULT '',
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `qty` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `session_id` (`session_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 2. Orders table: one row per placed order.
$db->query("CREATE TABLE IF NOT EXISTS `" . PREFIX . "_unipro_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(32) NOT NULL DEFAULT 'new',
  `name` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(64) NOT NULL DEFAULT '',
  `address` text NOT NULL,
  `comment` text NOT NULL,
  `items` text NOT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `status` (`status`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 3. Admin settings (edited in DLE admin, stored in engine/data/).
$plugin_settings = array(
    'admin_email' => array(
        'title'       => 'E-mail для заказов',
        'description' => 'На этот адрес уходит письмо о новом заказе',
        'value'       => 'zakaz@unipro.ru',
        'controltype' => 'text',
    ),
    'tg_token' => array(
        'title'       => 'Telegram Bot Token',
        'description' => 'Токен от @BotFather. Пусто = Telegram отключён',
        'value'       => '',
        'controltype' => 'password',
    ),
    'tg_chat_id' => array(
        'title'       => 'Telegram Chat ID',
        'description' => 'Чат/группа или личный чат (у @userinfobot). Пусто = не отправлять',
        'value'       => '',
        'controltype' => 'text',
    ),
    'order_min_sum' => array(
        'title'       => 'Минимальная сумма заказа, руб',
        'description' => '0 - без ограничения',
        'value'       => '0',
        'controltype' => 'number',
    ),
);

if (function_exists('register_plugin_settings')) {
    register_plugin_settings('unipro_cart', $plugin_settings);
}

echo 'UNIPRO Cart installed. Tables ' . PREFIX . '_unipro_cart, ' . PREFIX . '_unipro_orders created. Settings: Plugins -> UNIPRO Cart.';