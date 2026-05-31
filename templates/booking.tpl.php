<?php

declare(strict_types=1);

function drawBookingHero(array $stats): void
{ ?>
    <section class="container pt-nav--tight" id="booking-hero">
        <header class="page-hero__panel">
            <hgroup>
                <p class="eyebrow">Booking</p>
                <h1 class="display-title" id="booking-heading">
                    Reserve your <br class="desktop-only">next class.
                </h1>
                <p class="page-hero__copy lead">
                    Explore the weekly schedule and book your spot in seconds.
                </p>
            </hgroup>
            <dl class="page-hero__stats">
                <div class="stat-box stat-box--dark">
                    <dt>This week</dt>
                    <dd><?= e($stats['total']) ?> sessions</dd>
                </div>
                <div class="stat-box stat-box--dark">
                    <dt>Peak time</dt>
                    <dd><?= e($stats['peakTime']) ?></dd>
                </div>
                <div class="stat-box stat-box--dark">
                    <dt>Focus</dt>
                    <dd><?= e(!empty($stats['categories']) ? implode(' · ', $stats['categories']) : '—') ?></dd>
                </div>
            </dl>
        </header>
    </section>
<?php }

function _bookingWeekUrl(string $week, int $coach, string $level, string $category, string $search): string
{
    $params = array('week' => $week);
    if ($coach > 0)        $params['coach']    = $coach;
    if ($level !== '')     $params['level']    = $level;
    if ($category !== '')  $params['category'] = $category;
    if ($search !== '')    $params['search']   = $search;
    return 'booking.php?' . http_build_query($params);
}

function drawSelectedClassSummary(ClassSession $s): void
{ ?>
    <div class="selection-strip__class">
        <p class="eyebrow">Selected class</p>
        <h2><?= e($s->class_name) ?></h2>
        <?php if ($s->type_description !== null): ?>
            <p><?= e($s->type_description) ?></p>
        <?php endif; ?>
    </div>
<?php }

