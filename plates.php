<?php
require_once __DIR__ . '/config/database.php';

$regions = [
    '01' => 'Астана қ.',
    '02' => 'Алматы қ.',
    '03' => 'Ақмола обл.',
    '04' => 'Ақтөбе обл.',
    '05' => 'Алматы обл.',
    '06' => 'Атырау обл.',
    '07' => 'Батыс Қазақстан',
    '08' => 'Жамбыл обл.',
    '09' => 'Қарағанды обл.',
    '10' => 'Қостанай обл.',
    '11' => 'Қызылорда обл.',
    '12' => 'Маңғыстау обл.',
    '13' => 'Түркістан обл.',
    '14' => 'Павлодар обл.',
    '15' => 'Солтүстік Қазақстан',
    '16' => 'Шығыс Қазақстан',
    '17' => 'Шымкент қ.',
    '18' => 'Абай обл.',
    '19' => 'Жетісу обл.',
    '20' => 'Ұлытау обл.',
];

$digits = preg_replace('/\D/', '', $_GET['digits'] ?? $_POST['digits'] ?? '777');
$digits = substr($digits, 0, 3) ?: '777';
$letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $_GET['letters'] ?? $_POST['letters'] ?? 'AAA'));
$letters = substr($letters, 0, 3) ?: 'AAA';
$region = str_pad(substr(preg_replace('/\D/', '', $_GET['region'] ?? $_POST['region'] ?? '02'), 0, 2), 2, '0', STR_PAD_LEFT);
if (!isset($regions[$region])) {
    $region = '02';
}

$error = '';
$result = null;

if (strlen($digits) !== 3 || $digits === '000') {
    $error = 'Нөмірдің 3 санын дұрыс енгізіңіз (мысалы: 777 немесе 045).';
} elseif (strlen($letters) < 2 || strlen($letters) > 3) {
    $error = 'Латын әріптерін енгізіңіз (2 немесе 3 әріп, мысалы: AAA немесе KZ).';
} else {
    $takenRows = $pdo->query('SELECT plate_code FROM taken_plates')->fetchAll(PDO::FETCH_COLUMN);
    $takenSet = array_flip(array_map('strtoupper', $takenRows));

    $plateCode = $digits . $letters . $region;
    $available = !isset($takenSet[$plateCode]);
    $evaluated = evaluate_kz_plate($digits, $letters);

    $letterPool = [$letters, 'KZ', 'VIP', 'ARM', 'KZN', 'ALA', 'AST', 'PRO', 'NEW', 'MNT'];
    $digitPool = [
        [$digits[0] . '0' . $digits[0], 'Симметриялық балама · тиімдірек баға'],
        ['0' . $digits[1] . $digits[2], 'Ұқсас сандар комбинациясы · арзан'],
        [$digits[0] . $digits[2] . '0', 'Дөңгелек санды арзан балама'],
        [$digits[0] . $digits[1] . (((int)$digits[2] + 1) % 10), 'Жақын сан · стандартты арзан балама'],
        [((((int)$digits[0] + 1) % 9) + 1) . '0' . $digits[2], 'Әдемі үйлесім · қолжетімді баға'],
        ['7' . $digits[1] . '7', 'Жетілікті айналы балама'],
        ['303', 'Айналы арзан нөмір'],
        ['505', 'Айналы тиімді балама'],
        ['717', 'Танымал айналы сан'],
        ['247', 'Стандартты тиімді нөмір'],
    ];

    $seen = [$plateCode => true];
    $suggestions = [];

    foreach ($digitPool as [$candDigits, $reason]) {
        if (count($suggestions) >= 6) break;
        if ($candDigits === '000') continue;
        foreach ($letterPool as $candLetters) {
            $candCode = $candDigits . $candLetters . $region;
            if (isset($seen[$candCode]) || isset($takenSet[$candCode])) continue;
            $info = evaluate_kz_plate($candDigits, $candLetters);
            if ($info['price'] < $evaluated['price'] || ($evaluated['price'] <= 11000 && $info['price'] <= 224000)) {
                $seen[$candCode] = true;
                $discount = $info['price'] < $evaluated['price']
                    ? ' (' . round((($evaluated['price'] - $info['price']) / $evaluated['price']) * 100) . '% арзан)'
                    : '';
                $suggestions[] = [
                    'plate' => $candCode,
                    'digits' => $candDigits,
                    'letters' => $candLetters,
                    'region' => $region,
                    'price' => $info['price'],
                    'tierName' => $info['tierName'],
                    'reason' => $reason . $discount,
                ];
                break;
            }
        }
    }

    $fallbackDigits = ['202', '404', '701', '712', '818', '909', '313', '515'];
    foreach ($fallbackDigits as $fd) {
        if (count($suggestions) >= 6) break;
        $candLetters = $letters === 'AAA' ? 'KZ' : $letters;
        $candCode = $fd . $candLetters . $region;
        if (isset($seen[$candCode]) || isset($takenSet[$candCode])) continue;
        $info = evaluate_kz_plate($fd, $candLetters);
        $seen[$candCode] = true;
        $suggestions[] = [
            'plate' => $candCode,
            'digits' => $fd,
            'letters' => $candLetters,
            'region' => $region,
            'price' => $info['price'],
            'tierName' => $info['tierName'],
            'reason' => 'Ұқсас әрі тиімді балама',
        ];
    }

    usort($suggestions, fn($a, $b) => $a['price'] <=> $b['price']);

    $result = [
        'plate' => $plateCode,
        'available' => $available,
        'price' => $evaluated['price'],
        'tierName' => $evaluated['tierName'],
        'suggestions' => array_slice($suggestions, 0, 6),
    ];
}

