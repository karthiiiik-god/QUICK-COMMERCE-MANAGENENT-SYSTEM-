-- Quick Commerce Management System
-- Import into MySQL or MariaDB using phpMyAdmin or the mysql command line.
CREATE DATABASE IF NOT EXISTS quickcommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quickcommerce;

-- This script recreates the project tables and removes their existing data.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS delivery, order_item, inventory, orders, delivery_partner, product, store, customer;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE customer (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE store (
    store_id INT AUTO_INCREMENT PRIMARY KEY,
    store_name VARCHAR(100) NOT NULL,
    location VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE product (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    category VARCHAR(80) NOT NULL,
    price DECIMAL(10,2) NOT NULL CHECK (price > 0)
) ENGINE=InnoDB;

CREATE TABLE delivery_partner (
    partner_id INT AUTO_INCREMENT PRIMARY KEY,
    partner_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    availability ENUM('Available','Unavailable') NOT NULL DEFAULT 'Available'
) ENGINE=InnoDB;

CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0 CHECK (quantity >= 0),
    reorder_level INT NOT NULL DEFAULT 5 CHECK (reorder_level >= 0),
    UNIQUE (store_id, product_id),
    FOREIGN KEY (store_id) REFERENCES store(store_id),
    FOREIGN KEY (product_id) REFERENCES product(product_id)
) ENGINE=InnoDB;

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    store_id INT NOT NULL,
    order_date DATE NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    order_status ENUM('Pending','Confirmed','Delivered') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (customer_id) REFERENCES customer(customer_id),
    FOREIGN KEY (store_id) REFERENCES store(store_id)
) ENGINE=InnoDB;

CREATE TABLE order_item (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10,2) NOT NULL CHECK (unit_price > 0),
    UNIQUE (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(product_id)
) ENGINE=InnoDB;

CREATE TABLE delivery (
    delivery_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    partner_id INT NOT NULL,
    assigned_at DATE NOT NULL,
    delivery_status ENUM('Assigned','In Transit','Delivered') NOT NULL DEFAULT 'Assigned',
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES delivery_partner(partner_id)
) ENGINE=InnoDB;

INSERT INTO customer (customer_name,email,phone) VALUES
('Asha Sharma','asha@example.com','9000000001'),
('Rohan Mehta','rohan@example.com','9000000002'),
('Neha Rao','neha@example.com','9000000003'),
('Arjun Patel','arjun@example.com','9000000004');
INSERT INTO store (store_name,location) VALUES
('Central Store','Central Market'),('North Store','North Avenue'),('East Store','East Junction');
INSERT INTO product (product_name,category,price) VALUES
('Milk','Dairy',60.00),('Bread','Bakery',40.00),('Rice','Grains',120.00),
('Eggs','Dairy',75.00),('Apples','Fruit',90.00);
INSERT INTO delivery_partner (partner_name,phone,availability) VALUES
('Vikram Singh','9100000001','Available'),('Imran Khan','9100000002','Available'),
('Pooja Das','9100000003','Unavailable');
-- Quantities represent stock remaining after the sample orders.
INSERT INTO inventory (store_id,product_id,quantity,reorder_level) VALUES
(1,1,30,5),(1,2,4,5),(1,3,20,5),(1,4,12,5),(1,5,3,5),
(2,1,18,5),(2,2,15,5),(2,3,8,5),(3,4,2,5),(3,5,10,5);
INSERT INTO orders (customer_id,store_id,order_date,total_amount,order_status) VALUES
(1,1,'2026-01-10',160.00,'Delivered'),(2,2,'2026-01-11',180.00,'Delivered'),
(3,1,'2026-01-12',195.00,'Confirmed'),(1,3,'2026-01-13',165.00,'Pending');
INSERT INTO order_item (order_id,product_id,quantity,unit_price) VALUES
(1,1,2,60.00),(1,2,1,40.00),(2,1,1,60.00),(2,3,1,120.00),
(3,4,1,75.00),(3,3,1,120.00),(4,4,1,75.00),(4,5,1,90.00);
INSERT INTO delivery (order_id,partner_id,assigned_at,delivery_status) VALUES
(1,1,'2026-01-10','Delivered'),(2,2,'2026-01-11','Delivered'),(3,1,'2026-01-12','Assigned');
