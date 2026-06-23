<?php
// index.php
session_start();
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guest_login'])) {
        $_SESSION['user_role'] = 'guest';
        $_SESSION['user_fio'] = 'Гость';
        header('Location: products.php');
        exit;
    }

    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($login) && !empty($password)) {
        $stmt = $pdo->prepare('
            SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.login = :login
        ');
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();

        // Проверка пароля (если в вашей структуре БД колонка называется по-другому, замените 'password' на имя колонки)
        if ($user && $user['password'] === $password) {
            $_SESSION['user_role'] = $user['role_name'];
            $_SESSION['user_fio'] = $user['fio'];
            header('Location: products.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль';
        }
    } else {
        $error = 'Пожалуйста, заполните все поля';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Авторизация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display: flex; justify-content: center; align-items: center; height: 90vh;">

    <div style="background: white; padding: 30px; border: 1px solid #ccc; border-radius: 5px; width: 300px;">
        <h2>Вход в систему</h2>
        
        <?php if ($error): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <div style="margin-bottom: 15px;">
                <label>Логин:</label><br>
                <input type="text" name="login" style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <div style="margin-bottom: 15px;">
                <label>Пароль:</label><br>
                <input type="password" name="password" style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <button type="submit" style="width: 100%; padding: 10px; background: #007BFF; color: white; border: none; cursor: pointer; margin-bottom: 10px;">Войти</button>
            <button type="submit" name="guest_login" style="width: 100%; padding: 10px; background: #6c757d; color: white; border: none; cursor: pointer; margin-bottom: 10px;">Войти как гость</button>
            
            <div style="text-align: center; margin-top: 15px; font-size: 0.9em; border-top: 1px solid #eee; padding-top: 10px;">
                <a href="register.php" style="color: #28a745; text-decoration: none; font-weight: bold;">Нет аккаунта? Зарегистрироваться</a>
            </div>
        </form>
    </div>

</body>
</html>