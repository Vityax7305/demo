<?php
session_start();
require 'db.php';

// Проверка прав администратора
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Недостаточно прав для выполнения данной конфигурации.']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    // --- ОПЕРАЦИЯ: ИЗМЕНЕНИЕ РОЛИ ПОЛЬЗОВАТЕЛЯ ---
    if ($action === 'change_role') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $role_id = (int)($_POST['role_id'] ?? 0);

        if ($user_id > 0 && $role_id > 0) {
            $stmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
            $stmt->execute([$role_id, $user_id]);
            echo json_encode(['success' => true, 'message' => 'Роль пользователя успешно изменена в базе данных. Права обновятся при его следующем входе.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Переданы некорректные идентификаторы учетной записи или роли.']);
        }
        exit;
    }

    // --- ОПЕРАЦИЯ: УДАЛЕНИЕ ТОВАРОВ ---
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("SELECT photo_path FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $prod = $stmt->fetch();

        $delStmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $delStmt->execute([$id]);

        if ($prod && !empty($prod['photo_path']) && $prod['photo_path'] !== 'img/picture.png' && file_exists($prod['photo_path'])) {
            unlink($prod['photo_path']);
        }

        echo json_encode(['success' => true, 'message' => 'Объект успешно удален из товарной номенклатуры склада.']);
        exit;
    }

    // --- ОПЕРАЦИЯ: ДОБАВЛЕНИЕ И РЕДАКТИРОВАНИЕ ---
    if ($action === 'add' || $action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $product_name = trim($_POST['product_name'] ?? '');
        $category_id = (int)$_POST['category_id'];
        $description = trim($_POST['description'] ?? '');
        $manufacturer_id = (int)$_POST['manufacturer_id'];
        $supplier_id = (int)$_POST['supplier_id'];
        $price = (float)$_POST['price'];
        $unit = trim($_POST['unit'] ?? '');
        $quantity_in_stock = (int)$_POST['quantity_in_stock'];
        $current_discount = (int)($_POST['current_discount'] ?? 0);

        // Полезные информативные тексты ошибок по ТЗ
        if ($price < 0) {
            echo json_encode(['success' => false, 'message' => 'Стоимость товара не может быть отрицательной! Пожалуйста, укажите корректное положительное число или 0.']);
            exit;
        }
        if ($quantity_in_stock < 0) {
            echo json_encode(['success' => false, 'message' => 'Количество единиц на складе не может принимать отрицательные значения. Проверьте правильность ввода остатков.']);
            exit;
        }

        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName = time() . '_' . $_FILES['photo']['name'];
            
            list($width, $height) = getimagesize($fileTmpPath);
            if ($width > 300 || $height > 200) {
                echo json_encode(['success' => false, 'message' => "Загружаемое изображение имеет разрешение {$width}x{$height}px. Пожалуйста, уменьшите картинку. Ограничение по ТЗ: строго до 300x200 пикселей!"]);
                exit;
            }

            $uploadFileDir = 'img/';
            if(!is_dir($uploadFileDir)) mkdir($uploadFileDir, 0777, true);
            
            $dest_path = $uploadFileDir . $fileName;
            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $photo_path = $dest_path;

                if ($action === 'edit') {
                    $s = $pdo->prepare("SELECT photo_path FROM products WHERE id = ?");
                    $s->execute([$id]);
                    $old = $s->fetch();
                    if ($old && !empty($old['photo_path']) && $old['photo_path'] !== 'img/picture.png' && file_exists($old['photo_path'])) {
                        unlink($old['photo_path']);
                    }
                }
            }
        }

        if ($action === 'add') {
            $sql = "INSERT INTO products (product_name, category_id, description, manufacturer_id, supplier_id, price, unit, quantity_in_stock, current_discount, photo_path) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([
                $product_name, $category_id, $description, $manufacturer_id, $supplier_id, 
                $price, $unit, $quantity_in_stock, $current_discount, $photo_path ?? 'img/picture.png'
            ]);
            echo json_encode(['success' => true, 'message' => 'Новый товар успешно занесён в базу данных с автоматическим вычислением ID.']);
        } else {
            $sql = "UPDATE products SET product_name=?, category_id=?, description=?, manufacturer_id=?, supplier_id=?, price=?, unit=?, quantity_in_stock=?, current_discount=? ";
            $params = [$product_name, $category_id, $description, $manufacturer_id, $supplier_id, $price, $unit, $quantity_in_stock, $current_discount];
            
            if ($photo_path !== null) {
                $sql .= ", photo_path=? ";
                $params[] = $photo_path;
            }
            $sql .= " WHERE id=?";
            $params[] = $id;

            $pdo->prepare($sql)->execute($params);
            echo json_encode(['success' => true, 'message' => 'Изменения успешно зафиксированы в реляционной базе данных.']);
        }
        exit;
    }
} catch (PDOException $e) {
    // Перехват исключений связей внешних ключей СУБД по ТЗ
    if ($e->getCode() == '23000') {
        echo json_encode(['success' => false, 'message' => 'Запрещенная операция! Данный товар в настоящее время фигурирует в активных заказах покупателей. Удаление заблокировано структурой СУБД для обеспечения ссылочной целостности.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Внутренняя ошибка СУБД: ' . $e->getMessage()]);
    }
}