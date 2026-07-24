<?php
// ===== DATABASE INSTALLER =====
// Run this ONCE to create all tables and seed default data.
// Access: http://yourdomain.com/includes/install.php
// DELETE this file after running!

require_once __DIR__ . '/db.php';
$pdo = getDB();

$sql = "
-- Settings table
CREATE TABLE IF NOT EXISTS `settings` (
  `key` VARCHAR(100) PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin users
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enquiries
CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `email` VARCHAR(200) NOT NULL,
  `phone` VARCHAR(30),
  `company` VARCHAR(200),
  `subject` VARCHAR(200),
  `message` TEXT NOT NULL,
  `status` ENUM('New','Read','Replied','Closed') DEFAULT 'New',
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Products
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(300) NOT NULL,
  `category` VARCHAR(100),
  `description` TEXT,
  `specs` TEXT,
  `badge` VARCHAR(50),
  `image_url` VARCHAR(500),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Services
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `icon` VARCHAR(100) DEFAULT 'fas fa-gear',
  `description` TEXT,
  `specs` TEXT,
  `image_url` VARCHAR(500),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Gallery
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200),
  `image_url` VARCHAR(500) NOT NULL,
  `category` VARCHAR(100),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

$pdo->exec($sql);

// Seed admin
$hash = password_hash('rainbow123', PASSWORD_DEFAULT);
$pdo->exec("INSERT IGNORE INTO admin_users (username, password) VALUES ('admin', '$hash')");

// Seed settings
$settings = [
  'company_name'  => 'RainBow Colours',
  'tagline'       => 'Strength, Style & Colour',
  'address'       => 'Kopargaon Industrial Estate, Plot No. A/40, Kopargaon, Dist. Ahilyanagar - 423603, Maharashtra, India',
  'phone'         => '9767507507',
  'phone2'        => '9272180494',
  'phone3'        => '9112792000',
  'email'         => 'rainbowcolurs@gmail.com',
  'email2'        => 'rainbowcolurs@gmail.com',
  'website'       => 'www.rainbowcolours.in',
  'working_hours' => 'Mon – Sat: 9:00 AM – 6:00 PM',
  'facebook'      => '#',
  'instagram'     => '#',
  'linkedin'      => '#',
  'whatsapp'      => '+919767507507',
  'youtube'       => '#',
  'hero_title'    => "STRENGTH,\nSTYLE &\nCOLOUR",
  'hero_desc'     => 'Premium aluminium solutions with innovative finishes for modern architecture and enduring quality.',
  'about_text'    => 'RainBow Colours is a premier manufacturer and supplier of high-quality aluminium profiles and solutions based in Kopargaon, Ahilyanagar, Maharashtra.',
  'map_embed'     => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3748.0!2d74.4734!3d19.7159!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3bdcba!2sKopargaon+Industrial+Estate!5e0!3m2!1sen!2sin!4v1',
];
$stmt = $pdo->prepare("INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)");
foreach ($settings as $k => $v) $stmt->execute([$k, $v]);

// Seed products
$products = [
  ['Powder-Coated Aluminium Section','Sections & Profiles','Premium aluminium profiles with durable powder coating in 200+ RAL colours. Excellent UV and weather resistance.','200+ RAL colours available|Superior weather resistance|Custom lengths & profiles','Bestseller','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500&q=80',1],
  ['Anodised Aluminium Section','Sections & Profiles','Electrochemically treated profiles offering superior corrosion resistance, hardness and premium metallic look.','Electrochemical hardening|Natural metallic finish|10–25 micron thickness','','https://images.unsplash.com/photo-1565193566173-7a0ee3dbe261?w=500&q=80',2],
  ['Aluminium Sliding Doors','Doors & Windows','Smooth-gliding door systems for modern homes, offices and commercial spaces.','Single & double track|Thermal break option|Anti-corrosion coated','Popular','https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=500&q=80',3],
  ['Aluminium Casement Windows','Doors & Windows','Energy-efficient casement windows with robust aluminium frames and double glazing options.','Double glazing option|Mesh & hardware included|Custom sizes available','','https://images.unsplash.com/photo-1493809842364-78817add7ffb?w=500&q=80',4],
  ['Structural Aluminium Profiles','Structural','High-strength structural aluminium for curtain walls, cladding and load-bearing applications.','High-strength alloy|Curtain wall systems|IS / BIS compliant','','https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=500&q=80',5],
  ['Custom Aluminium Extrusions','Custom','Bespoke extrusion design and manufacturing for unique architectural and OEM requirements.','Die design & manufacturing|Small & bulk orders|Technical consultation','','https://images.unsplash.com/photo-1581092335397-9583eb92d232?w=500&q=80',6],
];
$pstmt = $pdo->prepare("INSERT IGNORE INTO products (name,category,description,specs,badge,image_url,sort_order) VALUES (?,?,?,?,?,?,?)");
foreach ($products as $p) $pstmt->execute($p);

