<?php
require_once __DIR__ . '/config/database.php';

$error = '';
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (mb_strlen($fullName) < 2) {
        $error = 'Аты-жөніңізді толық енгізіңіз.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Дұрыс email мекенжайын енгізіңіз.';
    } elseif (mb_strlen($phone) < 7) {
        $error = 'Телефон нөмірін дұрыс енгізіңіз.';
    } elseif (strlen($password) < 6) {
        $error = 'Құпиясөз кемінде 6 таңбадан тұруы тиіс.';
    } elseif ($password !== $confirm) {
        $error = 'Құпиясөздер сәйкес келмейді.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Бұл email бұрын тіркелген.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('
                INSERT INTO users (full_name, email, phone, password_hash, role)
                VALUES (?, ?, ?, ?, "user")
            ');
            $ins->execute([$fullName, $email, $phone, $hash]);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            header('Location: profile.php');
            exit;
        }
    }
}

$pageTitle = 'Тіркелу — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:460px;">
    <div class="card-box">
      <h1 style="font-size:24px;">Тіркелу</h1>
      <p style="color:#94A3B8;font-size:14px;margin-top:4px;">AUTO MARKET жүйесінде жаңа аккаунт ашыңыз</p>

      <?php if ($error): ?>
        <div class="alert alert-error" style="margin-top:16px;"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" style="margin-top:20px;display:flex;flex-direction:column;gap:14px;">
        <?= csrf_field() ?>
        <div class="form-field">
          <label>Аты-жөні</label>
          <input type="text" name="full_name" value="<?= e($fullName) ?>" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Email</label>
          <input type="email" name="email" value="<?= e($email) ?>" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Телефон нөмірі</label>
          <input type="tel" name="phone" value="<?= e($phone) ?>" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Құпиясөз</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Құпиясөзді қайталау</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Тіркелу</button>
      </form>

      <p style="margin-top:16px;text-align:center;font-size:14px;color:#94A3B8;">
        Тіркелгіңіз бар ма? <a href="login.php" style="color:#FF4D00;font-weight:600;">Кіру</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
