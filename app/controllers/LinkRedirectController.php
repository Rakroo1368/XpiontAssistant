<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

require_once BASE_PATH . '/storage/GeoIP/geoip2.phar';

use GeoIp2\Database\Reader;

class LinkRedirectController
{
    private mysqli $mysqli;

    private const LINKS_TABLE = 'social_links';
    private const CAMPAIGNS_TABLE = 'campaigns';
    private const TARGETS_TABLE = 'publish_targets';
    private const CLICKS_TABLE = 'clicks';

    private const COOKIE_NAME = 'mdcs_click_tracking';

    public function __construct(mysqli $mysqli)
    {
        $this->mysqli = $mysqli;
    }

    /**
     * -------------------------------------------------------------------------
     * Main Router
     * -------------------------------------------------------------------------
     *
     * Supported routes:
     *
     * /ABC
     * /wt/ABC
     * /win/ABC
     * /win/wt/ABC
     * /sms/ABC
     * /loc/12
     */
    public function handle(array $parts): void
    {
        $parts = array_values(array_filter(
            array_map('trim', $parts),
            static fn($part) => $part !== ''
        ));
        // var_dump($parts);
        // exit;
        if (empty($parts)) {
            $this->notFound();
        }

        /*
     * مسیرهای اختصاصی
     */
        if ($parts[0] === 'sms') {
            $this->handleSmsRoute($parts);
            return;
        }

        if ($parts[0] === 'loc') {
            $this->handleLocationRoute($parts);
            return;
        }

        /*
     * از اینجا به بعد فقط لینک‌های اجتماعی هستند.
     *
     * حالت‌ها:
     *
     * /eta
     * /cod1/eta
     * /cod1/cod2/eta
     */

        $campaignId     = null;
        $publishTargetId = null;
        $shortCode      = null;

        /*
     * -----------------------------------------
     * حالت 1:
     * /eta
     * -----------------------------------------
     */
        if (count($parts) === 1) {

            $shortCode = $parts[0];
        }

        /*
     * -----------------------------------------
     * حالت 2:
     * /cod1/eta
     *
     * اول publish_target
     * اگر نبود campaign
     * -----------------------------------------
     */ elseif (count($parts) === 2) {

            $cod1 = $parts[0];
            $shortCode = $parts[1];

            /*
         * اول محل انتشار
         */
            $publishTarget = fetch_one(
                "SELECT id
             FROM " . self::TARGETS_TABLE . "
             WHERE tracking_code = ?
             LIMIT 1",
                [$cod1]
            );

            if ($publishTarget) {

                $publishTargetId = (int) $publishTarget['id'];
            } else {

                /*
             * اگر محل انتشار نبود،
             * کد را به عنوان Campaign بررسی کن
             */
                $campaign = fetch_one(
                    "SELECT id
                 FROM " . self::CAMPAIGNS_TABLE . "
                 WHERE tracking_code = ?
                 LIMIT 1",
                    [$cod1]
                );

                if (!$campaign) {
                    $this->notFound();
                }

                $campaignId = (int) $campaign['id'];
            }
        }

        /*
     * -----------------------------------------
     * حالت 3:
     * /cod1/cod2/eta
     *
     * cod1 = Campaign
     * cod2 = Publish Target
     * -----------------------------------------
     */ elseif (count($parts) === 3) {

            $campaignCode     = $parts[0];
            $publishTargetCode = $parts[1];
            $shortCode        = $parts[2];

            /*
         * cod1 حتما Campaign است
         */
            $campaign = fetch_one(
                "SELECT id
             FROM " . self::CAMPAIGNS_TABLE . "
             WHERE tracking_code = ?
             LIMIT 1",
                [$campaignCode]
            );

            if (!$campaign) {
                $this->notFound();
            }

            $campaignId = (int) $campaign['id'];

            /*
         * cod2 حتما Publish Target است
         */
            $publishTarget = fetch_one(
                "SELECT id
             FROM " . self::TARGETS_TABLE . "
             WHERE tracking_code = ?
             LIMIT 1",
                [$publishTargetCode]
            );

            if (!$publishTarget) {
                $this->notFound();
            }

            $publishTargetId = (int) $publishTarget['id'];
        }

        /*
     * بیشتر از 3 بخش برای لینک معمولی مجاز نیست
     */ else {
            $this->notFound();
        }

        /*
     * -----------------------------------------
     * پیدا کردن Social Link
     * -----------------------------------------
     */
        $socialLink = fetch_one(
            "SELECT *
         FROM " . self::LINKS_TABLE . "
         WHERE short_code = ?
           AND is_active = 1
         LIMIT 1",
            [$shortCode]
        );

        if (!$socialLink) {
            $this->notFound();
        }

        $socialLinkId = (int) $socialLink['id'];

        /*
     * -----------------------------------------
     * ثبت کلیک
     * -----------------------------------------
     */
        if (!$this->isAlreadyTracked(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            null
        )) {
            $this->registerClick(
                $campaignId,
                $publishTargetId,
                $socialLinkId,
                null
            );

            $this->setClickCookie(
                $campaignId,
                $publishTargetId,
                $socialLinkId,
                null
            );
        }

        /*
     * -----------------------------------------
     * Redirect
     * -----------------------------------------
     */

        $this->redirect($socialLink['link_value']);
        return;
    }


