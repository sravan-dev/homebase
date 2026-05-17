<?php
require_once __DIR__ . '/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    // ─── AUTH ───────────────────────────────────────────────
    case 'login':
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) jsonResponse(false, null, 'Email and password required');

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            jsonResponse(false, null, 'Invalid credentials');
        }

        $token = bin2hex(random_bytes(32));
        $db->prepare("UPDATE users SET token=? WHERE id=?")->execute([$token, $user['id']]);
        unset($user['password']);
        $user['token'] = $token;
        jsonResponse(true, $user, 'Login successful');
        break;

    case 'register':
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$name || !$email || !$password) jsonResponse(false, null, 'All fields required');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false, null, 'Invalid email');
        if (strlen($password) < 6) jsonResponse(false, null, 'Password min 6 chars');

        $db   = getDB();
        $exists = $db->prepare("SELECT id FROM users WHERE email=?");
        $exists->execute([$email]);
        if ($exists->fetch()) jsonResponse(false, null, 'Email already registered');

        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $token = bin2hex(random_bytes(32));
        $stmt  = $db->prepare("INSERT INTO users (name, email, phone, password, token) VALUES (?,?,?,?,?)");
        $stmt->execute([$name, $email, $phone, $hash, $token]);
        $id = $db->lastInsertId();

        jsonResponse(true, [
            'id' => $id, 'name' => $name, 'email' => $email, 'phone' => $phone, 'token' => $token
        ], 'Registration successful');
        break;

    // ─── BANNERS ────────────────────────────────────────────
    case 'banners':
        $db   = getDB();
        $rows = $db->query("SELECT * FROM banners WHERE status=1 ORDER BY sort_order ASC")->fetchAll();
        jsonResponse(true, $rows);
        break;

    // ─── CATEGORIES ─────────────────────────────────────────
    case 'categories':
        $db   = getDB();
        $rows = $db->query("SELECT * FROM categories WHERE status=1 ORDER BY sort_order ASC, name ASC")->fetchAll();
        jsonResponse(true, $rows);
        break;

    // ─── SUBCATEGORIES ──────────────────────────────────────
    case 'subcategories':
        $catId = (int)($_GET['category_id'] ?? 0);
        $db    = getDB();
        $stmt  = $db->prepare("SELECT * FROM subcategories WHERE category_id=? AND status=1 ORDER BY name ASC");
        $stmt->execute([$catId]);
        jsonResponse(true, $stmt->fetchAll());
        break;

    // ─── PRODUCTS ───────────────────────────────────────────
    case 'products':
        $db     = getDB();
        $where  = ['p.status=1'];
        $params = [];

        if (!empty($_GET['category_id'])) {
            $where[]  = 'p.category_id=?';
            $params[] = (int)$_GET['category_id'];
        }
        if (!empty($_GET['subcategory_id'])) {
            $where[]  = 'p.subcategory_id=?';
            $params[] = (int)$_GET['subcategory_id'];
        }
        if (!empty($_GET['search'])) {
            $where[]  = "(p.name LIKE ? OR p.description LIKE ?)";
            $params[] = '%' . $_GET['search'] . '%';
            $params[] = '%' . $_GET['search'] . '%';
        }
        if (!empty($_GET['featured'])) {
            $where[] = 'p.is_featured=1';
        }

        $sql  = "SELECT p.*, c.name as category_name FROM products p
                 LEFT JOIN categories c ON c.id=p.category_id
                 WHERE " . implode(' AND ', $where) . " ORDER BY p.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        jsonResponse(true, $stmt->fetchAll());
        break;

    case 'product':
        $id   = (int)($_GET['id'] ?? 0);
        $db   = getDB();
        $stmt = $db->prepare("SELECT p.*, c.name as category_name FROM products p
                              LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?");
        $stmt->execute([$id]);
        $row  = $stmt->fetch();
        if ($row) jsonResponse(true, $row);
        else jsonResponse(false, null, 'Product not found');
        break;

    // ─── ORDERS ─────────────────────────────────────────────
    case 'create_order':
        $userId = (int)($_POST['user_id'] ?? 0);
        $items  = $_POST['items'] ?? '';
        $total  = (float)($_POST['total_amount'] ?? 0);

        if (!$items || $total <= 0) jsonResponse(false, null, 'Invalid order data');

        $db   = getDB();
        $stmt = $db->prepare("INSERT INTO orders (user_id, total_amount, items) VALUES (?,?,?)");
        $stmt->execute([$userId ?: null, $total, $items]);
        $id = $db->lastInsertId();
        jsonResponse(true, ['order_id' => $id], 'Order placed successfully');
        break;

    case 'orders':
        $userId = (int)($_GET['user_id'] ?? 0);
        if (!$userId) jsonResponse(false, null, 'User ID required');
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll();
        foreach ($orders as &$o) {
            $o['items'] = json_decode($o['items'], true);
        }
        jsonResponse(true, $orders);
        break;

    // ─── SETTINGS ───────────────────────────────────────────
    case 'settings':
        $db   = getDB();
        $rows = $db->query("SELECT key, value FROM settings")->fetchAll();
        $map  = [];
        foreach ($rows as $r) $map[$r['key']] = $r['value'];
        jsonResponse(true, $map);
        break;

    default:
        jsonResponse(false, null, 'Unknown action');
}
