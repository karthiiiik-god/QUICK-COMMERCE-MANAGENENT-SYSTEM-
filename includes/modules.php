<?php
// Each module describes its table, form fields and the columns shown in its list.
function field($label, $type = 'text', $extra = []) {
    return array_merge(['label' => $label, 'type' => $type], $extra);
}
function reference($label, $sql, $value, $text) {
    return field($label, 'select', ['sql' => $sql, 'value' => $value, 'text' => $text]);
}
function choices($label, $options) {
    return field($label, 'choice', ['options' => $options]);
}
$customerRef = reference('Customer', 'SELECT customer_id, customer_name FROM customer ORDER BY customer_name', 'customer_id', 'customer_name');
$storeRef = reference('Store', 'SELECT store_id, store_name FROM store ORDER BY store_name', 'store_id', 'store_name');
$productRef = reference('Product', 'SELECT product_id, product_name FROM product ORDER BY product_name', 'product_id', 'product_name');
$orderRef = reference('Order', 'SELECT order_id, order_id AS label FROM orders ORDER BY order_id DESC', 'order_id', 'label');
$partnerRef = reference('Delivery partner', 'SELECT partner_id, partner_name FROM delivery_partner ORDER BY partner_name', 'partner_id', 'partner_name');
$modules = [
    'customers' => [
        'title' => 'Customers', 'singular' => 'customer', 'table' => 'customer', 'id' => 'customer_id',
        'fields' => ['customer_name' => field('Name','text',['max'=>100]), 'email' => field('Email', 'email'), 'phone' => field('Phone','text',['max'=>20])],
        'list' => 'SELECT * FROM customer ORDER BY customer_id DESC',
        'columns' => ['customer_id'=>'ID','customer_name'=>'Name','email'=>'Email','phone'=>'Phone']
    ],
    'stores' => [
        'title'=>'Stores','singular'=>'store','table'=>'store','id'=>'store_id',
        'fields'=>['store_name'=>field('Store name','text',['max'=>100]),'location'=>field('Location')],
        'list'=>'SELECT * FROM store ORDER BY store_id DESC',
        'columns'=>['store_id'=>'ID','store_name'=>'Store','location'=>'Location']
    ],
    'products' => [
        'title'=>'Products','singular'=>'product','table'=>'product','id'=>'product_id',
        'fields'=>['product_name'=>field('Product name','text',['max'=>100]),'category'=>field('Category','text',['max'=>80]),'price'=>field('Price','decimal')],
        'list'=>'SELECT * FROM product ORDER BY product_id DESC',
        'columns'=>['product_id'=>'ID','product_name'=>'Product','category'=>'Category','price'=>'Price']
    ],
    'inventory' => [
        'title'=>'Inventory','singular'=>'inventory record','table'=>'inventory','id'=>'inventory_id',
        'fields'=>['store_id'=>$storeRef,'product_id'=>$productRef,'quantity'=>field('Stock quantity','number'), 'reorder_level'=>field('Low stock threshold','number')],
        'list'=>'SELECT i.*, s.store_name, p.product_name FROM inventory i JOIN store s ON s.store_id=i.store_id JOIN product p ON p.product_id=i.product_id ORDER BY s.store_name, p.product_name',
        'columns'=>['inventory_id'=>'ID','store_name'=>'Store','product_name'=>'Product','quantity'=>'Stock','reorder_level'=>'Low stock threshold']
    ],
    'order_items' => [
        'title'=>'Order Items','singular'=>'order item','table'=>'order_item','id'=>'order_item_id',
        'fields'=>['order_id'=>$orderRef,'product_id'=>$productRef,'quantity'=>field('Quantity','positive'),'unit_price'=>field('Unit price','decimal')],
        'list'=>'SELECT i.*, p.product_name FROM order_item i JOIN product p ON p.product_id=i.product_id ORDER BY i.order_id DESC, i.order_item_id',
        'columns'=>['order_item_id'=>'ID','order_id'=>'Order','product_name'=>'Product','quantity'=>'Quantity','unit_price'=>'Unit price']
    ],
    'delivery' => [
        'title'=>'Delivery','singular'=>'delivery','table'=>'delivery','id'=>'delivery_id',
        'fields'=>['order_id'=>$orderRef,'partner_id'=>$partnerRef,'assigned_at'=>field('Assignment date','date'),
            'delivery_status'=>choices('Status',['Assigned','In Transit','Delivered'])],
        'list'=>'SELECT d.*, p.partner_name FROM delivery d JOIN delivery_partner p ON p.partner_id=d.partner_id ORDER BY d.delivery_id DESC',
        'columns'=>['delivery_id'=>'ID','order_id'=>'Order','partner_name'=>'Partner','assigned_at'=>'Assigned','delivery_status'=>'Status']
    ],
    'delivery_partners' => [
        'title'=>'Delivery Partners','singular'=>'delivery partner','table'=>'delivery_partner','id'=>'partner_id',
        'fields'=>['partner_name'=>field('Name','text',['max'=>100]),'phone'=>field('Phone','text',['max'=>20]),'availability'=>choices('Availability',['Available','Unavailable'])],
        'list'=>"SELECT p.*, (SELECT COUNT(*) FROM delivery d WHERE d.partner_id=p.partner_id AND d.delivery_status <> 'Delivered') AS active_deliveries FROM delivery_partner p ORDER BY p.partner_id",
        'columns'=>['partner_id'=>'ID','partner_name'=>'Name','phone'=>'Phone','availability'=>'Availability','active_deliveries'=>'Active deliveries']
    ]
];

