<?php
define('DB_PATH', __DIR__ . '/db/homebase.db');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');

function getDB() {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec('PRAGMA foreign_keys=ON');
    return $db;
}

function jsonResponse($success, $data = null, $message = '') {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message]);
    exit;
}

function initDB() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            phone TEXT,
            password TEXT NOT NULL,
            token TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            image TEXT,
            status INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS subcategories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            image TEXT,
            status INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            subcategory_id INTEGER,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            stock INTEGER DEFAULT 0,
            image TEXT,
            status INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            total_amount REAL NOT NULL,
            status TEXT DEFAULT 'pending',
            items TEXT NOT NULL,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        );

        CREATE TABLE IF NOT EXISTS banners (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            image TEXT NOT NULL,
            link TEXT,
            status INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key TEXT NOT NULL UNIQUE,
            value TEXT
        );
    ");

    // Seed admin
    $admin = $db->query("SELECT id FROM admins WHERE username='admin'")->fetch();
    if (!$admin) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $db->exec("INSERT INTO admins (username, password) VALUES ('admin', '$hash')");
    }

    // Seed settings
    $settings = [
        ['app_name', 'Homebase'],
        ['logo', ''],
        ['timezone', 'Asia/Kuala_Lumpur'],
        ['whatsapp', '60123456789'],
        ['currency', '₹'],
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
    foreach ($settings as $s) {
        $stmt->execute($s);
    }
    // Seed banners
    $bannerCount = $db->query("SELECT COUNT(*) FROM banners")->fetchColumn();
    if ($bannerCount == 0) {
        $banners = [
            ['banner1.svg', '', 1, 1],
            ['banner2.svg', '', 1, 2],
            ['banner3.svg', '', 1, 3],
            ['banner4.svg', '', 1, 4],
        ];
        $stmtB = $db->prepare("INSERT INTO banners (image, link, status, sort_order) VALUES (?,?,?,?)");
        foreach ($banners as $b) {
            $stmtB->execute($b);
        }
    }

    // Seed dummy categories, subcategories, products
    $catCount = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($catCount == 0) {
        $cats = [
            [1, 'Wiring & Cables',     'cat1.svg'],
            [2, 'Switches & Sockets',  'cat2.svg'],
            [3, 'Lighting',            'cat3.svg'],
            [4, 'Circuit Protection',  'cat4.svg'],
            [5, 'Tools & Equipment',   'cat5.svg'],
            [6, 'Conduits & Fittings', 'cat6.svg'],
        ];
        $stmtC = $db->prepare("INSERT INTO categories (id, name, image, status, sort_order) VALUES (?,?,?,1,?)");
        foreach ($cats as $i => $c) {
            $stmtC->execute([$c[0], $c[1], $c[2], $i]);
        }

        $subs = [
            // Wiring & Cables (cat 1)
            [1, 'PVC Cables'],
            [1, 'Armoured Cables'],
            [1, 'Flexible Wires'],
            [1, 'Coaxial Cables'],
            // Switches & Sockets (cat 2)
            [2, 'Single Switch'],
            [2, 'Double Switch'],
            [2, '3-Pin Sockets'],
            [2, 'USB Sockets'],
            // Lighting (cat 3)
            [3, 'LED Bulbs'],
            [3, 'Tube Lights'],
            [3, 'Downlights'],
            [3, 'Flood Lights'],
            // Circuit Protection (cat 4)
            [4, 'MCB Breakers'],
            [4, 'RCCB / ELCB'],
            [4, 'Fuses'],
            [4, 'Surge Protectors'],
            // Tools (cat 5)
            [5, 'Screwdrivers'],
            [5, 'Pliers & Cutters'],
            [5, 'Testers'],
            [5, 'Cable Ties & Clips'],
            // Conduits (cat 6)
            [6, 'PVC Conduit Pipes'],
            [6, 'Junction Boxes'],
            [6, 'Cable Trays'],
        ];
        $stmtS = $db->prepare("INSERT INTO subcategories (category_id, name, status) VALUES (?,?,1)");
        foreach ($subs as $s) {
            $stmtS->execute([$s[0], $s[1]]);
        }

        $products = [
            // Wiring & Cables
            [1, null, 'PVC Single Core Wire 1.5mm (100m)', 'Single core PVC insulated copper wire, 1.5mm², 100m roll. Suitable for internal house wiring.', 45.00, 50, 'wiring.svg'],
            [1, null, 'PVC Single Core Wire 2.5mm (100m)', 'Single core PVC insulated copper wire, 2.5mm², 100m roll. For light circuits.', 68.00, 40, 'wiring.svg'],
            [1, null, 'PVC Twin Flat Cable 1.5mm (100m)', 'Twin flat PVC cable for indoor wiring, 1.5mm², 100m.', 85.00, 30, 'wiring.svg'],
            [1, null, 'PVC Twin Flat Cable 2.5mm (100m)', 'Twin flat PVC cable for power circuits, 2.5mm², 100m.', 120.00, 25, 'wiring.svg'],
            [1, null, '4mm² Armoured Cable (per meter)', '4-core SWA armoured cable, suitable for underground and outdoor use.', 12.50, 200, 'wiring.svg'],
            [1, null, 'Flexible Wire 3-Core 1.5mm (10m)', '3-core flexible cable for appliance connections, 10m.', 18.00, 60, 'wiring.svg'],
            [1, null, 'Coaxial TV Cable RG6 (50m)', 'RG6 coaxial cable for TV/satellite antenna, 50m roll.', 35.00, 45, 'wiring.svg'],

            // Switches & Sockets
            [2, null, '1 Gang 1 Way Switch', 'Surface mount single gang one way light switch, white.', 3.50, 100, 'switches.svg'],
            [2, null, '1 Gang 2 Way Switch', 'Surface mount single gang two way switch for staircase wiring, white.', 4.50, 80, 'switches.svg'],
            [2, null, '2 Gang 1 Way Switch', 'Double gang light switch, flush mount, white.', 6.00, 70, 'switches.svg'],
            [2, null, '13A Single Socket with Switch', '13A switched socket outlet, single, BS standard.', 7.50, 90, 'switches.svg'],
            [2, null, '13A Double Socket with Switch', '13A switched socket outlet, double, BS standard.', 12.00, 75, 'switches.svg'],
            [2, null, 'USB Dual Port Socket 2.1A', 'Wall socket with dual USB charging ports, 2.1A output.', 18.00, 50, 'switches.svg'],
            [2, null, 'Waterproof IP65 Socket 13A', 'Outdoor/bathroom rated IP65 socket with cover, 13A.', 22.00, 35, 'switches.svg'],

            // Lighting
            [3, null, 'LED Bulb 9W E27 Warm White', 'Energy saving LED bulb, 9W, E27 base, 3000K warm white, 800 lumens.', 5.50, 120, 'lighting.svg'],
            [3, null, 'LED Bulb 12W E27 Daylight', 'LED bulb, 12W, E27 base, 6500K cool daylight, 1100 lumens.', 7.00, 100, 'lighting.svg'],
            [3, null, 'LED Tube Light 18W 4ft', 'LED T8 tube light, 18W, 4 feet, daylight white, direct driver.', 12.00, 60, 'lighting.svg'],
            [3, null, 'LED Downlight 12W Round', 'Recessed LED panel downlight, 12W, round, 6500K, cut-out 145mm.', 18.00, 50, 'lighting.svg'],
            [3, null, 'LED Flood Light 50W', 'Outdoor LED flood light, 50W, IP65 weatherproof, cool white.', 55.00, 30, 'lighting.svg'],
            [3, null, 'LED Panel Light 24W 300x300', 'Slim LED panel light, 24W, 300×300mm, surface/recessed, 6500K.', 42.00, 25, 'lighting.svg'],
            [3, null, 'LED Strip Light 5M 12V', 'Flexible LED strip 5050, 5 metres, 12V, warm white, with adapter.', 28.00, 40, 'lighting.svg'],

            // Circuit Protection
            [4, null, 'MCB 6A Single Pole', 'Miniature circuit breaker, 6A, 1 pole, 10kA breaking capacity.', 9.00, 80, 'circuit.svg'],
            [4, null, 'MCB 16A Single Pole', 'Miniature circuit breaker, 16A, 1 pole, Type B curve.', 9.50, 75, 'circuit.svg'],
            [4, null, 'MCB 32A Single Pole', 'Miniature circuit breaker, 32A, 1 pole, Type B/C curve.', 11.00, 60, 'circuit.svg'],
            [4, null, 'MCB 63A Double Pole', 'Double pole MCB, 63A, 6kA, for main switch applications.', 32.00, 30, 'circuit.svg'],
            [4, null, 'RCCB 30mA 40A 2-Pole', 'Residual current circuit breaker, 40A, 30mA sensitivity, 2-pole.', 45.00, 40, 'circuit.svg'],
            [4, null, 'RCCB 100mA 63A 4-Pole', 'RCCB 4-pole, 63A, 100mA, for 3-phase distribution boards.', 120.00, 15, 'circuit.svg'],
            [4, null, 'Consumer Unit 8-Way + 1 RCCB', 'Complete 8-way distribution board with 1 RCCB, metal enclosure.', 185.00, 20, 'circuit.svg'],
            [4, null, 'Surge Protector 4-Way Socket', '4-way power strip with surge protection, 2m cable, 13A.', 24.00, 55, 'circuit.svg'],

            // Tools
            [5, null, 'Insulated Screwdriver Set (6pcs)', 'VDE 1000V insulated screwdriver set, 6 pieces (flat + Phillips).', 28.00, 40, 'tools.svg'],
            [5, null, 'Combination Pliers 8"', 'Chrome vanadium combination pliers, 8 inch, insulated handles.', 18.00, 50, 'tools.svg'],
            [5, null, 'Wire Stripper & Cutter', 'Automatic wire stripper and cutter for 0.5–6mm² cable.', 22.00, 45, 'tools.svg'],
            [5, null, 'Non-Contact Voltage Tester', 'Digital non-contact AC voltage detector 12–1000V, with LED/beep alert.', 15.00, 60, 'tools.svg'],
            [5, null, 'Digital Clamp Meter', 'AC/DC clamp meter, 600A, with voltage and resistance measurement.', 65.00, 25, 'tools.svg'],
            [5, null, 'Cable Tie 3.6x200mm (100pcs)', 'Nylon cable ties, 3.6×200mm, natural colour, pack of 100.', 6.00, 100, 'tools.svg'],
            [5, null, 'Cable Clip 6mm Round (100pcs)', 'PVC cable clips, 6mm, white, pack of 100, with nails.', 5.50, 90, 'tools.svg'],

            // Conduits & Fittings
            [6, null, 'PVC Conduit Pipe 20mm (3m)', 'Rigid PVC conduit pipe, 20mm diameter, 3m length, white.', 4.50, 80, 'conduits.svg'],
            [6, null, 'PVC Conduit Pipe 25mm (3m)', 'Rigid PVC conduit pipe, 25mm diameter, 3m length, white.', 5.50, 70, 'conduits.svg'],
            [6, null, 'PVC Conduit Elbow 20mm (10pcs)', '90° PVC conduit elbow, 20mm, pack of 10.', 8.00, 60, 'conduits.svg'],
            [6, null, 'PVC Junction Box 4x4"', 'Shallow junction box 4×4 inch, PVC, with knockout holes.', 3.50, 100, 'conduits.svg'],
            [6, null, 'Surface Conduit Trunking 25x16mm (2m)', 'PVC cable management trunking, 25×16mm, 2m, with clips.', 7.00, 75, 'conduits.svg'],
            [6, null, 'Cable Tray 100mm x 3m (Perforated)', 'Galvanised steel perforated cable tray, 100mm wide, 3m length.', 42.00, 20, 'conduits.svg'],
        ];

        $stmtP = $db->prepare("INSERT INTO products (category_id, subcategory_id, name, description, price, stock, image, status) VALUES (?,?,?,?,?,?,?,1)");
        foreach ($products as $p) {
            $stmtP->execute($p);
        }
    }

    // Migrate: add is_featured column if missing
    try { $db->exec("ALTER TABLE products ADD COLUMN is_featured INTEGER DEFAULT 0"); } catch (\Exception $e) {}
    // Seed featured: mark first product of each category as featured
    $db->exec("UPDATE products SET is_featured=1 WHERE id IN (
        SELECT MIN(id) FROM products GROUP BY category_id
    )");

    // Migrate: update category images if missing (runs on every request, lightweight)
    $catImgMap = [
        1 => 'cat1.svg', 2 => 'cat2.svg', 3 => 'cat3.svg',
        4 => 'cat4.svg', 5 => 'cat5.svg', 6 => 'cat6.svg',
    ];
    $stmtUC = $db->prepare("UPDATE categories SET image=? WHERE id=? AND (image IS NULL OR image='')");
    foreach ($catImgMap as $id => $img) {
        $stmtUC->execute([$img, $id]);
    }

    // Migrate: update product images by category if missing
    $prodImgMap = [
        1 => 'wiring.svg', 2 => 'switches.svg', 3 => 'lighting.svg',
        4 => 'circuit.svg', 5 => 'tools.svg',   6 => 'conduits.svg',
    ];
    $stmtUP = $db->prepare("UPDATE products SET image=? WHERE category_id=? AND (image IS NULL OR image='')");
    foreach ($prodImgMap as $catId => $img) {
        $stmtUP->execute([$img, $catId]);
    }
}

initDB();
