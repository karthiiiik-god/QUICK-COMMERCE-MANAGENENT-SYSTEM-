<?php
// Store money as decimal values in MySQL and calculate totals in integer cents in PHP.
function cents($amount) {
    $parts = explode('.', (string) $amount);
    return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
}
function decimal_amount($cents) {
    return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}
function lock_order($id) {
    $order = one('SELECT * FROM orders WHERE order_id=? FOR UPDATE', [$id]);
    if (!$order) throw new RuntimeException('Order not found.');
    return $order;
}
// Lock the store/product stock row while changing it.
function change_stock($store, $product, $change) {
    $stock = one('SELECT inventory_id, quantity FROM inventory WHERE store_id=? AND product_id=? FOR UPDATE', [$store, $product]);
    if (!$stock) throw new RuntimeException('This product has no inventory record at the selected store.');
    $quantity = (int) $stock['quantity'] + $change;
    if ($quantity < 0) throw new RuntimeException('There is insufficient stock for one of the selected products.');
    if ($quantity > 1000000) throw new RuntimeException('Stock exceeds the supported quantity.');
    run('UPDATE inventory SET quantity=? WHERE inventory_id=?', [$quantity, $stock['inventory_id']]);
}
function refresh_total($id) {
    $total = one('SELECT COALESCE(SUM(quantity * unit_price), 0) AS amount FROM order_item WHERE order_id=?', [$id]);
    if (cents($total['amount']) > 999999999999) throw new RuntimeException('Order total is too large.');
    run('UPDATE orders SET total_amount=? WHERE order_id=?', [$total['amount'], $id]);
}
function save_order($id, $input) {
    $customer = positive_id($input['customer_id'] ?? '');
    $store = positive_id($input['store_id'] ?? '');
    $date = $input['order_date'] ?? '';
    $status = $input['order_status'] ?? '';
    if (!is_string($date) || !valid_date($date)) throw new RuntimeException('Enter a valid order date.');
    if (!in_array($status, ['Pending','Confirmed','Delivered'], true)) throw new RuntimeException('Choose a valid order status.');
    $submitted = $input['items'] ?? [];
    if (!is_array($submitted) || count($submitted) < 1 || count($submitted) > 100) {
        throw new RuntimeException('Add between one and 100 products.');
    }
    $lines = [];
    foreach ($submitted as $line) {
        if (!is_array($line)) throw new RuntimeException('Invalid order item.');
        $product = positive_id($line['product_id'] ?? '');
        $quantity = positive_id($line['quantity'] ?? '');
        if ($quantity > 1000000) throw new RuntimeException('Quantity is too large.');
        if (isset($lines[$product])) throw new RuntimeException('Choose each product only once per order.');
        $lines[$product] = $quantity;
    }
    return transaction(function () use ($id, $customer, $store, $date, $status, $lines) {
        $old = [];
        if ($id) {
            $order = lock_order($id);
            foreach (rows('SELECT * FROM order_item WHERE order_id=?', [$id]) as $item) {
                $old[$item['product_id']] = $item;
                change_stock($order['store_id'], $item['product_id'], (int) $item['quantity']);
            }
            run('UPDATE orders SET customer_id=?, store_id=?, order_date=?, order_status=? WHERE order_id=?',
                [$customer, $store, $date, $status, $id]);
        } else {
            $statement = run('INSERT INTO orders (customer_id,store_id,order_date,total_amount,order_status) VALUES (?,?,?,0,?)',
                [$customer, $store, $date, $status]);
            $id = $statement->insert_id;
        }
        foreach ($old as $product => $item) {
            if (!isset($lines[$product])) run('DELETE FROM order_item WHERE order_item_id=?', [$item['order_item_id']]);
        }
        foreach ($lines as $product => $quantity) {
            $record = one('SELECT price FROM product WHERE product_id=?', [$product]);
            if (!$record) throw new RuntimeException('A selected product no longer exists.');
            // Keep the original price when an existing order is edited.
            $price = $old[$product]['unit_price'] ?? $record['price'];
            change_stock($store, $product, -$quantity);
            if (isset($old[$product])) {
                run('UPDATE order_item SET quantity=? WHERE order_item_id=?', [$quantity, $old[$product]['order_item_id']]);
            } else {
                run('INSERT INTO order_item (order_id,product_id,quantity,unit_price) VALUES (?,?,?,?)', [$id, $product, $quantity, $price]);
            }
        }
        refresh_total($id);
        return $id;
    });
}
function delete_order($id) {
    transaction(function () use ($id) {
        $order = lock_order($id);
        foreach (rows('SELECT product_id, quantity FROM order_item WHERE order_id=?', [$id]) as $item) {
            change_stock($order['store_id'], $item['product_id'], (int) $item['quantity']);
        }
        // The foreign keys also remove this order's items and delivery.
        run('DELETE FROM orders WHERE order_id=?', [$id]);
    });
}
// The separate item module uses the same stock and total rules as the order form.
function save_item($id, $data) {
    transaction(function () use ($id, $data) {
        $old = $id ? one('SELECT * FROM order_item WHERE order_item_id=? FOR UPDATE', [$id]) : null;
        if ($id && !$old) throw new RuntimeException('Order item not found.');
        $ids = array_unique([$data['order_id'], $old['order_id'] ?? $data['order_id']]);
        sort($ids);
        $orders = [];
        foreach ($ids as $orderId) $orders[$orderId] = lock_order($orderId);
        if ($old) change_stock($orders[$old['order_id']]['store_id'], $old['product_id'], (int) $old['quantity']);
        change_stock($orders[$data['order_id']]['store_id'], $data['product_id'], -(int) $data['quantity']);
        if ($id) {
            run('UPDATE order_item SET order_id=?,product_id=?,quantity=?,unit_price=? WHERE order_item_id=?',
                [$data['order_id'],$data['product_id'],$data['quantity'],$data['unit_price'],$id]);
        } else {
            run('INSERT INTO order_item (order_id,product_id,quantity,unit_price) VALUES (?,?,?,?)',
                [$data['order_id'],$data['product_id'],$data['quantity'],$data['unit_price']]);
        }
        foreach ($ids as $orderId) refresh_total($orderId);
    });
}
function delete_item($id) {
    transaction(function () use ($id) {
        $item = one('SELECT * FROM order_item WHERE order_item_id=? FOR UPDATE', [$id]);
        if (!$item) throw new RuntimeException('Order item not found.');
        $order = lock_order($item['order_id']);
        change_stock($order['store_id'], $item['product_id'], (int) $item['quantity']);
        run('DELETE FROM order_item WHERE order_item_id=?', [$id]);
        refresh_total($item['order_id']);
    });
}
