<?php
require_once __DIR__ . '/config/database.php';

$user = require_login($pdo);
$isAdmin = ($user['role'] ?? 'user') === 'admin';
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'reply') {
        $carId = (int)($_POST['car_id'] ?? 0);
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($carId > 0 && $receiverId > 0 && mb_strlen($body) >= 2) {
            $ins = $pdo->prepare('INSERT INTO messages (car_id, sender_id, receiver_id, body) VALUES (?, ?, ?, ?)');
            $ins->execute([$carId, (int)$user['id'], $receiverId, $body]);
            $notice = 'Жауап сәтті жіберілді.';
        }
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');

        if (mb_strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($phone) < 7) {
            $error = 'Барлық жеке деректерді дұрыс толтырыңыз.';
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $check->execute([$email, (int)$user['id']]);
            if ($check->fetch()) {
                $error = 'Бұл email басқа пайдаланушыда тіркелген.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?');
                $upd->execute([$fullName, $email, $phone, (int)$user['id']]);
                $user['full_name'] = $fullName;
                $user['email'] = $email;
                $user['phone'] = $phone;
                $notice = 'Жеке деректер сәтті жаңартылды.';
            }
        }
    }
}

$msgStmt = $pdo->prepare('
    SELECT m.*, u.full_name AS sender_name, u.phone AS sender_phone, b.name AS brand_name, c.model
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    JOIN cars c ON c.id = m.car_id
    JOIN brands b ON b.id = c.brand_id
    WHERE m.receiver_id = ? OR m.sender_id = ?
    ORDER BY m.created_at DESC
');
$msgStmt->execute([(int)$user['id'], (int)$user['id']]);
$messages = $msgStmt->fetchAll();

$favStmt = $pdo->prepare('
    SELECT c.id, c.model, c.price, c.year, c.city, b.name AS brand_name
    FROM favorites f
    JOIN cars c ON c.id = f.car_id
    JOIN brands b ON b.id = c.brand_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
');
$favStmt->execute([(int)$user['id']]);
$favoriteCars = $favStmt->fetchAll();

$pageTitle = 'Жеке кабинет — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Пайдаланушы профилі</div>
        <h1 class="section-title">Жеке кабинет</h1>
        <p style="color:#94A3B8;font-size:14px;"><?= e($user['full_name']) ?> · <?= e($user['email']) ?></p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="favorites.php" class="btn btn-outline">Таңдаулы & Іздеулер</a>
        <a href="plates.php" class="btn btn-outline">Нөмір тексеру</a>
        <?php if ($isAdmin): ?>
          <a href="admin.php" class="btn btn-outline">Әкімші панелі</a>
          <a href="add-car.php" class="btn btn-primary">+ Жаңа көлік қосу</a>
        <?php else: ?>
          <a href="cars.php" class="btn btn-primary">Көлік таңдау</a>
        <?php endif; ?>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:28px;align-items:start;">
      <div class="card-box">
        <h3>Жеке ақпарат</h3>
        <?php if ($notice): ?><div class="alert alert-success" style="margin-top:12px;"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error" style="margin-top:12px;"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" style="margin-top:16px;display:flex;flex-direction:column;gap:12px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="profile">
          <div class="form-field">
            <label>Аты-жөні</label>
            <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" class="form-control" required>
          </div>
          <div class="form-field">
            <label>Email</label>
            <input type="email" name="email" value="<?= e($user['email']) ?>" class="form-control" required>
          </div>
          <div class="form-field">
            <label>Телефон</label>
            <input type="tel" name="phone" value="<?= e($user['phone']) ?>" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary">Сақтау</button>
        </form>
      </div>

      <div style="display:flex;flex-direction:column;gap:24px;">
        <div class="card-box">
          <h3>Таңдаулы көліктер (<?= count($favoriteCars) ?>)</h3>
          <?php if (empty($favoriteCars)): ?>
            <p style="color:#94A3B8;margin-top:12px;font-size:14px;">Таңдаулылар тізімі бос.</p>
          <?php else: ?>
            <div style="margin-top:14px;display:flex;flex-direction:column;gap:10px;">
              <?php foreach ($favoriteCars as $car): ?>
                <a href="car-details.php?id=<?= (int)$car['id'] ?>" style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
                  <div>
                    <strong style="color:#FFFFFF;"><?= e($car['brand_name'] . ' ' . $car['model']) ?></strong>
                    <div style="font-size:12px;color:#94A3B8;"><?= (int)$car['year'] ?> ж. · <?= e($car['city']) ?></div>
                  </div>
                  <strong style="color:#FF4D00;"><?= e(format_price($car['price'])) ?></strong>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="card-box">
          <h3>Онлайн чат хабарламалары (<?= count($messages) ?>)</h3>
          <?php if (empty($messages)): ?>
            <p style="color:#94A3B8;margin-top:12px;font-size:14px;">Хабарламалар жоқ.</p>
          <?php else: ?>
            <div style="margin-top:14px;display:flex;flex-direction:column;gap:12px;">
              <?php foreach ($messages as $m): ?>
                <?php $peerId = ((int)$m['sender_id'] === (int)$user['id']) ? (int)$m['receiver_id'] : (int)$m['sender_id']; ?>
                <div style="padding:12px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
                  <div style="font-size:12px;color:#94A3B8;">
                    <strong style="color:#FFFFFF;"><?= e($m['sender_name']) ?></strong> (<?= e($m['sender_phone']) ?>) · <?= e($m['brand_name'] . ' ' . $m['model']) ?>
                  </div>
                  <p style="margin-top:6px;font-size:14px;color:#E2E8F0;"><?= e($m['body']) ?></p>
                  <?php if ((int)$m['sender_id'] !== (int)$user['id']): ?>
                    <form method="POST" style="margin-top:8px;display:flex;gap:8px;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reply">
                      <input type="hidden" name="car_id" value="<?= (int)$m['car_id'] ?>">
                      <input type="hidden" name="receiver_id" value="<?= $peerId ?>">
                      <input type="text" name="body" class="form-control" placeholder="Жауап жазу..." required>
                      <button type="submit" class="btn btn-primary" style="padding:6px 12px;font-size:13px;">Жіберу</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
