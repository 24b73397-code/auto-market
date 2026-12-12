<?php
require_once __DIR__ . '/config/database.php';

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$authUser = current_user($pdo);
$setupError = '';

if ($adminCount === 0 && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'claim_admin') {
    verify_csrf();
    $fullName = trim($_POST['full_name'] ?? 'Бас әкімші');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '+7 700 000 00 00');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $setupError = 'Дұрыс email және кемінде 6 таңбалы құпиясөз енгізіңіз.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, "admin")');
        $ins->execute([$fullName, $email, $phone, $hash]);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        header('Location: admin.php');
        exit;
    }
}

if ($adminCount === 0) {
    $pageTitle = 'Әкімшіні баптау — AUTO MARKET';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container" style="max-width:460px;">
        <div class="card-box">
          <h1 style="font-size:24px;">Алғашқы әкімшіні баптау</h1>
          <p style="color:#94A3B8;font-size:14px;margin-top:6px;">
            Жүйеде әлі әкімші тіркелгісі жоқ. Алғашқы әкімші аккаунтын жасаңыз.
          </p>
          <?php if ($setupError): ?><div class="alert alert-error" style="margin-top:14px;"><?= e($setupError) ?></div><?php endif; ?>
          <form method="POST" style="margin-top:18px;display:flex;flex-direction:column;gap:12px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="claim_admin">
            <div class="form-field"><label>Аты-жөні</label><input type="text" name="full_name" value="Бас әкімші" class="form-control" required></div>
            <div class="form-field"><label>Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="form-field"><label>Телефон</label><input type="tel" name="phone" value="+7 701 100 00 00" class="form-control" required></div>
            <div class="form-field"><label>Құпиясөз</label><input type="password" name="password" class="form-control" required></div>
            <button type="submit" class="btn btn-primary">Әкімші тіркелгісін құру</button>
          </form>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$admin = require_admin($pdo);
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $targetUserId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'delete_user' && $targetUserId > 0 && $targetUserId !== (int)$admin['id']) {
        $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $del->execute([$targetUserId]);
    } elseif ($action === 'toggle_role' && $targetUserId > 0 && $targetUserId !== (int)$admin['id']) {
        $newRole = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $upd = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $upd->execute([$newRole, $targetUserId]);
    } elseif ($action === 'reply_msg') {
        $carId = (int)($_POST['car_id'] ?? 0);
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($carId > 0 && $receiverId > 0 && mb_strlen($body) >= 2) {
            $ins = $pdo->prepare('INSERT INTO messages (car_id, sender_id, receiver_id, body) VALUES (?, ?, ?, ?)');
            $ins->execute([$carId, (int)$admin['id'], $receiverId, $body]);
        }
    } elseif ($action === 'delete_lead') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        if ($leadId > 0) {
            $delLead = $pdo->prepare('DELETE FROM leads WHERE id = ?');
            $delLead->execute([$leadId]);
        }
    }
    header('Location: admin.php');
    exit;
}

$totalCars = (int)$pdo->query('SELECT COUNT(*) FROM cars')->fetchColumn();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalMessages = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$totalLeads = (int)$pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn();

