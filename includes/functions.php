<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Utility Functions
 * ============================================================
 * Common functions used across the application.
 * Include after config/database.php and config/constants.php.
 * ============================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

// ── Output / Sanitization ────────────────────────────────────

/**
 * Escape HTML output to prevent XSS.
 *
 * @param string|null $value
 * @return string
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize a redirect target (pure function, unit-testable). See redirect().
 */
function safeRedirectTarget(string $url): string
{
    $url = str_replace(["\r", "\n", "\0"], '', trim($url));
    if ($url === '' || preg_match('#^([a-z][a-z0-9+.\-]*:|//|\\\\)#i', $url)) {
        return (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/' : '/';
    }
    return $url;
}

/**
 * Safe same-site redirect. Only local paths are honoured; absolute / protocol-relative URLs and
 * CR/LF header-injection attempts fall back to the site root (prevents open redirects).
 *
 * @param string $url  Local path (e.g. BASE_URL . '/admin/payments.php')
 * @return never
 */
function redirect(string $url): void
{
    if (!headers_sent()) {
        header('Location: ' . safeRedirectTarget($url));
    }
    exit;
}

/**
 * Validate an email address (syntax + sane length).
 */
function isValidEmail(string $email): bool
{
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Format a price with currency symbol.
 *
 * @param float|string $amount
 * @return string
 */
function formatPrice($amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

/**
 * Format a date for display.
 *
 * @param string|null $date  Date string (Y-m-d or datetime)
 * @param string      $format
 * @return string
 */
function formatDate(?string $date, string $format = DATE_DISPLAY): string
{
    if (empty($date)) return '—';
    $dt = new DateTime($date);
    return $dt->format($format);
}

/**
 * Format a datetime for display.
 *
 * @param string|null $datetime
 * @return string
 */
function formatDateTime(?string $datetime): string
{
    return formatDate($datetime, DATETIME_DISPLAY);
}

/**
 * Get human-readable time ago string.
 *
 * @param string $datetime
 * @return string
 */
function timeAgo(string $datetime): string
{
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

/**
 * Build an absolute URL for a path relative to the site root, for use in
 * emails and redirects.
 *
 * Resolution order:
 *   1. APP_URL environment variable (recommended; never trust the Host header)
 *   2. Request scheme + host + BASE_URL (fallback so password resets still work
 *      when APP_URL has not been configured yet)
 *
 * @param string $path  Path beginning with '/' (e.g. '/public/reset_password.php')
 * @return string
 */
function absoluteAppUrl(string $path): string
{
    $path  = '/' . ltrim($path, '/');
    // Only treat BASE_URL as a URL path; never let a filesystem path (CLI) leak in.
    $base  = (defined('BASE_URL') && BASE_URL !== '' && str_starts_with(BASE_URL, '/'))
        ? rtrim(BASE_URL, '/')
        : '';

    $configured = rtrim((string)(getenv('APP_URL') ?: ($_SERVER['APP_URL'] ?? '')), '/');
    if ($configured !== '' && preg_match('#^https?://#i', $configured)) {
        // Append the subfolder BASE_URL unless APP_URL already includes it.
        if ($base !== '' && !str_ends_with($configured, $base)) {
            return $configured . $base . $path;
        }
        return $configured . $path;
    }

    // Prefer SERVER_NAME: it is set by the web server, not by the client, so it
    // cannot be poisoned with a forged Host header. HTTP_HOST is only a last resort.
    $host = (string)($_SERVER['SERVER_NAME'] ?? '');
    if ($host === '') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    }
    // Allow letters, digits, dots, dashes, brackets and port separators (IPv6/localhost).
    if ($host !== '' && preg_match('/^[A-Za-z0-9.\-\[\]:]+$/', $host)) {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
            || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443');
        return ($https ? 'https' : 'http') . '://' . $host . $base . $path;
    }

    return $base . $path;
}

/**
 * Default sender address for transactional email, derived from APP_URL or the
 * current host when MAIL_FROM is not configured.
 *
 * @return string
 */
function defaultMailFrom(): string
{
    $from = (string)(getenv('MAIL_FROM') ?: ($_SERVER['MAIL_FROM'] ?? ''));
    if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return $from;
    }

    $host = (string)parse_url(absoluteAppUrl('/'), PHP_URL_HOST);
    if ($host === '' || !preg_match('/^[A-Za-z0-9.\-]+$/', $host) || !str_contains($host, '.')) {
        return 'no-reply@localhost';
    }

    return 'no-reply@' . $host;
}

// ── Reservation Helpers ──────────────────────────────────────

/**
 * Generate a unique reservation reference code.
 * Format: KB-YYMMDD-XXXX (e.g., KB-261030-A3F2)
 *
 * @return string
 */
function generateReferenceCode(): string
{
    $prefix = 'KB-' . date('ymd') . '-';
    $suffix = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    $code   = $prefix . $suffix;

    // Ensure uniqueness
    $db   = db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM reservations WHERE reference_code = ?');
    $stmt->execute([$code]);
    if ($stmt->fetchColumn() > 0) {
        return generateReferenceCode();
    }

    return $code;
}

/**
 * Generate a unique trainee enrollment reference code.
 * Format: TRN-YYMM-XXXX
 *
 * @return string
 */
function generateEnrollmentCode(): string
{
    $prefix = 'TRN-' . date('ym') . '-';
    $suffix = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    $code   = $prefix . $suffix;

    $stmt = db()->prepare('SELECT COUNT(*) FROM trainee_enrollments WHERE reference_code = ?');
    $stmt->execute([$code]);
    if ($stmt->fetchColumn() > 0) {
        return generateEnrollmentCode();
    }

    return $code;
}

/**
 * Generate a unique research reservation reference code.
 * Format: RES-YYMM-XXXX
 *
 * @return string
 */
function generateResearchCode(): string
{
    $prefix = 'RES-' . date('ym') . '-';
    $suffix = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    $code   = $prefix . $suffix;

    $stmt = db()->prepare('SELECT COUNT(*) FROM research_reservations WHERE reference_code = ?');
    $stmt->execute([$code]);
    if ($stmt->fetchColumn() > 0) {
        return generateResearchCode();
    }

    return $code;
}

/**
 * Lazily cancel pending reservations whose hold window has expired
 * and have no verified or pending payments.
 *
 * @param PDO|null $db
 * @return int Number of expired holds cancelled
 */
function expireStaleReservationHolds(?PDO $db = null): int
{
    $db = $db ?? db();
    $stmt = $db->prepare(
        "UPDATE reservations r
         SET r.status = 'cancelled',
             r.cancelled_at = NOW(),
             r.cancellation_reason = 'Reservation hold expired without payment submission.'
         WHERE r.status = 'pending'
           AND r.hold_expires_at IS NOT NULL
           AND r.hold_expires_at < NOW()
           AND NOT EXISTS (
               SELECT 1 FROM payments p
               WHERE p.reservation_id = r.id
                 AND p.status IN ('pending', 'verified')
           )"
    );
    $stmt->execute();
    return $stmt->rowCount();
}

/**
 * Check if a cottage is available for the given date range.
 * Prevents overlapping reservations (both overnight and day_use)
 * and respects maintenance blackouts.
 *
 * @param int      $cottageId
 * @param string   $checkIn               Y-m-d
 * @param string   $checkOut              Y-m-d
 * @param int|null $excludeReservationId  Exclude this reservation (for edits)
 * @param string   $bookingType           'overnight' or 'day_use'
 * @return bool
 */
function isCottageAvailable(
    int $cottageId,
    string $checkIn,
    string $checkOut,
    ?int $excludeReservationId = null,
    string $bookingType = 'overnight'
): bool {
    $db = db();

    // First expire any stale unpaid holds so they don't block availability
    expireStaleReservationHolds($db);

    // Normalize effective [start, end) interval so day_use (where check_in == check_out)
    // spans [check_in, check_in + 1 day) for interval intersection checks.
    $effectiveOut = ($bookingType === 'day_use' || $checkOut <= $checkIn)
        ? (new DateTimeImmutable($checkIn))->modify('+1 day')->format('Y-m-d')
        : $checkOut;

    // 1. Check overlapping active reservations (accounting for existing day_use bookings too)
    $sql = "SELECT COUNT(*) FROM reservations
            WHERE cottage_id = ?
              AND status NOT IN ('cancelled', 'no_show')
              AND check_in < ?
              AND (CASE WHEN booking_type = 'day_use' OR check_out <= check_in
                        THEN DATE_ADD(check_in, INTERVAL 1 DAY)
                        ELSE check_out END) > ?";
    $params = [$cottageId, $effectiveOut, $checkIn];

    if ($excludeReservationId) {
        $sql .= " AND id != ?";
        $params[] = $excludeReservationId;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) {
        return false;
    }

    // 2. Check overlapping maintenance blackouts
    $stmtBlackout = $db->prepare(
        "SELECT COUNT(*) FROM cottage_blackouts
         WHERE cottage_id = ?
           AND start_date < ?
           AND end_date > ?"
    );
    $stmtBlackout->execute([$cottageId, $effectiveOut, $checkIn]);
    if ((int)$stmtBlackout->fetchColumn() > 0) {
        return false;
    }

    return true;
}

/**
 * Official rate tiers for a floating cottage (Daytour & Overnight by guest count).
 *
 * Official Kuya Jessie's Floating Houses package rates:
 * - DAYTOUR (7am to 5pm · 10 hours):
 *     10 pax below   = ₱8,500.00
 *     12-15 persons  = ₱10,000.00
 *     16-20 persons  = ₱12,500.00
 * - OVERNIGHT (Day 01 check-in 2pm, Day 02 check-out 12pm · 22 hours consumables):
 *     10 pax below   = ₱12,000.00
 *     12-15 persons  = ₱15,000.00
 *     16-20 persons  = ₱20,000.00
 *
 * @param array $cottage
 * @return array
 */
function getCottageRateTiers(array $cottage): array
{
    $baseOvernight = !empty($cottage['base_price']) ? (float)$cottage['base_price'] : 12000.00;
    $midOvernight  = !empty($cottage['weekend_price']) ? (float)$cottage['weekend_price'] : 15000.00;
    $maxOvernight  = !empty($cottage['holiday_price']) ? (float)$cottage['holiday_price'] : 20000.00;

    $baseDaytour   = !empty($cottage['day_use_price']) ? (float)$cottage['day_use_price'] : 8500.00;
    $midDaytour    = ($baseDaytour === 8500.00) ? 10000.00 : round($baseDaytour * (10000 / 8500), 2);
    $maxDaytour    = ($baseDaytour === 8500.00) ? 12500.00 : round($baseDaytour * (12500 / 8500), 2);

    return [
        'daytour_hours'   => '7:00 AM to 5:00 PM (10 Hours)',
        'overnight_hours' => 'Day 01 Check-in 2:00 PM · Day 02 Check-out 12:00 PM (22 Hours Consumables)',
        'tiers' => [
            [
                'label'     => '10 pax below',
                'min_pax'   => 1,
                'max_pax'   => 11,
                'daytour'   => $baseDaytour,
                'overnight' => $baseOvernight,
            ],
            [
                'label'     => '12-15 persons',
                'min_pax'   => 12,
                'max_pax'   => 15,
                'daytour'   => $midDaytour,
                'overnight' => $midOvernight,
            ],
            [
                'label'     => '16-20 persons',
                'min_pax'   => 16,
                'max_pax'   => 20,
                'daytour'   => $maxDaytour,
                'overnight' => $maxOvernight,
            ],
        ],
    ];
}

/**
 * Official cottage package inclusions ("What's Inside", "Freebies", "Tours Destinations Included").
 *
 * @return array
 */
function getCottagePackageInclusions(): array
{
    return [
        'whats_inside' => [
            'Kitchen with Gasul & Utensils',
            '12 beds with Bedsheets, Pillow and Blanket',
            'Tables and Chairs',
            'Hammock / Duyan',
            'Grills / Ihawan',
            'Toilet for wewe ONLY',
            'Flooring - WPC',
            'SOLAR with Lights and phone charging.',
        ],
        'freebies' => [
            '2 Unit of Kayaks (Double/Single)',
            'Lifevest (In any sizes)',
            'Shuttleboat as your Service anytime',
            'Use of Toilets & Shower rooms',
            'Use of Ice Box',
            '2 Lifeguards',
            '2 Boatman',
            '4 Tour Destinations.',
        ],
        'tour_destinations' => [
            'Labunusan Sandbar - Docking Area for Floating House.',
            'Labunusan Mangrove Forest',
            'Conservation Park',
            'Coral Reef for Snorkeling',
            'StarFish Island',
            'Magnanay Sandbar',
        ],
    ];
}

/**
 * Short concise summary for cottage cards (before clicking Details).
 *
 * @param array $cottage
 * @return string
 */
function getCottageShortDescription(array $cottage): string
{
    $slug = $cottage['slug'] ?? '';
    $taglines = [
        'balyena'        => 'Spacious flagship floating balsa with sunset veranda, ocean breezes, and panoramic lagoon views.',
        'bluestar'       => 'Tranquil overwater sanctuary featuring private hammock deck and direct shallow-water swimming.',
        'pawikan'        => 'Eco-friendly bamboo cottage anchored near vibrant coral snorkeling spots and mangrove trails.',
        'tampal-puke'    => 'Family-favorite double-deck balsa with expansive shaded lounge, dining area, and grilling station.',
        'kulapo'         => 'Serene mooring haven ideal for relaxing family getaways, stargazing, and refreshing lagoon dips.',
        'dalagang-bukid' => 'Vibrant floating retreat with direct kayak access, wide sun deck, and calm waist-deep water.',
    ];

    if (!empty($taglines[$slug])) {
        return $taglines[$slug];
    }

    return 'Authentic two-story bamboo floating house moored in the calm, protected coral shallows of Calatagan.';
}

/**
 * Calculate the total price for a cottage and date range using an
 * already-fetched cottage row. Supports 'overnight' and 'day_use'
 * with Kuya Jessie's official guest-count rate tiers:
 *   - 10 pax below:   Daytour ₱8,500.00  | Overnight ₱12,000.00
 *   - 12-15 persons:  Daytour ₱10,000.00 | Overnight ₱15,000.00
 *   - 16-20 persons:  Daytour ₱12,500.00 | Overnight ₱20,000.00
 *
 * @param array  $cottage     Cottage row containing base_price, weekend_price, day_use_price, holiday_price
 * @param string $checkIn     Y-m-d
 * @param string $checkOut    Y-m-d
 * @param string $bookingType 'overnight' or 'day_use'
 * @param int    $guestsCount Number of guests (defaults to 10 pax tier)
 * @return float
 */
function calculateCottageTotal(
    array $cottage,
    string $checkIn,
    string $checkOut,
    string $bookingType = 'overnight',
    int $guestsCount = 10
): float {
    $start = new DateTimeImmutable($checkIn);
    $end   = new DateTimeImmutable($checkOut);
    $tiers = getCottageRateTiers($cottage)['tiers'];

    $selectedTier = $tiers[0];
    if ($guestsCount >= 16) {
        $selectedTier = $tiers[2];
    } elseif ($guestsCount >= 12) {
        $selectedTier = $tiers[1];
    }

    if ($bookingType === 'day_use') {
        $dayRate = (float)$selectedTier['daytour'];
        $days    = max(1, (int)$start->diff($end)->days);
        return round($dayRate * $days, 2);
    }

    $nights        = max(1, (int)$start->diff($end)->days);
    $overnightRate = (float)$selectedTier['overnight'];
    return round($overnightRate * $nights, 2);
}

/**
 * Calculate the required reservation fee based on Kuya Jessie's Floating Houses policy.
 *
 * Real Business Policy:
 * - Minimum reservation fee: ₱2,000 (or total amount if total is less than ₱2,000).
 * - Deductible from the final billing.
 * - Full payment is made on-site during registration or upon request.
 * - Configurable through system_settings (`min_reservation_fee`).
 *
 * @param float $totalAmount
 * @return float
 */
function calculateReservationFee(float $totalAmount): float
{
    $minFee = (float)getSetting('min_reservation_fee', '2000.00');
    if ($minFee <= 0) {
        $minFee = 2000.00;
    }
    if ($totalAmount <= 0) {
        return 0.00;
    }
    return round(min($totalAmount, $minFee), 2);
}

/**
 * Calculate the total price for a reservation.
 *
 * @param int    $cottageId
 * @param string $checkIn     Y-m-d
 * @param string $checkOut    Y-m-d
 * @param string $bookingType 'overnight' or 'day_use'
 * @param int    $guestsCount Number of guests
 * @return float
 */
function calculateReservationTotal(int $cottageId, string $checkIn, string $checkOut, string $bookingType = 'overnight', int $guestsCount = 10): float
{
    $db   = db();
    $stmt = $db->prepare('SELECT base_price, weekend_price, day_use_price, holiday_price FROM cottages WHERE id = ?');
    $stmt->execute([$cottageId]);
    $cottage = $stmt->fetch();

    if (!$cottage) return 0.00;

    return calculateCottageTotal($cottage, $checkIn, $checkOut, $bookingType, $guestsCount);
}

/**
 * Recompute a reservation's verified amount_paid, balance, down_payment,
 * and payment_status strictly from verified payments.
 *
 * @param int      $reservationId
 * @param PDO|null $db
 * @return array   ['total_amount' => float, 'amount_paid' => float, 'balance' => float, 'payment_status' => string]
 */
function syncReservationPaymentTotals(int $reservationId, ?PDO $db = null): array
{
    $db = $db ?? db();

    $stmtRes = $db->prepare('SELECT id, total_amount FROM reservations WHERE id = ? LIMIT 1');
    $stmtRes->execute([$reservationId]);
    $res = $stmtRes->fetch();
    if (!$res) {
        return ['total_amount' => 0.0, 'amount_paid' => 0.0, 'balance' => 0.0, 'payment_status' => 'unpaid'];
    }

    $totalAmount = (float)$res['total_amount'];

    $stmtPaid = $db->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type != 'refund' THEN amount ELSE 0 END), 0) AS verified_in,
            COALESCE(SUM(CASE WHEN status IN ('verified', 'refunded') AND payment_type = 'refund' THEN amount ELSE 0 END), 0) AS refunded_out
         FROM payments
         WHERE reservation_id = ?"
    );
    $stmtPaid->execute([$reservationId]);
    $sums = $stmtPaid->fetch();

    $netPaid = max(0.0, round((float)$sums['verified_in'] - (float)$sums['refunded_out'], 2));
    $balance = max(0.0, round($totalAmount - $netPaid, 2));

    if ((float)$sums['refunded_out'] > 0 && $netPaid <= 0.0) {
        $paymentStatus = 'refunded';
    } elseif ($netPaid <= 0.0) {
        $paymentStatus = 'unpaid';
    } elseif ($balance > 0.0) {
        $paymentStatus = 'partial';
    } else {
        $paymentStatus = 'paid';
    }

    $update = $db->prepare(
        'UPDATE reservations
         SET amount_paid = ?, down_payment = ?, balance = ?, payment_status = ?
         WHERE id = ?'
    );
    $update->execute([$netPaid, $netPaid, $balance, $paymentStatus, $reservationId]);

    return [
        'total_amount'   => $totalAmount,
        'amount_paid'    => $netPaid,
        'balance'        => $balance,
        'payment_status' => $paymentStatus,
    ];
}