function drawSelectedClassMeta(ClassSession $s, int $spotsLeft, ?int $monthlyLimit, int $monthlyUsed, bool $atClassLimit, bool $isLoggedIn, ?string $enrollmentStatus, bool $canBook, string $csrf, string $weekStart, ?array $activePlan, string $role): void
{
    $startDt  = new DateTime($s->start_time);
    $dayLabel = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')[(int)$startDt->format('N') - 1];
    $isMember = $isLoggedIn && $role === 'member';
    $hasActivePlan = $activePlan !== null;
    $canBook = $canBook && $hasActivePlan && $s->status === 'scheduled' && strtotime($s->start_time) > time() && !$atClassLimit;
?>
    <div class="selection-strip__meta">
        <dl class="stat-box stat-box--inline">
            <dt>When</dt>
            <dd>
                <strong><?= e($dayLabel) ?></strong>
                <small><?= e($startDt->format('M j H:i')) ?></small>
            </dd>
        </dl>
        <dl class="stat-box stat-box--inline">
            <dt>Duration</dt>
            <dd><strong><?= e($s->default_duration_minutes) ?> min</strong></dd>
        </dl>
        <dl class="stat-box stat-box--inline">
            <dt>Level</dt>
            <dd><strong><?= e(ucfirst($s->difficulty_level ?? '—')) ?></strong></dd>
        </dl>
        <dl class="stat-box stat-box--inline" id="spots-stat">
            <dt>Spots left</dt>
            <dd><strong id="spots-count"><?= $spotsLeft > 0 ? e($spotsLeft) . ' spot' . ($spotsLeft !== 1 ? 's' : '') : 'Full' ?></strong></dd>
        </dl>

        <?php if ($isMember): ?>
            <div class="class-limit-bar" id="limit-bar">
                <span class="class-limit-bar__label">
                    <?php if ($activePlan === null): ?>
                        No active membership plan.
                    <?php else: ?>
                        Classes this month:
                        <strong>
                            <span id="monthly-used"><?= e($monthlyUsed) ?></span> /
                            <?= $monthlyLimit !== null ? e($monthlyLimit) : 'Unlimited' ?>
                        </strong>
                    <?php endif; ?>
                </span>
                <?php if ($monthlyLimit !== null): ?>
                    <meter class="class-limit-bar__track<?= $atClassLimit ? ' class-limit-bar__fill--full' : '' ?>"
                           id="limit-fill"
                           min="0"
                           max="<?= e($monthlyLimit) ?>"
                           value="<?= e($monthlyUsed) ?>"></meter>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="selection-strip__actions"
             id="booking-actions"
             data-session-id="<?= e($s->id) ?>"
             data-spots-left="<?= e($spotsLeft) ?>"
             data-at-limit="<?= $atClassLimit ? '1' : '0' ?>"
            data-monthly-limit="<?= e($monthlyLimit ?? '') ?>"
            data-monthly-used="<?= e($monthlyUsed) ?>"
             data-has-active-plan="<?= $hasActivePlan ? '1' : '0' ?>"
            data-csrf="<?= e($csrf) ?>"
            data-week="<?= e($weekStart) ?>">
            <?php if (!$isLoggedIn): ?>
                <a href="../pages/login.php" class="btn outline">Sign in to book</a>

            <?php elseif ($enrollmentStatus === 'enrolled'): ?>
                <p class="enrollment-badge enrollment-badge--enrolled">&#10003; You&rsquo;re booked in</p>
                <form action="../actions/action_cancel_enrollment.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="session_id" value="<?= e($s->id) ?>">
                    <input type="hidden" name="week" value="<?= e($weekStart) ?>">
                    <button type="submit" class="btn outline">Cancel booking</button>
                </form>

            <?php elseif ($enrollmentStatus === 'waitlist'): ?>
                <p class="enrollment-badge">On waitlist</p>
                <form action="../actions/action_cancel_enrollment.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="session_id" value="<?= e($s->id) ?>">
                    <input type="hidden" name="week" value="<?= e($weekStart) ?>">
                    <button type="submit" class="btn outline">Leave waitlist</button>
                </form>

            <?php elseif ($isMember && !$hasActivePlan): ?>
                <p class="enrollment-badge enrollment-badge--limit">Active plan required.</p>
                <a href="../pages/plans.php" class="btn outline">Choose a plan</a>

            <?php elseif ($isMember && $atClassLimit): ?>
                <p class="enrollment-badge enrollment-badge--limit">Monthly limit reached.</p>
                <a href="../pages/plans.php" class="btn outline">Upgrade to Premium</a>

            <?php elseif ($canBook && $spotsLeft > 0): ?>
                <form action="../actions/action_enroll_class.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="session_id" value="<?= e($s->id) ?>">
                    <input type="hidden" name="week" value="<?= e($weekStart) ?>">
                    <button type="submit" class="btn dark">Book this class</button>
                </form>

            <?php elseif ($canBook): ?>
                <form action="../actions/action_enroll_class.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="session_id" value="<?= e($s->id) ?>">
                    <input type="hidden" name="week" value="<?= e($weekStart) ?>">
                    <button type="submit" class="btn outline">Join waitlist</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php }

function drawSelectedClassCoach(ClassSession $s): void
{ ?>
    <div class="selection-strip__coach">
        <p class="eyebrow coach-eyebrow">Coach</p>
        <div class="coach-panel">
            <?php
            $trainerPhotoFile = $s->trainer_photo;
            $photo = ($trainerPhotoFile !== null && file_exists(__DIR__ . '/../assets/' . $trainerPhotoFile))
                ? '../assets/' . $trainerPhotoFile
                : '../assets/profile-avatar.png';
            ?>
            <img src="<?= e($photo) ?>"
                alt="<?= e($s->trainer_name) ?>"
                class="coach-panel__image">
            <div class="coach-panel__content">
                <header class="coach-panel__header">
                    <h3><?= e($s->trainer_name) ?></h3>
                    <?php if ($s->trainer_specializations !== null): ?>
                        <span class="badge badge--tag">
                            <?= e(str_replace(',', ' / ', $s->trainer_specializations)) ?>
                        </span>
                    <?php endif; ?>
                </header>
                <?php if ($s->trainer_years_exp !== null): ?>
                    <ul class="coach-panel__pills">
                        <li class="badge badge--tag"><?= e($s->trainer_years_exp) ?> years coaching</li>
                    </ul>
                <?php endif; ?>
                <?php if ($s->trainer_bio !== null): ?>
                    <p><?= e($s->trainer_bio) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php }