function read_fields($fields, $input) {
    $data = [];
    foreach ($fields as $name => $definition) {
        $value = $input[$name] ?? '';
        if (!is_scalar($value)) throw new RuntimeException('Invalid form value.');
        $value = trim((string) $value);
        if ($value === '') throw new RuntimeException($definition['label'] . ' is required.');
        $type = $definition['type'];
        if ($type === 'select') $value = positive_id($value);
        if ($type === 'number' || $type === 'positive') {
            if (!ctype_digit($value) || (int) $value > 1000000 || ($type === 'positive' && (int) $value < 1)) {
                throw new RuntimeException($definition['label'] . ' must be a valid whole number.');
            }
            $value = (int) $value;
        }
        if ($type === 'decimal' && (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) || (float) $value <= 0)) {
            throw new RuntimeException($definition['label'] . ' must be a positive amount with up to two decimals.');
        }
        if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
        if ($type === 'date' && !valid_date($value)) throw new RuntimeException('Enter a valid date.');
        if ($type === 'choice' && !in_array($value, $definition['options'], true)) throw new RuntimeException('Choose a valid option.');
        if (strlen($value) > ($definition['max'] ?? 150)) throw new RuntimeException($definition['label'] . ' is too long.');
        $data[$name] = $value;
    }
    return $data;
}
// Table and column names come only from the module definitions above.
function save_record($module, $id, $data) {
    $names = array_keys($data);
    if ($id) {
        $set = implode(', ', array_map(fn($name) => "$name=?", $names));
        run("UPDATE {$module['table']} SET $set WHERE {$module['id']}=?", [...array_values($data), $id]);
    } else {
        $columns = implode(', ', $names);
        $marks = implode(', ', array_fill(0, count($names), '?'));
        run("INSERT INTO {$module['table']} ($columns) VALUES ($marks)", array_values($data));
    }
}
function check_delivery_partner($data, $id) {
    $partner = one('SELECT availability FROM delivery_partner WHERE partner_id=?', [$data['partner_id']]);
    $current = $id ? one('SELECT partner_id, order_id FROM delivery WHERE delivery_id=?', [$id]) : null;
    $sameAssignment = $current && $current['partner_id'] == $data['partner_id'] && $current['order_id'] == $data['order_id'];
    if (!$partner || ($partner['availability'] !== 'Available' && !$sameAssignment)) {
        throw new RuntimeException('Choose an available delivery partner.');
    }
}
// Orders return stock to their original store/product row when changed or deleted.
function check_inventory_identity($id, $newData = null) {
    $current = one('SELECT store_id, product_id FROM inventory WHERE inventory_id=?', [$id]);
    if (!$current) throw new RuntimeException('Inventory record not found.');
    if ($newData && $current['store_id'] == $newData['store_id'] && $current['product_id'] == $newData['product_id']) return;
    $used = one('SELECT oi.order_item_id FROM order_item oi JOIN orders o ON o.order_id=oi.order_id WHERE o.store_id=? AND oi.product_id=? LIMIT 1',
        [$current['store_id'], $current['product_id']]);
    if ($used) throw new RuntimeException('This stock record is used by an order. Keep its store and product, or remove the related order items first.');
}