$pageTitle = 'Нөмірлер — Мемлекеттік тіркеу нөмірін тексеру';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header" style="border-bottom:1px solid rgba(255,255,255,0.1);padding-bottom:20px;">
      <div>
        <div class="section-kicker">Мемлекеттік тіркеу нөмірлері</div>
        <h1 class="section-title">Нөмірдің бос екенін тексеру және бағасын есептеу</h1>
        <p style="color:#94A3B8;font-size:14px;margin-top:6px;">
          Қалаған сан мен әріп комбинациясын енгізіңіз — бос/бос еместігі, құны және арзан әрі ұқсас баламалар көрсетіледі.
        </p>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:28px;align-items:start;">
      <form method="GET" action="plates.php" class="card-box" style="display:flex;flex-direction:column;gap:18px;">
        <div style="display:flex;justify-content:center;padding:20px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:12px;">
          <div class="kz-plate">
            <div class="kz-plate-flag"><span>KZ</span></div>
            <div class="kz-plate-main">
              <span><?= e($digits) ?></span>
              <span><?= e($letters) ?></span>
            </div>
            <div class="kz-plate-region"><?= e($region) ?></div>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
          <div class="form-field">
            <label>3 сан (001–999)</label>
            <input type="text" name="digits" maxlength="3" value="<?= e($digits) ?>" class="form-control" style="text-align:center;font-weight:800;" required>
          </div>
          <div class="form-field">
            <label>Әріптер (2–3)</label>
            <input type="text" name="letters" maxlength="3" value="<?= e($letters) ?>" class="form-control" style="text-align:center;font-weight:800;text-transform:uppercase;" required>
          </div>
          <div class="form-field">
            <label>Аймақ</label>
            <select name="region" class="form-control">
              <?php foreach ($regions as $rCode => $rName): ?>
                <option value="<?= e($rCode) ?>" <?= $region === $rCode ? 'selected' : '' ?>><?= e($rCode . ' — ' . $rName) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:8px;">
          <a href="plates.php?digits=777&letters=AAA&region=02" class="btn btn-outline" style="padding:6px 12px;font-size:12px;">777 AAA 02</a>
          <a href="plates.php?digits=001&letters=KZ&region=01" class="btn btn-outline" style="padding:6px 12px;font-size:12px;">001 KZ 01</a>
          <a href="plates.php?digits=505&letters=ALA&region=02" class="btn btn-outline" style="padding:6px 12px;font-size:12px;">505 ALA 02</a>
          <a href="plates.php?digits=247&letters=KZN&region=17" class="btn btn-outline" style="padding:6px 12px;font-size:12px;">247 KZN 17</a>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary" style="width:100%;">Нөмірді тексеру және бағалау</button>
      </form>

      <div>
        <?php if ($result): ?>
          <div class="card-box" style="display:flex;flex-direction:column;gap:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
              <div>
                <div style="font-size:12px;color:#94A3B8;text-transform:uppercase;">Тексеру нәтижесі</div>
                <div style="font-size:26px;font-weight:800;letter-spacing:0.08em;"><?= e($digits . ' ' . $letters . ' ' . $region) ?></div>
              </div>
              <div class="alert <?= $result['available'] ? 'alert-success' : 'alert-error' ?>" style="margin:0;padding:8px 14px;font-weight:700;">
                <?= $result['available'] ? 'Бос (Тіркеуге қолжетімді)' : 'Бос емес (Басқа көлікке тіркелген)' ?>
              </div>
            </div>

            <div style="padding:18px;background:#0B0B0D;border:1px solid rgba(255,255,255,0.1);border-radius:12px;">
              <div style="font-size:12px;color:#94A3B8;text-transform:uppercase;">Есептелген ресми құны</div>
              <div style="font-size:34px;font-weight:800;color:#FF4D00;margin-top:4px;font-variant-numeric:tabular-nums;">
                <?= e(format_price($result['price'])) ?>
              </div>
              <div style="font-size:14px;color:#CBD5E1;margin-top:4px;"><?= e($result['tierName']) ?></div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
              <span style="font-size:13px;color:#94A3B8;">
                <?= $result['available'] ? 'Бұл нөмірді жаңа көлігіңізге рәсімдеуге болады.' : 'Нөмір бос емес. Төмендегі арзан әрі ұқсас нұсқаларды таңдаңыз.' ?>
              </span>
              <a href="cars.php" style="color:#FF4D00;font-weight:700;font-size:13px;">Осыған лайық көлік таңдау →</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($result && !empty($result['suggestions'])): ?>
      <div style="margin-top:44px;padding-top:28px;border-top:1px solid rgba(255,255,255,0.1);">
        <h2 style="font-size:22px;margin-bottom:18px;">Арзан және ұқсас бос нөмірлер</h2>
        <div class="cars-grid">
          <?php foreach ($result['suggestions'] as $sug): ?>
            <a href="plates.php?digits=<?= urlencode($sug['digits']) ?>&letters=<?= urlencode($sug['letters']) ?>&region=<?= urlencode($sug['region']) ?>" class="card-box" style="display:flex;flex-direction:column;gap:12px;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                <div class="kz-plate kz-plate-compact">
                  <div class="kz-plate-flag"><span>KZ</span></div>
                  <div class="kz-plate-main">
                    <span><?= e($sug['digits']) ?></span>
                    <span><?= e($sug['letters']) ?></span>
                  </div>
                  <div class="kz-plate-region"><?= e($sug['region']) ?></div>
                </div>
                <span style="color:#6EE7B7;font-size:12px;font-weight:700;">Бос</span>
              </div>
              <div>
                <div style="font-size:20px;font-weight:800;color:#FF4D00;font-variant-numeric:tabular-nums;"><?= e(format_price($sug['price'])) ?></div>
                <div style="font-size:13px;font-weight:600;color:#FFFFFF;margin-top:2px;"><?= e($sug['tierName']) ?></div>
                <div style="font-size:12px;color:#94A3B8;margin-top:4px;"><?= e($sug['reason']) ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
