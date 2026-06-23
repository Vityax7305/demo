// main.js
const searchInput = document.getElementById('search-input');
const supplierFilter = document.getElementById('supplier-filter');
const sortSelect = document.getElementById('sort-select');
const container = document.getElementById('products-container');

let loadedProducts = [];

// --- ФУНКЦИЯ ВЫВОДА СТРОГИХ MESSAGE BOX ПО ТЗ ---
function showMessageBox(type, title, text) {
    const container = document.getElementById('message-box-container');
    
    // Выбор пиктограммы в зависимости от типа сообщения
    let icon = 'ℹ️';
    if (type === 'error') icon = '❌';
    if (type === 'warning') icon = '⚠️';

    const overlay = document.createElement('div');
    overlay.className = 'msg-box-overlay';
    overlay.innerHTML = `
        <div class="msg-box msg-${type}">
            <div class="msg-header"><span>${icon}</span> ${title}</div>
            <div class="msg-body">${text}</div>
            <button class="msg-btn" onclick="this.closest('.msg-box-overlay').remove()">Понятно</button>
        </div>
    `;
    container.appendChild(overlay);
}

// Переключение панели управления пользователями
function toggleUserManagement() {
    const sect = document.getElementById('user-management-section');
    sect.style.display = sect.style.display === 'none' ? 'block' : 'none';
}

// Назначение роли администратором в реальном времени
function changeUserRole(userId, roleId) {
    const formData = new FormData();
    formData.append('action', 'change_role');
    formData.append('user_id', userId);
    formData.append('role_id', roleId);

    fetch('admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showMessageBox('info', 'Успех', data.message);
        } else {
            showMessageBox('error', 'Ошибка изменения прав', data.message);
        }
    });
}

// Загрузка данных
function fetchProducts() {
    fetch('api.php')
        .then(response => response.json())
        .then(products => {
            loadedProducts = products;
            applyFiltersAndSort(); // Применяем фильтры и сортировку совместно в реальном времени
        })
        .catch(err => showMessageBox('error', 'Критическая ошибка', 'Не удалось загрузить данные из СУБД.'));
}

// СОВМЕСТНАЯ REAL-TIME ФИЛЬТРАЦИЯ, ПОИСК И СОРТИРОВКА
function applyFiltersAndSort() {
    let filtered = [...loadedProducts];

    // 1. Поиск в реальном времени по нескольким атрибутам одновременно (наименование, описание)
    const searchVal = searchInput ? searchInput.value.toLowerCase().trim() : '';
    if (searchVal) {
        filtered = filtered.filter(p => 
            p.product_name.toLowerCase().includes(searchVal) || 
            (p.description && p.description.toLowerCase().includes(searchVal))
        );
    }

    // 2. Фильтрация по поставщику
    const supplierVal = supplierFilter ? supplierFilter.value : '';
    if (supplierVal) {
        filtered = filtered.filter(p => p.supplier_id == supplierVal);
    }

    // 3. Сортировка с сохранением параметров во время фильтрации
    const sortVal = sortSelect ? sortSelect.value : 'price_asc';
    filtered.sort((a, b) => {
        if (sortVal === 'price_asc') return (a.price * (1 - a.current_discount/100)) - (b.price * (1 - b.current_discount/100));
        if (sortVal === 'price_desc') return (b.price * (1 - b.current_discount/100)) - (a.price * (1 - a.current_discount/100));
        if (sortVal === 'stock_asc') return a.quantity_in_stock - b.quantity_in_stock;
        if (sortVal === 'stock_desc') return b.quantity_in_stock - a.quantity_in_stock;
    });

    renderProducts(filtered);
}

