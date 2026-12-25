<?php
// The SQL is fixed here. The browser sends only the query number.
$queries = [
    1 => ['All customers', 'SELECT * FROM customer ORDER BY customer_id'],
    2 => ['Low stock', 'SELECT inventory_id, store_id, product_id, quantity FROM inventory WHERE quantity < reorder_level ORDER BY inventory_id'],
    3 => ['Products by price', 'SELECT product_name, price FROM product ORDER BY price DESC'],
    4 => ['Orders and customers', 'SELECT o.order_id, c.customer_name FROM orders o INNER JOIN customer c ON o.customer_id = c.customer_id ORDER BY o.order_id'],
    5 => ['Central store stock', 'SELECT p.product_name, i.quantity FROM product p INNER JOIN inventory i ON p.product_id = i.product_id WHERE i.store_id = 1 ORDER BY p.product_id'],
    6 => ['Customer count', 'SELECT COUNT(*) AS total_customers FROM customer'],
    7 => ['Orders by status', 'SELECT order_status, COUNT(*) AS total FROM orders GROUP BY order_status ORDER BY order_status'],
    8 => ['Products priced at least 90', 'SELECT product_name, price FROM product WHERE price >= 90 ORDER BY product_id'],
    9 => ['Update a stock threshold', 'UPDATE inventory SET reorder_level = 10 WHERE inventory_id = 1'],
    10 => ['Delete a stock record', 'DELETE FROM inventory WHERE inventory_id = 10']
];
function execute_demo_query($number) {
    global $queries, $db;
    if (!isset($queries[$number])) throw new RuntimeException('Choose a valid query.');
    if ($number < 9) {
        $result = run($queries[$number][1])->get_result();
        return ['columns' => array_map(fn($f) => $f->name, $result->fetch_fields()), 'rows' => $result->fetch_all(MYSQLI_ASSOC)];
    }
    // Demonstrate real changes inside a transaction and always roll them back.
    $db->begin_transaction();
    try {
        $statement = run($queries[$number][1]);
        return ['columns' => ['affected_rows', 'result'], 'rows' => [
            ['affected_rows' => $statement->affected_rows, 'result' => 'Rolled back']
        ]];
    } finally {
        $db->rollback();
    }
}
