<?php
  declare(strict_types = 1);
  require_once __DIR__ . '/../database/connection.db.php';
  require_once __DIR__ . '/../database/ClassSession.class.php';
  require_once __DIR__ . '/../database/Enrollment.class.php';
  require_once __DIR__ . '/../templates/common.tpl.php';

  $session = new Session();
  $db      = getDatabaseConnection();

  // Calcula a segunda-feira da semana pedida (ou da semana actual)
  if (isset($_GET['week']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['week'])) {
    $ts = strtotime($_GET['week']);
  } else {
    $ts = time();
  }
  $dayOfWeek = (int)date('N', $ts); // 1=segunda, 7=domingo
  $mondayTs  = $ts - ($dayOfWeek - 1) * 86400;
  $weekStart = date('Y-m-d', $mondayTs);

  // Array com as 7 datas da semana (seg → dom)
  $days = array();
  for ($i = 0; $i < 7; $i++) {
    $days[] = date('Y-m-d', $mondayTs + $i * 86400);
  }

  $today       = date('Y-m-d');
  $todayColIdx = array_search($today, $days); // false se a semana não contém hoje

  // Filtros via GET
  $filterCoach    = (isset($_GET['coach']) && ctype_digit((string)$_GET['coach'])) ? (int)$_GET['coach'] : 0;
  $filterLevel    = isset($_GET['level'])    ? trim($_GET['level'])    : '';
  $filterCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
  $filterSearch   = isset($_GET['search'])   ? trim($_GET['search'])   : '';

  // Busca dados
  $allSessions   = ClassSession::getWeekSessions($db, $weekStart);
  $filterOptions = ClassSession::getFilterOptions($db, $weekStart);
  $weekStats     = ClassSession::getWeekStats($db, $weekStart);

  // Aplica filtros em PHP para manter o modelo simples
  $sessions = array();
  foreach ($allSessions as $s) {
    if ($filterCoach > 0 && $s->trainerId !== $filterCoach) continue;
    if ($filterLevel !== '' && $s->difficultyLevel !== $filterLevel) continue;
    if ($filterCategory !== '' && $s->category !== $filterCategory) continue;
    if ($filterSearch !== '') {
      $needle   = mb_strtolower($filterSearch);
      $haystack = mb_strtolower($s->typeName . ' ' . $s->trainerName);
      if (strpos($haystack, $needle) === false) continue;
    }
    $sessions[] = $s;
  }

  // Inscrições do utilizador para esta semana
  $enrollments = array();
  if ($session->isLoggedIn()) {
    $enrollments = Enrollment::getStatusForWeek($db, $session->getUserId(), $weekStart);
  }

  // Sessão seleccionada (para o selection strip)
  $selectedSession  = null;
  $enrollmentStatus = null;
  if (isset($_GET['session_id']) && ctype_digit((string)$_GET['session_id'])) {
    $selectedSession = ClassSession::getById($db, (int)$_GET['session_id']);
    if ($selectedSession !== null && $session->isLoggedIn()) {
      $enrollmentStatus = Enrollment::getStatusForSession($db, $session->getUserId(), $selectedSession->id);
    }
  }

  // Constrói a grelha horária
  // Slots de 15 min de 07:00 a 21:45 → 60 slots total
  $BASE_HOUR   = 7;
  $TOTAL_SLOTS = 60;

  $grid = array();
  for ($d = 0; $d < 7; $d++) {
    $grid[$d] = array_fill(0, $TOTAL_SLOTS, null);
  }

  foreach ($sessions as $s) {
    $startDt    = new DateTime($s->startTime);
    $sessionDay = $startDt->format('Y-m-d');
    $dayCol     = array_search($sessionDay, $days);
    if ($dayCol === false) continue;

    $endDt        = new DateTime($s->endTime);
    $startMinutes = (int)$startDt->format('H') * 60 + (int)$startDt->format('i');
    $endMinutes   = (int)$endDt->format('H') * 60 + (int)$endDt->format('i');
    $startSlot    = (int)(($startMinutes - $BASE_HOUR * 60) / 15);
    $endSlot      = (int)ceil(($endMinutes - $BASE_HOUR * 60) / 15);
    $rowspan      = max(1, $endSlot - $startSlot);

    if ($startSlot < 0 || $startSlot >= $TOTAL_SLOTS) continue;

    $grid[$dayCol][$startSlot] = array('session' => $s, 'rowspan' => $rowspan);
    for ($slot = $startSlot + 1; $slot < min($endSlot, $TOTAL_SLOTS); $slot++) {
      $grid[$dayCol][$slot] = 'skip';
    }
  }

  // Nomes dos dias e datas formatadas para os cabeçalhos
  $dayNames  = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
  $prevWeek  = date('Y-m-d', $mondayTs - 7 * 86400);
  $nextWeek  = date('Y-m-d', $mondayTs + 7 * 86400);

  // Mantém os parâmetros de filtro activos nos links de navegação
  function buildWeekUrl(string $week, int $coach, string $level, string $category, string $search) : string {
    $params = array('week' => $week);
    if ($coach > 0)        $params['coach']    = $coach;
    if ($level !== '')     $params['level']    = $level;
    if ($category !== '')  $params['category'] = $category;
    if ($search !== '')    $params['search']   = $search;
    return 'booking.php?' . http_build_query($params);
  }

  drawHeader($session, 'booking', array('booking-responsive'), 'booking-page');
