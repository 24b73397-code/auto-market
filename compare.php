<?php
require_once __DIR__ . '/config/database.php';

$idsParam = trim($_GET['ids'] ?? '');
$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsParam)), fn($v) => $v > 0)));
if (isset($_GET['add'])) {
    $addId = (int)$_GET['add'];
    if ($addId > 0 && !in_array($addId, $ids, true) && count($ids) < 3) {
        $ids[] = $addId;
    }
}
if (isset($_GET['remove'])) {
    $remId = (int)$_GET['remove'];
    $ids = array_values(array_filter($ids, fn($v) => $v !== $remId));
}
$ids = array_slice($ids, 0, 3);

$compareCars = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT c.*, b.name AS brand_name, cat.name AS category_name
        FROM cars c
        JOIN brands b ON b.id = c.brand_id
        JOIN categories cat ON cat.id = c.category_id
        WHERE c.id IN ({$placeholders})
    ");
    $stmt->execute($ids);
    $compareCars = $stmt->fetchAll();
}

$allCars = $pdo->query("
    SELECT c.id, c.model, c.year, c.price, b.name AS brand_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    ORDER BY c.id ASC
")->fetchAll();

$minPrice = count($compareCars) > 1 ? min(array_column($compareCars, 'price')) : null;
$maxYear = count($compareCars) > 1 ? max(array_column($compareCars, 'year')) : null;
$minMileage = count($compareCars) > 1 ? min(array_column($compareCars, 'mileage')) : null;

$pageTitle = 'Көліктерді салыстыру — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px;">
      <a href="compare.php" class="btn btn-primary">Салыстыру</a>
      <a href="calculator.php" class="btn btn-outline">Несие калькуляторы</a>
      <a href="estimate.php" class="btn btn-outline">Баға бағалау</a>
      <a href="map.php" class="btn btn-outline">Картадан іздеу</a>
      <a href="plates.php" class="btn btn-outline">Нөмірлер</a>
    </div>

    <div class="section-header">
      <div>
        <h1 class="section-title">Көліктерді салыстыру</h1>
        <p style="color:#94A3B8;font-size:14px;">Екі немесе үш көлікті таңдап, бағасы, жылы, жүрісі және сипаттамасын қатар салыстырыңыз</p>
      </div>

      <?php if (count($ids) < 3): ?>
        <form method="GET" style="display:flex;gap:8px;">
          <input type="hidden" name="ids" value="<?= e(implode(',', $ids)) ?>">
          <select name="add" class="form-control">
            <option value="">Көлік қосу...</option>
            <?php foreach ($allCars as $item): ?>
              <?php if (!in_array((int)$item['id'], $ids, true)): ?>
                <option value="<?= (int)$item['id'] ?>">
                  <?= e($item['brand_name'] . ' ' . $item['model']) ?> (<?= (int)$item['year'] ?>) — <?= e(format_price($item['price'])) ?>
                </option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">Қосу</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (empty($compareCars)): ?>
      <div class="card-box" style="text-align:center;padding:48px;">
        <h3>Салыстыру үшін көлік таңдаңыз</h3>
        <p style="color:#94A3B8;margin-top:8px;">Жоғарыдағы тізімнен 2–3 көлікті қосыңыз.</p>
      </div>
    <?php else: ?>
      <div class="card-box" style="overflow-x:auto;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Сипаттама</th>
              <?php foreach ($compareCars as $car): ?>
                <th>
                  <a href="car-details.php?id=<?= (int)$car['id'] ?>" style="color:#FFFFFF;"><?= e($car['brand_name'] . ' ' . $car['model']) ?></a>
                  <div>
                    <a href="compare.php?ids=<?= e(implode(',', $ids)) ?>&remove=<?= (int)$car['id'] ?>" style="font-size:12px;color:#FCA5A5;">Өшіру</a>
                  </div>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Бағасы</td>
              <?php foreach ($compareCars as $car): ?>
                <td>
                  <strong><?= e(format_price($car['price'])) ?></strong>
                  <?php if ($minPrice !== null && (int)$car['price'] === (int)$minPrice): ?>
                    <div style="font-size:12px;color:#6EE7B7;">Ең тиімді баға</div>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Шыққан жылы</td>
              <?php foreach ($compareCars as $car): ?>
                <td>
                  <?= (int)$car['year'] ?> ж.
                  <?php if ($maxYear !== null && (int)$car['year'] === (int)$maxYear): ?>
                    <div style="font-size:12px;color:#FF4D00;">Ең жаңа жыл</div>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Жүрген жолы</td>
              <?php foreach ($compareCars as $car): ?>
                <td>
                  <?= e(format_mileage($car['mileage'])) ?>
                  <?php if ($minMileage !== null && (int)$car['mileage'] === (int)$minMileage): ?>
                    <div style="font-size:12px;color:#059669;">Ең аз жүріс</div>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Қозғалтқыш</td>
              <?php foreach ($compareCars as $car): ?>
                <td><?= e($car['engine_volume']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Беріліс қорабы</td>
              <?php foreach ($compareCars as $car): ?>
                <td><?= e($car['transmission']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Отын түрі</td>
              <?php foreach ($compareCars as $car): ?>
                <td><?= e($car['fuel_type']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <td>Қала</td>
              <?php foreach ($compareCars as $car): ?>
                <td><?= e($car['city']) ?></td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
