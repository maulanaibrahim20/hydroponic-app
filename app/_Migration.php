<?php

-- ========================================
-- DATABASE SCHEMA APLIKASI HIDROPONIK
-- Monitoring Produksi & Sistem Penjualan
-- ========================================

-- 1. TABEL MASTER DATA
-- ========================================

-- Master jenis tanaman
CREATE TABLE plant_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    scientific_name VARCHAR(150),
    days_to_harvest INT NOT NULL DEFAULT 30,
    optimal_ph_min DECIMAL(3,1) DEFAULT 5.5,
    optimal_ph_max DECIMAL(3,1) DEFAULT 6.5,
    optimal_temp_min INT DEFAULT 20,
    optimal_temp_max INT DEFAULT 25,
    nutrient_type VARCHAR(50),
    description TEXT,
    image_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Master lokasi/rak tanam
CREATE TABLE growing_locations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- 'Rak A', 'Greenhouse 1', dll
    location_type ENUM('indoor', 'outdoor', 'greenhouse') DEFAULT 'indoor',
    capacity INT NOT NULL DEFAULT 20, -- jumlah netpot maksimal
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. TABEL MONITORING PRODUKSI
-- ========================================

-- Batch/siklus tanam
CREATE TABLE planting_batches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    batch_code VARCHAR(50) UNIQUE NOT NULL, -- 'BTH001', 'SWI-2024-01'
    plant_type_id INT NOT NULL,
    location_id INT NOT NULL,
    planting_date DATE NOT NULL,
    estimated_harvest_date DATE NOT NULL,
    actual_harvest_date DATE NULL,
    quantity_planted INT NOT NULL,
    media_type VARCHAR(100), -- 'Rockwool', 'Cocopeat', dll
    initial_ph DECIMAL(3,1),
    initial_nutrient_ppm INT,
    status ENUM('planted', 'growing', 'ready_harvest', 'harvested', 'failed') DEFAULT 'planted',
    notes TEXT,
    initial_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (plant_type_id) REFERENCES plant_types(id),
    FOREIGN KEY (location_id) REFERENCES growing_locations(id)
);

-- Log monitoring harian (pH, nutrisi, dll)
CREATE TABLE monitoring_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    batch_id INT NOT NULL,
    log_date DATE NOT NULL,
    ph_level DECIMAL(3,1),
    nutrient_ppm INT,
    water_temp DECIMAL(4,1),
    air_temp DECIMAL(4,1),
    humidity DECIMAL(3,1),
    notes TEXT,
    photo VARCHAR(255),
    logged_by VARCHAR(100), -- nama yang input data
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (batch_id) REFERENCES planting_batches(id),
    UNIQUE KEY unique_batch_date (batch_id, log_date)
);

-- Reminder/jadwal perawatan
CREATE TABLE maintenance_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    batch_id INT NOT NULL,
    task_type ENUM('check_ph', 'change_nutrient', 'harvest', 'general_check') NOT NULL,
    scheduled_date DATE NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    completed_date DATETIME NULL,
    notes TEXT,
    reminder_sent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (batch_id) REFERENCES planting_batches(id)
);

-- Hasil panen
CREATE TABLE harvests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    batch_id INT NOT NULL,
    harvest_date DATE NOT NULL,
    weight_kg DECIMAL(6,2) NOT NULL,
    quality_grade ENUM('A', 'B', 'C') DEFAULT 'A',
    selling_price DECIMAL(10,2), -- harga per kg
    total_value DECIMAL(12,2) AS (weight_kg * selling_price) STORED,
    notes TEXT,
    photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (batch_id) REFERENCES planting_batches(id)
);

-- 3. TABEL SISTEM PENJUALAN
-- ========================================

-- Kategori produk untuk katalog
CREATE TABLE product_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Produk/katalog
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plant_type_id INT NOT NULL,
    category_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price_per_kg DECIMAL(10,2) NOT NULL,
    min_order_kg DECIMAL(4,2) DEFAULT 0.5,
    stock_kg DECIMAL(6,2) DEFAULT 0,
    unit VARCHAR(20) DEFAULT 'kg',
    image_url VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    seo_slug VARCHAR(150) UNIQUE,
    meta_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (plant_type_id) REFERENCES plant_types(id),
    FOREIGN KEY (category_id) REFERENCES product_categories(id)
);

-- Data pelanggan
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    postal_code VARCHAR(10),
    customer_type ENUM('individual', 'restaurant', 'retail') DEFAULT 'individual',
    preferred_delivery_day ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
    notes TEXT,
    total_orders INT DEFAULT 0,
    total_spent DECIMAL(12,2) DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Paket langganan
CREATE TABLE subscription_packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    frequency ENUM('weekly', 'biweekly', 'monthly') DEFAULT 'weekly',
    price DECIMAL(10,2) NOT NULL,
    discount_percent DECIMAL(3,2) DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Produk dalam paket langganan
CREATE TABLE subscription_package_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    package_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity_kg DECIMAL(4,2) NOT NULL,
    
    FOREIGN KEY (package_id) REFERENCES subscription_packages(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Pelanggan yang berlangganan
CREATE TABLE customer_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    package_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    next_delivery_date DATE,
    status ENUM('active', 'paused', 'cancelled') DEFAULT 'active',
    delivery_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (package_id) REFERENCES subscription_packages(id)
);

