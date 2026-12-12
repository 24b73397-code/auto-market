<?php
require_once __DIR__ . '/config/database.php';

$sellerId = (int)($_GET['id'] ?? 0);
if ($sellerId <= 0) {
    header('Location: cars.php');
    exit;
}

$sellerStmt = $pdo->prepare('SELECT id, full_name, phone, created_at FROM users WHERE id = ? LIMIT 1');
$sellerStmt->execute([$sellerId]);
$seller = $sellerStmt->fetch();
if (!$seller) {
    http_response_code(404);
    exit('Сатушы табылмады.');
}

$authUser = current_user($pdo);
$reviewNotice = '';
$reviewError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user = require_login($pdo);
    if ((int)$user['id'] === $sellerId) {
        $reviewError = 'Өзіңізге пікір қалдыра алмайсыз.';
    } else {
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');
        if ($rating < 1 || $rating > 5 || mb_strlen($comment) < 3) {
            $reviewError = 'Баға (1–5) мен пікір мәтінін дұрыс толтырыңыз.';
        } else {
            $ins = $pdo->prepare('INSERT INTO reviews (seller_id, author_id, rating, comment) VALUES (?, ?, ?, ?)');
            $ins->execute([$sellerId, (int)$user['id'], $rating, $comment]);
            $reviewNotice = 'Пікіріңіз сәтті сақталды!';
        }
    }
}

$statsStmt = $pdo->prepare('SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE seller_id = ?');
$statsStmt->execute([$sellerId]);
$stats = $statsStmt->fetch();

$carsStmt = $pdo->prepare('
    SELECT c.*, b.name AS brand_name, cat.name AS category_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
');
$carsStmt->execute([$sellerId]);
$cars = $carsStmt->fetchAll();

$revStmt = $pdo->prepare('
    SELECT r.*, u.full_name AS author_name
    FROM reviews r
    JOIN users u ON u.id = r.author_id
    WHERE r.seller_id = ?
    ORDER BY r.created_at DESC
');
$revStmt->execute([$sellerId]);
$reviews = $revStmt->fetchAll();

$pageTitle = $seller['full_name'] . ' — Сатушы рейтингі';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="card-box" style="margin-bottom:28px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:16px;">
      <div>
        <div class="car-kicker">Сатушы профилі</div>
        <h1 style="font-size:28px;margin-top:4px;"><?= e($seller['full_name']) ?></h1>
        <p style="margin-top:6px;color:#94A3B8;">
          ★ <?= $stats['cnt'] > 0 ? e((string)$stats['avg_rating']) : 'Жаңа' ?> (<?= (int)$stats['cnt'] ?> пікір) · <?= e($seller['phone']) ?>
        </p>
      </div>
      <a href="cars.php" class="btn btn-outline">Каталогқа қайту</a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;align-items:start;">
      <div class="card-box">
        <h3>Сатушыға баға беру</h3>
        <?php if ($reviewNotice): ?><div class="alert alert-success" style="margin-top:12px;"><?= e($reviewNotice) ?></div><?php endif; ?>
        <?php if ($reviewError): ?><div class="alert alert-error" style="margin-top:12px;"><?= e($reviewError) ?></div><?php endif; ?>

        <?php if (!$authUser): ?>
          <p style="margin-top:12px;color:#94A3B8;">Пікір қалдыру үшін <a href="login.php" style="color:#FF4D00;font-weight:700;">жүйеге кіріңіз</a>.</p>
        <?php else: ?>
          <form method="POST" style="margin-top:14px;display:flex;flex-direction:column;gap:12px;">
            <?= csrf_field() ?>
            <div class="form-field">
              <label>Баға (1–5)</label>
              <select name="rating" class="form-control">
                <option value="5">5 — Өте жақсы</option>
                <option value="4">4 — Жақсы</option>
                <option value="3">3 — Орташа</option>
                <option value="2">2 — Нашар</option>
                <option value="1">1 — Өте нашар</option>
              </select>
            </div>
            <div class="form-field">
              <label>Пікір</label>
              <textarea name="comment" rows="3" class="form-control" required placeholder="Сатушы туралы пікіріңіз..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Пікір қалдыру</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="card-box">
        <h3>Сатып алушылар пікірлері (<?= count($reviews) ?>)</h3>
        <?php if (empty($reviews)): ?>
          <p style="margin-top:12px;color:#94A3B8;">Әзірше пікірлер жоқ.</p>
        <?php else: ?>
          <div style="margin-top:14px;display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($reviews as $rev): ?>
              <div style="padding:12px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;">
                  <strong style="color:#FFFFFF;"><?= e($rev['author_name']) ?></strong>
                  <span style="color:#FF4D00;">★ <?= (int)$rev['rating'] ?>/5</span>
                </div>
                <p style="margin-top:6px;font-size:14px;color:#E2E8F0;"><?= e($rev['comment']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <h2 style="margin-top:32px;margin-bottom:16px;">Сатушының көліктері (<?= count($cars) ?>)</h2>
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