function drawSelectedClassReviews(array $classReviews): void
{ ?>
    <aside class="selection-strip__all-reviews">
        <h2 class="card__title reviews-section-title">Reviews</h2>
        <?php if (empty($classReviews)): ?>
            <p class="reviews-empty">No reviews yet for this class.</p>
        <?php else: ?>
            <ul class="review-list">
                <?php foreach ($classReviews as $review): ?>
                    <li class="review-item card">
                        <?php
                        $rPhotoFile = $review['reviewer_photo'];
                        $rPhoto = ($rPhotoFile !== null && file_exists(__DIR__ . '/../assets/' . $rPhotoFile))
                            ? '../assets/' . $rPhotoFile
                            : '../assets/profile-avatar.png';
                        ?>
                        <img src="<?= e($rPhoto) ?>" alt="<?= e($review['reviewer_name']) ?>" class="review-item__avatar">
                        <div class="review-item__body">
                            <header class="review-item__header">
                                <strong><?= e($review['reviewer_name']) ?></strong>
                                <span class="review-item__stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="<?= $i <= $review['rating'] ? 'star--filled' : 'star--empty' ?>">&#9733;</span>
                                    <?php endfor; ?>
                                </span>
                            </header>
                            <?php if ($review['comment'] !== null && $review['comment'] !== ''): ?>
                                <p><?= e($review['comment']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
<?php }

function drawSelectedClassReviewForm(ClassSession $s, ?array $existingReview, string $csrf): void
{ ?>
    <div class="selection-strip__review" id="review-section">
        <h2 class="card__title reviews-section-title">Your review</h2>
        <?php if ($existingReview !== null): ?>
            <p class="review-saved-note">You rated this class <?= e($existingReview['rating']) ?>/5. Update below.</p>
        <?php endif; ?>
        <form id="review-form" action="../actions/action_save_review.php" method="post" class="review-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="session_id" value="<?= e($s->id) ?>">
            <fieldset class="review-stars">
                <?php for ($star = 5; $star >= 1; $star--): ?>
                    <input type="radio" id="star<?= e($star) ?>_<?= e($s->id) ?>"
                           name="rating" value="<?= e($star) ?>"
                           <?= ($existingReview !== null && $existingReview['rating'] === $star) ? 'checked' : '' ?>>
                    <label for="star<?= e($star) ?>_<?= e($s->id) ?>">&#9733;</label>
                <?php endfor; ?>
            </fieldset>
            <label class="review-comment-label" for="review-comment">Comment (optional)</label>
            <textarea id="review-comment" name="comment" class="form-input review-comment"
                      placeholder="Share your experience..."><?= e($existingReview['comment'] ?? '') ?></textarea>
            <button type="submit" class="btn dark review-submit">
                <?= $existingReview !== null ? 'Update review' : 'Submit review' ?>
            </button>
        </form>
    </div>
<?php }

function drawBookingSchedule(
    array $days,
    array $dayNames,
    $todayColIdx,
    array $grid,
    array $enrollments,
    ?ClassSession $selectedSession,
    ?string $enrollmentStatus,
    array $filterOptions,
    int $filterCoach,
    string $filterLevel,
    string $filterCategory,
    string $filterSearch,
    string $weekStart,
    string $prevWeek,
    string $nextWeek,
    bool $isLoggedIn,
    string $role,
    string $csrf,
    array $ptBookings = array(),
    ?array $existingReview = null,
    ?int $monthlyLimit = null,
    int $monthlyUsed = 0,
    array $classReviews = array(),
    ?array $activePlan = null
): void {
    $canBook       = $isLoggedIn && $role === 'member';
    $atClassLimit  = $monthlyLimit !== null && $monthlyUsed >= $monthlyLimit;
?>
    <section class="section-shell section-shell--tight" id="schedule">
        <div class="container stack-lg">

            <form class="filters-bar" method="get" action="booking.php">
                <input type="hidden" name="week" value="<?= e($weekStart) ?>">
                <label class="form-input form-input--inline booking-filter--search" for="filter-search">
                    <span>Search</span>
                    <input id="filter-search" name="search" type="search"
                        placeholder="Search class or coach"
                        value="<?= e($filterSearch) ?>">
                </label>
                <label class="form-input form-input--inline" for="filter-coach">
                    <span>Coach</span>
                    <select id="filter-coach" name="coach">
                        <option value="">All coaches</option>
                        <?php foreach ($filterOptions['trainers'] as $t): ?>
                            <option value="<?= e($t['id']) ?>" <?= $filterCoach === $t['id'] ? 'selected' : '' ?>>
                                <?= e($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="form-input form-input--inline" for="filter-level">
                    <span>Level</span>
                    <select id="filter-level" name="level">
                        <option value="">All levels</option>
                        <?php foreach ($filterOptions['levels'] as $l): ?>
                            <option value="<?= e($l) ?>" <?= $filterLevel === $l ? 'selected' : '' ?>>
                                <?= e(ucfirst($l)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="form-input form-input--inline" for="filter-category">
                    <span>Category</span>
                    <select id="filter-category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($filterOptions['categories'] as $c): ?>
                            <option value="<?= e($c) ?>" <?= $filterCategory === $c ? 'selected' : '' ?>>
                                <?= e(ucfirst($c)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn booking-filter--submit">Filter</button>
            </form>

            <nav class="week-nav">
                <a href="<?= e(_bookingWeekUrl($prevWeek, $filterCoach, $filterLevel, $filterCategory, $filterSearch)) ?>"
                    class="btn outline">&larr; Previous</a>
                <span class="week-nav__label">
                    <?= e(date('M j', strtotime($days[0]))) ?> &ndash; <?= e(date('M j, Y', strtotime($days[6]))) ?>
                </span>
                <a href="<?= e(_bookingWeekUrl($nextWeek, $filterCoach, $filterLevel, $filterCategory, $filterSearch)) ?>"
                    class="btn outline">Next &rarr;</a>
            </nav>

            <div class="schedule-shell card card--bare">
                <table class="schedule-table" role="grid">
                    <thead>
                        <tr>
                            <th class="schedule-table__corner" scope="col">Time</th>
                            <?php foreach ($days as $i => $day): ?>
                                <th class="schedule-day-head<?= $i === $todayColIdx ? ' is-today' : '' ?>" scope="col">
                                    <strong><?= e($dayNames[$i]) ?></strong>
                                    <span><?= e(date('M j', strtotime($day))) ?></span>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($slot = 0; $slot < GRID_TOTAL_SLOTS; $slot++):
                            $slotMinutes = GRID_BASE_HOUR * 60 + $slot * 15;
                            $slotTime    = sprintf('%02d:%02d', intdiv($slotMinutes, 60), $slotMinutes % 60);
                        ?>
                            <tr>
                                <?php if ($slot % 4 === 0): ?>
                                    <th class="schedule-times" scope="row" rowspan="4">
                                        <time datetime="<?= e($slotTime) ?>"><?= e($slotTime) ?></time>
                                    </th>
                                <?php endif; ?>

                                <?php for ($d = 0; $d < 7; $d++):
                                    $cell     = $grid[$d][$slot];
                                    $todayCls = $d === $todayColIdx ? ' is-today' : '';

                                    if ($cell === 'skip') continue;

                                    if ($cell === null): ?>
                                        <td class="schedule-cell<?= $todayCls ?>"></td>
                                    <?php else:
                                        $s          = $cell['session'];
                                        $rowspan    = $cell['rowspan'];
                                        $isSelected = isset($_GET['session_id']) && (int)$_GET['session_id'] === $s->id;
                                        $isLive     = $s->status === 'ongoing';
                                        $isEnrolled = isset($enrollments[$s->id]);
                                        $spotsLeft  = $s->getSpotsLeft();

                                        $cardClass = 'class-card';
                                        if ($s->category === 'strength')    $cardClass .= ' class-card--strength';
                                        if ($s->category === 'combat')      $cardClass .= ' class-card--combat';
                                        if ($isSelected)                    $cardClass .= ' class-card--selected';
                                        if ($isLive)                        $cardClass .= ' is-live';

                                        $cardParams = array_filter(array(
                                            'session_id' => $s->id,
                                            'week'       => $weekStart,
                                            'coach'      => $filterCoach ?: null,
                                            'level'      => $filterLevel ?: null,
                                            'category'   => $filterCategory ?: null,
                                            'search'     => $filterSearch ?: null,
                                        ), fn($v) => $v !== null && $v !== '');
                                        $cardUrl = 'booking.php?' . http_build_query($cardParams);
                                    ?>
                                        <td rowspan="<?= e($rowspan) ?>" class="schedule-cell<?= $todayCls ?>">
                                            <a href="<?= e($cardUrl) ?>" class="<?= e($cardClass) ?>">
                                                <time class="class-card__time" datetime="<?= e(substr($s->start_time, 11, 5)) ?>">
                                                    <?= e(date('H:i', strtotime($s->start_time))) ?>
                                                </time>
                                                <strong><?= e($s->class_name) ?></strong>
                                                <small>
                                                    <?= e($s->trainer_name) ?>
                                                    &middot;
                                                    <?php if ($spotsLeft > 0): ?>
                                                        <?= e($spotsLeft) ?> spot<?= $spotsLeft !== 1 ? 's' : '' ?>
                                                    <?php else: ?>
                                                        Full
                                                    <?php endif; ?>
                                                    <?php if ($isEnrolled): ?>
                                                        &middot; <em>Booked</em>
                                                    <?php endif; ?>
                                                </small>
                                            </a>
                                        </td>
                                <?php endif;
                                endfor; ?>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($selectedSession !== null):
                $s         = $selectedSession;
                $spotsLeft = $s->getSpotsLeft();
                $isPast    = strtotime($s->end_time) < time();
            ?>
                <section class="selection-strip card card--bare">
                    <?php drawSelectedClassSummary($s); ?>
                    <?php drawSelectedClassMeta($s, $spotsLeft, $monthlyLimit, $monthlyUsed, $atClassLimit, $isLoggedIn, $enrollmentStatus, $canBook, $csrf, $weekStart, $activePlan, $role); ?>
                    <?php drawSelectedClassCoach($s); ?>
                    <?php drawSelectedClassReviews($classReviews); ?>
                    <?php if ($canBook && $enrollmentStatus === 'enrolled' && $isPast):
                        drawSelectedClassReviewForm($s, $existingReview, $csrf);
                    endif; ?>
                </section>
            <?php endif; ?>

            <?php if (!empty($ptBookings)): ?>
                <section class="pt-week-section card card--bare">
                    <h2 class="section-title pt-week-section__title">Your Personal Training This Week</h2>
                    <ul class="pt-week-list">
                        <?php foreach ($ptBookings as $pt):
                            $ptStart = new DateTime($pt['start_time']);
                            $ptEnd   = new DateTime($pt['end_time']);
                            $ptDay   = array('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')[(int)$ptStart->format('N') - 1];
                        ?>
                            <li class="pt-week-card card">
                                <div class="pt-week-card__time">
                                    <strong><?= e($ptDay) ?></strong>
                                    <span><?= e($ptStart->format('H:i')) ?> &ndash; <?= e($ptEnd->format('H:i')) ?></span>
                                </div>
                                <div class="pt-week-card__info">
                                    <span class="pt-week-card__trainer"><?= e($pt['trainer_name']) ?></span>
                                    <span class="badge pt-status--<?= e($pt['status']) ?>">
                                        <?= e(ucfirst($pt['status'])) ?>
                                    </span>
                                </div>
                                <a href="trainer_profile.php?id=<?= e($pt['trainer_id']) ?>"
                                   class="btn small outline dark pt-week-card__link">View trainer</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

        </div>
    </section>
<?php }