// Отрендерить список
function renderProducts(products) {
    container.innerHTML = '';
    
    if (products.length === 0) {
        container.innerHTML = '<p style="padding:20px;">Товары по заданным критериям не найдены.</p>';
        return;
    }

    products.forEach(product => {
        // Определение класса подсветки по ТЗ
        let highlightClass = '';
        if (parseInt(product.quantity_in_stock) === 0) {
            highlightClass = 'out-of-stock'; // Если товара нет на складе — голубой
        } else if (parseInt(product.current_discount) > 17) {
            highlightClass = 'high-discount'; // Если скидка > 17% — цвет #FFDEAD
        }

        // Подсветка цен при наличии сниженной цены
        let priceHTML = '';
        if (parseInt(product.current_discount) > 0) {
            const finalPrice = product.price * (1 - product.current_discount / 100);
            priceHTML = `
                <span class="old-price">${product.price} руб.</span>
                <span class="current-price">${finalPrice.toFixed(2)} руб.</span>
            `;
        } else {
            priceHTML = `<span class="current-price">${product.price} руб.</span>`;
        }

        const photo = product.photo_path ? product.photo_path : 'img/picture.png';

        let adminButtons = '';
        if (typeof currentUserRole !== 'undefined' && currentUserRole === 'admin') {
            adminButtons = `
                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button onclick="editProduct(${product.id})" style="background:#ffc107; border:none; padding:5px 10px; cursor:pointer;">Редактировать</button>
                    <button onclick="deleteProduct(${product.id})" style="background:#dc3545; color:white; border:none; padding:5px 10px; cursor:pointer;">Удалить</button>
                </div>
            `;
        }

        const card = document.createElement('div');
        card.className = `product-card ${highlightClass}`;
        card.innerHTML = `
            <img src="${photo}" alt="${product.product_name}" width="150" style="object-fit: contain;">
            <div style="flex-grow: 1;">
                <h3>${product.product_name}</h3>
                <p style="color:gray; font-size:0.9em;">${product.category_name} | Производитель: ${product.manufacturer_name}</p>
                <p>${product.description || '<i>Описание отсутствует</i>'}</p>
                <p><strong>Поставщик:</strong> ${product.supplier_name}</p>
                <p><strong>Остаток на складе:</strong> ${product.quantity_in_stock} ${product.unit} ${product.current_discount > 0 ? `
                <p class="sell">(Скидка: ${product.current_discount}%)` : ''}</p>
                <div class="price-block">${priceHTML}</div>
                ${adminButtons}
            </div>
        `;
        container.appendChild(card);
    });
}

// Управление окном редактирования
const modal = document.getElementById('adminModal');
const adminForm = document.getElementById('admin-form');

function openAdminModal(action) {
    modal.style.display = 'flex';
    document.getElementById('form-action').value = action;
    adminForm.reset();
    document.getElementById('current-photo-info').innerText = '';
    if (action === 'add') {
        document.getElementById('modal-title').innerText = 'Добавление нового товара';
        document.getElementById('product-id').value = '';
    }
}

function closeAdminModal() {
    modal.style.display = 'none';
}

function editProduct(id) {
    const product = loadedProducts.find(p => p.id == id);
    if (!product) return;

    openAdminModal('edit');
    document.getElementById('modal-title').innerText = 'Редактирование товара (ID: ' + product.id + ')';
    
    document.getElementById('product-id').value = product.id;
    document.getElementById('product-name').value = product.product_name;
    document.getElementById('product-category').value = product.category_id;
    document.getElementById('product-desc').value = product.description;
    document.getElementById('product-manufacturer').value = product.manufacturer_id;
    document.getElementById('product-supplier').value = product.supplier_id;
    document.getElementById('product-price').value = product.price;
    document.getElementById('product-unit').value = product.unit;
    document.getElementById('product-stock').value = product.quantity_in_stock;
    document.getElementById('product-discount').value = product.current_discount;
    document.getElementById('current-photo-info').innerText = 'Текущее фото: ' + (product.photo_path || 'picture.png');
}

// Отправка формы с выводом полезных детальных сообщений об ошибках по ТЗ
adminForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    fetch('admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showMessageBox('info', 'Операция успешна', data.message);
            closeAdminModal();
            fetchProducts();
        } else {
            showMessageBox('error', 'Ошибка валидации данных', data.message);
        }
    })
    .catch(() => showMessageBox('error', 'Системный сбой', 'Не удалось связаться с сервером обработки данных. Попробуйте повторить попытку позже.'));
});

// Удаление товара
function deleteProduct(id) {
    // Кастомное предупреждение перед необратимой операцией
    if (!confirm('Внимание! Это действие необратимо. Вы уверены, что хотите удалить товар?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showMessageBox('info', 'Успешное удаление', data.message);
            fetchProducts();
        } else {
            showMessageBox('warning', 'Запрещенное действие', data.message);
        }
    });
}

// Слушатели событий для real-time обработки данных
if (searchInput) searchInput.addEventListener('input', applyFiltersAndSort);
if (supplierFilter) supplierFilter.addEventListener('change', applyFiltersAndSort);
if (sortSelect) sortSelect.addEventListener('change', applyFiltersAndSort);

document.addEventListener('DOMContentLoaded', fetchProducts);