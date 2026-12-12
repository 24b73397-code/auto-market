<?php
require_once __DIR__ . '/config/database.php';

$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'remove') {
        $carId = (int)($_POST['car_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND car_id = ?');
        $del->execute([(int)$user['id'], $carId]);
    } elseif ($action === 'delete_search') {
        $searchId = (int)($_POST['search_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM saved_searches WHERE id = ? AND user_id = ?');
        $del->execute([$searchId, (int)$user['id']]);
    }
    header('Location: favorites.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT c.*, b.name AS brand_name, cat.name AS category_name
    FROM favorites f
    JOIN cars c ON c.id = f.car_id
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
');
$stmt->execute([(int)$user['id']]);
$favorites = $stmt->fetchAll();

$searchStmt = $pdo->prepare('SELECT * FROM saved_searches WHERE user_id = ? ORDER BY created_at DESC');
$searchStmt->execute([(int)$user['id']]);
$savedSearches = $searchStmt->fetchAll();

$pageTitle = 'Таңдаулылар және сақталған іздеу — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Таңдаулылар және сақталған іздеу</h1>
        <p style="color:#94A3B8;font-size:14px;">
          Таңдаулылар (<?= count($favorites) ?>) · Сақталған іздеулер (<?= count($savedSearches) ?>)
        </p>
      </div>
      <a href="cars.php" class="btn btn-primary">Каталогтан іздеу сақтау</a>
    </div>

    <div class="card-box" style="margin-bottom:28px;">
      <h3>Сақталған іздеулер және сәйкес хабарландырулар</h3>
      <?php if (empty($savedSearches)): ?>
        <p style="color:#94A3B8;margin-top:10px;">Әзірше сақталған іздеу жоқ. Каталог бетінен сүзгі таңдап «Іздеуді сақтау» батырмасын басыңыз.</p>
      <?php else: ?>
        <div style="margin-top:14px;display:flex;flex-direction:column;gap:14px;">
          <?php foreach ($savedSearches as $s): ?>
            <?php
              $w = [];
              $p = [];
              if ($s['brand'] !== '') { $w[] = 'b.name = ?'; $p[] = $s['brand']; }
              if ($s['model'] !== '') { $w[] = 'c.model LIKE ?'; $p[] = '%' . $s['model'] . '%'; }
              if ((int)$s['max_price'] > 0) { $w[] = 'c.price <= ?'; $p[] = (int)$s['max_price']; }
              if ($s['city'] !== '') { $w[] = 'c.city = ?'; $p[] = $s['city']; }
              $wSql = $w ? ('WHERE ' . implode(' AND ', $w)) : '';
              $mStmt = $pdo->prepare("SELECT c.id, c.model, c.price, c.year, b.name AS brand_name FROM cars c JOIN brands b ON b.id = c.brand_id {$wSql} ORDER BY c.created_at DESC LIMIT 3");
              $mStmt->execute($p);
              $matches = $mStmt->fetchAll();
            ?>
            <div style="padding:14px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <div>
                  <strong style="color:#FFFFFF;"><?= e(trim($s['brand'] . ' ' . $s['model'] . ' ' . $s['city']) ?: 'Іздеу') ?></strong>
                  <?php if ((int)$s['max_price'] > 0): ?> · <?= e(format_price($s['max_price'])) ?> дейін<?php endif; ?>
                  <div style="font-size:13px;color:#FF4D00;">Талапқа сай хабарландырулар: <?= count($matches) ?>+</div>
                </div>
                <form method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_search">
                  <input type="hidden" name="search_id" value="<?= (int)$s['id'] ?>">
                  <button type="submit" class="btn btn-danger" style="padding:6px 12px;font-size:13px;">Жою</button>
                </form>
              </div>
              <?php if (!empty($matches)): ?>
                <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:10px;">
                  <?php foreach ($matches as $m): ?>
                    <a href="car-details.php?id=<?= (int)$m['id'] ?>" style="padding:8px 12px;background:#131418;border:1px solid rgba(255,255,255,0.12);border-radius:8px;font-size:13px;color:#E2E8F0;">
                      <?= e($m['brand_name'] . ' ' . $m['model']) ?> (<?= (int)$m['year'] ?>) — <strong style="color:#FF4D00;"><?= e(format_price($m['price'])) ?></strong>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (empty($favorites)): ?>
      <div class="card-box" style="text-align:center;padding:48px;">
        <h3>Таңдаулылар тізімі бос</h3>
        <p style="color:#94A3B8;margin-top:8px;">Каталогтан ұнаған көліктерді сақтап алыңыз.</p>
        <a href="cars.php" class="btn btn-primary" style="margin-top:16px;">Каталогқа өту</a>
      </div>
    <?php else: ?>
      <div class="cars-grid">
        <?php foreach ($favorites as $car): ?>
          <article class="car-card">
            <div class="car-thumb">
              <img src="<?= e($car['image_path']) ?>" alt="<?= e($car['brand_name'] . ' ' . $car['model']) ?>">
            </div>
            <div class="car-body">
              <div class="car-kicker"><?= e($car['brand_name']) ?> · <?= e($car['category_name']) ?></div>
              <h3 class="car-title"><?= e($car['brand_name'] . ' ' . $car['model']) ?></h3>
              <div class="car-price"><?= e(format_price($car['price'])) ?></div>
              <div class="car-meta">
                <?= (int)$car['year'] ?> ж. · <?= e(format_mileage($car['mileage'])) ?> · <?= e($car['city']) ?>
              </div>
              <div class="car-actions">
                <a href="car-details.php?id=<?= (int)$car['id'] ?>" class="btn btn-navy" style="flex:1;">Толығырақ</a>
                <form method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                  <button type="submit" class="btn btn-danger">Өшіру</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
