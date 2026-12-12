<?php
require_once __DIR__ . '/config/database.php';

$user = require_admin($pdo);
$carId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM cars WHERE id = ? LIMIT 1');
$stmt->execute([$carId]);
$car = $stmt->fetch();

if (!$car) {
    http_response_code(404);
    exit('Көлік табылмады.');
}

$brands = $pdo->query('SELECT id, name FROM brands ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id ASC')->fetchAll();
$cities = ['Алматы', 'Астана', 'Шымкент', 'Қарағанды', 'Ақтөбе', 'Атырау', 'Павлодар', 'Өскемен', 'Ақтау', 'Тараз'];
$transmissions = ['Автомат', 'Механика', 'Робот', 'Вариатор'];
$fuelTypes = ['Бензин', 'Дизель', 'Гибрид', 'Электро', 'Газ-бензин'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $brandId = (int)($_POST['brand_id'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 1);
    $model = trim($_POST['model'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $year = (int)($_POST['year'] ?? 0);
    $mileage = (int)($_POST['mileage'] ?? 0);
    $engineVolume = trim($_POST['engine_volume'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $fuelType = trim($_POST['fuel_type'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($brandId <= 0 || $model === '' || $price < 100000 || $year < 1960 || $year > 2027 || $engineVolume === '' || $city === '' || $description === '') {
        $error = 'Барлық өрістерді дұрыс толтырыңыз.';
    } else {
        $uploadError = '';
        $uploadedFront = handle_car_image_upload($_FILES['image'] ?? [], $uploadError);
        $uploadedRear = $uploadError === '' ? handle_car_image_upload($_FILES['image_rear'] ?? [], $uploadError) : null;
        $uploadedInterior = $uploadError === '' ? handle_car_image_upload($_FILES['image_interior'] ?? [], $uploadError) : null;

        if ($uploadError !== '') {
            $error = $uploadError;
        } else {
            $imagePath = $uploadedFront ?: ($car['image_path'] ?: 'assets/images/default-car.svg');
            $imageRear = $uploadedRear ?: ($car['image_rear'] ?? 'assets/images/rear-sedan.svg');
            $imageInterior = $uploadedInterior ?: ($car['image_interior'] ?? 'assets/images/interior-luxury.svg');

            $upd = $pdo->prepare('
                UPDATE cars
                SET brand_id = ?, category_id = ?, model = ?, price = ?, year = ?, mileage = ?,
                    engine_volume = ?, transmission = ?, fuel_type = ?, city = ?, description = ?,
                    image_path = ?, image_rear = ?, image_interior = ?
                WHERE id = ?
            ');
            $upd->execute([
                $brandId,
                $categoryId,
                $model,
                $price,
                $year,
                $mileage,
                $engineVolume,
                $transmission,
                $fuelType,
                $city,
                $description,
                $imagePath,
                $imageRear,
                $imageInterior,
                $carId,
            ]);
            header("Location: car-details.php?id={$carId}");
            exit;
        }
    }
}

$pageTitle = 'Көлік ақпаратын өңдеу — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:860px;">
    <div class="card-box">
      <div class="section-kicker">Әкімші редакторы</div>
      <h1 style="font-size:26px;">Көлік ақпаратын өңдеу</h1>

      <?php if ($error): ?>
        <div class="alert alert-error" style="margin-top:16px;"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" style="margin-top:24px;display:flex;flex-direction:column;gap:18px;">
        <?= csrf_field() ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
          <div class="form-field">
            <label>Марка</label>
            <select name="brand_id" class="form-control" required>
              <?php foreach ($brands as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= (int)$car['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>>
                  <?= e($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Модель</label>
            <input type="text" name="model" value="<?= e($car['model']) ?>" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Шанақ түрі</label>
            <select name="category_id" class="form-control">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$car['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Бағасы (₸)</label>
            <input type="number" name="price" value="<?= (int)$car['price'] ?>" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Шыққан жылы</label>
            <input type="number" name="year" value="<?= (int)$car['year'] ?>" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Жүрген жолы (км)</label>
            <input type="number" name="mileage" value="<?= (int)$car['mileage'] ?>" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Қозғалтқыш көлемі</label>
            <input type="text" name="engine_volume" value="<?= e($car['engine_volume']) ?>" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Беріліс қорабы</label>
            <select name="transmission" class="form-control" required>
              <?php foreach ($transmissions as $t): ?>
                <option value="<?= e($t) ?>" <?= $car['transmission'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Отын түрі</label>
            <select name="fuel_type" class="form-control" required>
              <?php foreach ($fuelTypes as $f): ?>
                <option value="<?= e($f) ?>" <?= $car['fuel_type'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Қала</label>
            <select name="city" class="form-control" required>
              <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>" <?= $car['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label>Сипаттамасы</label>
          <textarea name="description" rows="4" class="form-control" required><?= e($car['description']) ?></textarea>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
          <div class="form-field">
            <label>Алдыңғы сурет</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview-target="carEditFront" class="form-control" style="padding-top:8px;">
            <img id="carEditFront" src="<?= e($car['image_path']) ?>" alt="Алды" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
          <div class="form-field">
            <label>Артқы сурет</label>
            <input type="file" name="image_rear" accept="image/jpeg,image/png,image/webp" data-preview-target="carEditRear" class="form-control" style="padding-top:8px;">
            <img id="carEditRear" src="<?= e($car['image_rear'] ?? 'assets/images/rear-sedan.svg') ?>" alt="Арты" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
          <div class="form-field">
            <label>Салон суреті</label>
            <input type="file" name="image_interior" accept="image/jpeg,image/png,image/webp" data-preview-target="carEditInterior" class="form-control" style="padding-top:8px;">
            <img id="carEditInterior" src="<?= e($car['image_interior'] ?? 'assets/images/interior-luxury.svg') ?>" alt="Салон" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
          <a href="admin.php" class="btn btn-outline">Болдырмау</a>
          <button type="submit" class="btn btn-primary">Сақтау</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
