<form class="unipro-order" method="post" action="/index.php?do=order">
    <div class="unipro-order__field">
        <label>ФИО *</label>
        <input type="text" name="name" required minlength="2" placeholder="Иванов Иван Иванович">
    </div>
    <div class="unipro-order__field">
        <label>Телефон *</label>
        <input type="tel" name="phone" required placeholder="+7 900 000-00-00">
    </div>
    <div class="unipro-order__field">
        <label>Адрес доставки *</label>
        <textarea name="address" required minlength="5" placeholder="Город, улица, дом, квартира"></textarea>
    </div>
    <div class="unipro-order__field">
        <label>Комментарий</label>
        <textarea name="comment" placeholder="Время доставки, подъезд, код домофона"></textarea>
    </div>
    <div class="unipro-order__total">
        Итого: <span id="js-order-total">0 руб</span>
    </div>
    <button type="submit" name="order_submit" class="btn btn--primary">Оформить заказ</button>
</form>