?>

      <!-- Hero -->
      <section class="booking-hero pt-nav--tight">
        <div class="container">
          <div class="booking-hero__panel">
            <header>
              <p class="eyebrow">Booking</p>
              <h1 class="display-title" id="booking-heading">
                Reserve your <br class="desktop-only">next class.
              </h1>
              <p class="booking-hero__copy lead">
                Explore the weekly schedule and book your spot in seconds.
              </p>
            </header>

            <dl class="booking-hero__stats">
              <div class="stat-box stat-box--dark">
                <dt>This week</dt>
                <dd><?= $weekStats['total'] ?> sessions</dd>
              </div>
              <div class="stat-box stat-box--dark">
                <dt>Peak time</dt>
                <dd><?= htmlspecialchars($weekStats['peakTime'], ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
              <div class="stat-box stat-box--dark">
                <dt>Focus</dt>
                <dd><?= htmlspecialchars(implode(' · ', $weekStats['categories']), ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
            </dl>
          </div>
        </div>
      </section>

      <!-- Schedule + filtros -->
      <section class="section-shell section-shell--tight" id="schedule">
        <div class="container stack-lg">

          <!-- Filtros -->
          <form class="filters-bar" method="get" action="booking.php">
            <input type="hidden" name="week" value="<?= htmlspecialchars($weekStart, ENT_QUOTES, 'UTF-8') ?>">

            <label class="form-input form-input--inline booking-filter--search" for="filter-search">
              <span>Search</span>
              <input
                id="filter-search"
                name="search"
                type="search"
                placeholder="Search class or coach"
                value="<?= htmlspecialchars($filterSearch, ENT_QUOTES, 'UTF-8') ?>"
              />
            </label>

            <label class="form-input form-input--inline">
              <span>Coach</span>
              <select name="coach">
                <option value="">All coaches</option>
                <?php foreach ($filterOptions['trainers'] as $trainer) { ?>
                  <option value="<?= $trainer['id'] ?>"
                    <?= $filterCoach === $trainer['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($trainer['name'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php } ?>
              </select>
            </label>

            <label class="form-input form-input--inline">
              <span>Level</span>
              <select name="level">
                <option value="">All levels</option>
                <?php foreach ($filterOptions['levels'] as $level) { ?>
                  <option value="<?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $filterLevel === $level ? 'selected' : '' ?>>
                    <?= htmlspecialchars(ucfirst($level), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php } ?>
              </select>
            </label>

            <label class="form-input form-input--inline">
              <span>Category</span>
              <select name="category">
                <option value="">All categories</option>
                <?php foreach ($filterOptions['categories'] as $cat) { ?>
                  <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $filterCategory === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars(ucfirst($cat), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php } ?>
              </select>
            </label>

            <button type="submit" class="btn btn--secondary">Filter</button>
          </form>

          <!-- Navegação de semana -->
          <nav class="week-nav" aria-label="Week navigation">
            <a href="<?= htmlspecialchars(buildWeekUrl($prevWeek, $filterCoach, $filterLevel, $filterCategory, $filterSearch), ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn--outline">&#8592; Previous</a>

            <span class="week-nav__label">
              <?= htmlspecialchars(date('M j', $mondayTs), ENT_QUOTES, 'UTF-8') ?>
              &ndash;
              <?= htmlspecialchars(date('M j, Y', $mondayTs + 6 * 86400), ENT_QUOTES, 'UTF-8') ?>
            </span>

            <a href="<?= htmlspecialchars(buildWeekUrl($nextWeek, $filterCoach, $filterLevel, $filterCategory, $filterSearch), ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn--outline">Next &#8594;</a>
          </nav>

          <!-- Tabela de horário -->
          <div class="schedule-shell card card--bare">
            <table class="schedule-table" role="grid">
              <thead>
                <tr>
                  <th class="schedule-table__corner" scope="col">Time</th>
                  <?php foreach ($days as $i => $day) { ?>
                    <th class="schedule-day-head<?= $i === $todayColIdx ? ' is-today' : '' ?>" scope="col">
                      <strong><?= $dayNames[$i] ?></strong>
                      <span><?= htmlspecialchars(date('M j', strtotime($day)), ENT_QUOTES, 'UTF-8') ?></span>
                    </th>
                  <?php } ?>
                </tr>
              </thead>
              <tbody>
                <?php for ($slot = 0; $slot < $TOTAL_SLOTS; $slot++) {
                  $slotMinutes = $BASE_HOUR * 60 + $slot * 15;
                  $slotHour    = intdiv($slotMinutes, 60);
                  $slotMin     = $slotMinutes % 60;
                  $slotTime    = sprintf('%02d:%02d', $slotHour, $slotMin);
                ?>
                <tr>
                  <?php if ($slot % 4 === 0) { ?>
                    <th class="schedule-times" scope="row" rowspan="4">
                      <time datetime="<?= $slotTime ?>"><?= $slotTime ?></time>
                    </th>
                  <?php } ?>

                  <?php for ($d = 0; $d < 7; $d++) {
                    $cell     = $grid[$d][$slot];
                    $todayCls = ($d === $todayColIdx) ? ' is-today' : '';

                    if ($cell === 'skip') continue;

                    if ($cell === null) { ?>
                      <td class="schedule-cell<?= $todayCls ?>"></td>
                    <?php } else {
                      $s          = $cell['session'];
                      $rowspan    = $cell['rowspan'];
                      $isSelected = (isset($_GET['session_id']) && (int)$_GET['session_id'] === $s->id);
                      $isLive     = $s->status === 'ongoing';
                      $spotsLeft  = $s->getSpotsLeft();
                      $isEnrolled = isset($enrollments[$s->id]);

                      $cardClass  = 'class-card class-card--' . $s->category;
                      if ($isSelected) $cardClass .= ' class-card--selected';
                      if ($isLive)     $cardClass .= ' is-live';

                      $startDisplay = htmlspecialchars(substr($s->startTime, 11, 5), ENT_QUOTES, 'UTF-8');
                      $startDatetime = substr($s->startTime, 11, 5);

                      // URL que selecciona esta sessão, preservando filtros e semana
                      $cardUrl = 'booking.php?' . http_build_query(array_filter(array(
                        'session_id' => $s->id,
                        'week'       => $weekStart,
                        'coach'      => $filterCoach ?: null,
                        'level'      => $filterLevel ?: null,
                        'category'   => $filterCategory ?: null,
                        'search'     => $filterSearch ?: null,
                      ), fn($v) => $v !== null && $v !== ''));
                    ?>
                      <td rowspan="<?= $rowspan ?>" class="schedule-cell<?= $todayCls ?>">
                        <a href="<?= htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8') ?>"
                           class="<?= htmlspecialchars($cardClass, ENT_QUOTES, 'UTF-8') ?>">
                          <time class="class-card__time" datetime="<?= $startDatetime ?>"><?= $startDisplay ?></time>
                          <strong><?= htmlspecialchars($s->typeName, ENT_QUOTES, 'UTF-8') ?></strong>
                          <small>
                            <?= htmlspecialchars($s->trainerName, ENT_QUOTES, 'UTF-8') ?>
                            &middot;
                            <?php if ($spotsLeft > 0) { ?>
                              <?= $spotsLeft ?> spot<?= $spotsLeft !== 1 ? 's' : '' ?>
                            <?php } else { ?>
                              Full
                            <?php } ?>
                            <?php if ($isEnrolled) { ?>
                              &middot; <em>Booked</em>
                            <?php } ?>
                          </small>
                        </a>
                      </td>
                    <?php }
                  } ?>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>

          <!-- Selection strip -->
          <?php if ($selectedSession !== null) {
            $s        = $selectedSession;
            $startDt  = new DateTime($s->startTime);
            $dayLabel = $dayNames[(int)$startDt->format('N') - 1];
            $dateLabel = $startDt->format('M j');
            $timeLabel = $startDt->format('H:i');
            $spotsLeft = $s->getSpotsLeft();
          ?>
          <section class="selection-strip card card--bare">

            <div class="selection-strip__class">
              <p class="eyebrow">Selected class</p>
              <h2><?= htmlspecialchars($s->typeName, ENT_QUOTES, 'UTF-8') ?></h2>
              <?php if ($s->typeDescription !== null) { ?>
                <p><?= htmlspecialchars($s->typeDescription, ENT_QUOTES, 'UTF-8') ?></p>
              <?php } ?>
            </div>

            <div class="selection-strip__meta">
              <dl class="stat-box stat-box--inline">
                <dt>When</dt>
                <dd>
                  <strong><?= htmlspecialchars($dayLabel, ENT_QUOTES, 'UTF-8') ?></strong>
                  <small><?= htmlspecialchars($dateLabel . ' ' . $timeLabel, ENT_QUOTES, 'UTF-8') ?></small>
                </dd>
              </dl>
              <dl class="stat-box stat-box--inline">
                <dt>Duration</dt>
                <dd><strong><?= $s->durationMinutes ?> min</strong></dd>
              </dl>
              <dl class="stat-box stat-box--inline">
                <dt>Level</dt>
                <dd><strong><?= htmlspecialchars(ucfirst($s->difficultyLevel), ENT_QUOTES, 'UTF-8') ?></strong></dd>
              </dl>
              <dl class="stat-box stat-box--inline">
                <dt>Spots left</dt>
                <dd>
                  <strong>
                    <?php if ($spotsLeft > 0) { ?>
                      <?= $spotsLeft ?> spot<?= $spotsLeft !== 1 ? 's' : '' ?>
                    <?php } else { ?>
                      Full
                    <?php } ?>
                  </strong>
                </dd>
              </dl>

              <div class="selection-strip__actions">
                <?php if (!$session->isLoggedIn()) { ?>
                  <a href="register.php" class="btn btn--outline-green">Login to book</a>

                <?php } elseif ($enrollmentStatus === 'enrolled') { ?>
                  <p class="enrollment-status enrollment-status--enrolled">&#10003; You're booked in</p>
                  <form action="../actions/cancel-enrollment.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $session->getCsrf() ?>">
                    <input type="hidden" name="session_id" value="<?= $s->id ?>">
                    <button type="submit" class="btn btn--outline">Cancel booking</button>
                  </form>

                <?php } elseif ($enrollmentStatus === 'waitlist') { ?>
                  <p class="enrollment-status">On waitlist</p>
                  <form action="../actions/cancel-enrollment.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $session->getCsrf() ?>">
                    <input type="hidden" name="session_id" value="<?= $s->id ?>">
                    <button type="submit" class="btn btn--outline">Leave waitlist</button>
                  </form>

                <?php } elseif ($spotsLeft > 0) { ?>
                  <form action="../actions/enroll.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $session->getCsrf() ?>">
                    <input type="hidden" name="session_id" value="<?= $s->id ?>">
                    <button type="submit" class="btn btn--outline-green">Book this class</button>
                  </form>

                <?php } else { ?>
                  <form action="../actions/enroll.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $session->getCsrf() ?>">
                    <input type="hidden" name="session_id" value="<?= $s->id ?>">
                    <button type="submit" class="btn btn--outline">Join waitlist</button>
                  </form>
                <?php } ?>
              </div>
            </div>

            <div class="selection-strip__coach">
              <p class="eyebrow coach-eyebrow">Coach</p>
              <div class="coach-panel">
                <?php if ($s->trainerPhoto !== null) { ?>
                  <img
                    src="../<?= htmlspecialchars($s->trainerPhoto, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($s->trainerName, ENT_QUOTES, 'UTF-8') ?>"
                    class="coach-panel__image"
                    width="108"
                    height="108"
                  />
                <?php } else { ?>
                  <img
                    src="../assets/profile-avatar.png"
                    alt="<?= htmlspecialchars($s->trainerName, ENT_QUOTES, 'UTF-8') ?>"
                    class="coach-panel__image"
                    width="108"
                    height="108"
                  />
                <?php } ?>
                <div class="coach-panel__content">
                  <header class="coach-panel__header">
                    <h3><?= htmlspecialchars($s->trainerName, ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if ($s->trainerSpecializations !== null) { ?>
                      <span class="badge badge--tag">
                        <?= htmlspecialchars(str_replace(',', ' / ', $s->trainerSpecializations), ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    <?php } ?>
                  </header>
                  <?php if ($s->trainerYearsExp !== null) { ?>
                    <ul class="coach-panel__pills">
                      <li class="badge badge--tag"><?= $s->trainerYearsExp ?> years coaching</li>
                    </ul>
                  <?php } ?>
                  <?php if ($s->trainerBio !== null) { ?>
                    <p><?= htmlspecialchars($s->trainerBio, ENT_QUOTES, 'UTF-8') ?></p>
                  <?php } ?>
                </div>
              </div>
            </div>

          </section>
          <?php } ?>

        </div>
      </section>

<?php drawFooter(); ?>
