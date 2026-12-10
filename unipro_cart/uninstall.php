<?php
if (!defined('DATALIFEENGINE')) die('Hacking attempt!');

// 1. Drop plugin tables.
$db->query("DROP TABLE IF EXISTS `" . PREFIX . "_unipro_cart`");
$db->query("DROP TABLE IF EXISTS `" . PREFIX . "_unipro_orders`");

// 2. Remove plugin settings from DLE config and plugins_settings.
$db->query("DELETE FROM " . PREFIX . "_config WHERE name LIKE 'unipro_%'");
$db->query("DELETE FROM " . PREFIX . "_plugins_settings WHERE plugin = 'unipro_cart'");

echo 'UNIPRO Cart removed. Tables and settings cleared.';