-- Order/pesanan
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    subscription_id INT NULL, -- jika dari langganan
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivery_date DATE,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cod', 'transfer', 'ewallet') DEFAULT 'cod',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    subtotal DECIMAL(12,2) NOT NULL,
    delivery_fee DECIMAL(8,2) DEFAULT 0,
    discount DECIMAL(8,2) DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL,
    delivery_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (subscription_id) REFERENCES customer_subscriptions(id)
);

-- Detail item order
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity_kg DECIMAL(4,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(12,2) AS (quantity_kg * unit_price) STORED,
    notes VARCHAR(255),
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- 4. TABEL SISTEM NOTIFIKASI
-- ========================================

-- Log pengiriman notifikasi
CREATE TABLE notification_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type ENUM('whatsapp', 'email', 'sms') NOT NULL,
    recipient VARCHAR(150) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    sent_at DATETIME,
    response_data JSON,
    related_table VARCHAR(50), -- 'orders', 'maintenance_schedules', dll
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. TABEL KONFIGURASI SISTEM
-- ========================================

-- Setting aplikasi
CREATE TABLE app_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User/admin sistem
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('admin', 'operator', 'viewer') DEFAULT 'operator',
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 6. TABEL UNTUK IOT (OPSIONAL)
-- ========================================

-- Data sensor otomatis
CREATE TABLE sensor_readings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    location_id INT NOT NULL,
    sensor_type ENUM('ph', 'temperature', 'humidity', 'light', 'water_level') NOT NULL,
    value DECIMAL(6,2) NOT NULL,
    unit VARCHAR(10) NOT NULL, -- 'pH', '°C', '%', 'lux', 'cm'
    reading_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    device_id VARCHAR(50),
    
    FOREIGN KEY (location_id) REFERENCES growing_locations(id),
    INDEX idx_location_type_time (location_id, sensor_type, reading_time)
);

-- ========================================
-- SAMPLE DATA INSERT
-- ========================================

-- Insert sample plant types
INSERT INTO plant_types (name, scientific_name, days_to_harvest, optimal_ph_min, optimal_ph_max) VALUES
('Kangkung', 'Ipomoea aquatica', 25, 5.5, 6.0),
('Sawi Hijau', 'Brassica juncea', 30, 6.0, 6.5),
('Pakcoy', 'Brassica rapa chinensis', 35, 5.8, 6.2),
('Selada', 'Lactuca sativa', 40, 5.5, 6.0),
('Bayam', 'Amaranthus spp', 28, 6.0, 7.0);

-- Insert sample locations
INSERT INTO growing_locations (name, location_type, capacity) VALUES
('Rak A (Indoor)', 'indoor', 30),
('Rak B (Indoor)', 'indoor', 30),
('Greenhouse 1', 'greenhouse', 50),
('Area Outdoor', 'outdoor', 20);

-- Insert sample categories
INSERT INTO product_categories (name, description) VALUES
('Sayuran Daun', 'Sayuran berdaun hijau segar'),
('Sayuran Premium', 'Sayuran kualitas premium'),
('Paket Hemat', 'Paket bundling dengan harga hemat');

-- Insert sample app settings
INSERT INTO app_settings (setting_key, setting_value, description) VALUES
('company_name', 'Kebun Hidroponik Saya', 'Nama perusahaan'),
('whatsapp_api_token', '', 'Token API WhatsApp'),
('default_delivery_fee', '5000', 'Biaya kirim default'),
('min_order_amount', '25000', 'Minimum order amount'),
('notification_phone', '08123456789', 'Nomor WA untuk notifikasi');

-- ========================================
-- USEFUL VIEWS & INDEXES
-- ========================================

-- View untuk dashboard monitoring
CREATE VIEW v_active_plantings AS
SELECT 
    pb.id,
    pb.batch_code,
    pt.name as plant_name,
    gl.name as location_name,
    pb.planting_date,
    pb.estimated_harvest_date,
    DATEDIFF(pb.estimated_harvest_date, CURDATE()) as days_to_harvest,
    pb.quantity_planted,
    pb.status
FROM planting_batches pb
JOIN plant_types pt ON pb.plant_type_id = pt.id
JOIN growing_locations gl ON pb.location_id = gl.id
WHERE pb.status IN ('planted', 'growing', 'ready_harvest');

-- View untuk stok produk otomatis
CREATE VIEW v_product_stock AS
SELECT 
    p.id,
    p.name,
    p.stock_kg,
    COALESCE(SUM(h.weight_kg), 0) as total_harvested,
    COALESCE(SUM(oi.quantity_kg), 0) as total_sold,
    (COALESCE(SUM(h.weight_kg), 0) - COALESCE(SUM(oi.quantity_kg), 0)) as calculated_stock
FROM products p
LEFT JOIN plant_types pt ON p.plant_type_id = pt.id
LEFT JOIN planting_batches pb ON pt.id = pb.plant_type_id
LEFT JOIN harvests h ON pb.id = h.batch_id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id AND o.status = 'delivered'
GROUP BY p.id;

-- Indexes untuk performa
CREATE INDEX idx_batch_status ON planting_batches(status);
CREATE INDEX idx_order_status ON orders(status);
CREATE INDEX idx_customer_phone ON customers(phone);
CREATE INDEX idx_harvest_date ON harvests(harvest_date);
CREATE INDEX idx_monitoring_date ON monitoring_logs(log_date);
CREATE INDEX idx_planting_harvest_date ON planting_batches(estimated_harvest_date);