// Seed services
$services = [
  ['Anodising','fas fa-layer-group','Advanced anodising technology that enhances aluminium\'s natural oxide layer for corrosion resistance and aesthetic appeal.','Sulphuric & chromic anodising|10–25 micron thickness|Coloured & clear anodising','https://images.unsplash.com/photo-1567789884554-0b844b597180?w=500&q=80',1],
  ['Powder Coating','fas fa-spray-can','High-quality electrostatic powder coating in 200+ RAL colours using premium polymer resins.','200+ RAL colour options|UV & weather resistant|Matt, satin & gloss finish','https://images.unsplash.com/photo-1504328345606-18bbc8c9d7d1?w=500&q=80',2],
  ['Fabrication & Cutting','fas fa-tools','Precision CNC cutting, drilling, bending and assembly to deliver solutions tailored to exact specifications.','CNC precision cutting|Custom profiles & lengths|Fast turnaround times','https://images.unsplash.com/photo-1581092335397-9583eb92d232?w=500&q=80',3],
  ['Custom Extrusion','fas fa-drafting-compass','Bespoke aluminium extrusion design and manufacturing for unique profiles from concept to delivery.','Die design & prototyping|Min. batch quantities|Technical support included','https://images.unsplash.com/photo-1565193566173-7a0ee3dbe261?w=500&q=80',4],
  ['Surface Treatment','fas fa-wand-magic-sparkles','Comprehensive pre-treatment including degreasing, chromating and passivation for maximum adhesion.','Chromate & phosphate treatment|Chemical degreasing|Passivation processes','https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=500&q=80',5],
  ['Quality Control','fas fa-shield-halved','Rigorous quality checks at every stage using advanced testing equipment ensuring consistent performance.','BIS / IS standard compliance|Film thickness testing|Full inspection reports','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500&q=80',6],
];
$sstmt = $pdo->prepare("INSERT IGNORE INTO services (name,icon,description,specs,image_url,sort_order) VALUES (?,?,?,?,?,?)");
foreach ($services as $s) $sstmt->execute($s);

// Seed gallery
$gallery = [
  ['Aluminium Facade','https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=600&q=80','Facade',1],
  ['Industrial Plant','https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=600&q=80','Industrial',2],
  ['Powder Coating','https://images.unsplash.com/photo-1504328345606-18bbc8c9d7d1?w=600&q=80','Process',3],
  ['Aluminium Profiles','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80','Products',4],
  ['Modern Architecture','https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=600&q=80','Architecture',5],
  ['CNC Fabrication','https://images.unsplash.com/photo-1581092335397-9583eb92d232?w=600&q=80','Process',6],
  ['Anodising Process','https://images.unsplash.com/photo-1567789884554-0b844b597180?w=600&q=80','Process',7],
  ['Structural Aluminium','https://images.unsplash.com/photo-1565193566173-7a0ee3dbe261?w=600&q=80','Products',8],
];
$gstmt = $pdo->prepare("INSERT IGNORE INTO gallery (title,image_url,category,sort_order) VALUES (?,?,?,?)");
foreach ($gallery as $g) $gstmt->execute($g);

echo '<h1 style="font-family:sans-serif;padding:40px;color:green;">✅ Installation Complete! All tables created and seeded.<br><br><strong style="color:red;">⚠️ Delete this file now: includes/install.php</strong></h1>';

// ===== BILLING & INVENTORY TABLES =====
$billing_sql = "

