<?php
require_once __DIR__ . '/config/database.php';

$brands = $pdo->query('SELECT name FROM brands ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);
$brand = trim($_POST['brand'] ?? 'Toyota');
$model = trim($_POST['model'] ?? 'Camry');
$year = (int)($_POST['year'] ?? 2020);
$mileage = max(0, (int)($_POST['mileage'] ?? 75000));
$condition = $_POST['condition'] ?? 'Жақсы';

$estimate = null;
$comparables = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('
        SELECT c.*, b.name AS brand_name
        FROM cars c
        JOIN brands b ON b.id = c.brand_id
        WHERE b.name = ?
    ');
    $stmt->execute([$brand]);
    $pool = $stmt->fetchAll();

    if ($model !== '') {
        $modelPool = array_values(array_filter($pool, fn($c) => stripos($c['model'], $model) !== false));
        if (!empty($modelPool)) {
            $pool = $modelPool;
        }
    }
    if (empty($pool)) {
        $pool = $pdo->query('SELECT c.*, b.name AS brand_name FROM cars c JOIN brands b ON b.id = c.brand_id LIMIT 20')->fetchAll();
    }

    $avgPrice = array_sum(array_column($pool, 'price')) / count($pool);
    $avgYear = array_sum(array_column($pool, 'year')) / count($pool);
    $avgMileage = array_sum(array_column($pool, 'mileage')) / count($pool);

    $yearFactor = pow(1.075, max(-10, min(8, $year - $avgYear)));
    $mileageFactor = max(0.65, min(1.2, 1 - (($mileage - $avgMileage) / 1000) * 0.0014));
    $condFactor = $condition === 'Өте жақсы' ? 1.06 : ($condition === 'Орташа' ? 0.91 : 1.0);

    $estimated = max(1500000, (int)(round(($avgPrice * $yearFactor * $mileageFactor * $condFactor) / 50000) * 50000));
    $estimate = [
        'price' => $estimated,
        'min' => (int)(round(($estimated * 0.92) / 50000) * 50000),
        'max' => (int)(round(($estimated * 1.08) / 50000) * 50000),
    ];
    $comparables = array_slice($pool, 0, 3);
}

$pageTitle = 'Көлік бағасын бағалау — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px;">
      <a href="compare.php" class="btn btn-outline">Салыстыру</a>
      <a href="calculator.php" class="btn btn-outline">Несие калькуляторы</a>
      <a href="estimate.php" class="btn btn-primary">Баға бағалау</a>
      <a href="map.php" class="btn btn-outline">Картадан іздеу</a>
      <a href="plates.php" class="btn btn-outline">Нөмірлер</a>
    </div>

    <div class="section-header">
      <div>
        <h1 class="section-title">Көлік бағасын бағалау</h1>
        <p style="color:#94A3B8;font-size:14px;">Марка, модель, жыл және жүріс бойынша нарықтық құнын есептеңіз</p>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;align-items:start;">
      <form method="POST" class="card-box" style="display:flex;flex-direction:column;gap:14px;">
        <div class="form-field">
          <label>Марка</label>
          <select name="brand" class="form-control">
            <?php foreach ($brands as $b): ?>
              <option value="<?= e($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label>Модель</label>
          <input type="text" name="model" value="<?= e($model) ?>" class="form-control" placeholder="Camry, Tucson...">
        </div>
        <div class="form-field">
          <label>Шыққан жылы</label>
          <input type="number" name="year" value="<?= (int)$year ?>" min="1990" max="2026" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Жүрген жолы (км)</label>
          <input type="number" name="mileage" value="<?= (int)$mileage ?>" min="0" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Жағдайы</label>
          <select name="condition" class="form-control">
            <option value="Өте жақсы" <?= $condition === 'Өте жақсы' ? 'selected' : '' ?>>Өте жақсы</option>
            <option value="Жақсы" <?= $condition === 'Жақсы' ? 'selected' : '' ?>>Жақсы</option>
            <option value="Орташа" <?= $condition === 'Орташа' ? 'selected' : '' ?>>Орташа</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Бағаны есептеу</button>
      </form>

      <div>
        <?php if ($estimate): ?>
          <div class="card-box" style="background:#0B0B0D;color:#FFFFFF;margin-bottom:20px;">
            <div style="font-size:12px;color:#FF4D00;text-transform:uppercase;font-weight:700;">Болжамды нарықтық баға</div>
            <div style="font-size:34px;font-weight:800;margin-top:8px;font-variant-numeric:tabular-nums;"><?= e(format_price($estimate['price'])) ?></div>
            <p style="margin-top:8px;color:#CBD5E1;font-size:14px;">
              Диапазон: <?= e(format_price($estimate['min'])) ?> — <?= e(format_price($estimate['max'])) ?>
            </p>
          </div>

          <?php if (!empty($comparables)): ?>
            <div class="card-box">
              <h3>Салыстырмалы ұқсас көліктер</h3>
              <div style="margin-top:12px;display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($comparables as $c): ?>
                  <a href="car-details.php?id=<?= (int)$c['id'] ?>" style="display:flex;justify-content:space-between;padding:10px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#E2E8F0;">
                    <span><strong><?= e($c['brand_name'] . ' ' . $c['model']) ?></strong> (<?= (int)$c['year'] ?> ж.)</span>
                    <strong style="color:#FF4D00;"><?= e(format_price($c['price'])) ?></strong>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="card-box" style="text-align:center;padding:48px;">
            <p style="color:#94A3B8;">Деректерді енгізіп «Бағаны есептеу» батырмасын басыңыз.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