/**
 * Get total verified real revenue (excluding demo mode transactions).
 *
 * @param PDO|null $db
 * @return float
 */
function getRealVerifiedRevenue(?PDO $db = null): float
{
    $db = $db ?? db();
    $stmt = $db->query(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'verified' AND is_demo = 0 AND payment_type != 'refund' THEN amount ELSE 0 END), 0) -
            COALESCE(SUM(CASE WHEN status IN ('verified', 'refunded') AND is_demo = 0 AND payment_type = 'refund' THEN amount ELSE 0 END), 0)
         FROM payments"
    );
    return max(0.0, round((float)$stmt->fetchColumn(), 2));
}

// ── Training Helpers ─────────────────────────────────────────

/**
 * Get the live active/approved/pending enrollment count for a training schedule.
 *
 * @param int      $scheduleId
 * @param PDO|null $db
 * @return int
 */
function getScheduleEnrolledCount(int $scheduleId, ?PDO $db = null): int
{
    $db = $db ?? db();
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM trainee_enrollments
         WHERE schedule_id = ?
           AND status IN ('pending', 'approved', 'active', 'completed')"
    );
    $stmt->execute([$scheduleId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Synchronize training_schedules.enrolled_count cache with live enrollment rows.
 *
 * @param int      $scheduleId
 * @param PDO|null $db
 * @return int     Updated count
 */
function syncScheduleEnrolledCount(int $scheduleId, ?PDO $db = null): int
{
    $db = $db ?? db();
    $liveCount = getScheduleEnrolledCount($scheduleId, $db);
    $stmt = $db->prepare('UPDATE training_schedules SET enrolled_count = ? WHERE id = ?');
    $stmt->execute([$liveCount, $scheduleId]);
    return $liveCount;
}

/**
 * Check if a training schedule has available slots based on live enrollment count.
 *
 * @param int $scheduleId
 * @return bool
 */
function hasTrainingSlots(int $scheduleId): bool
{
    $db  = db();
    $sql = "SELECT COALESCE(ts.capacity, tp.max_capacity) AS effective_capacity
            FROM training_schedules ts
            JOIN training_programs tp ON ts.program_id = tp.id
            WHERE ts.id = ? AND ts.status IN ('upcoming', 'ongoing')";
    $stmt = $db->prepare($sql);
    $stmt->execute([$scheduleId]);
    $capacity = $stmt->fetchColumn();

    if ($capacity === false) return false;

    $liveCount = getScheduleEnrolledCount($scheduleId, $db);
    return $liveCount < (int)$capacity;
}

// ── Notification Helpers ─────────────────────────────────────

/**
 * Create a notification for a user.
 *
 * @param int    $userId
 * @param string $type     One of the NOTIF_* constants
 * @param string $title
 * @param string $message
 * @param string|null $link
 */
function createNotification(int $userId, string $type, string $title, string $message, ?string $link = null): void
{
    $db   = db();
    $stmt = $db->prepare(
        'INSERT INTO notifications (user_id, type, title, message, link)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $type, $title, $message, $link]);
}

/**
 * Get unread notification count for a user.
 *
 * @param int      $userId
 * @param PDO|null $db
 * @return int
 */
function getUnreadNotificationCount(int $userId, ?PDO $db = null): int
{
    $db   = $db ?? db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Get unread message count for a user.
 *
 * @param int      $userId
 * @param PDO|null $db
 * @return int
 */
function getUnreadMessageCount(int $userId, ?PDO $db = null): int
{
    $db   = $db ?? db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ── Activity Log ─────────────────────────────────────────────

/**
 * Log an admin/staff/user action for the audit trail.
 * Supports both signatures:
 *   logActivity(string $action, ?string $tableName, ?int $recordId, ?array $oldValues, ?array $newValues)
 *   logActivity(int $userId, string $action, ?string $tableName, ?int $recordId, ?array $oldValues, ?array $newValues)
 */
function logActivity(
    int|string|null $userOrAction,
    ?string $actionOrTable = null,
    int|string|null $tableOrRecordId = null,
    int|array|string|null $recordIdOrOld = null,
    array|string|null $oldValues = null,
    array|string|null $newValues = null
): void {
    $normOld = is_string($oldValues) ? ['note' => $oldValues] : $oldValues;
    $normNew = is_string($newValues) ? ['note' => $newValues] : $newValues;

    if (is_int($userOrAction) || (is_string($userOrAction) && ctype_digit($userOrAction))) {
        $uid       = (int)$userOrAction;
        $action    = (string)($actionOrTable ?? 'system_action');
        $tableName = is_string($tableOrRecordId) ? $tableOrRecordId : null;
        $recordId  = is_int($recordIdOrOld) ? $recordIdOrOld : (is_numeric($recordIdOrOld) ? (int)$recordIdOrOld : null);
        $oldArr    = $normOld;
        $newArr    = $normNew;
    } else {
        $uid       = currentUserId();
        $action    = (string)$userOrAction;
        $tableName = $actionOrTable;
        $recordId  = is_int($tableOrRecordId) ? $tableOrRecordId : (is_numeric($tableOrRecordId) ? (int)$tableOrRecordId : null);
        $oldArr    = is_array($recordIdOrOld) ? $recordIdOrOld : (is_string($recordIdOrOld) ? ['note' => $recordIdOrOld] : null);
        $newArr    = $normOld;
    }

    $db   = db();
    $stmt = $db->prepare(
        'INSERT INTO activity_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $uid ?: null,
        $action,
        $tableName,
        $recordId,
        $oldArr ? json_encode($oldArr) : null,
        $newArr ? json_encode($newArr) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

// ── File Upload ──────────────────────────────────────────────

/**
 * Handle a file upload securely.
 *
 * @param array  $file       $_FILES['field_name']
 * @param string $uploadDir  Subdirectory under uploads/ (e.g., 'cottages')
 * @param array  $allowedTypes  Allowed MIME types
 * @param int    $maxSize    Max file size in bytes
 * @return array  ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function handleFileUpload(array $file, string $uploadDir, array $allowedTypes = ALLOWED_IMAGE_TYPES, int $maxSize = MAX_FILE_SIZE): array
{
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'File upload failed. Error code: ' . $file['error']];
    }

    // Validate file size
    if ($file['size'] > $maxSize) {
        $maxMB = $maxSize / (1024 * 1024);
        return ['success' => false, 'filename' => null, 'error' => "File is too large. Maximum size is {$maxMB}MB."];
    }

    // Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedTypes, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'File type not allowed. Accepted: JPEG, PNG, WebP.'];
    }

    // Reject executable content regardless of extension
    $dangerousMimes = ['text/html', 'application/x-httpd-php', 'application/x-php', 'text/x-php', 'image/svg+xml'];
    if (in_array($mime, $dangerousMimes, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'File type is not permitted for security reasons.'];
    }

    // Create upload directory if it doesn't exist
    $targetDir = UPLOADS_PATH . '/' . $uploadDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Derive safe extension from server-detected MIME type, not user-supplied filename
    static $mimeExtMap = [
        'image/jpeg'       => 'jpg',
        'image/png'        => 'png',
        'image/webp'       => 'webp',
        'image/gif'        => 'gif',
        'application/pdf'  => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];
    $extension  = $mimeExtMap[$mime] ?? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename   = uniqid('kb_', true) . '.' . $extension;
    $targetPath = $targetDir . '/' . $filename;

    // Move file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $uploadDir . '/' . $filename, 'error' => null];
    }

    return ['success' => false, 'filename' => null, 'error' => 'Failed to save the uploaded file.'];
}

/**
 * Backward-compatible alias for handleFileUpload().
 *
 * Callers that use handleUpload() expect:
 *   ['ok' => bool, 'filename' => string|null, 'error' => string|null]
 *
 * Supported $allowedExts: 'jpg','jpeg','png','webp','pdf','doc','docx'
 *
 * @param array  $file       $_FILES['field_name']
 * @param string $uploadDir  Subdirectory under uploads/
 * @param array  $allowedExts  Allowed file extensions (e.g. ALLOWED_IMAGE_EXT)
 * @return array  ['ok' => bool, 'filename' => string|null, 'error' => string|null]
 */
function handleUpload(array $file, string $uploadDir, array $allowedExts = ALLOWED_IMAGE_EXT): array
{
    static $extToMime = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    // Map allowed extensions → allowed MIME types (drop any ext with no known MIME)
    $allowedMimes = [];
    foreach ($allowedExts as $ext) {
        $ext = strtolower($ext);
        if (isset($extToMime[$ext])) {
            $allowedMimes[] = $extToMime[$ext];
        }
    }
    if (empty($allowedMimes)) {
        $allowedMimes = ALLOWED_IMAGE_TYPES;
    }
    $allowedMimes = array_unique($allowedMimes);

    $result = handleFileUpload($file, $uploadDir, $allowedMimes);

    return [
        'ok'       => (bool)($result['success'] ?? false),
        'filename' => $result['filename'] ?? null,
        'error'    => $result['error'] ?? null,
    ];
}

// ── Pagination ───────────────────────────────────────────────

/**
 * Calculate pagination values.
 *
 * @param int $totalItems
 * @param int $currentPage
 * @param int $perPage
 * @return array  ['total_pages', 'current_page', 'offset', 'per_page', 'has_prev', 'has_next']
 */
function paginate(int $totalItems, int $currentPage = 1, int $perPage = ITEMS_PER_PAGE): array
{
    $totalPages  = max(1, (int)ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset      = ($currentPage - 1) * $perPage;

    return [
        'total_items'  => $totalItems,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'offset'       => $offset,
        'per_page'     => $perPage,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}

/**
 * Render Bootstrap 5 pagination HTML.
 *
 * @param array  $pagination  Result from paginate()
 * @param string $baseUrl     Base URL including existing query parameters
 * @return string
 */
function renderPagination(array $pagination, string $baseUrl): string
{
    if (($pagination['total_pages'] ?? 1) <= 1) {
        return '';
    }

    $separator   = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    $currentPage = (int)($pagination['current_page'] ?? 1);
    $totalPages  = (int)($pagination['total_pages'] ?? 1);

    $html = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm mb-0 justify-content-center">';

    // Previous
    if (!empty($pagination['has_prev'])) {
        $prevUrl = e($baseUrl . $separator . 'page=' . ($currentPage - 1));
        $html .= '<li class="page-item"><a class="page-link" href="' . $prevUrl . '">&laquo; Prev</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>';
    }

    // Page window
    $start = max(1, $currentPage - 2);
    $end   = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl . $separator . 'page=1') . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
    }

    for ($p = $start; $p <= $end; $p++) {
        if ($p === $currentPage) {
            $html .= '<li class="page-item active" aria-current="page"><span class="page-link">' . $p . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl . $separator . 'page=' . $p) . '">' . $p . '</a></li>';
        }
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl . $separator . 'page=' . $totalPages) . '">' . $totalPages . '</a></li>';
    }

    // Next
    if (!empty($pagination['has_next'])) {
        $nextUrl = e($baseUrl . $separator . 'page=' . ($currentPage + 1));
        $html .= '<li class="page-item"><a class="page-link" href="' . $nextUrl . '">Next &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

// ── System Settings ──────────────────────────────────────────

/**
 * Get a system setting value.
 *
 * @param string $key
 * @param mixed  $default
 * @param bool   $fresh   Bypass in-memory cache if true
 * @return string|null
 */
function getSetting(string $key, $default = null, bool $fresh = false): ?string
{
    static $cache = [];

    if (!$fresh && array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $db   = db();
        $stmt = $db->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        $cache[$key] = $value !== false ? (string)$value : ($default !== null ? (string)$default : null);
    } catch (Exception $e) {
        $cache[$key] = $default !== null ? (string)$default : null;
    }

    return $cache[$key];
}

/**
 * Create or update a system setting.
 *
 * @param string $key
 * @param string $value
 * @param string $group
 * @return bool
 */
function setSetting(string $key, string $value, string $group = 'general'): bool
{
    $db   = db();
    $stmt = $db->prepare(
        'INSERT INTO system_settings (setting_key, setting_value, setting_group)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)'
    );
    $ok = $stmt->execute([$key, $value, $group]);
    getSetting($key, $value, true);
    return $ok;
}

// ── JSON Response (for AJAX endpoints) ───────────────────────

/**
 * Send a JSON response and exit.
 *
 * @param array $data
 * @param int   $statusCode
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send a JSON success response.
 *
 * @param string $message
 * @param array  $data
 */
function jsonSuccess(string $message = 'Success', array $data = []): void
{
    jsonResponse(array_merge(['success' => true, 'message' => $message], $data));
}

/**
 * Send a JSON error response.
 *
 * @param string $message
 * @param int    $statusCode
 * @param array  $data
 */
function jsonError(string $message = 'Error', int $statusCode = 400, array $data = []): void
{
    jsonResponse(array_merge(['success' => false, 'message' => $message], $data), $statusCode);
}

// ── Miscellaneous ────────────────────────────────────────────

/**
 * Generate a URL-safe slug from a string.
 *
 * @param string $text
 * @return string
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Get the user's avatar URL, or a default.
 *
 * @param string|null $avatar
 * @return string
 */
function avatarUrl(?string $avatar): string
{
    if ($avatar) {
        if (file_exists(UPLOADS_PATH . '/' . $avatar)) {
            return UPLOADS_URL . '/' . e($avatar);
        }
        if (file_exists(BASE_PATH . '/assets/img/' . $avatar)) {
            return ASSETS_URL . '/img/' . e($avatar);
        }
    }
    return ASSETS_URL . '/img/placeholders/default-avatar.svg';
}

/**
 * Get cottage image URL, or a default placeholder.
 * Checks both uploads/ and assets/img/ directories.
 *
 * @param string|null $image
 * @return string
 */
function cottageImageUrl(?string $image): string
{
    if ($image) {
        if (file_exists(UPLOADS_PATH . '/' . $image)) {
            return UPLOADS_URL . '/' . e($image);
        }
        if (file_exists(BASE_PATH . '/assets/img/' . $image)) {
            return ASSETS_URL . '/img/' . e($image);
        }
    }
    return ASSETS_URL . '/img/placeholders/default-cottage.svg';
}

/**
 * Truncate text to a maximum length.
 *
 * @param string $text
 * @param int    $maxLength
 * @param string $suffix
 * @return string
 */
function truncate(string $text, int $maxLength = 100, string $suffix = '...'): string
{
    if (mb_strlen($text) <= $maxLength) return $text;
    return mb_substr($text, 0, $maxLength) . $suffix;
}

/**
 * Get the status badge HTML.
 *
 * @param string $status
 * @param array  $labelsMap   e.g., RESERVATION_STATUS_LABELS
 * @param array  $colorsMap   e.g., RESERVATION_STATUS_COLORS
 * @return string  HTML badge
 */
function statusBadge(string $status, array $labelsMap, array $colorsMap): string
{
    $label = $labelsMap[$status] ?? ucfirst($status);
    $color = $colorsMap[$status] ?? 'secondary';
    $textClass = in_array($color, ['warning', 'info', 'light'], true) ? ' text-dark' : '';
    return '<span class="badge bg-' . e($color) . $textClass . '">' . e($label) . '</span>';
}
