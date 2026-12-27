-- Existing project schema, deduplicated. No database creation or sample data.
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    role ENUM('customer','agent') DEFAULT 'customer',
    phone VARCHAR(30),
    email VARCHAR(100),
    address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    type ENUM('airline','visa_agency','hotel','other') DEFAULT 'other',
    contact_person VARCHAR(100),
    phone VARCHAR(30),
    email VARCHAR(100),
    address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    customer_id INT,
    customer_role VARCHAR(20),
    passenger_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    pnr VARCHAR(50),
    ticket_number VARCHAR(50),
    airline VARCHAR(100),
    route VARCHAR(200),
    travel_date DATE,
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    supplier_id INT DEFAULT NULL,
    amount_received DECIMAL(12,2) DEFAULT 0,
    payment_status ENUM('paid','partial','unpaid') DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE visas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    customer_role VARCHAR(20),
    applicant_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    visa_type VARCHAR(100),
    country VARCHAR(100),
    reference_number VARCHAR(50),
    visa_date VARCHAR(50),
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    processed_by ENUM('in_house','supplier') DEFAULT 'in_house',
    supplier_id INT,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    amount_received DECIMAL(12,2) DEFAULT 0,
    payment_status ENUM('paid','partial','unpaid') DEFAULT 'unpaid',
    application_status ENUM('pending','processing','approved','rejected') DEFAULT 'pending',
    passport_file VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE visa_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(150) NOT NULL,
    phone_number VARCHAR(30),
    passport_number VARCHAR(80),
    destination_country VARCHAR(100) NOT NULL,
    travel_date DATE,
    applying_date DATE,
    supplier_id INT,
    notes TEXT,
    total_price DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE visa_application_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    service_key VARCHAR(100) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES visa_applications(id) ON DELETE CASCADE) ENGINE=InnoDB;

CREATE TABLE travel_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(150) NOT NULL,
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    customer_name VARCHAR(150) NOT NULL,
    supplier_name VARCHAR(150) NOT NULL,
    issue_date DATE NOT NULL,
    country VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_id VARCHAR(50) NOT NULL UNIQUE,
    customer_name VARCHAR(150) NOT NULL,
    supplier_name VARCHAR(150) NOT NULL,
    transfer_type VARCHAR(100) NOT NULL,
    airport_name VARCHAR(150) NOT NULL,
    hotel_name VARCHAR(150) NOT NULL,
    country VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    transfer_date DATE NOT NULL,
    transfer_time TIME,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    guest_name VARCHAR(100) NOT NULL,
    hotel_name VARCHAR(150),
    city VARCHAR(100),
    country VARCHAR(100),
    purchase_date VARCHAR(50),
    check_in DATE,
    check_out DATE,
    rooms INT DEFAULT 1,
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    payment_status ENUM('paid','partial','unpaid') DEFAULT 'unpaid',
    confirmation_number VARCHAR(50),
    supplier_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    service_type ENUM('ticket','visa','hotel') NOT NULL,
    service_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    payment_method ENUM('cash','bank','transfer','other') DEFAULT 'cash',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE supplier_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT,
    service_type ENUM('ticket','visa','hotel') NOT NULL,
    service_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    category ENUM('rent','salary','marketing','office','utilities','other') DEFAULT 'other',
    description VARCHAR(255),
    amount DECIMAL(12,2) NOT NULL,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    invoice_date DATE NOT NULL,
    due_date DATE,
    subtotal DECIMAL(12,2) DEFAULT 0,
    discount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    status ENUM('draft','sent','paid','unpaid','partial','cancelled') DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE invoice_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE) ENGINE=InnoDB;

CREATE TABLE capital_investments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investment_date DATE NOT NULL,
    description VARCHAR(255),
    amount_usd DECIMAL(12,2) DEFAULT 0,
    amount_iqd DECIMAL(15,2) DEFAULT 0,
    source VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE receivables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    service_type VARCHAR(50),
    service_id INT,
    amount DECIMAL(12,2) NOT NULL,
    currency ENUM('USD','IQD') DEFAULT 'USD',
    due_date DATE,
    status ENUM('pending','received','overdue') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL) ENGINE=InnoDB;

CREATE TABLE currency_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usd_to_iqd DECIMAL(12,2) NOT NULL DEFAULT 1460.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('ticket','visa','hotel','custom') NOT NULL,
    service_id INT,
    message TEXT,
    due_date DATE,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE contact_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(30),
    subject VARCHAR(200),
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE ticket_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    route VARCHAR(200),
    travel_date DATE,
    passengers INT DEFAULT 1,
    notes TEXT,
    status ENUM('new','processing','completed','cancelled') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE visa_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    country VARCHAR(100),
    visa_type VARCHAR(100),
    passport_file VARCHAR(255),
    reference_number VARCHAR(50),
    status ENUM('new','processing','approved','rejected') DEFAULT 'new',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE hotel_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    city VARCHAR(100),
    country VARCHAR(100),
    check_in DATE,
    check_out DATE,
    rooms INT DEFAULT 1,
    guests INT DEFAULT 1,
    notes TEXT,
    status ENUM('new','processing','confirmed','cancelled') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE whatsapp_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    phone VARCHAR(30) NOT NULL,
    message TEXT NOT NULL,
    direction ENUM('incoming','outgoing') DEFAULT 'outgoing',
    type ENUM('reminder','notification','custom') DEFAULT 'notification',
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB;

CREATE TABLE visa_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    description TEXT,
    base_price DECIMAL(12,2) DEFAULT 0,
    processing_days INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_service (country, category, service_name)
,
    service_key VARCHAR(50) NOT NULL UNIQUE,
    flag_emoji VARCHAR(10),
    visa_type VARCHAR(100),
    price VARCHAR(100),
    processing_time VARCHAR(100),
    validity VARCHAR(100),
    max_stay VARCHAR(100),
    note TEXT,
    alert_note TEXT) ENGINE=InnoDB;

CREATE TABLE visa_service_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    document_name VARCHAR(150) NOT NULL,
    is_required TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE
,
    display_order INT DEFAULT 0) ENGINE=InnoDB;

CREATE TABLE visa_service_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    variant_name VARCHAR(100),
    price VARCHAR(100),
    processing_time VARCHAR(100),
    validity VARCHAR(100),
    max_stay VARCHAR(100),
    note TEXT,
    display_order INT DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE) ENGINE=InnoDB;

CREATE TABLE visa_service_pricing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    pricing_type VARCHAR(50),
    nationality VARCHAR(100),
    vip_adult VARCHAR(50),
    vip_child VARCHAR(50),
    normal_adult VARCHAR(50),
    normal_child VARCHAR(50),
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE
,
    visa_type VARCHAR(100),
    price VARCHAR(100),
    note TEXT) ENGINE=InnoDB;

CREATE TABLE visa_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    report_type VARCHAR(50),
    filters JSON,
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
,
    admin_id INT,
    filter_category VARCHAR(50),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    export_format VARCHAR(20)) ENGINE=InnoDB;

