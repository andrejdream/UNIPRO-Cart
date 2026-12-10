<?php
if (!defined('DATALIFEENGINE') || !$user_group[$member_id['user_group']]['admin_edit']) die('Hacking attempt!');

$cart = new UniproCart();
$status = $_GET['status'] ?? 'all';
$action = $_POST['action'] ?? '';

if ($action === 'setstatus' && isset($_POST['order_id'], $_POST['status'])) {
    $notify = !empty($_POST['notify']);
    $cart->setOrderStatus((int)$_POST['order_id'], $_POST['status'], $notify);
    echo '<div class="alert alert-success">Статус обновлён' . ($notify ? ', письмо отправлено' : '') . '.</div>';
}

$orders = $cart->getOrders($status);
?>
<div class="unipro-admin">
    <h2>Заказы UNIPRO</h2>
    <div class="unipro-admin__tabs">
        <a href="?mod=unipro_cart&amp;status=all"<?php if ($status === 'all') echo ' class="active"'; ?>>Все</a>
        <a href="?mod=unipro_cart&amp;status=new"<?php if ($status === 'new') echo ' class="active"'; ?>>Новые</a>
        <a href="?mod=unipro_cart&amp;status=processing"<?php if ($status === 'processing') echo ' class="active"'; ?>>В обработке</a>
        <a href="?mod=unipro_cart&amp;status=done"<?php if ($status === 'done') echo ' class="active"'; ?>>Исполненные</a>
    </div>
    <?php if (empty($orders)): ?>
        <p>Заказов нет.</p>
    <?php else: ?>
        <table class="unipro-admin__table">
            <thead>
                <tr><th>№</th><th>Дата</th><th>Имя</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?php echo (int)$o['id']; ?></td>
                    <td><?php echo htmlspecialchars($o['created']); ?></td>
                    <td><?php echo htmlspecialchars($o['name']); ?></td>
                    <td><?php echo htmlspecialchars($o['phone']); ?></td>
                    <td><?php echo number_format($o['total'], 0, '', ' '); ?> руб</td>
                    <td><?php echo htmlspecialchars($o['status']); ?></td>
                    <td>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="action" value="setstatus">
                            <input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
                            <select name="status">
                                <option value="new">Новый</option>
                                <option value="processing">В обработке</option>
                                <option value="done">Исполнен</option>
                            </select>
                            <label><input type="checkbox" name="notify" value="1"> письмо</label>
                            <button type="submit">ОК</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>