-- Inventory Items (raw materials + finished goods)
CREATE TABLE IF NOT EXISTS `inventory_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) UNIQUE,
  `name` VARCHAR(300) NOT NULL,
  `type` ENUM('raw_material','finished_good') NOT NULL DEFAULT 'finished_good',
  `category` VARCHAR(100),
  `unit` VARCHAR(30) DEFAULT 'Kg',
  `hsn_code` VARCHAR(20),
  `purchase_price` DECIMAL(12,2) DEFAULT 0.00,
  `selling_price` DECIMAL(12,2) DEFAULT 0.00,
  `gst_rate` DECIMAL(5,2) DEFAULT 18.00,
  `stock_qty` DECIMAL(12,3) DEFAULT 0.000,
  `min_stock_qty` DECIMAL(12,3) DEFAULT 0.000,
  `description` TEXT,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stock Transactions (in/out ledger)
CREATE TABLE IF NOT EXISTS `stock_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_id` INT NOT NULL,
  `type` ENUM('in','out','adjustment') NOT NULL,
  `qty` DECIMAL(12,3) NOT NULL,
  `rate` DECIMAL(12,2) DEFAULT 0.00,
  `reference` VARCHAR(200),
  `notes` TEXT,
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`item_id`) REFERENCES inventory_items(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Customers
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(300) NOT NULL,
  `company` VARCHAR(300),
  `phone` VARCHAR(30),
  `email` VARCHAR(200),
  `address` TEXT,
  `city` VARCHAR(100),
  `state` VARCHAR(100) DEFAULT 'Maharashtra',
  `pincode` VARCHAR(10),
  `gstin` VARCHAR(20),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Invoices
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(50) UNIQUE NOT NULL,
  `invoice_date` DATE NOT NULL,
  `due_date` DATE,
  `customer_id` INT,
  `customer_snapshot` TEXT,
  `subtotal` DECIMAL(12,2) DEFAULT 0.00,
  `discount_pct` DECIMAL(5,2) DEFAULT 0.00,
  `discount_amt` DECIMAL(12,2) DEFAULT 0.00,
  `taxable_amount` DECIMAL(12,2) DEFAULT 0.00,
  `cgst_total` DECIMAL(12,2) DEFAULT 0.00,
  `sgst_total` DECIMAL(12,2) DEFAULT 0.00,
  `igst_total` DECIMAL(12,2) DEFAULT 0.00,
  `total_tax` DECIMAL(12,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `amount_paid` DECIMAL(12,2) DEFAULT 0.00,
  `balance_due` DECIMAL(12,2) DEFAULT 0.00,
  `payment_method` VARCHAR(50),
  `status` ENUM('draft','sent','paid','partial','overdue','cancelled') DEFAULT 'draft',
  `notes` TEXT,
  `terms` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES customers(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Invoice Line Items
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT NOT NULL,
  `item_id` INT,
  `item_name` VARCHAR(300) NOT NULL,
  `item_code` VARCHAR(50),
  `hsn_code` VARCHAR(20),
  `description` TEXT,
  `unit` VARCHAR(30) DEFAULT 'Kg',
  `qty` DECIMAL(12,3) NOT NULL,
  `rate` DECIMAL(12,2) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `gst_rate` DECIMAL(5,2) DEFAULT 18.00,
  `cgst` DECIMAL(12,2) DEFAULT 0.00,
  `sgst` DECIMAL(12,2) DEFAULT 0.00,
  `igst` DECIMAL(12,2) DEFAULT 0.00,
  `line_total` DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (`invoice_id`) REFERENCES invoices(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES inventory_items(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Purchase Orders (for raw material tracking)
CREATE TABLE IF NOT EXISTS `purchase_orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `po_number` VARCHAR(50) UNIQUE NOT NULL,
  `po_date` DATE NOT NULL,
  `supplier_name` VARCHAR(300),
  `supplier_gstin` VARCHAR(20),
  `supplier_address` TEXT,
  `subtotal` DECIMAL(12,2) DEFAULT 0.00,
  `total_tax` DECIMAL(12,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `status` ENUM('pending','received','partial','cancelled') DEFAULT 'pending',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Purchase Order Items
CREATE TABLE IF NOT EXISTS `po_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `po_id` INT NOT NULL,
  `item_id` INT,
  `item_name` VARCHAR(300) NOT NULL,
  `unit` VARCHAR(30) DEFAULT 'Kg',
  `qty` DECIMAL(12,3) NOT NULL,
  `rate` DECIMAL(12,2) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `gst_rate` DECIMAL(5,2) DEFAULT 18.00,
  `received_qty` DECIMAL(12,3) DEFAULT 0.000,
  FOREIGN KEY (`po_id`) REFERENCES purchase_orders(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES inventory_items(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// Run each CREATE TABLE statement separately. Running the whole block as one
// multi-statement exec() meant a single unsupported statement (e.g. a MySQL
// version that rejects "ALTER TABLE ... ADD INDEX IF NOT EXISTS") could abort
// everything after it -- silently skipping creation of invoice_items /
// purchase_orders / po_items. That was the root cause of invoices failing to
// save. Splitting into individual statements makes each table creation
// independent and failures visible instead of silent.
$installErrors = [];
foreach (array_filter(array_map('trim', explode(';', $billing_sql))) as $stmt) {
    try {
        $pdo->exec($stmt);
    } catch (PDOException $e) {
        $installErrors[] = $e->getMessage();
    }
}

// Add performance indexes in a way that works on both MySQL and MariaDB
// (plain "ADD INDEX IF NOT EXISTS" is a MariaDB-only extension and throws a
// syntax error on stock MySQL, which is what silently broke installs above).
function rc_addIndexIfMissing(PDO $pdo, $table, $indexName, $columns) {
    try {
        $chk = $pdo->prepare("SELECT COUNT(1) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?");
        $chk->execute([$table, $indexName]);
        if ((int)$chk->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `$table` ADD INDEX `$indexName` ($columns)");
        }
    } catch (PDOException $e) {
        // Non-fatal: indexes are a performance optimisation, not required for the app to function.
    }
}
rc_addIndexIfMissing($pdo, 'invoices', 'idx_status', '`status`');
rc_addIndexIfMissing($pdo, 'invoices', 'idx_invoice_date', '`invoice_date`');
rc_addIndexIfMissing($pdo, 'invoices', 'idx_customer_id', '`customer_id`');
rc_addIndexIfMissing($pdo, 'invoices', 'idx_invoice_number', '`invoice_number`');
rc_addIndexIfMissing($pdo, 'enquiries', 'idx_enq_status', '`status`');
rc_addIndexIfMissing($pdo, 'inventory_items', 'idx_inv_active', '`is_active`');
rc_addIndexIfMissing($pdo, 'stock_transactions', 'idx_stk_item', '`item_id`');
rc_addIndexIfMissing($pdo, 'invoice_items', 'idx_invoice_id', '`invoice_id`');

// Seed sample inventory items
$items = [
  ['ALU-RM-001','Aluminium Billet 6063','raw_material','Raw Material','Kg','7601','45.00','0.00','18.00','500.000','100.000','Primary aluminium billet for extrusion'],
  ['ALU-RM-002','Aluminium Scrap','raw_material','Raw Material','Kg','7602','32.00','0.00','18.00','200.000','50.000','Recycled aluminium scrap'],
  ['ALU-RM-003','Powder Coat Paint (Silver)','raw_material','Consumables','Kg','3208','380.00','0.00','18.00','50.000','10.000','Silver powder coat for aluminium sections'],
  ['ALU-RM-004','Anodising Chemical','raw_material','Consumables','Ltr','2807','250.00','0.00','18.00','100.000','20.000','Sulphuric acid for anodising'],
  ['ALU-FG-001','Powder Coated Section 2x1','finished_good','Sections','Kg','7604','0.00','185.00','18.00','250.000','50.000','Standard 2x1 inch powder coated aluminium section'],
  ['ALU-FG-002','Anodised Section 1.5x1','finished_good','Sections','Kg','7604','0.00','195.00','18.00','180.000','30.000','Anodised 1.5x1 inch aluminium section'],
  ['ALU-FG-003','Sliding Door Frame Set','finished_good','Doors & Windows','Set','7610','0.00','4500.00','18.00','25.000','5.000','Complete sliding door aluminium frame set'],
  ['ALU-FG-004','Casement Window Frame','finished_good','Doors & Windows','Set','7610','0.00','2800.00','18.00','30.000','5.000','Standard casement window aluminium frame'],
  ['ALU-FG-005','Structural Beam 3x2','finished_good','Structural','Kg','7604','0.00','210.00','18.00','120.000','20.000','Heavy-duty structural aluminium beam'],
];
$istmt = $pdo->prepare("INSERT IGNORE INTO inventory_items (code,name,type,category,unit,hsn_code,purchase_price,selling_price,gst_rate,stock_qty,min_stock_qty,description) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
foreach ($items as $it) $istmt->execute($it);

// Seed sample customer
$pdo->exec("INSERT IGNORE INTO customers (id,name,company,phone,email,address,city,state,pincode,gstin) VALUES (1,'Rajesh Sharma','Sharma Constructions Pvt Ltd','+91 98765 11111','rajesh@sharmaconstructions.com','Plot 12, MIDC Industrial Area, Phase II','Nashik','Maharashtra','422010','27AABCS1234A1ZT')");

// Seed billing settings
$bsettings = [
  'bill_prefix'        => 'INV',
  'bill_start_number'  => '1001',
  'bill_terms'         => "Payment due within 30 days.\nGoods once sold will not be taken back.\nSubject to Ahilyanagar jurisdiction.",
  'bill_bank_name'     => 'State Bank of India',
  'bill_bank_account'  => '12345678901',
  'bill_bank_ifsc'     => 'SBIN0001234',
  'bill_bank_branch'   => 'Kopargaon Branch',
  'bill_gstin'         => '27AABCR1234A1ZT',
  'bill_pan'           => 'AABCR1234A',
  'bill_state'         => 'Maharashtra',
  'bill_state_code'    => '27',
  'bill_upi'           => 'rainbowcolours@sbi',
  'po_prefix'          => 'PO',
  'po_start_number'    => '2001',
];
$bstmt = $pdo->prepare("INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)");
foreach ($bsettings as $k => $v) $bstmt->execute([$k, $v]);

if ($installErrors) {
    echo '<br><strong style="color:#e63946;">⚠️ Some billing table statements failed:</strong><ul>';
    foreach ($installErrors as $e) echo '<li style="color:#e63946;">' . htmlspecialchars($e) . '</li>';
    echo '</ul>';
} else {
    echo '<br><strong style="color:green;">✅ Billing & Inventory tables created and seeded.</strong>';
}
