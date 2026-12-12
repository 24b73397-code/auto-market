<?php
require_once __DIR__ . '/config/database.php';

$carId = (int)($_GET['id'] ?? 0);
if ($carId <= 0) {
    header('Location: cars.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT c.*, b.name AS brand_name, cat.name AS category_name,
           u.full_name AS seller_name, u.phone AS seller_phone
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    JOIN users u ON u.id = c.user_id
    WHERE c.id = ?
    LIMIT 1
');
$stmt->execute([$carId]);
$car = $stmt->fetch();

if (!$car) {
    http_response_code(404);
    exit('Көлік табылмады.');
}

$authUser = current_user($pdo);
$isAdmin = $authUser && ($authUser['role'] === 'admin');
$isFavorite = false;
$msgNotice = '';
$msgError = '';
$leadNotice = '';
$leadError = '';

if ($authUser) {
    $favStmt = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND car_id = ?');
    $favStmt->execute([(int)$authUser['id'], $carId]);
    $isFavorite = (bool)$favStmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'buy_lead') {
        $name = trim($_POST['lead_name'] ?? ($authUser['full_name'] ?? ''));
        $phone = trim($_POST['lead_phone'] ?? ($authUser['phone'] ?? ''));
        $comment = trim($_POST['lead_comment'] ?? 'Осы көлікті сатып алғым келеді');
        if (mb_strlen($name) < 2 || mb_strlen($phone) < 7) {
            $leadError = 'Аты-жөніңіз бен телефон нөміріңізді дұрыс енгізіңіз.';
        } else {
            $insLead = $pdo->prepare('INSERT INTO leads (name, phone, brand_model, year, comment, car_id) VALUES (?, ?, ?, ?, ?, ?)');
            $insLead->execute([
                $name,
                $phone,
                $car['brand_name'] . ' ' . $car['model'],
                (string)$car['year'],
                $comment ?: 'Сатып алуға өтініш',
                $carId,
            ]);
            $leadNotice = 'Сатып алу өтінішіңіз әкімшіге жіберілді!';
        }
    } else {
        $user = require_login($pdo);
        if ($action === 'toggle_favorite') {
            if ($isFavorite) {
                $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND car_id = ?');
                $del->execute([(int)$user['id'], $carId]);
                $isFavorite = false;
            } else {
                $ins = $pdo->prepare('INSERT IGNORE INTO favorites (user_id, car_id) VALUES (?, ?)');
                $ins->execute([(int)$user['id'], $carId]);
                $isFavorite = true;
            }
        } elseif ($action === 'send_message') {
            $body = trim($_POST['body'] ?? '');
            if (mb_strlen($body) < 2) {
                $msgError = 'Хабарлама мәтіні кемінде 2 таңбадан тұруы тиіс.';
            } else {
                $insMsg = $pdo->prepare('
                    INSERT INTO messages (car_id, sender_id, receiver_id, body)
                    VALUES (?, ?, ?, ?)
                ');
                $insMsg->execute([$carId, (int)$user['id'], (int)$car['user_id'], $body]);
                $msgNotice = 'Хабарлама жіберілді! Әкімші мен сатушы жауап береді.';
            }
        }
    }
}

$revStmt = $pdo->prepare('SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE seller_id = ?');
$revStmt->execute([(int)$car['user_id']]);
$sellerRating = $revStmt->fetch();

$chatMessages = [];
if ($authUser) {
    if ($isAdmin) {
        $chatStmt = $pdo->prepare('
            SELECT m.*, u.full_name AS sender_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.car_id = ?
            ORDER BY m.created_at ASC
        ');
        $chatStmt->execute([$carId]);
        $chatMessages = $chatStmt->fetchAll();
    } else {
        $chatStmt = $pdo->prepare('
            SELECT m.*, u.full_name AS sender_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.car_id = ? AND (m.sender_id = ? OR m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ');
        $chatStmt->execute([$carId, (int)$authUser['id'], (int)$authUser['id']]);
        $chatMessages = $chatStmt->fetchAll();
    }
}

$frontImg = $car['image_path'] ?: 'assets/images/default-car.svg';
$rearImg = $car['image_rear'] ?: 'assets/images/rear-sedan.svg';
$interiorImg = $car['image_interior'] ?: 'assets/images/interior-luxury.svg';

$pageTitle = $car['brand_name'] . ' ' . $car['model'] . ' — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <a href="cars.php" style="color:#94A3B8;font-size:14px;">← Каталогқа қайту</a>

    <div style="margin-top:20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:28px;align-items:start;">
      <div>
        <div class="car-thumb" style="border-radius:12px;border:1px solid rgba(255,255,255,0.1);">
          <img id="carMainAngleImg" src="<?= e($frontImg) ?>" alt="<?= e($car['brand_name'] . ' ' . $car['model']) ?>">
        </div>

        <div class="angle-tabs">
          <button type="button" class="angle-btn active" data-angle-src="<?= e($frontImg) ?>">
            <img src="<?= e($frontImg) ?>" alt="Алды">
            <span>Алды</span>
          </button>
          <button type="button" class="angle-btn" data-angle-src="<?= e($rearImg) ?>">
            <img src="<?= e($rearImg) ?>" alt="Арты">
            <span>Арты</span>
          </button>
          <button type="button" class="angle-btn" data-angle-src="<?= e($interiorImg) ?>">
            <img src="<?= e($interiorImg) ?>" alt="Салон">
            <span>Салон</span>
          </button>
        </div>

        <div class="card-box" style="margin-top:20px;">
          <h3>Сипаттамасы</h3>
          <p style="margin-top:10px;color:#CBD5E1;white-space:pre-line;"><?= e($car['description']) ?></p>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card-box">
          <div class="car-kicker"><?= e($car['brand_name']) ?> · <?= e($car['city']) ?></div>
          <h1 style="font-size:28px;margin-top:4px;"><?= e($car['brand_name'] . ' ' . $car['model']) ?></h1>
          <div class="car-price" style="font-size:30px;margin-top:10px;"><?= e(format_price($car['price'])) ?></div>

          <div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:10px;">
            <form method="POST" style="flex:1;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_favorite">
              <button type="submit" class="btn <?= $isFavorite ? 'btn-primary' : 'btn-outline' ?>" style="width:100%;">
                <?= $isFavorite ? '♥ Таңдаулыда' : '♡ Таңдаулыға қосу' ?>
              </button>
            </form>
            <a href="compare.php?add=<?= (int)$car['id'] ?>" class="btn btn-outline">Салыстыру</a>
            <a href="calculator.php?price=<?= (int)$car['price'] ?>" class="btn btn-outline">Несиеге есептеу</a>

            <?php if ($isAdmin): ?>
              <a href="edit-car.php?id=<?= (int)$car['id'] ?>" class="btn btn-outline">Өңдеу</a>
              <form method="POST" action="delete-car.php" data-confirm="Бұл хабарландыруды жоюды растайсыз ба?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$car['id'] ?>">
                <button type="submit" class="btn btn-danger">Жою</button>
              </form>
            <?php endif; ?>
          </div>

          <table class="data-table" style="margin-top:20px;">
            <tbody>
              <tr><td style="color:#94A3B8;">Шыққан жылы</td><td><strong><?= (int)$car['year'] ?> ж.</strong></td></tr>
              <tr><td style="color:#94A3B8;">Жүрген жолы</td><td><strong><?= e(format_mileage($car['mileage'])) ?></strong></td></tr>
              <tr><td style="color:#94A3B8;">Қозғалтқыш көлемі</td><td><strong><?= e($car['engine_volume']) ?></strong></td></tr>
              <tr><td style="color:#94A3B8;">Беріліс қорабы</td><td><strong><?= e($car['transmission']) ?></strong></td></tr>
              <tr><td style="color:#94A3B8;">Отын түрі</td><td><strong><?= e($car['fuel_type']) ?></strong></td></tr>
              <tr><td style="color:#94A3B8;">Шанақ түрі</td><td><strong><?= e($car['category_name']) ?></strong></td></tr>
              <tr><td style="color:#94A3B8;">Қала</td><td><strong><?= e($car['city']) ?></strong></td></tr>
            </tbody>
          </table>
        </div>

        <div class="card-box">
          <h3>Сатып алуға өтініш беру</h3>
          <?php if ($leadNotice): ?><div class="alert alert-success" style="margin-top:12px;"><?= e($leadNotice) ?></div><?php endif; ?>
          <?php if ($leadError): ?><div class="alert alert-error" style="margin-top:12px;"><?= e($leadError) ?></div><?php endif; ?>
          <form method="POST" style="margin-top:12px;display:flex;flex-direction:column;gap:10px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="buy_lead">
            <div class="auth-grid-2">
              <div class="form-field">
                <label>Аты-жөніңіз</label>
                <input type="text" name="lead_name" value="<?= e($authUser['full_name'] ?? '') ?>" class="form-control" required>
              </div>
              <div class="form-field">
                <label>Телефон</label>
                <input type="tel" name="lead_phone" value="<?= e($authUser['phone'] ?? '') ?>" class="form-control" required>
              </div>
            </div>
            <div class="form-field">
              <label>Түсініктеме</label>
              <input type="text" name="lead_comment" value="Осы көлікті сатып алғым келеді" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Сатып алуға өтініш қалдыру</button>
          </form>
        </div>

        <div class="card-box">
          <h3>Сатушымен онлайн чат</h3>
          <p style="margin-top:8px;color:#CBD5E1;font-size:14px;">
            <a href="seller.php?id=<?= (int)$car['user_id'] ?>" style="font-weight:700;color:#FF4D00;">
              <?= e($car['seller_name']) ?>
            </a>
            · ★ <?= $sellerRating['cnt'] > 0 ? e((string)$sellerRating['avg_rating']) : 'Жаңа' ?> (<?= (int)$sellerRating['cnt'] ?> пікір)
            · <?= e($car['seller_phone']) ?>
          </p>

          <?php if (!empty($chatMessages)): ?>
            <div style="margin-top:12px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;padding:12px;max-height:220px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;">
              <?php foreach ($chatMessages as $m): ?>
                <?php $mine = $authUser && (int)$m['sender_id'] === (int)$authUser['id']; ?>
                <div style="font-size:13px;padding:8px 10px;border-radius:8px;background:<?= $mine ? '#FF4D00' : '#181A20' ?>;color:#FFFFFF;">
                  <strong><?= e($m['sender_name']) ?>:</strong> <?= e($m['body']) ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($msgNotice): ?>
            <div class="alert alert-success" style="margin-top:12px;"><?= e($msgNotice) ?></div>
          <?php endif; ?>
          <?php if ($msgError): ?>
            <div class="alert alert-error" style="margin-top:12px;"><?= e($msgError) ?></div>
          <?php endif; ?>

          <form method="POST" style="margin-top:14px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_message">
            <textarea name="body" rows="3" class="form-control" placeholder="Көлік бойынша сұрағыңызды жазыңыз..." required></textarea>
            <button type="submit" class="btn btn-navy" style="width:100%;margin-top:10px;">
              Хабарлама жіберу
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
