<?php
require_once __DIR__ . '/config/database.php';

$user = require_admin($pdo);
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
        $error = 'Барлық міндетті өрістерді дұрыс толтырыңыз.';
    } else {
        $uploadError = '';
        $uploadedFront = handle_car_image_upload($_FILES['image'] ?? [], $uploadError);
        $uploadedRear = $uploadError === '' ? handle_car_image_upload($_FILES['image_rear'] ?? [], $uploadError) : null;
        $uploadedInterior = $uploadError === '' ? handle_car_image_upload($_FILES['image_interior'] ?? [], $uploadError) : null;

        if ($uploadError !== '') {
            $error = $uploadError;
        } else {
            $imagePath = $uploadedFront ?: 'assets/images/default-car.svg';
            $imageRear = $uploadedRear ?: 'assets/images/rear-sedan.svg';
            $imageInterior = $uploadedInterior ?: 'assets/images/interior-luxury.svg';

            $stmt = $pdo->prepare('
                INSERT INTO cars (user_id, brand_id, category_id, model, price, year, mileage, engine_volume, transmission, fuel_type, city, description, image_path, image_rear, image_interior)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                (int)$user['id'],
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
            ]);
            $newId = (int)$pdo->lastInsertId();
            header("Location: car-details.php?id={$newId}");
            exit;
        }
    }
}

$pageTitle = 'Жаңа көлік қосу (Әкімші) — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:860px;">
    <div class="card-box">
      <div class="section-kicker">Тек әкімшіге рұқсат етілген</div>
      <h1 style="font-size:26px;">Жаңа көлік қосу</h1>
      <p style="color:#94A3B8;font-size:14px;margin-top:4px;">Көлік сипаттамасын және алды-арты мен салон суреттерін жүктеңіз</p>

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
                <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Модель</label>
            <input type="text" name="model" class="form-control" placeholder="Camry 75" required>
          </div>

          <div class="form-field">
            <label>Шанақ түрі</label>
            <select name="category_id" class="form-control">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Бағасы (₸)</label>
            <input type="number" name="price" min="100000" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Шыққан жылы</label>
            <input type="number" name="year" min="1960" max="2027" value="2023" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Жүрген жолы (км)</label>
            <input type="number" name="mileage" min="0" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Қозғалтқыш көлемі</label>
            <input type="text" name="engine_volume" placeholder="2.5 л" class="form-control" required>
          </div>

          <div class="form-field">
            <label>Беріліс қорабы</label>
            <select name="transmission" class="form-control" required>
              <?php foreach ($transmissions as $t): ?>
                <option value="<?= e($t) ?>"><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Отын түрі</label>
            <select name="fuel_type" class="form-control" required>
              <?php foreach ($fuelTypes as $f): ?>
                <option value="<?= e($f) ?>"><?= e($f) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label>Қала</label>
            <select name="city" class="form-control" required>
              <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label>Сипаттамасы</label>
          <textarea name="description" rows="4" class="form-control" required></textarea>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
          <div class="form-field">
            <label>Алдыңғы сурет</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview-target="carPreviewFront" class="form-control" style="padding-top:8px;">
            <img id="carPreviewFront" src="assets/images/default-car.svg" alt="Алды" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
          <div class="form-field">
            <label>Артқы сурет</label>
            <input type="file" name="image_rear" accept="image/jpeg,image/png,image/webp" data-preview-target="carPreviewRear" class="form-control" style="padding-top:8px;">
            <img id="carPreviewRear" src="assets/images/rear-sedan.svg" alt="Арты" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
          <div class="form-field">
            <label>Салон суреті</label>
            <input type="file" name="image_interior" accept="image/jpeg,image/png,image/webp" data-preview-target="carPreviewInterior" class="form-control" style="padding-top:8px;">
            <img id="carPreviewInterior" src="assets/images/interior-luxury.svg" alt="Салон" style="margin-top:10px;width:100%;height:140px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.12);">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
          <a href="admin.php" class="btn btn-outline">Болдырмау</a>
          <button type="submit" class="btn btn-primary">Жариялау</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
