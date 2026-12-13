/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial table shapes for brands, categories, customers, products, cart, orders, and order lines, with foreign keys.
 *
 * Independently developed:
 * - sk_ prefix, laundry services and prices, Ghana customers, and the drop-off and payment columns.
 * - Seed data for the admin and customer test accounts and the site media table.
 */
-- This schema uses the Silver Kleen prefix and runs inside the server's existing database.
CREATE TABLE IF NOT EXISTS sk_brands (
  brand_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand_name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_categories (
  cat_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cat_name VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_sk_category_name (cat_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_customer (
  customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(100) NOT NULL,
  customer_email VARCHAR(100) NOT NULL UNIQUE,
  customer_pass VARCHAR(255) NOT NULL,
  customer_country VARCHAR(50) DEFAULT 'Ghana',
  customer_city VARCHAR(50),
  customer_contact VARCHAR(20),
  customer_image VARCHAR(255),
  user_role TINYINT NOT NULL DEFAULT 2
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_products (
  product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_cat INT UNSIGNED NOT NULL,
  product_brand INT UNSIGNED NOT NULL,
  product_title VARCHAR(200) NOT NULL,
  product_price DECIMAL(10,2) NOT NULL,
  product_desc TEXT,
  product_image VARCHAR(255),
  product_keywords VARCHAR(255),
  FOREIGN KEY (product_cat) REFERENCES sk_categories(cat_id),
  FOREIGN KEY (product_brand) REFERENCES sk_brands(brand_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_cart (
  p_id INT UNSIGNED NOT NULL,
  ip_add VARCHAR(50) NOT NULL,
  qty INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (p_id, ip_add),
  FOREIGN KEY (p_id) REFERENCES sk_products(product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_orders (
  order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  invoice_no INT NOT NULL,
  order_code VARCHAR(20) NOT NULL UNIQUE,
  dropoff_date DATE,
  dropoff_slot VARCHAR(50),
  special_notes TEXT,
  payment_method VARCHAR(30),
  payment_ref VARCHAR(100),
  order_date DATETIME NOT NULL,
  order_status VARCHAR(50) NOT NULL DEFAULT 'Awaiting Drop-off',
  total_amount DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES sk_customer(customer_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sk_orderdetails (
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_id, product_id),
  FOREIGN KEY (order_id) REFERENCES sk_orders(order_id),
  FOREIGN KEY (product_id) REFERENCES sk_products(product_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO sk_brands (brand_name) VALUES
('Standard 48-Hour Care'), ('Express 24-Hour Care'), ('Delicate & Couture Care'), ('Bulk Load Wash');

INSERT IGNORE INTO sk_categories (cat_name) VALUES
('Laundry'), ('Dry Cleaning'), ('Ironing & Pressing'), ('Bedding & Household'), ('Stain Treatment');

INSERT IGNORE INTO sk_customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role) VALUES
('Silver Kleen Admin', 'admin@silverkleen.com', '$2y$10$iDXoS7WlqH3vcpIQ9ISPt.Oaj/Q8Aa/C054kALwo7lJaF2m66/2EW', 'Ghana', 'North Legon', '+233302904795', 1),
('Kwame Mensah', 'kwame@example.com', '$2y$10$h6Cp1wTiI/FU82RSFffyYO0yU1SiAxsdMqtXv0aXRBSHJpBaNnTKK', 'Ghana', 'Legon', '+233501234567', 2);

INSERT IGNORE INTO sk_products (product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords) VALUES
(1,1,'Executive Shirt Wash & Press',15.00,'Premium shirt wash and press finished for everyday sharpness.','shirt.jpg','shirt wash press office'),
(2,3,'2-Piece Suit Dry Clean',45.00,'Careful suit dry cleaning with professional pressing.','suit.jpg','suit dry clean business'),
(2,3,'Traditional Kente / Agbada Care',65.00,'Specialist cleaning for ceremonial Kente and Agbada garments.','kente.jpg','kente agbada traditional'),
(1,4,'Wash & Fold Everyday Bag',55.00,'Laundry wash and fold service for a bag up to 7kg.','bag.jpg','wash fold bag laundry'),
(4,1,'King Size Duvet Deep Clean',70.00,'Deep clean and fresh finish for king size duvets.','duvet.jpg','duvet bedding household'),
(3,1,'Trousers / Skirt Steam Press',12.00,'Precision steam pressing for trousers and skirts.','trousers.jpg','trousers skirt press'),
(2,3,'Wedding Gown Preservation Clean',180.00,'Specialist bridal cleaning and preservation care.','gown.jpg','wedding gown bridal preserve'),
(4,1,'Curtains & Drapes Per Panel',30.00,'Wash and finish service priced per curtain panel.','curtain.jpg','curtain drape household'),
(5,2,'Express Stain Removal',35.00,'Priority assessment and targeted stain treatment.','stain.jpg','stain express treatment'),
(3,2,'Same-Day Ironing Bundle',60.00,'Express pressing bundle for up to 10 selected items.','ironing.jpg','express ironing bundle');

-- Landing page hero media (also created automatically on first admin visit).
CREATE TABLE IF NOT EXISTS sk_site_media (
  media_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  placement VARCHAR(30) NOT NULL DEFAULT 'home',
  media_type VARCHAR(10) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  poster_name VARCHAR(255) NULL,
  alt_text VARCHAR(150) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
