<?php
// api.php
session_start();
require 'db.php';

// Проверяем, авторизован ли пользователь вообще
if (!isset($_SESSION['user_role'])) {
    echo json_encode([]);
    exit;
}

$role = $_SESSION['user_role'];

// Базовый SQL-запрос для извлечения информации о товаре
$sql = "SELECT p.*, c.category_name, s.supplier_name, m.manufacturer_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN suppliers s ON p.supplier_id = s.id
        JOIN manufacturers m ON p.manufacturer_id = m.id
        WHERE 1=1";

$params = [];

// Гости и авторизованные клиенты видят товары БЕЗ поиска, фильтрации и сортировки
if ($role === 'manager' || $role === 'admin') {
    
    // 1. Реализация поиска по нескольким текстовым атрибутам одновременно
    if (!empty($_GET['search'])) {
        $search = trim($_GET['search']);
        $sql .= " AND (p.product_name LIKE :search OR p.description LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }

    // 2. Реализация фильтрации по конкретному поставщику
    if (!empty($_GET['supplier'])) {
        $sql .= " AND p.supplier_id = :supplier";
        $params['supplier'] = (int)$_GET['supplier'];
    }

    // 3. Реализация сортировки (параметры сохраняются при фильтрации и поиске)
    $sort = $_GET['sort'] ?? '';
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'stock_asc':
            $sql .= " ORDER BY p.quantity_in_stock ASC";
            break;
        case 'stock_desc':
            $sql .= " ORDER BY p.quantity_in_stock DESC";
            break;
        default:
            $sql .= " ORDER BY p.id ASC"; // Сортировка по умолчанию
            break;
    }
} else {
    // Для гостей и клиентов просто сортируем по ID
    $sql .= " ORDER BY p.id ASC";
}

// Выполнение подготовленного выражения
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Установка заголовка JSON и отправка данных клиенту
header('Content-Type: application/json');
echo json_encode($products);