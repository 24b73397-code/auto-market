<?php
require_once __DIR__ . '/config/database.php';

$showrooms = city_showrooms();
$counts = [];
$rows = $pdo->query('SELECT city, COUNT(*) AS cnt, ROUND(AVG(price)) AS avg_price FROM cars GROUP BY city')->fetchAll();
foreach ($rows as $r) {
    $counts[$r['city']] = $r;
}

$selectedCity = trim($_GET['city'] ?? 'Алматы');
if (!isset($showrooms[$selectedCity])) {
    $selectedCity = 'Алматы';
}
$selectedShowroomList = $showrooms[$selectedCity]['addresses'] ?? [];

$stmt = $pdo->prepare('
    SELECT c.*, b.name AS brand_name, cat.name AS category_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    WHERE c.city = ?
    ORDER BY c.id ASC
');
$stmt->execute([$selectedCity]);
$cityCars = $stmt->fetchAll();

$pageTitle = 'Картадан көлік іздеу — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px;">
      <a href="compare.php" class="btn btn-outline">Салыстыру</a>
      <a href="calculator.php" class="btn btn-outline">Несие калькуляторы</a>
      <a href="estimate.php" class="btn btn-outline">Баға бағалау</a>
      <a href="map.php" class="btn btn-primary">Картадан іздеу</a>
      <a href="plates.php" class="btn btn-outline">Нөмірлер</a>
    </div>

    <div class="section-header">
      <div>
        <div class="section-kicker">Автосалондар картасы</div>
        <h1 class="section-title">Картадан көлік іздеу</h1>
        <p style="color:#94A3B8;font-size:14px;">Қаланы таңдап, нақты мекенжайлар мен көліктерді көріңіз</p>
      </div>
      <a href="cars.php?city=<?= urlencode($selectedCity) ?>" class="btn btn-primary">
        <?= e($selectedCity) ?> каталогын ашу (<?= count($cityCars) ?>)
      </a>
    </div>

    <div class="card-box" style="margin-bottom:24px;">
      <svg viewBox="0 0 800 440" style="width:100%;max-height:400px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
        <path d="M 78 248 L 95 205 L 145 170 L 210 120 L 285 92 L 365 72 L 455 56 L 545 64 L 620 96 L 690 128 L 748 168 L 725 222 L 668 258 L 624 316 L 560 356 L 478 368 L 415 352 L 365 318 L 285 288 L 222 276 L 168 320 L 114 334 L 92 288 Z" fill="#181A20" stroke="#475569" stroke-width="2" />
        <?php foreach ($showrooms as $cName => $info): ?>
          <?php
            $x = (($info['lng'] - 46.5) / (87.5 - 46.5)) * 720 + 40;
            $y = ((55.5 - $info['lat']) / (55.5 - 40.5)) * 360 + 40;
            $cnt = (int)($counts[$cName]['cnt'] ?? 0);
            $active = $cName === $selectedCity;
          ?>
          <a href="map.php?city=<?= urlencode($cName) ?>">
            <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="<?= $active ? 18 : 13 ?>" fill="<?= $active ? '#FF4D00' : '#1E293B' ?>" stroke="#FFFFFF" stroke-width="2.5" />
            <text x="<?= round($x, 1) ?>" y="<?= round($y + 4, 1) ?>" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="700"><?= $cnt ?></text>
            <text x="<?= round($x, 1) ?>" y="<?= round($y + 30, 1) ?>" text-anchor="middle" fill="#E2E8F0" font-size="12" font-weight="600"><?= e($cName) ?></text>
          </a>
        <?php endforeach; ?>
      </svg>

      <div style="margin-top:14px;display:flex;flex-wrap:wrap;gap:8px;">
        <?php foreach ($showrooms as $cName => $info): ?>
          <?php $cnt = (int)($counts[$cName]['cnt'] ?? 0); ?>
          <a href="map.php?city=<?= urlencode($cName) ?>" class="btn <?= $cName === $selectedCity ? 'btn-primary' : 'btn-outline' ?>" style="padding:6px 12px;font-size:13px;">
            <?= e($cName) ?> (<?= $cnt ?>)
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card-box" style="margin-bottom:28px;">
      <div class="section-kicker">Нақты мекенжайлар</div>
      <h2 style="font-size:20px;margin-bottom:16px;"><?= e($selectedCity) ?> қаласындағы шоурум мекенжайлары</h2>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;">
        <?php foreach ($selectedShowroomList as $addr): ?>
          <div style="background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;padding:16px;">
            <div style="font-weight:700;color:#FFFFFF;font-size:15px;"><?= e($addr['name']) ?></div>
            <div style="color:#FF4D00;font-weight:600;font-size:14px;margin-top:6px;"><?= e($addr['address']) ?></div>
            <div style="color:#94A3B8;font-size:13px;margin-top:6px;">Тел: <?= e($addr['phone']) ?></div>
            <div style="color:#94A3B8;font-size:12px;margin-top:2px;"><?= e($addr['hours']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <h2 style="margin-bottom:16px;"><?= e($selectedCity) ?> қаласындағы көліктер (<?= count($cityCars) ?>)</h2>
    <div class="cars-grid">
      <?php foreach ($cityCars as $car): ?>
        <article class="car-card">
          <div class="car-thumb">
            <img src="<?= e($car['image_path']) ?>" alt="<?= e($car['brand_name'] . ' ' . $car['model']) ?>">
          </div>
          <div class="car-body">
            <div class="car-kicker"><?= e($car['brand_name']) ?> · <?= e($car['category_name']) ?></div>
            <h3 class="car-title"><?= e($car['brand_name'] . ' ' . $car['model']) ?></h3>
            <div class="car-price"><?= e(format_price($car['price'])) ?></div>
            <div class="car-meta">
              <?= (int)$car['year'] ?> ж. · <?= e(format_mileage($car['mileage'])) ?> · <?= e($car['transmission']) ?>
            </div>
            <div class="car-actions">
              <a href="car-details.php?id=<?= (int)$car['id'] ?>" class="btn btn-navy" style="width:100%;">Толығырақ</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
