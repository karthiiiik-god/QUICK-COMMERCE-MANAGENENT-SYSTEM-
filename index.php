<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once ROOT . '/includes/view.php';
$page = 'dashboard';
$title = 'Dashboard';
$counts = [
    ['Total Customers', one('SELECT COUNT(*) AS n FROM customer')['n'], 'people'],
    ['Total Products', one('SELECT COUNT(*) AS n FROM product')['n'], 'box'],
    ['Total Orders', one('SELECT COUNT(*) AS n FROM orders')['n'], 'receipt'],
    ['Total Stores', one('SELECT COUNT(*) AS n FROM store')['n'], 'store']
];
$recent = rows('SELECT o.order_id, c.customer_name, s.store_name, o.total_amount, o.order_status FROM orders o JOIN customer c ON c.customer_id=o.customer_id JOIN store s ON s.store_id=o.store_id ORDER BY o.order_id DESC LIMIT 6');
$low = rows('SELECT p.product_name, s.store_name, i.quantity, i.reorder_level FROM inventory i JOIN product p ON p.product_id=i.product_id JOIN store s ON s.store_id=i.store_id WHERE i.quantity < i.reorder_level ORDER BY i.quantity, p.product_name');
require ROOT . '/includes/header.php';
?>
<p class="intro">An overview of your quick commerce operations.</p>
<div class="stat-grid">
    <?php foreach ($counts as [$label,$count,$symbol]): ?>
    <section class="stat-card">
        <div class="stat-icon"><?= icon($symbol) ?></div>
        <span class="stat-label"><?= h($label) ?></span>
        <strong><?= h($count) ?></strong>
    </section>
    <?php endforeach; ?>
</div>
<section class="panel">
    <div class="panel-heading"><div><h2>Recent orders</h2><p>Latest orders across all stores</p></div>
    <a class="button secondary-button" href="<?= h(page_link('orders')) ?>">View orders</a></div>
    <?php data_table($recent, ['order_id'=>'Order','customer_name'=>'Customer','store_name'=>'Store','total_amount'=>'Total','order_status'=>'Status']); ?>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Low stock</h2><p>Products below their store's stock threshold</p></div>
    <a class="button secondary-button" href="<?= h(page_link('inventory')) ?>">View inventory</a></div>
    <?php data_table($low, ['product_name'=>'Product','store_name'=>'Store','quantity'=>'Stock','reorder_level'=>'Threshold']); ?>
</section>
<?php require ROOT . '/includes/footer.php'; ?>
