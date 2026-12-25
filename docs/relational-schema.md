# Relational schema

All primary keys are individual auto-increment `INT` columns. All fields are required. The SQL import is the authoritative definition of types and constraints.

| Relation | Attributes |
| --- | --- |
| CUSTOMER | **customer_id** PK, customer_name VARCHAR(100), email VARCHAR(150) UNIQUE, phone VARCHAR(20) |
| STORE | **store_id** PK, store_name VARCHAR(100), location VARCHAR(150) |
| PRODUCT | **product_id** PK, product_name VARCHAR(100), category VARCHAR(80), price DECIMAL(10,2) |
| INVENTORY | **inventory_id** PK, store_id INT FK, product_id INT FK, quantity INT, reorder_level INT |
| ORDERS | **order_id** PK, customer_id INT FK, store_id INT FK, order_date DATE, total_amount DECIMAL(12,2), order_status ENUM |
| ORDER_ITEM | **order_item_id** PK, order_id INT FK, product_id INT FK, quantity INT, unit_price DECIMAL(10,2) |
| DELIVERY | **delivery_id** PK, order_id INT FK UNIQUE, partner_id INT FK, assigned_at DATE, delivery_status ENUM |
| DELIVERY_PARTNER | **partner_id** PK, partner_name VARCHAR(100), phone VARCHAR(20), availability ENUM |

## Foreign keys

| Parent | Child | Cardinality |
| --- | --- | --- |
| CUSTOMER.customer_id | ORDERS.customer_id | 1:N |
| STORE.store_id | ORDERS.store_id | 1:N |
| STORE.store_id | INVENTORY.store_id | 1:N |
| PRODUCT.product_id | INVENTORY.product_id | 1:N |
| ORDERS.order_id | ORDER_ITEM.order_id | 1:N |
| PRODUCT.product_id | ORDER_ITEM.product_id | 1:N |
| ORDERS.order_id | DELIVERY.order_id | 1:0..1 |
| DELIVERY_PARTNER.partner_id | DELIVERY.partner_id | 1:N |

The unique delivery order ID permits at most one delivery per order. An order awaiting assignment has none. A store/product pair is unique in INVENTORY, and an order/product pair is unique in ORDER_ITEM. These constraints coexist with the individual primary keys.

Deleting an order cascades to its items and delivery. Other foreign keys restrict deletion of referenced rows. Prices and quantities use positive or nonnegative checks as appropriate. The PHP forms also validate these values.

Order status values are Pending, Confirmed and Delivered. Delivery status values are Assigned, In Transit and Delivered. Partner availability is Available or Unavailable.
