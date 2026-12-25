<?php
$navigation = [
    'dashboard'=>['Dashboard','index.php','dashboard'],
    'customers'=>['Customers','pages/customers.php','people'],
    'stores'=>['Stores','pages/stores.php','store'],
    'products'=>['Products','pages/products.php','box'],
    'inventory'=>['Inventory','pages/inventory.php','layers'],
    'orders'=>['Orders','pages/orders.php','receipt'],
    'order_items'=>['Order Items','pages/order_items.php','list'],
    'delivery'=>['Delivery','pages/delivery.php','truck'],
    'delivery_partners'=>['Delivery Partners','pages/delivery_partners.php','person'],
    'queries'=>['SQL Queries','pages/queries.php','database']
];
function icon($name) {
    $paths = [
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'people'=>'<circle cx="9" cy="8" r="3"/><path d="M2 20v-2a7 7 0 0 1 14 0v2M16 5a3 3 0 0 1 0 6m2 3a6 6 0 0 1 4 6"/>',
        'store'=>'<path d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>',
        'box'=>'<path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 5 9-5M12 12v9"/>',
        'layers'=>'<path d="M3 8l9-5 9 5-9 5zM3 12l9 5 9-5M3 16l9 5 9-5"/>',
        'receipt'=>'<path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h8"/>',
        'list'=>'<path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/>',
        'truck'=>'<path d="M2 5h13v12H2zM15 9h4l3 4v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'person'=>'<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'database'=>'<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 4 18 4 18 0V5M3 12c0 4 18 4 18 0"/>'
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
?>
<aside class="sidebar">
    <a class="brand" href="<?= h(BASE) ?>/index.php"><span class="brand-mark">Q</span><span>QuickCommerce<small>Management system</small></span></a>
    <div class="nav-label">WORKSPACE</div>
    <nav aria-label="Main navigation">
    <?php foreach ($navigation as $key => [$label,$path,$symbol]): ?>
        <?php if ($key === 'queries'): ?><div class="nav-label secondary">DATABASE</div><?php endif; ?>
        <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="<?= h(BASE . '/' . $path) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><?= icon($symbol) ?><span><?= h($label) ?></span></a>
    <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot"><span class="foot-dot"></span> Academic project</div>
</aside>
