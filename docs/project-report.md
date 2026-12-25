# Quick Commerce Management System

## Project overview

This BCA DBMS project manages customers, stores, products, store inventory, orders and deliveries. A PHP administration interface reads and updates a MySQL database. The project runs locally using XAMPP.

## Objectives

- Represent business relationships using eight related tables.
- Demonstrate primary keys, foreign keys, constraints and SQL joins.
- Provide forms for managing every table.
- Create multi-product orders and keep totals and stock consistent.
- Demonstrate ten short SQL statements with visible output.

## Database design

The database uses CUSTOMER, STORE, PRODUCT, INVENTORY, ORDERS, ORDER_ITEM, DELIVERY and DELIVERY_PARTNER. INVENTORY and ORDER_ITEM each have their own auto-increment primary key. Unique constraints prevent duplicate store/product and order/product pairs. DELIVERY has a unique order ID, allowing one delivery per order once assigned.

![Black-and-white Chen entity relationship diagram](er-diagram-chen.png)

The [vector version](er-diagram-chen.svg) can be enlarged for printing. Rectangles represent entities, ovals represent attributes, and diamonds represent relationships. Underlined attributes are primary keys.

The complete [relational schema](relational-schema.md) lists attributes and relationships. The [SQL import](../database/quickcommerce.sql) contains the table definitions and sample records.

## Application design

The dashboard shows live counts and recent orders. Management pages provide forms, record tables and delete confirmation. Order creation and editing use transactions to adjust stock and calculate totals. Order item changes recalculate the parent order total. Delivery records link orders to partners, and the partner page displays availability and active delivery counts.

The SQL Queries page contains predefined statements. Its UPDATE and DELETE demonstrations are rolled back after execution so the examples can be repeated.

## Testing

The import and PHP integration tests were run using XAMPP PHP 8.2 and MariaDB 10.4. Tests covered all eight tables, foreign-key rejection, order totals, stock deductions and restoration, delivery assignment, dashboard counts and all ten queries. HTTP checks opened every page and exercised a customer form and query execution. The project also passed PHP syntax checks.

The initial dashboard displays 4 customers, 5 products, 4 orders and 3 stores after a fresh import. The [query guide](sql-queries.md) shows expected results for the sample data.

## Screenshots

The following views were rendered from the sample database during testing.

### Dashboard

![Dashboard showing live counts and recent orders](screenshots/dashboard.png)

### Inventory

![Inventory with low-stock indicators](screenshots/inventory.png)

### Create order

![Order creation form](screenshots/order-form.png)

## Conclusion

The project demonstrates relational design, SQL operations, PHP forms and transactions in a small quick commerce administration system.
