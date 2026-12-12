<?php
require_once __DIR__ . '/config/database.php';

$price = max(500000, (int)($_GET['price'] ?? $_POST['price'] ?? 15000000));
$downPayment = max(0, min($price, (int)($_POST['down_payment'] ?? round($price * 0.2))));
$rate = max(0, min(60, (float)($_POST['rate'] ?? 18.5)));
$months = max(1, (int)($_POST['months'] ?? 48));

$principal = max(0, $price - $downPayment);
$monthlyRate = $rate / 100 / 12;
if ($principal > 0 && $months > 0) {
    if ($monthlyRate == 0) {
        $monthlyPayment = $principal / $months;
    } else {
        $factor = pow(1 + $monthlyRate, $months);
        $monthlyPayment = ($principal * $monthlyRate * $factor) / ($factor - 1);
    }
} else {
    $monthlyPayment = 0;
}
$totalPayment = $monthlyPayment * $months;
$totalInterest = max(0, $totalPayment - $principal);

$pageTitle = 'Несие калькуляторы — AUTO MARKET';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px;">
      <a href="compare.php" class="btn btn-outline">Салыстыру</a>
      <a href="calculator.php" class="btn btn-primary">Несие калькуляторы</a>
      <a href="estimate.php" class="btn btn-outline">Баға бағалау</a>
      <a href="map.php" class="btn btn-outline">Картадан іздеу</a>
      <a href="plates.php" class="btn btn-outline">Нөмірлер</a>
    </div>

    <div class="section-header">
      <div>
        <h1 class="section-title">Автонесие калькуляторы</h1>
        <p style="color:#94A3B8;font-size:14px;">Ай сайынғы төлем сомасын алдын ала есептеңіз</p>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;align-items:start;">
      <form method="POST" class="card-box" style="display:flex;flex-direction:column;gap:14px;">
        <div class="form-field">
          <label>Көлік бағасы (₸)</label>
          <input type="number" name="price" value="<?= (int)$price ?>" min="500000" step="100000" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Алғашқы жарна (₸)</label>
          <input type="number" name="down_payment" value="<?= (int)$downPayment ?>" min="0" step="100000" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Пайыздық мөлшерлеме (%)</label>
          <input type="number" name="rate" value="<?= e((string)$rate) ?>" min="0" max="60" step="0.5" class="form-control" required>
        </div>
        <div class="form-field">
          <label>Мерзімі (ай)</label>
          <select name="months" class="form-control">
            <?php foreach ([12, 24, 36, 48, 60, 72, 84] as $m): ?>
              <option value="<?= $m ?>" <?= $months === $m ? 'selected' : '' ?>><?= $m ?> ай (<?= $m / 12 ?> жыл)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Есептеу</button>
      </form>

      <div class="card-box" style="background:#0B0B0D;color:#FFFFFF;">
        <div style="font-size:12px;color:#FF4D00;text-transform:uppercase;font-weight:700;">Ай сайынғы төлем</div>
        <div style="font-size:34px;font-weight:800;margin-top:8px;font-variant-numeric:tabular-nums;"><?= e(format_price((int)round($monthlyPayment))) ?></div>
        <table class="data-table" style="margin-top:20px;color:#E2E8F0;">
          <tbody>
            <tr><td>Несие сомасы</td><td style="text-align:right;"><strong><?= e(format_price((int)round($principal))) ?></strong></td></tr>
            <tr><td>Артық төлем (пайыз)</td><td style="text-align:right;"><strong><?= e(format_price((int)round($totalInterest))) ?></strong></td></tr>
            <tr><td>Жалпы төлем</td><td style="text-align:right;"><strong><?= e(format_price((int)round($totalPayment))) ?></strong></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
