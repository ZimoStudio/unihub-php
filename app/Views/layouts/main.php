
<?php
$contentFile = BASE_PATH . '/app/Views/' . $name . '.php';
$pageTitle = $pageTitle ?? 'UniHub';

$isAuthenticated = !empty($_SESSION['auth']['user']['id']);
$base = '/unihub-php';

$currentPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) ?: '/';

$currentPath = preg_replace(
    '#^' . preg_quote($base, '#') . '#',
    '',
    $currentPath
);

$currentPath = rtrim($currentPath, '/') ?: '/';

$isAccountPage = in_array(
    $currentPath,
    [
        '/account',
        '/my-listings',
        '/wishlist',
        '/addresses'
    ],
    true
);

$currentPage = $currentPage ?? '';

$unreadNotificationCount = 0;

if ($isAuthenticated) {
    try {
        $notificationService = new NotificationService(
            Database::connection()
        );

        $unreadNotificationCount = $notificationService->unreadCount(
            $_SESSION['auth']['user']['id']
        );
    } catch (Throwable $exception) {
        error_log(
            'Header notification count error: ' .
            $exception->getMessage()
        );
    }
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= $base ?>/assets/css/app.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/notifications.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/support.css">

    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>

<header class="site-header">
    <div class="header-container">

        <a href="<?= $base ?>/" class="brand" aria-label="UniHub Home">
            unihub<span>.</span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">

            <a
                href="<?= $base ?>/"
                class="<?= $currentPage === 'home' ? 'active' : '' ?>"
            >
                Home
            </a>

            <a
                href="<?= $base ?>/marketplace"
                class="<?= $currentPage === 'marketplace' ? 'active' : '' ?>"
            >
                Marketplace
            </a>

        </nav>

        <div class="header-actions">

            <?php if ($isAuthenticated): ?>

                <!-- CART -->
                <a
                    href="<?= $base ?>/cart"
                    class="header-cart"
                    aria-label="Shopping cart"
                >
                    <i data-lucide="shopping-bag"></i>
                    <span>Cart</span>
                </a>

                <!-- NOTIFICATIONS -->
                <a
                    href="<?= $base ?>/notifications"
                    class="header-notifications"
                    aria-label="Notifications"
                    title="Notifications"
                >
                    <i data-lucide="bell"></i>

                    <?php if ($unreadNotificationCount > 0): ?>
                        <span class="notification-badge">
                            <?= $unreadNotificationCount > 99
                                ? '99+'
                                : $unreadNotificationCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- ORDERS -->
                <details class="header-dropdown">

                    <summary>
                        <i data-lucide="clipboard-list"></i>

                        <span>Orders</span>

                        <i
                            data-lucide="chevron-down"
                            class="dropdown-chevron"
                        ></i>
                    </summary>

                    <div class="header-dropdown-menu">

                        <a href="<?= $base ?>/orders">
                            <i data-lucide="shopping-bag"></i>
                            <span>My Orders</span>
                        </a>

                        <a href="<?= $base ?>/seller-orders">
                            <i data-lucide="package-check"></i>
                            <span>Seller Orders</span>
                        </a>

                    </div>

                </details>

                <!-- ACCOUNT -->
                <details class="header-dropdown profile-dropdown">

                    <summary class="profile-trigger">

                        <span class="profile-trigger-icon">
                            <i data-lucide="user-round"></i>
                        </span>

                        <span class="profile-trigger-label">
                            Account
                        </span>

                        <i
                            data-lucide="chevron-down"
                            class="dropdown-chevron"
                        ></i>

                    </summary>

                    <div class="header-dropdown-menu">

                        <a href="<?= $base ?>/account">
                            <i data-lucide="user-round"></i>
                            <span>My Account</span>
                        </a>

                        <a href="<?= $base ?>/my-listings">
                            <i data-lucide="package"></i>
                            <span>My Listings</span>
                        </a>

                        <a href="<?= $base ?>/wishlist">
                            <i data-lucide="heart"></i>
                            <span>Wishlist</span>
                        </a>

                        <a href="<?= $base ?>/addresses">
                            <i data-lucide="map-pin"></i>
                            <span>Saved Addresses</span>
                        </a>

                        <div class="dropdown-divider"></div>

                        <form action="<?= $base ?>/logout" method="POST">
                            <?= csrf_field() ?>

                            <button
                                type="submit"
                                class="dropdown-logout"
                            >
                                <i data-lucide="log-out"></i>
                                <span>Log out</span>
                            </button>
                        </form>

                    </div>

                </details>

            <?php else: ?>

                <a
                    href="<?= $base ?>/login"
                    class="header-login"
                >
                    Log in
                </a>

                <a
                    href="<?= $base ?>/register"
                    class="button button-header"
                >
                    Get started
                    <i data-lucide="arrow-up-right"></i>
                </a>

            <?php endif; ?>

        </div>

    </div>
</header>

<?php if ($flashSuccess || $flashError): ?>

    <div class="toast-container">

        <?php if ($flashSuccess): ?>

            <div class="toast toast-success" role="status">
                <i data-lucide="check-circle"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>

        <?php endif; ?>

        <?php if ($flashError): ?>

            <div class="toast toast-error" role="alert">
                <i data-lucide="alert-circle"></i>
                <span><?= e($flashError) ?></span>
            </div>

        <?php endif; ?>

    </div>

<?php endif; ?>

<?php if (is_file($contentFile)): ?>

    <?php require $contentFile; ?>

<?php else: ?>

    <main class="home-container">
        <h1>Page not found</h1>
    </main>

<?php endif; ?>

<footer class="site-footer">

    <div class="footer-main">

        <div class="footer-brand-column">

            <a
                href="<?= $base ?>/"
                class="brand footer-brand"
            >
                unihub<span>.</span>
            </a>

            <p>
                A campus marketplace made for students.
                Discover products, connect with sellers
                and trade within your university community.
            </p>

            <span class="footer-community">
                Made for students, powered by community.
            </span>

        </div>

        <div class="footer-link-column">

            <h3>Explore</h3>

            <a href="<?= $base ?>/">Home</a>
            <a href="<?= $base ?>/marketplace">Marketplace</a>
            <a href="<?= $base ?>/marketplace?type=sellers">Find Sellers</a>
            <a href="<?= $base ?>/sell">Sell an Item</a>

        </div>

        <div class="footer-link-column">

            <h3>Your UniHub</h3>

            <?php if ($isAuthenticated): ?>

                <a href="<?= $base ?>/account">My Account</a>
                <a href="<?= $base ?>/my-listings">My Listings</a>
                <a href="<?= $base ?>/orders">My Orders</a>
                <a href="<?= $base ?>/seller-orders">Seller Orders</a>
                <a href="<?= $base ?>/notifications">Notifications</a>

            <?php else: ?>

                <a href="<?= $base ?>/login">Log In</a>
                <a href="<?= $base ?>/register">Create Account</a>

            <?php endif; ?>

        </div>

        <div class="footer-link-column footer-note-column">

            <h3>Our Community</h3>

            <a href="<?= $base ?>/support">
                Help & Support
            </a>

            <p>
                Connecting students through a simpler
                and more accessible campus marketplace.
            </p>

            <span class="footer-campus-tag">
                <i data-lucide="graduation-cap"></i>
                Built for campus life
            </span>

        </div>

    </div>

    <div class="footer-bottom">

        <span>
            &copy; <?= date('Y') ?> UniHub. All rights reserved.
        </span>

        <span class="footer-bottom-note">
            Made for students.
        </span>

    </div>

</footer>

<script src="<?= $base ?>/assets/js/app.js"></script>

<script>
    if (window.lucide) {
        window.lucide.createIcons();
    }

    document.querySelectorAll('.header-dropdown').forEach((dropdown) => {
        dropdown.addEventListener('toggle', () => {
            if (!dropdown.open) return;

            document.querySelectorAll('.header-dropdown').forEach((other) => {
                if (other !== dropdown) {
                    other.open = false;
                }
            });
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.header-dropdown')) {
            document.querySelectorAll('.header-dropdown').forEach((dropdown) => {
                dropdown.open = false;
            });
        }
    });
</script>

</body>
</html>
