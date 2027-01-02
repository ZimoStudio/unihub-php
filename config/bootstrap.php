
<?php

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/vendor/autoload.php';

require_once BASE_PATH . '/app/Helpers/env.php';

load_env(BASE_PATH . '/.env');

date_default_timezone_set('Asia/Kuala_Lumpur');

$appDebug = filter_var(
    env('APP_DEBUG', 'true'),
    FILTER_VALIDATE_BOOL
);

if ($appDebug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (session_status() !== PHP_SESSION_ACTIVE) {

    session_name('unihub_session');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => (
            !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        ),
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}

require_once BASE_PATH . '/app/Helpers/csrf.php';
require_once BASE_PATH . '/app/Helpers/view.php';

require_once BASE_PATH . '/app/Services/SupabaseClient.php';
require_once BASE_PATH . '/app/Services/AuthService.php';
require_once BASE_PATH . '/app/Services/Database.php';
require_once BASE_PATH . '/app/Services/MySqlAuthService.php';
require_once BASE_PATH . '/app/Services/EmailService.php';
require_once BASE_PATH . '/app/Services/NotificationService.php';

// Seller rating service
require_once BASE_PATH . '/app/Services/SellerRatingService.php';

require_once BASE_PATH . '/app/Controllers/HomeController.php';
require_once BASE_PATH . '/app/Controllers/MarketplaceController.php';
require_once BASE_PATH . '/app/Controllers/AuthController.php';
require_once BASE_PATH . '/app/Controllers/ProductController.php';
require_once BASE_PATH . '/app/Controllers/ProfileController.php';
require_once BASE_PATH . '/app/Controllers/ListingController.php';
require_once BASE_PATH . '/app/Controllers/CartController.php';
require_once BASE_PATH . '/app/Controllers/WishlistController.php';
require_once BASE_PATH . '/app/Controllers/SellerController.php';
require_once BASE_PATH . '/app/Controllers/CheckoutController.php';
require_once BASE_PATH . '/app/Controllers/AddressController.php';
require_once BASE_PATH . '/app/Controllers/BuyerOrderController.php';
require_once BASE_PATH . '/app/Controllers/SellerOrderController.php';
require_once BASE_PATH . '/app/Controllers/SellerReviewController.php';
require_once BASE_PATH . '/app/Controllers/SupportController.php';
require_once BASE_PATH . '/app/Controllers/NotificationController.php';
