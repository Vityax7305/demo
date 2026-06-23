<?php
// products.php
session_start();
require 'db.php';

if (!isset($_SESSION['user_role'])) {
    header('Location: index.php');
    exit;
}

$user_fio = $_SESSION['user_fio'] ?? 'Гость';
$user_role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Просмотр товаров</title>
    <link rel="stylesheet" href="style.css">
    <script>
        const currentUserRole = '<?= $user_role ?>';
    </script>
</head>
<body>

    <header style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 10px 20px; border-bottom: 1px solid #ddd;">
        <h2>Список товаров</h2>
        <div>
            <span style="margin-right: 15px; font-weight: bold;"><?= htmlspecialchars($user_fio) ?></span>
            <a href="logout.php">Выйти</a> 
        </div>
    </header>

    <div style="margin-top: 20px;">
        <?php if ($user_role === 'admin'): ?>
            <button onclick="openAdminModal('add')" style="padding: 10px 20px; background: #28a745; color: white; border: none; cursor: pointer;">+ Добавить товар</button>
            <button onclick="toggleUserManagement()" style="padding: 10px 20px; background: #17a2b8; color: white; border: none; cursor: pointer; margin-left: 10px;">Управление ролями</button>
        <?php endif; ?>
    </div>

    <?php if ($user_role === 'admin'): ?>
    <section id="user-management-section" style="display: none; background: white; padding: 20px; margin-top: 20px; border: 1px solid #ccc; border-radius: 5px;">
        <h3>Назначение ролей пользователям</h3>
        <table border="1" cellpadding="8" style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #eee;">
                    <th>ФИО</th>
                    <th>Логин</th>
                    <th>Текущая роль</th>
                    <th>Действие (Назначить новую роль)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $u_stmt = $pdo->query("SELECT u.id, u.fio, u.login, r.role_name, u.role_id FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.fio");
                $all_roles = $pdo->query("SELECT * FROM roles")->fetchAll();
                
                while ($u = $u_stmt->fetch()): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['fio']) ?></td>
                        <td><?= htmlspecialchars($u['login']) ?></td>
                        <td style="font-weight: bold; color: #007bff;"><?= htmlspecialchars($u['role_name']) ?></td>
                        <td>
                            <select onchange="changeUserRole(<?= $u['id'] ?>, this.value)" style="padding: 5px;">
                                <?php foreach ($all_roles as $role): ?>
                                    <option value="<?= $role['id'] ?>" <?= $role['id'] == $u['role_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($role['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <?php if (in_array($user_role, ['manager', 'admin'])): ?>
    <section class="filters" style="margin: 20px 0; display: flex; gap: 15px;">
        <input type="text" id="search-input" placeholder="Поиск по названию или описанию...">
        
        <select id="supplier-filter">
            <option value="">Все поставщики</option> 
            <?php
            $s_stmt = $pdo->query("SELECT * FROM suppliers ORDER BY supplier_name");
            while ($supplier = $s_stmt->fetch()) {
                echo '<option value="' . $supplier['id'] . '">' . htmlspecialchars($supplier['supplier_name']) . '</option>';
            }
            ?>
        </select>

        <select id="sort-select">
            <option value="price_asc">Цена (по возрастанию)</option> 
            <option value="price_desc">Цена (по убыванию)</option>
            <option value="stock_asc">Остаток (по возрастанию)</option>
            <option value="stock_desc">Остаток (по убыванию)</option>
        </select>
    </section>
    <?php endif; ?>

    <div id="products-container"></div>

    <div id="adminModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index: 999;">
        <div style="background:white; padding:25px; border-radius:5px; width:450px; max-height: 90vh; overflow-y: auto;">
            <h3 id="modal-title">Товар</h3>
            <form id="admin-form" enctype="multipart/form-data">
                <input type="hidden" name="action" id="form-action" value="add">
                <input type="hidden" name="id" id="product-id">
                
                <div style="margin-bottom:10px;">
                    <label>Наименование *:</label>
                    <input type="text" name="product_name" id="product-name" required style="width:100%;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Категория *:</label>
                    <select name="category_id" id="product-category" required style="width:100%;">
                        <?php
                        $c_stmt = $pdo->query("SELECT * FROM categories");
                        while($c = $c_stmt->fetch()) echo "<option value='{$c['id']}'>{$c['category_name']}</option>";
                        ?>
                    </select>
                </div>
                <div style="margin-bottom:10px;">
                    <label>Описание:</label>
                    <textarea name="description" id="product-desc" style="width:100%;"></textarea>
                </div>
                <div style="margin-bottom:10px;">
                    <label>Производитель *:</label>
                    <select name="manufacturer_id" id="product-manufacturer" required style="width:100%;">
                        <?php
                        $m_stmt = $pdo->query("SELECT * FROM manufacturers");
                        while($m = $m_stmt->fetch()) echo "<option value='{$m['id']}'>{$m['manufacturer_name']}</option>";
                        ?>
                    </select>
                </div>
                <div style="margin-bottom:10px;">
                    <label>Поставщик *:</label>
                    <select name="supplier_id" id="product-supplier" required style="width:100%;">
                        <?php
                        $sup_stmt = $pdo->query("SELECT * FROM suppliers");
                        while($s = $sup_stmt->fetch()) echo "<option value='{$s['id']}'>{$s['supplier_name']}</option>";
                        ?>
                    </select>
                </div>
                <div style="margin-bottom:10px;">
                    <label>Цена *:</label>
                    <input type="number" step="0.01" name="price" id="product-price" required style="width:100%;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Единица измерения *:</label>
                    <input type="text" name="unit" id="product-unit" required style="width:100%;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Количество на складе *:</label>
                    <input type="number" name="quantity_in_stock" id="product-stock" required style="width:100%;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Действующая скидка (%):</label>
                    <input type="number" name="current_discount" id="product-discount" value="0" style="width:100%;">
                </div>
                <div style="margin-bottom:15px;">
                    <label>Изображение (Ограничение: до 300x200 px):</label>
                    <input type="file" name="photo" id="product-photo" accept="image/*">
                    <div id="current-photo-info" style="font-size:0.85em; color:gray; margin-top:5px;"></div>
                </div>

                <div style="display:flex; justify-content: space-between;">
                    <button type="button" onclick="closeAdminModal()" style="background:#6c757d; color:white; padding:8px 15px; border:none; cursor:pointer;">Отмена</button>
                    <button type="submit" style="background:#007bff; color:white; padding:8px 15px; border:none; cursor:pointer;">Сохранить</button>
                </div>
            </form>
        </div>
    </div>

    <div id="message-box-container"></div>

    <script src="main.js"></script>
</body>
</html>