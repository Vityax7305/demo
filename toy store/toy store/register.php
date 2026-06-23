<?php
// register.php
session_start();
require 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fio = trim($_POST['fio'] ?? '');
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($fio) && !empty($login) && !empty($password)) {
        // 1. Проверяем, существует ли уже пользователь с таким логином
        $stmt = $pdo->prepare('SELECT id FROM users WHERE login = :login');
        $stmt->execute(['login' => $login]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким логином уже существует';
        } else {
            // 2. Ищем ID роли 'client' в базе данных (по умолчанию это 3)
            $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE role_name = "client" LIMIT 1');
            $roleStmt->execute();
            $role = $roleStmt->fetch();
            $role_id = $role ? $role['id'] : 3; 

            // 3. Записываем нового пользователя в базу
            // Пароль сохраняется в открытом виде для соответствия вашему index.php
            $insertStmt = $pdo->prepare('
                INSERT INTO users (fio, login, password, role_id) 
                VALUES (:fio, :login, :password, :role_id)
            ');
            
            try {
                $insertStmt->execute([
                    'fio' => $fio,
                    'login' => $login,
                    'password' => $password,
                    'role_id' => $role_id
                ]);
                $success = 'Регистрация успешно завершена!';
            } catch (PDOException $e) {
                $error = 'Ошибка базы данных при регистрации: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Пожалуйста, заполните все обязательные поля';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display: flex; justify-content: center; align-items: center; height: 90vh;">

    <div style="background: white; padding: 30px; border: 1px solid #ccc; border-radius: 5px; width: 300px;">
        <h2>Регистрация</h2>
        
        <?php if ($error): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p style="color: green; font-weight: bold;"><?= htmlspecialchars($success) ?></p>
            <p style="margin-top: 15px;">
                <a href="index.php" style="display: block; text-align: center; padding: 10px; background: #007BFF; color: white; text-decoration: none; border-radius: 3px;">Перейти к входу</a>
            </p>
        <?php else: ?>

            <form method="POST" action="register.php">
                <div style="margin-bottom: 15px;">
                    <label>ФИО *:</label><br>
                    <input type="text" name="fio" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Логин *:</label><br>
                    <input type="text" name="login" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Пароль *:</label><br>
                    <input type="password" name="password" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <button type="submit" style="width: 100%; padding: 10px; background: #28a745; color: white; border: none; cursor: pointer; margin-bottom: 10px;">Зарегистрироваться</button>
                
                <div style="text-align: center; margin-top: 15px; font-size: 0.9em;">
                    <a href="index.php" style="color: #007BFF; text-decoration: none;">Уже есть аккаунт? Войти</a>
                </div>
            </form>

        <?php endif; ?>
    </div>

</body>
</html>