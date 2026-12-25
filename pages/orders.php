<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once ROOT . '/includes/view.php';
require_once ROOT . '/includes/order_view.php';
$page = 'orders';
$title = 'Orders';
$error = null;
$formMode = null;
$recordId = null;
$values = [];
$lines = [['product_id'=>'','quantity'=>1]];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = !empty($_POST['id']) ? positive_id($_POST['id']) : null;
        if (($_POST['action'] ?? '') === 'delete') {
            if (!$id) throw new RuntimeException('Choose an order to delete.');
            delete_order($id);
            flash('Order deleted and stock returned.');
        } elseif (($_POST['action'] ?? '') === 'save') {
            save_order($id, $_POST);
            flash($id ? 'Order updated.' : 'Order created.');
        } else throw new RuntimeException('Choose a valid action.');
        redirect_to('pages/orders.php');
    } catch (Throwable $e) {
        $error = problem_message($e);
        if (($_POST['action'] ?? '') === 'save') {
            $formMode = 'save';
            $recordId = $_POST['id'] ?? null;
            $values = $_POST;
            $lines = is_array($_POST['items'] ?? null) ? array_filter($_POST['items'], 'is_array') : [];
        }
    }
} elseif (isset($_GET['edit']) || isset($_GET['delete'])) {
    try {
        $recordId = positive_id($_GET['edit'] ?? $_GET['delete']);
        $values = one('SELECT * FROM orders WHERE order_id=?', [$recordId]);
        if (!$values) throw new RuntimeException('Order not found.');
        $formMode = isset($_GET['delete']) ? 'delete' : 'save';
        $lines = rows('SELECT product_id, quantity, unit_price FROM order_item WHERE order_id=? ORDER BY order_item_id', [$recordId]);
    } catch (Throwable $e) { $error = problem_message($e); }
} elseif (isset($_GET['new'])) {
    $formMode = 'save';
    $values = ['order_date'=>date('Y-m-d'),'order_status'=>'Pending'];
}
$records = rows('SELECT o.*, c.customer_name, s.store_name FROM orders o JOIN customer c ON c.customer_id=o.customer_id JOIN store s ON s.store_id=o.store_id ORDER BY o.order_id DESC');
$customers = rows('SELECT customer_id, customer_name FROM customer ORDER BY customer_name');
$stores = rows('SELECT store_id, store_name FROM store ORDER BY store_name');
$products = rows('SELECT product_id, product_name, price FROM product ORDER BY product_name');
$oldPrices = [];
if ($recordId && $formMode === 'save') {
    foreach (rows('SELECT product_id, unit_price FROM order_item WHERE order_id=?', [$recordId]) as $item) $oldPrices[$item['product_id']] = $item['unit_price'];
}
foreach ($products as &$product) $product['display_price'] = $oldPrices[$product['product_id']] ?? $product['price'];
unset($product);
require ROOT . '/includes/header.php';
?>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($formMode === 'delete'): ?>
    <?php confirmation('orders', 'order', $recordId); ?>
<?php elseif ($formMode === 'save'): ?>
<section class="panel form-panel">
    <h2><?= $recordId ? 'Edit order' : 'Create order' ?></h2>
    <p>Choose a store and products. Saving adjusts the store's stock and calculates the total.</p>
    <form method="post" id="order-form">
        <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($recordId ?? '') ?>">
        <div class="form-grid">
        <label class="form-field"><span>Customer</span><select name="customer_id" required><option value="">Choose a customer</option>
        <?php foreach ($customers as $c): ?><option value="<?= h($c['customer_id']) ?>" <?= ($values['customer_id'] ?? '') == $c['customer_id'] ? 'selected' : '' ?>><?= h($c['customer_name']) ?></option><?php endforeach; ?>
        </select></label>
        <label class="form-field"><span>Store</span><select name="store_id" required><option value="">Choose a store</option>
        <?php foreach ($stores as $s): ?><option value="<?= h($s['store_id']) ?>" <?= ($values['store_id'] ?? '') == $s['store_id'] ? 'selected' : '' ?>><?= h($s['store_name']) ?></option><?php endforeach; ?>
        </select></label>
        <?php render_fields(['order_date'=>field('Order date','date'),'order_status'=>choices('Status',['Pending','Confirmed','Delivered'])], $values); ?>
        </div>
        <h3>Products</h3>
        <div id="order-lines"><?php foreach (array_values($lines) as $index => $line) order_line($index, $line, $products); ?></div>
        <template id="line-template"><?php order_line('__INDEX__', [], $products); ?></template>
        <button class="button secondary-button" id="add-line" type="button">+ Add product</button>
        <div class="order-total">Estimated total <strong id="order-total">0.00</strong></div>
        <div class="form-actions"><button class="button" type="submit">Save order</button><a class="button secondary-button" href="<?= h(page_link('orders')) ?>">Cancel</a></div>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <div class="panel-heading"><div><h2>Order records</h2><p><?= count($records) ?> orders in the database</p></div>
    <a class="button" href="<?= h(page_link('orders','new=1')) ?>">+ Create order</a></div>
    <?php data_table($records, ['order_id'=>'ID','customer_name'=>'Customer','store_name'=>'Store','order_date'=>'Date','total_amount'=>'Total','order_status'=>'Status'], 'orders', 'order_id'); ?>
</section>
<?php require ROOT . '/includes/footer.php'; ?>
