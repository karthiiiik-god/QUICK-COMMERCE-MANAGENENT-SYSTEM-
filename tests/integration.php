<?php
// Run only against a disposable database whose name ends in _test.
if (PHP_SAPI !== 'cli' || getenv('QC_TEST_CONFIRM') !== '1' ||
    !str_ends_with(getenv('QC_DB_NAME') ?: '', '_test')) {
    exit("Use a disposable _test database and set QC_TEST_CONFIRM=1.\n");
}
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/modules.php';
require __DIR__ . '/../includes/orders.php';
require __DIR__ . '/../includes/queries.php';

function verify($condition, $label) {
    if (!$condition) throw new RuntimeException('FAILED: ' . $label);
    echo "PASS: $label\n";
}
function add_test_record($module, $data) {
    global $modules, $db;
    $definition = $modules[$module];
    save_record($definition, null, read_fields($definition['fields'], $data));
    $id = $db->insert_id;
    verify((bool) one("SELECT * FROM {$definition['table']} WHERE {$definition['id']}=?", [$id]), "$module insert and select");
    return $id;
}
function edit_test_record($module, $id, $data) {
    global $modules;
    $definition = $modules[$module];
    save_record($definition, $id, read_fields($definition['fields'], $data));
    $record = one("SELECT * FROM {$definition['table']} WHERE {$definition['id']}=?", [$id]);
    foreach ($data as $key => $value) verify((string) $record[$key] === (string) $value, "$module update $key");
}
function remove_test_record($module, $id) {
    global $modules;
    $definition = $modules[$module];
    run("DELETE FROM {$definition['table']} WHERE {$definition['id']}=?", [$id]);
    verify(!one("SELECT * FROM {$definition['table']} WHERE {$definition['id']}=?", [$id]), "$module delete");
}
try {
    foreach (['customer'=>4,'product'=>5,'orders'=>4,'store'=>3] as $table => $expected) {
        verify((int) one("SELECT COUNT(*) AS n FROM $table")['n'] === $expected, "dashboard $table count");
    }
    for ($n = 1; $n <= 10; $n++) {
        $result = execute_demo_query($n);
        verify(count($result['rows']) > 0, "SQL query $n output");
        if ($n === 7) verify(array_column($result['rows'], 'order_status') === ['Pending','Confirmed','Delivered'], 'status grouping order');
    }
    verify((int) one('SELECT reorder_level FROM inventory WHERE inventory_id=1')['reorder_level'] === 5, 'UPDATE demo rolled back');
    verify((bool) one('SELECT * FROM inventory WHERE inventory_id=10'), 'DELETE demo rolled back');

    $customer = add_test_record('customers', ['customer_name'=>'Test Customer','email'=>'test@example.com','phone'=>'9000000010']);
    edit_test_record('customers', $customer, ['customer_name'=>'Updated Customer','email'=>'test@example.com','phone'=>'9000000010']);
    $store = add_test_record('stores', ['store_name'=>'Test Store','location'=>'Test Location']);
    edit_test_record('stores', $store, ['store_name'=>'Updated Store','location'=>'Test Location']);
    $p1 = add_test_record('products', ['product_name'=>'Test A','category'=>'Test','price'=>'12.50']);
    $p2 = add_test_record('products', ['product_name'=>'Test B','category'=>'Test','price'=>'7.00']);
    edit_test_record('products', $p1, ['product_name'=>'Updated A','category'=>'Test','price'=>'12.50']);
    $i1 = add_test_record('inventory', ['store_id'=>$store,'product_id'=>$p1,'quantity'=>20,'reorder_level'=>5]);
    $i2 = add_test_record('inventory', ['store_id'=>$store,'product_id'=>$p2,'quantity'=>20,'reorder_level'=>5]);
    edit_test_record('inventory', $i1, ['store_id'=>$store,'product_id'=>$p1,'quantity'=>21,'reorder_level'=>5]);
    $partner = add_test_record('delivery_partners', ['partner_name'=>'Test Partner','phone'=>'9000000011','availability'=>'Available']);
    edit_test_record('delivery_partners', $partner, ['partner_name'=>'Updated Partner','phone'=>'9000000011','availability'=>'Available']);
    $input = ['customer_id'=>$customer,'store_id'=>$store,'order_date'=>'2026-01-15','order_status'=>'Pending',
        'items'=>[['product_id'=>$p1,'quantity'=>2],['product_id'=>$p2,'quantity'=>3]]];
    $order = save_order(null, $input);
    verify(one('SELECT total_amount FROM orders WHERE order_id=?', [$order])['total_amount'] === '46.00', 'multi-product order total');
    verify((int) one('SELECT quantity FROM inventory WHERE inventory_id=?', [$i1])['quantity'] === 19, 'order deducts stock');
    try {
        check_inventory_identity($i1);
        throw new RuntimeException('Used inventory was accepted for deletion.');
    } catch (RuntimeException $e) {
        verify(str_contains($e->getMessage(), 'used by an order'), 'inventory identity protected while used');
    }
    $input['items'][0]['quantity'] = 3;
    save_order($order, $input);
    verify(one('SELECT total_amount FROM orders WHERE order_id=?', [$order])['total_amount'] === '58.50', 'order update total');
    $item = one('SELECT * FROM order_item WHERE order_id=? AND product_id=?', [$order,$p2]);
    delete_item($item['order_item_id']);
    verify(!one('SELECT * FROM order_item WHERE order_item_id=?', [$item['order_item_id']]), 'order item delete');
    save_item(null, ['order_id'=>$order,'product_id'=>$p2,'quantity'=>3,'unit_price'=>'7.00']);
    $item = one('SELECT * FROM order_item WHERE order_id=? AND product_id=?', [$order,$p2]);
    save_item($item['order_item_id'], ['order_id'=>$order,'product_id'=>$p2,'quantity'=>4,'unit_price'=>'7.00']);
    verify(one('SELECT total_amount FROM orders WHERE order_id=?', [$order])['total_amount'] === '65.50', 'order item insert and update total');
    check_delivery_partner(['order_id'=>$order,'partner_id'=>$partner], null);
    try {
        check_delivery_partner(['order_id'=>$order,'partner_id'=>3], null);
        throw new RuntimeException('Unavailable partner was accepted.');
    } catch (RuntimeException $e) {
        verify(str_contains($e->getMessage(), 'available delivery partner'), 'unavailable partner rejected');
    }
    $delivery = add_test_record('delivery', ['order_id'=>$order,'partner_id'=>$partner,'assigned_at'=>'2026-01-15','delivery_status'=>'Assigned']);
    edit_test_record('delivery', $delivery, ['order_id'=>$order,'partner_id'=>$partner,'assigned_at'=>'2026-01-15','delivery_status'=>'In Transit']);
    remove_test_record('delivery', $delivery);
    $delivery = add_test_record('delivery', ['order_id'=>$order,'partner_id'=>$partner,'assigned_at'=>'2026-01-15','delivery_status'=>'Assigned']);
    try {
        run('DELETE FROM customer WHERE customer_id=?', [$customer]);
        throw new RuntimeException('Foreign key did not prevent deletion.');
    } catch (mysqli_sql_exception $e) { verify($e->getCode() === 1451, 'foreign key prevents referenced customer deletion'); }
    $bad = $input;
    $bad['items'][0]['quantity'] = 999;
    try {
        save_order($order, $bad);
        throw new RuntimeException('Insufficient stock was accepted.');
    } catch (RuntimeException $e) {
        verify(str_contains($e->getMessage(), 'insufficient stock'), 'insufficient stock rejected');
    }
    verify(one('SELECT total_amount FROM orders WHERE order_id=?', [$order])['total_amount'] === '65.50', 'failed order update rolled back');
    delete_order($order);
    verify(!one('SELECT * FROM orders WHERE order_id=?', [$order]), 'order delete');
    verify(!one('SELECT * FROM delivery WHERE delivery_id=?', [$delivery]), 'delivery cascades on order deletion');
    verify((int) one('SELECT quantity FROM inventory WHERE inventory_id=?', [$i1])['quantity'] === 21, 'order deletion restores stock');
    remove_test_record('inventory', $i1);
    remove_test_record('inventory', $i2);
    remove_test_record('products', $p1);
    remove_test_record('products', $p2);
    remove_test_record('delivery_partners', $partner);
    remove_test_record('stores', $store);
    remove_test_record('customers', $customer);
    echo "All integration tests passed.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