$users = $pdo->query('SELECT id, full_name, email, phone, role, created_at FROM users ORDER BY id DESC')->fetchAll();
$cars = $pdo->query('
    SELECT c.id, c.model, c.price, c.year, c.city, b.name AS brand_name, u.full_name AS seller_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN users u ON u.id = c.user_id
    ORDER BY c.id DESC
')->fetchAll();

$messages = $pdo->query('
    SELECT m.*, u.full_name AS sender_name, u.phone AS sender_phone, b.name AS brand_name, c.model
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    JOIN cars c ON c.id = m.car_id
    JOIN brands b ON b.id = c.brand_id
    ORDER BY m.created_at DESC
    LIMIT 40
')->fetchAll();

$leads = $pdo->query('SELECT * FROM leads ORDER BY created_at DESC LIMIT 40')->fetchAll();

$pageTitle = 'Әкімші панелі — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Басқару орталығы</div>
        <h1 class="section-title">Әкімші панелі</h1>
        <p style="color:#94A3B8;font-size:14px;margin-top:4px;">Көліктерді қосу, өңдеу және сатып алушы хабарламалары мен өтініштерін көру</p>
      </div>
      <a href="add-car.php" class="btn btn-primary">+ Жаңа көлік қосу</a>
    </div>

    <div class="kpi-grid" style="margin-bottom:32px;">
      <div class="kpi-card">
        <div class="kpi-value"><?= $totalCars ?></div>
        <div class="kpi-label">Жалпы көліктер</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-value"><?= $totalUsers ?></div>
        <div class="kpi-label">Пайдаланушылар</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-value"><?= $totalMessages ?></div>
        <div class="kpi-label">Чат хабарламалары</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-value"><?= $totalLeads ?></div>
        <div class="kpi-label">Сатып алу өтініштері</div>
      </div>
    </div>

    <h2 style="margin-bottom:14px;font-size:20px;">Сатып алушы хабарламалары (<?= count($messages) ?>)</h2>
    <div class="card-box" style="margin-bottom:32px;">
      <?php if (empty($messages)): ?>
        <p style="color:#94A3B8;font-size:14px;">Әзірше чат хабарламалары жоқ.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
          <?php foreach ($messages as $m): ?>
            <div style="padding:14px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:10px;">
              <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:12px;color:#94A3B8;">
                <span><strong style="color:#FFFFFF;"><?= e($m['sender_name']) ?></strong> (<?= e($m['sender_phone']) ?>)</span>
                <a href="car-details.php?id=<?= (int)$m['car_id'] ?>" style="color:#FF4D00;font-weight:600;"><?= e($m['brand_name'] . ' ' . $m['model']) ?></a>
              </div>
              <p style="margin-top:6px;font-size:14px;color:#E2E8F0;"><?= e($m['body']) ?></p>
              <?php if ((int)$m['sender_id'] !== (int)$admin['id']): ?>
                <form method="POST" style="margin-top:10px;display:flex;gap:8px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reply_msg">
                  <input type="hidden" name="car_id" value="<?= (int)$m['car_id'] ?>">
                  <input type="hidden" name="receiver_id" value="<?= (int)$m['sender_id'] ?>">
                  <input type="text" name="body" class="form-control" placeholder="Сатып алушыға жауап жазу..." required>
                  <button type="submit" class="btn btn-primary">Жіберу</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <h2 style="margin-bottom:14px;font-size:20px;">Сатып алу және кеңес өтініштері (<?= count($leads) ?>)</h2>
    <div class="table-wrap" style="margin-bottom:32px;">
      <table class="data-table">
        <thead>
          <tr><th>Аты-жөні</th><th>Телефон</th><th>Көлік / Жылы</th><th>Түсініктеме</th><th>Әрекет</th></tr>
        </thead>
        <tbody>
          <?php if (empty($leads)): ?>
            <tr><td colspan="5" style="text-align:center;color:#94A3B8;">Өтініштер жоқ.</td></tr>
          <?php else: ?>
            <?php foreach ($leads as $l): ?>
              <tr>
                <td><strong><?= e($l['name']) ?></strong></td>
                <td><?= e($l['phone']) ?></td>
                <td><?= e($l['brand_model']) ?> (<?= e($l['year']) ?>)</td>
                <td><?= e($l['comment']) ?></td>
                <td>
                  <form method="POST" data-confirm="Өтінішті жоюды растайсыз ба?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_lead">
                    <input type="hidden" name="lead_id" value="<?= (int)$l['id'] ?>">
                    <button type="submit" class="btn btn-danger" style="padding:5px 10px;font-size:12px;">Жою</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h2 style="margin-bottom:14px;font-size:20px;">Барлық көліктер (<?= count($cars) ?>)</h2>
    <div class="table-wrap" style="margin-bottom:32px;">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Көлік</th><th>Жылы</th><th>Бағасы</th><th>Қала</th><th>Иесі</th><th>Әрекет</th></tr>
        </thead>
        <tbody>
          <?php foreach ($cars as $car): ?>
            <tr>
              <td><?= (int)$car['id'] ?></td>
              <td><a href="car-details.php?id=<?= (int)$car['id'] ?>" style="color:#FF4D00;font-weight:600;"><?= e($car['brand_name'] . ' ' . $car['model']) ?></a></td>
              <td><?= (int)$car['year'] ?></td>
              <td><?= e(format_price($car['price'])) ?></td>
              <td><?= e($car['city']) ?></td>
              <td><?= e($car['seller_name']) ?></td>
              <td>
                <div style="display:flex;gap:8px;">
                  <a href="edit-car.php?id=<?= (int)$car['id'] ?>" class="btn btn-outline" style="padding:5px 10px;font-size:12px;">Өңдеу</a>
                  <form method="POST" action="delete-car.php" data-confirm="Хабарландыруды жоюды растайсыз ба?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$car['id'] ?>">
                    <input type="hidden" name="redirect" value="admin.php">
                    <button type="submit" class="btn btn-danger" style="padding:5px 10px;font-size:12px;">Жою</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 style="margin-bottom:14px;font-size:20px;">Пайдаланушылар</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Аты-жөні</th><th>Email</th><th>Телефон</th><th>Рөлі</th><th>Әрекет</th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int)$u['id'] ?></td>
              <td><?= e($u['full_name']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e($u['phone']) ?></td>
              <td><?= e($u['role']) ?></td>
              <td>
                <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                  <div style="display:flex;gap:8px;">
                    <form method="POST">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_role">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                      <button type="submit" class="btn btn-outline" style="padding:5px 10px;font-size:12px;">
                        <?= $u['role'] === 'admin' ? 'User ету' : 'Admin ету' ?>
                      </button>
                    </form>
                    <form method="POST" data-confirm="Пайдаланушыны жоюды растайсыз ба?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_user">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <button type="submit" class="btn btn-danger" style="padding:5px 10px;font-size:12px;">Жою</button>
                    </form>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
