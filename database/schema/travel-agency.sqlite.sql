-- SQLite version of the legacy travel agency schema. No sample data.
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role TEXT CHECK (role IN ('admin','staff')) DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    role TEXT CHECK (role IN ('customer','agent')) DEFAULT 'customer',
    phone VARCHAR(30),
    email VARCHAR(100),
    address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE suppliers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_name VARCHAR(150) NOT NULL,
    type TEXT CHECK (type IN ('airline','visa_agency','hotel','other')) DEFAULT 'other',
    contact_person VARCHAR(100),
    phone VARCHAR(30),
    email VARCHAR(100),
    address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE tickets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    supplier_id INT DEFAULT NULL,
    amount_received DECIMAL(12,2) DEFAULT 0,
    payment_status TEXT CHECK (payment_status IN ('paid','partial','unpaid')) DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL);

CREATE TABLE visas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    processed_by TEXT CHECK (processed_by IN ('in_house','supplier')) DEFAULT 'in_house',
    supplier_id INT,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    amount_received DECIMAL(12,2) DEFAULT 0,
    payment_status TEXT CHECK (payment_status IN ('paid','partial','unpaid')) DEFAULT 'unpaid',
    application_status TEXT CHECK (application_status IN ('pending','processing','approved','rejected')) DEFAULT 'pending',
    passport_file VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL);

CREATE TABLE visa_applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL);

CREATE TABLE visa_application_services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_id INT NOT NULL,
    service_key VARCHAR(100) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES visa_applications(id) ON DELETE CASCADE);

CREATE TABLE travel_groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_name VARCHAR(150) NOT NULL,
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    customer_name VARCHAR(150) NOT NULL,
    supplier_name VARCHAR(150) NOT NULL,
    issue_date DATE NOT NULL,
    country VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE transfers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    sale_price DECIMAL(12,2) DEFAULT 0,
    cost_price DECIMAL(12,2) DEFAULT 0,
    profit DECIMAL(12,2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE hotels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    payment_status TEXT CHECK (payment_status IN ('paid','partial','unpaid')) DEFAULT 'unpaid',
    confirmation_number VARCHAR(50),
    supplier_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL);

CREATE TABLE payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INT,
    service_type TEXT CHECK (service_type IN ('ticket','visa','hotel')) NOT NULL,
    service_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    payment_method TEXT CHECK (payment_method IN ('cash','bank','transfer','other')) DEFAULT 'cash',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL);

CREATE TABLE supplier_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    supplier_id INT,
    service_type TEXT CHECK (service_type IN ('ticket','visa','hotel')) NOT NULL,
    service_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL);

CREATE TABLE expenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date DATE NOT NULL,
    category TEXT CHECK (category IN ('rent','salary','marketing','office','utilities','other')) DEFAULT 'other',
    description VARCHAR(255),
    amount DECIMAL(12,2) NOT NULL,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    invoice_date DATE NOT NULL,
    due_date DATE,
    subtotal DECIMAL(12,2) DEFAULT 0,
    discount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    status TEXT CHECK (status IN ('draft','sent','paid','unpaid','partial','cancelled')) DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL);

CREATE TABLE invoice_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE);

CREATE TABLE capital_investments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    investment_date DATE NOT NULL,
    description VARCHAR(255),
    amount_usd DECIMAL(12,2) DEFAULT 0,
    amount_iqd DECIMAL(15,2) DEFAULT 0,
    source VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE receivables (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INT,
    service_type VARCHAR(50),
    service_id INT,
    amount DECIMAL(12,2) NOT NULL,
    currency TEXT CHECK (currency IN ('USD','IQD')) DEFAULT 'USD',
    due_date DATE,
    status TEXT CHECK (status IN ('pending','received','overdue')) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL);

CREATE TABLE currency_rates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usd_to_iqd DECIMAL(12,2) NOT NULL DEFAULT 1460.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE reminders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type TEXT CHECK (type IN ('ticket','visa','hotel','custom')) NOT NULL,
    service_id INT,
    message TEXT,
    due_date DATE,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE contact_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(30),
    subject VARCHAR(200),
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE ticket_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    route VARCHAR(200),
    travel_date DATE,
    passengers INT DEFAULT 1,
    notes TEXT,
    status TEXT CHECK (status IN ('new','processing','completed','cancelled')) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE visa_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    applicant_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    country VARCHAR(100),
    visa_type VARCHAR(100),
    passport_file VARCHAR(255),
    reference_number VARCHAR(50),
    status TEXT CHECK (status IN ('new','processing','approved','rejected')) DEFAULT 'new',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE hotel_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    city VARCHAR(100),
    country VARCHAR(100),
    check_in DATE,
    check_out DATE,
    rooms INT DEFAULT 1,
    guests INT DEFAULT 1,
    notes TEXT,
    status TEXT CHECK (status IN ('new','processing','confirmed','cancelled')) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE whatsapp_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INT,
    phone VARCHAR(30) NOT NULL,
    message TEXT NOT NULL,
    direction TEXT CHECK (direction IN ('incoming','outgoing')) DEFAULT 'outgoing',
    type TEXT CHECK (type IN ('reminder','notification','custom')) DEFAULT 'notification',
    status TEXT CHECK (status IN ('pending','sent','failed')) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);

CREATE TABLE visa_services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    country VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    description TEXT,
    base_price DECIMAL(12,2) DEFAULT 0,
    processing_days INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    service_key VARCHAR(50) NOT NULL UNIQUE,
    flag_emoji VARCHAR(10),
    visa_type VARCHAR(100),
    price VARCHAR(100),
    processing_time VARCHAR(100),
    validity VARCHAR(100),
    max_stay VARCHAR(100),
    note TEXT,
    alert_note TEXT,
    UNIQUE (country, category, service_name));

CREATE TABLE visa_service_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INT NOT NULL,
    document_name VARCHAR(150) NOT NULL,
    is_required TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    display_order INT DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE);

CREATE TABLE visa_service_variants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INT NOT NULL,
    variant_name VARCHAR(100),
    price VARCHAR(100),
    processing_time VARCHAR(100),
    validity VARCHAR(100),
    max_stay VARCHAR(100),
    note TEXT,
    display_order INT DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE);

CREATE TABLE visa_service_pricing (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INT NOT NULL,
    pricing_type VARCHAR(50),
    nationality VARCHAR(100),
    vip_adult VARCHAR(50),
    vip_child VARCHAR(50),
    normal_adult VARCHAR(50),
    normal_child VARCHAR(50),
    visa_type VARCHAR(100),
    price VARCHAR(100),
    note TEXT,
    FOREIGN KEY (service_id) REFERENCES visa_services(id) ON DELETE CASCADE);

CREATE TABLE visa_reports (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_by INT NOT NULL,
    report_type VARCHAR(50),
    filters JSON,
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_id INT,
    filter_category VARCHAR(50),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    export_format VARCHAR(20),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE);