    /**
     * -------------------------------------------------------------------------
     * Check Daily Duplicate
     * -------------------------------------------------------------------------
     */
    private function isAlreadyTracked(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?int $branchId = null
    ): bool {

        if (empty($_COOKIE[self::COOKIE_NAME])) {
            return false;
        }

        $cookie = json_decode(
            $_COOKIE[self::COOKIE_NAME],
            true
        );

        if (!is_array($cookie)) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Cookie must belong to today
        |--------------------------------------------------------------------------
        */

        $today = date('Y-m-d');

        if (($cookie['date'] ?? null) !== $today) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Make unique key
        |--------------------------------------------------------------------------
        */

        $key = $this->getClickCookieKey(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $branchId
        );

        return !empty($cookie['clicks'][$key]);
    }


    /**
     * -------------------------------------------------------------------------
     * Save Daily Click Cookie
     * -------------------------------------------------------------------------
     */
    private function setClickCookie(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?int $branchId = null
    ): void {

        $today = date('Y-m-d');

        /*
        |--------------------------------------------------------------------------
        | Read existing cookie
        |--------------------------------------------------------------------------
        */

        $cookie = [];

        if (!empty($_COOKIE[self::COOKIE_NAME])) {

            $decoded = json_decode(
                $_COOKIE[self::COOKIE_NAME],
                true
            );

            if (is_array($decoded)) {
                $cookie = $decoded;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Reset cookie if it belongs to another day
        |--------------------------------------------------------------------------
        */

        if (($cookie['date'] ?? null) !== $today) {

            $cookie = [
                'date' => $today,
                'clicks' => []
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Ensure clicks array exists
        |--------------------------------------------------------------------------
        */

        if (
            !isset($cookie['clicks']) ||
            !is_array($cookie['clicks'])
        ) {
            $cookie['clicks'] = [];
        }

        /*
        |--------------------------------------------------------------------------
        | Create click key
        |--------------------------------------------------------------------------
        */

        $key = $this->getClickCookieKey(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $branchId
        );

        $cookie['clicks'][$key] = true;

        /*
        |--------------------------------------------------------------------------
        | Cookie expires at the end of today
        |--------------------------------------------------------------------------
        */

        $expires = strtotime('tomorrow') - 1;

        setcookie(
            self::COOKIE_NAME,
            json_encode(
                $cookie,
                JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
            ),
            [
                'expires' => $expires,
                'path' => '/',
                'secure' => (
                    !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off'
                ),
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
    }


    /**
     * -------------------------------------------------------------------------
     * Generate Unique Cookie Key
     * -------------------------------------------------------------------------
     */
    private function getClickCookieKey(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?int $branchId = null
    ): string {

        return implode(':', [
            $campaignId ?? 0,
            $publishTargetId ?? 0,
            $socialLinkId ?? 0,
            $branchId ?? 0
        ]);
    }


    /**
     * -------------------------------------------------------------------------
     * Register Click
     * -------------------------------------------------------------------------
     */
    private function registerClick(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?int $branchId = null
    ): void {

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $deviceType = $this->detectDeviceType(
            $userAgent
        );

        $os = $this->detectOs(
            $userAgent
        );

        $browser = $this->detectBrowser(
            $userAgent
        );

        $country = $this->getCountryCodeByIp($ipAddress);

        $result = execute_query(
            "
            INSERT INTO " . self::CLICKS_TABLE . "
            (
                campaign_id,
                publish_target_id,
                social_link_id,
                branch_id,
                click_time,
                ip_address,
                user_agent,
                device_type,
                os,
                browser,
                country
            )
            VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)
            ",
            [
                $campaignId,
                $publishTargetId,
                $socialLinkId,
                $branchId,
                $ipAddress,
                $userAgent,
                $deviceType,
                $os,
                $browser,
                $country
            ]
        );

        if (empty($result['success'])) {

            throw new RuntimeException(
                'ثبت کلیک انجام نشد.'
            );
        }
    }


    /**
     * -------------------------------------------------------------------------
     * Device Detection
     * -------------------------------------------------------------------------
     */
    private function detectDeviceType(
        ?string $userAgent
    ): string {

        if (!$userAgent) {
            return 'unknown';
        }

        $ua = strtolower($userAgent);

        /*
        |--------------------------------------------------------------------------
        | Tablet must be checked BEFORE mobile
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/tablet|ipad|android(?!.*mobile)/i',
                $ua
            )
        ) {
            return 'tablet';
        }

        if (
            preg_match(
                '/mobile|android|iphone|ipod/i',
                $ua
            )
        ) {
            return 'mobile';
        }

        return 'desktop';
    }


    /**
     * -------------------------------------------------------------------------
     * Operating System Detection
     * -------------------------------------------------------------------------
     */
    private function detectOs(
        ?string $userAgent
    ): ?string {

        if (!$userAgent) {
            return null;
        }

        $ua = strtolower($userAgent);

        if (str_contains($ua, 'windows')) {
            return 'Windows';
        }

        if (str_contains($ua, 'android')) {
            return 'Android';
        }

        if (
            str_contains($ua, 'iphone') ||
            str_contains($ua, 'ipad') ||
            str_contains($ua, 'ipod')
        ) {
            return 'iOS';
        }

        if (
            str_contains($ua, 'mac os') ||
            str_contains($ua, 'macintosh')
        ) {
            return 'macOS';
        }

        if (str_contains($ua, 'linux')) {
            return 'Linux';
        }

        if (str_contains($ua, 'cros')) {
            return 'ChromeOS';
        }

        return 'Unknown';
    }


    /**
     * -------------------------------------------------------------------------
     * Browser Detection
     * -------------------------------------------------------------------------
     */
    private function detectBrowser(
        ?string $userAgent
    ): ?string {

        if (!$userAgent) {
            return null;
        }

        $ua = strtolower($userAgent);

        /*
        |--------------------------------------------------------------------------
        | Important:
        | Edge / Opera must be checked BEFORE Chrome.
        |--------------------------------------------------------------------------
        */

        if (
            str_contains($ua, 'edg/') ||
            str_contains($ua, 'edge/')
        ) {
            return 'Edge';
        }

        if (
            str_contains($ua, 'opr/') ||
            str_contains($ua, 'opera')
        ) {
            return 'Opera';
        }

        if (str_contains($ua, 'firefox')) {
            return 'Firefox';
        }

        if (
            str_contains($ua, 'chrome') ||
            str_contains($ua, 'crios')
        ) {
            return 'Chrome';
        }

        if (str_contains($ua, 'safari')) {
            return 'Safari';
        }

        return 'Unknown';
    }


    /**
     * -------------------------------------------------------------------------
     * SMS Route
     * -------------------------------------------------------------------------
     *
     * Example:
     *
     * /sms/eita
     *
     * Result:
     *
     * campaign_id       = NULL
     * publish_target_id = SMS target ID
     * social_link_id    = eita ID
     * branch_id         = NULL
     */
    private function handleSmsRoute(
        array $parts
    ): never {

        if (count($parts) !== 2) {
            $this->notFound();
        }

        $shortCode = trim(
            (string)$parts[1]
        );

        /*
        |--------------------------------------------------------------------------
        | Validate short code
        |--------------------------------------------------------------------------
        */

        if (
            !preg_match(
                '/^[a-zA-Z0-9_-]+$/',
                $shortCode
            )
        ) {
            $this->notFound();
        }

        /*
        |--------------------------------------------------------------------------
        | Find Social Link
        |--------------------------------------------------------------------------
        */

        $link = fetch_one(
            "
            SELECT
                id,
                link_value,
                is_active
            FROM " . self::LINKS_TABLE . "
            WHERE short_code = ?
            LIMIT 1
            ",
            [$shortCode]
        );

        if (!$link) {
            $this->notFound(
                'لینک مورد نظر یافت نشد.'
            );
        }

        if ((int)$link['is_active'] !== 1) {
            $this->notFound();
        }

        $socialLinkId = (int)$link['id'];

        /*
        |--------------------------------------------------------------------------
        | Find SMS Publish Target
        |--------------------------------------------------------------------------
        */

        $publishTarget = fetch_one(
            "
            SELECT
                id,
                tracking_code
            FROM " . self::TARGETS_TABLE . "
            WHERE tracking_code = 'sms'
            LIMIT 1
            "
        );

        if (!$publishTarget) {
            $this->notFound(
                'Publish Target مربوط به SMS تعریف نشده است.'
            );
        }

        $publishTargetId = (int)$publishTarget['id'];

        /*
        |--------------------------------------------------------------------------
        | Check duplicate
        |--------------------------------------------------------------------------
        */

        $alreadyTracked = $this->isAlreadyTracked(
            null,
            $publishTargetId,
            $socialLinkId,
            null
        );

        /*
        |--------------------------------------------------------------------------
        | Register
        |--------------------------------------------------------------------------
        */

        if (!$alreadyTracked) {

            $this->registerClick(
                null,
                $publishTargetId,
                $socialLinkId,
                null
            );

            $this->setClickCookie(
                null,
                $publishTargetId,
                $socialLinkId,
                null
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect
        |--------------------------------------------------------------------------
        */

        $this->redirect(
            $link['link_value']
        );
    }


    /**
     * -------------------------------------------------------------------------
     * Location Route
     * -------------------------------------------------------------------------
     *
     * Example:
     *
     * /loc/12
     */
    private function handleLocationRoute(
        array $parts
    ): never {

        if (count($parts) !== 2) {
            $this->notFound();
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Branch ID
        |--------------------------------------------------------------------------
        */

        $branchId = filter_var(
            $parts[1],
            FILTER_VALIDATE_INT
        );

        if (
            $branchId === false ||
            $branchId < 1
        ) {
            $this->notFound();
        }

        /*
        |--------------------------------------------------------------------------
        | Find Branch
        |--------------------------------------------------------------------------
        */

        $branch = fetch_one(
            "
            SELECT
                id,
                location
            FROM branches
            WHERE id = ?
            LIMIT 1
            ",
            [$branchId]
        );

        if (!$branch) {
            $this->notFound(
                'شعبه مورد نظر یافت نشد.'
            );
        }

        $location = trim(
            (string)($branch['location'] ?? '')
        );

        if ($location === '') {
            $this->notFound(
                'موقعیت مکانی این شعبه ثبت نشده است.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Parse Coordinates
        |--------------------------------------------------------------------------
        */

        $coords = array_map(
            'trim',
            explode(',', $location)
        );

        if (count($coords) !== 2) {
            $this->notFound();
        }

        $lat = $coords[0];
        $lng = $coords[1];

        if (
            !is_numeric($lat) ||
            !is_numeric($lng)
        ) {
            $this->notFound();
        }

        /*
        |--------------------------------------------------------------------------
        | Find Location Publish Target
        |--------------------------------------------------------------------------
        */

        $publishTarget = fetch_one(
            "
            SELECT id
            FROM " . self::TARGETS_TABLE . "
            WHERE tracking_code = 'loc'
            LIMIT 1
            "
        );

        if (!$publishTarget) {
            $this->notFound(
                'Publish Target مربوط به loc تعریف نشده است.'
            );
        }

        $publishTargetId = (int)$publishTarget['id'];

        $branchId = (int)$branch['id'];

        /*
        |--------------------------------------------------------------------------
        | Check duplicate
        |--------------------------------------------------------------------------
        */

        $alreadyTracked = $this->isAlreadyTracked(
            null,
            $publishTargetId,
            null,
            $branchId
        );

        /*
        |--------------------------------------------------------------------------
        | Register click
        |--------------------------------------------------------------------------
        */

        if (!$alreadyTracked) {

            $this->registerClick(
                null,
                $publishTargetId,
                null,
                $branchId
            );

            $this->setClickCookie(
                null,
                $publishTargetId,
                null,
                $branchId
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Google Maps Redirect
        |--------------------------------------------------------------------------
        */

        $googleMapsUrl =
            'https://www.google.com/maps?q=' .
            rawurlencode(
                $lat . ',' . $lng
            );

        $this->redirect(
            $googleMapsUrl
        );
    }


    /**
     * -------------------------------------------------------------------------
     * Redirect Helper
     * -------------------------------------------------------------------------
     */
    private function redirect(
        string $url
    ): never {

        header(
            'Location: ' . $url,
            true,
            302
        );

        exit;
    }


    /**
     * -------------------------------------------------------------------------
     * 404
     * -------------------------------------------------------------------------
     */
    private function notFound(
        string $message = 'لینک مورد نظر یافت نشد.'
    ): never {

        http_response_code(404);

        echo $message;

        exit;
    }

    function getCountryCodeByIp(string $ip): ?string
    {
        // مسیر فایل mmdb
        // $dbPath = __DIR__ . '/storage/GeoIP/GeoLite2-Country.mmdb';
        $dbPath = BASE_PATH . '/storage/GeoIP/GeoLite2-Country.mmdb';
        // بررسی IPهای لوکال یا نامعتبر
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'LOCAL'; // یا null
        }

        try {
            $reader = new Reader($dbPath);
            $record = $reader->country($ip);

            // دریافت کد دوحرفی کشور (مثل IR, US, DE)
            return $record->country->isoCode;

            // یا نام کشور به انگلیسی:
            // return $record->country->name;
        } catch (\Exception $e) {
            // در صورت عدم یافتن IP یا بروز خطا
            return 'UNKNOWN';
        }
    }
}
