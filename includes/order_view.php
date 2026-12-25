<?php
function order_line($index, $line, $products) {
    ?>
    <div class="order-line">
        <label class="form-field"><span>Product</span>
            <select name="items[<?= h($index) ?>][product_id]" required class="line-product">
                <option value="">Choose a product</option>
                <?php foreach ($products as $product): ?>
                <option value="<?= h($product['product_id']) ?>" data-price="<?= h($product['display_price']) ?>" <?= (string) ($line['product_id'] ?? '') === (string) $product['product_id'] ? 'selected' : '' ?>><?= h($product['product_name']) ?> · <?= h(money($product['display_price'])) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="form-field"><span>Quantity</span><input class="line-quantity" type="number" min="1" max="1000000" step="1" name="items[<?= h($index) ?>][quantity]" value="<?= h($line['quantity'] ?? 1) ?>" required></label>
        <button class="button secondary-button remove-line" type="button">Remove</button>
    </div>
    <?php
}
