<?php
require_once __DIR__ . '/config/database.php';

$brands = $pdo->query('SELECT name FROM brands ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query('SELECT name FROM categories ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
$cities = ['Алматы', 'Астана', 'Шымкент', 'Қарағанды', 'Ақтөбе', 'Атырау', 'Павлодар', 'Өскемен', 'Ақтау', 'Тараз'];
$transmissions = ['Автомат', 'Механика', 'Робот', 'Вариатор'];
$fuelTypes = ['Бензин', 'Дизель', 'Гибрид', 'Электро', 'Газ-бензин'];

$brand = trim($_GET['brand'] ?? '');
$model = trim($_GET['model'] ?? '');
$category = trim($_GET['category'] ?? '');
$minPrice = (int)($_GET['min_price'] ?? 0);
$maxPrice = (int)($_GET['max_price'] ?? 0);
$minYear = (int)($_GET['min_year'] ?? 0);
$maxYear = (int)($_GET['max_year'] ?? 0);
$city = trim($_GET['city'] ?? '');
$transmission = trim($_GET['transmission'] ?? '');
$fuelType = trim($_GET['fuel_type'] ?? '');
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 6;

$saveNotice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_search') {
    verify_csrf();
    $user = require_login($pdo);
    $sBrand = trim($_POST['brand'] ?? '');
    $sModel = trim($_POST['model'] ?? '');
    $sMaxPrice = max(0, (int)($_POST['max_price'] ?? 0));
    $sCity = trim($_POST['city'] ?? '');
    if ($sBrand !== '' || $sModel !== '' || $sMaxPrice > 0 || $sCity !== '') {
        $ins = $pdo->prepare('INSERT INTO saved_searches (user_id, brand, model, max_price, city) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([(int)$user['id'], $sBrand, $sModel, $sMaxPrice, $sCity]);
        $saveNotice = 'Іздеу сақталды! Жаңа хабарландыруларды Таңдаулылар бөлімінен көре аласыз.';
    }
}

$where = [];
$params = [];

if ($brand !== '') {
    $where[] = 'b.name = :brand';
    $params[':brand'] = $brand;
}
if ($model !== '') {
    $where[] = "CONCAT(b.name, ' ', c.model) LIKE :model";
    $params[':model'] = '%' . $model . '%';
}
if ($category !== '') {
    $where[] = 'cat.name = :category';
    $params[':category'] = $category;
}
if ($minPrice > 0) {
    $where[] = 'c.price >= :min_price';
    $params[':min_price'] = $minPrice;
}
if ($maxPrice > 0) {
    $where[] = 'c.price <= :max_price';
    $params[':max_price'] = $maxPrice;
}
if ($minYear > 0) {
    $where[] = 'c.year >= :min_year';
    $params[':min_year'] = $minYear;
}
if ($maxYear > 0) {
    $where[] = 'c.year <= :max_year';
    $params[':max_year'] = $maxYear;
}
if ($city !== '') {
    $where[] = 'c.city = :city';
    $params[':city'] = $city;
}
if ($transmission !== '') {
    $where[] = 'c.transmission = :transmission';
    $params[':transmission'] = $transmission;
}
if ($fuelType !== '') {
    $where[] = 'c.fuel_type = :fuel_type';
    $params[':fuel_type'] = $fuelType;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$orderSql = match ($sort) {
    'price_asc' => 'c.price ASC, c.id DESC',
    'price_desc' => 'c.price DESC, c.id DESC',
    default => 'c.created_at DESC, c.id DESC',
};

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    {$whereSql}
");
$countStmt->execute($params);
$totalCars = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalCars / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$listStmt = $pdo->prepare("
    SELECT c.*, b.name AS brand_name, cat.name AS category_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    {$whereSql}
    ORDER BY {$orderSql}
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $listStmt->bindValue($key, $val);
}
$listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$cars = $listStmt->fetchAll();

$authUser = current_user($pdo);
$isAdmin = $authUser && ($authUser['role'] === 'admin');
$pageTitle = 'Көліктер каталогы — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Автосалон каталогы</div>
        <h1 class="section-title">Көліктер каталогы</h1>
        <p style="color:#94A3B8;font-size:14px;">Табылған көліктер саны: <?= $totalCars ?></p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <?php if ($brand !== '' || $model !== '' || $maxPrice > 0 || $city !== ''): ?>
          <form method="POST" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_search">
            <input type="hidden" name="brand" value="<?= e($brand) ?>">
            <input type="hidden" name="model" value="<?= e($model) ?>">
            <input type="hidden" name="max_price" value="<?= (int)$maxPrice ?>">
            <input type="hidden" name="city" value="<?= e($city) ?>">
            <button type="submit" class="btn btn-outline">Іздеуді сақтау</button>
          </form>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
          <a href="add-car.php" class="btn btn-primary">+ Көлік қосу</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($saveNotice): ?>
      <div class="alert alert-success" style="margin-bottom:20px;">
        <?= e($saveNotice) ?> <a href="favorites.php" style="font-weight:700;text-decoration:underline;">Ашу →</a>
      </div>
    <?php endif; ?>

    <form method="GET" action="cars.php" class="card-box" style="margin-bottom:28px;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
        <div class="form-field">
          <label>Марка</label>
          <select name="brand" class="form-control">
            <option value="">Барлығы</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= e($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label>Модель</label>
          <input type="text" name="model" value="<?= e($model) ?>" class="form-control" placeholder="Camry, K5...">
        </div>

        <div class="form-field">
          <label>Шанақ түрі</label>
          <select name="category" class="form-control">
            <option value="">Барлығы</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label>Баға (бастап ₸)</label>
          <input type="number" name="min_price" value="<?= $minPrice ?: '' ?>" class="form-control" placeholder="0">
        </div>

        <div class="form-field">
          <label>Баға (дейін ₸)</label>
          <input type="number" name="max_price" value="<?= $maxPrice ?: '' ?>" class="form-control" placeholder="70000000">
        </div>

        <div class="form-field">
          <label>Жылы (бастап)</label>
          <input type="number" name="min_year" value="<?= $minYear ?: '' ?>" class="form-control" placeholder="2018">
        </div>

        <div class="form-field">
          <label>Жылы (дейін)</label>
          <input type="number" name="max_year" value="<?= $maxYear ?: '' ?>" class="form-control" placeholder="2026">
        </div>

        <div class="form-field">
          <label>Қала</label>
          <select name="city" class="form-control">
            <option value="">Барлық қала</option>
            <?php foreach ($cities as $c): ?>
              <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label>Беріліс қорабы</label>
          <select name="transmission" class="form-control">
            <option value="">Барлығы</option>
            <?php foreach ($transmissions as $t): ?>
              <option value="<?= e($t) ?>" <?= $transmission === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label>Отын түрі</label>
          <select name="fuel_type" class="form-control">
            <option value="">Барлығы</option>
            <?php foreach ($fuelTypes as $f): ?>
              <option value="<?= e($f) ?>" <?= $fuelType === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label>Сұрыптау</label>
          <select name="sort" class="form-control">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Соңғы қосылғандар</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Бағасы: өсу ретімен</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Бағасы: кему ретімен</option>
          </select>
        </div>
      </div>

      <div style="margin-top:16px;display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">Сүзгілеу</button>
        <a href="cars.php" class="btn btn-outline">Тазалау</a>
      </div>
    </form>

    <?php if (empty($cars)): ?>
      <div class="card-box" style="text-align:center;padding:48px;">
        <h3>Көлік табылмады</h3>
        <p style="color:#64748B;margin-top:8px;">Сүзгі параметрлерін өзгертіп көріңіз.</p>
      </div>
    <?php else: ?>
      <div class="cars-grid">
        <?php foreach ($cars as $car): ?>
          <article class="car-card">
            <div class="car-thumb">
              <img src="<?= e($car['image_path']) ?>" alt="<?= e($car['brand_name'] . ' ' . $car['model']) ?>">
            </div>
            <div class="car-body">
              <div class="car-kicker"><?= e($car['brand_name']) ?> · <?= e($car['category_name']) ?></div>
              <h3 class="car-title"><?= e($car['brand_name'] . ' ' . $car['model']) ?></h3>
              <div class="car-price"><?= e(format_price($car['price'])) ?></div>
              <div class="car-meta">
                <?= (int)$car['year'] ?> ж. · <?= e(format_mileage($car['mileage'])) ?> · <?= e($car['transmission']) ?> · <?= e($car['city']) ?>
              </div>
              <div class="car-actions" style="display:flex;gap:8px;">
                <a href="car-details.php?id=<?= (int)$car['id'] ?>" class="btn btn-navy" style="flex:1;">Толығырақ</a>
                <a href="compare.php?add=<?= (int)$car['id'] ?>" class="btn btn-outline">Салыстыру</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination">
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php
              $queryParams = $_GET;
              $queryParams['page'] = $p;
            ?>
            <a href="cars.php?<?= e(http_build_query($queryParams)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>">
              <?= $p ?>
            </a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
