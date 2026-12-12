<?php
require_once __DIR__ . '/config/database.php';

if (($_GET['guest'] ?? '') === '1') {
    $_SESSION['guest_entered'] = true;
}

$authUser = current_user($pdo);

if (!$authUser && empty($_SESSION['guest_entered'])) {
    $showGuestContinue = true;
    $pageTitle = 'AUTO MARKET — Жүйеге кіру';
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/auth-panel.php';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$leadNotice = '';
$leadError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_lead') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $brandModel = trim($_POST['brand_model'] ?? 'Көлік таңдау');
    $year = trim($_POST['year'] ?? '—');
    $comment = trim($_POST['comment'] ?? 'Кеңес алу / сатып алу өтініші');

    if (mb_strlen($name) < 2 || mb_strlen($phone) < 7) {
        $leadError = 'Аты-жөніңіз бен телефон нөміріңізді дұрыс енгізіңіз.';
    } else {
        $ins = $pdo->prepare('INSERT INTO leads (name, phone, brand_model, year, comment) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([$name, $phone, $brandModel ?: 'Көлік таңдау', $year ?: '—', $comment ?: 'Өтініш']);
        $leadNotice = 'Өтінішіңіз сәтті қабылданды! Менеджеріміз жақын арада хабарласады.';
    }
}

$brands = $pdo->query('SELECT id, name, country, logo_code FROM brands ORDER BY id ASC LIMIT 10')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id ASC')->fetchAll();
$totalCars = (int)$pdo->query('SELECT COUNT(*) FROM cars')->fetchColumn();

$latestStmt = $pdo->query('
    SELECT c.*, b.name AS brand_name, cat.name AS category_name
    FROM cars c
    JOIN brands b ON b.id = c.brand_id
    JOIN categories cat ON cat.id = c.category_id
    ORDER BY c.id ASC
    LIMIT 6
');
$latestCars = $latestStmt->fetchAll();

$pageTitle = 'AUTO MARKET — Премиум автосалон және нөмірлер';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero-bg">
    <img src="assets/images/hero-car.jpg" alt="AUTO MARKET көлік шоурумы">
    <div class="hero-overlay"></div>
  </div>
  <div class="container hero-inner">
    <div class="hero-kicker">ҚАЗАҚСТАНДАҒЫ ПРЕМИУМ АВТОШОУРУМ</div>
    <h1 class="hero-title">
      Өзіңізге <span class="hero-highlight">лайық көлікті</span> табыңыз.
    </h1>
    <p class="hero-sub">
      30 таңдаулы автокөлік, алды-арты және салон көрінісі, тексерілген тарих және VIP мемлекеттік нөмірлерді тексеру.
    </p>

    <div class="hero-actions">
      <a href="cars.php" class="btn btn-primary">Көлік таңдау →</a>
      <a href="plates.php" class="btn btn-outline">Нөмір тексеру</a>
    </div>

    <form action="cars.php" method="GET" class="search-bar-pill">
      <input type="text" name="model" class="pill-control" placeholder="Марка немесе модель (Camry, X5...)" aria-label="Марка немесе модель">

      <select name="category" class="pill-control" aria-label="Шанақ түрі">
        <option value="">Шанақ түрі</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="max_price" class="pill-control" aria-label="Баға диапазоны">
        <option value="">Баға диапазоны</option>
        <option value="10000000">10 млн ₸ дейін</option>
        <option value="20000000">20 млн ₸ дейін</option>
        <option value="35000000">35 млн ₸ дейін</option>
        <option value="65000000">65 млн ₸ дейін</option>
      </select>

      <button type="submit" class="btn btn-primary pill-submit">Көлік іздеу</button>
    </form>
  </div>
</section>

<section class="kpi-strip">
  <div class="container kpi-grid">
    <div class="kpi-card">
      <div class="kpi-value"><?= $totalCars ?>+</div>
      <div class="kpi-label">Қолда бар көліктер</div>
      <div class="kpi-sub">Техникалық тексерістен өткен</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-value">10</div>
      <div class="kpi-label">Қазақстан қаласы</div>
      <div class="kpi-sub">Алматы, Астана, Шымкент және өңірлер</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-value">99%</div>
      <div class="kpi-label">Ашық мәмілелер</div>
      <div class="kpi-sub">Заңды тазалық және кепілдік</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-value">VIP</div>
      <div class="kpi-label">Мемлекеттік нөмірлер</div>
      <div class="kpi-sub">Бос нөмірлерді тексеру және бағалау</div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Танымал брендтер</div>
        <h2 class="section-title">Шоурум маркалары</h2>
      </div>
      <a href="cars.php" style="color:#FF4D00;font-weight:700;font-size:14px;">Барлығы →</a>
    </div>

    <div class="brands-grid">
      <?php foreach ($brands as $b): ?>
        <a href="cars.php?brand=<?= urlencode($b['name']) ?>" class="brand-card">
          <div class="brand-code"><?= e($b['logo_code']) ?></div>
          <div class="brand-name"><?= e($b['name']) ?></div>
          <div class="brand-country"><?= e($b['country']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Автосалон топтамасы</div>
        <h2 class="section-title">Таңдаулы көліктер</h2>
      </div>
      <a href="cars.php" class="btn btn-outline">Барлық <?= $totalCars ?> көлік</a>
    </div>

    <div class="cars-grid">
      <?php foreach ($latestCars as $car): ?>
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
              <a href="car-details.php?id=<?= (int)$car['id'] ?>" class="btn btn-navy" style="width:100%;">Толығырақ</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Неге AUTO MARKET?</div>
        <h2 class="section-title">Премиум қызмет көрсету</h2>
      </div>
    </div>

    <div class="accordion-list">
      <div class="accordion-item open">
        <button type="button" class="accordion-btn" data-accordion-btn>
          <span>150+ тармақ бойынша тексерілген тарих</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-body">
          Әрбір көлік шанақ қалыңдығы, қозғалтқыш, беріліс қорабы және заңды тазалығы бойынша толық диагностикадан өтеді.
        </div>
      </div>
      <div class="accordion-item">
        <button type="button" class="accordion-btn" data-accordion-btn>
          <span>Икемді автонесие және Trade-In</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-body">
          Несие калькуляторы арқылы ай сайынғы төлемді алдын ала есептеп, серіктес банктерден тиімді шарттар алыңыз.
        </div>
      </div>
      <div class="accordion-item">
        <button type="button" class="accordion-btn" data-accordion-btn>
          <span>Мемлекеттік VIP нөмірлерді тексеру</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-body">
          «Нөмірлер» бөлімінде қалаған нөмірдің бос немесе бос емес екенін тексеріп, ресми бағасын және арзан баламаларын табыңыз.
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker">Шоурум бұрыштары</div>
        <h2 class="section-title">Автокөліктен де артық</h2>
      </div>
    </div>
    <div class="gallery-4">
      <div class="gallery-tile">
        <img src="assets/images/hero-car.jpg" alt="Алдыңғы келбет">
        <div class="gallery-caption">Алдыңғы келбет · Студия</div>
      </div>
      <div class="gallery-tile">
        <img src="assets/images/rear-sedan.svg" alt="Артқы оптика">
        <div class="gallery-caption">Артқы оптика · LED панель</div>
      </div>
      <div class="gallery-tile">
        <img src="assets/images/interior-luxury.svg" alt="Премиум салон">
        <div class="gallery-caption">Премиум салон · Кокпит</div>
      </div>
      <div class="gallery-tile">
        <img src="assets/images/car_lexus_lx_1796981862831.jpg" alt="Шоурумдағы тапсыру">
        <div class="gallery-caption">VIP тапсыру аймағы</div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="card-box" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:28px;align-items:center;">
      <div>
        <div class="section-kicker">Жеке кеңес</div>
        <h2 class="section-title">Арманыңыздағы көлікті таңдап береміз</h2>
        <p style="color:#94A3B8;font-size:14px;margin-top:10px;">
          Өтініш қалдырыңыз — менеджеріміз қалаған бюджетке сәйкес көлікті таңдап, шоурум мекенжайында тест-драйв ұйымдастырады.
        </p>
        <p style="color:#E2E8F0;font-size:13px;margin-top:14px;">
          Бас кеңсе: Алматы қ., Әл-Фараби даңғылы, 77/8 · +7 (727) 350 40 20
        </p>
      </div>

      <form method="POST" style="display:flex;flex-direction:column;gap:12px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_lead">
        <?php if ($leadNotice): ?>
          <div class="alert alert-success" style="margin:0;"><?= e($leadNotice) ?></div>
        <?php endif; ?>
        <?php if ($leadError): ?>
          <div class="alert alert-error" style="margin:0;"><?= e($leadError) ?></div>
        <?php endif; ?>
        <div class="auth-grid-2">
          <div class="form-field">
            <label>Аты-жөніңіз</label>
            <input type="text" name="name" class="form-control" placeholder="Асхат Нұрғалиев" required>
          </div>
          <div class="form-field">
            <label>Телефон</label>
            <input type="tel" name="phone" class="form-control" placeholder="+7 701 000 00 00" required>
          </div>
        </div>
        <div class="auth-grid-2">
          <div class="form-field">
            <label>Марка / Модель</label>
            <input type="text" name="brand_model" class="form-control" placeholder="Lexus LX 600">
          </div>
          <div class="form-field">
            <label>Жылы</label>
            <input type="text" name="year" class="form-control" placeholder="2022–2024">
          </div>
        </div>
        <div class="form-field">
          <label>Түсініктеме</label>
          <textarea name="comment" rows="2" class="form-control" placeholder="Бюджетіңіз немесе сұрағыңыз..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Өтініш жіберу →</button>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
