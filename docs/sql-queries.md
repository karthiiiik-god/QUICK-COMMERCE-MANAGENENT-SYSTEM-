# Ten SQL queries

Expected output below uses the imported sample data. The SQL Queries page runs these same statements. Queries 9 and 10 run in a transaction that is rolled back.

## 1. All customers

```sql
SELECT * FROM customer ORDER BY customer_id;
```

| customer_id | customer_name | email | phone |
| --- | --- | --- | --- |
| 1 | Asha Sharma | asha@example.com | 9000000001 |
| 2 | Rohan Mehta | rohan@example.com | 9000000002 |
| 3 | Neha Rao | neha@example.com | 9000000003 |
| 4 | Arjun Patel | arjun@example.com | 9000000004 |

## 2. Low stock

```sql
SELECT inventory_id, store_id, product_id, quantity
FROM inventory WHERE quantity < reorder_level ORDER BY inventory_id;
```

| inventory_id | store_id | product_id | quantity |
| --- | --- | --- | --- |
| 2 | 1 | 2 | 4 |
| 5 | 1 | 5 | 3 |
| 9 | 3 | 4 | 2 |

## 3. Products by price

```sql
SELECT product_name, price FROM product ORDER BY price DESC;
```

| product_name | price |
| --- | --- |
| Rice | 120.00 |
| Apples | 90.00 |
| Eggs | 75.00 |
| Milk | 60.00 |
| Bread | 40.00 |

## 4. Orders and customers

```sql
SELECT o.order_id, c.customer_name FROM orders o
INNER JOIN customer c ON o.customer_id = c.customer_id ORDER BY o.order_id;
```

| order_id | customer_name |
| --- | --- |
| 1 | Asha Sharma |
| 2 | Rohan Mehta |
| 3 | Neha Rao |
| 4 | Asha Sharma |

## 5. Central store stock

```sql
SELECT p.product_name, i.quantity FROM product p
INNER JOIN inventory i ON p.product_id = i.product_id
WHERE i.store_id = 1 ORDER BY p.product_id;
```

| product_name | quantity |
| --- | --- |
| Milk | 30 |
| Bread | 4 |
| Rice | 20 |
| Eggs | 12 |
| Apples | 3 |

## 6. Customer count

```sql
SELECT COUNT(*) AS total_customers FROM customer;
```

| total_customers |
| --- |
| 4 |

## 7. Orders by status

```sql
SELECT order_status, COUNT(*) AS total FROM orders
GROUP BY order_status ORDER BY order_status;
```

| order_status | total |
| --- | --- |
| Pending | 1 |
| Confirmed | 1 |
| Delivered | 2 |

MySQL sorts ENUM values by their declared position.

## 8. Products priced at least 90

```sql
SELECT product_name, price FROM product WHERE price >= 90 ORDER BY product_id;
```

| product_name | price |
| --- | --- |
| Rice | 120.00 |
| Apples | 90.00 |

## 9. Update a stock threshold

```sql
UPDATE inventory SET reorder_level = 10 WHERE inventory_id = 1;
```

Expected output after a fresh import

| affected_rows | result |
| --- | --- |
| 1 | Rolled back |

## 10. Delete a stock record

```sql
DELETE FROM inventory WHERE inventory_id = 10;
```

Expected output after a fresh import

| affected_rows | result |
| --- | --- |
| 1 | Rolled back |

The last two examples leave the sample data unchanged. Results can differ after records are edited.
