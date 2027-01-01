
<?php
$contentFile = BASE_PATH . '/app/Views/' . $name . '.php';
$pageTitle = $pageTitle ?? 'UniHub';
$isAuthenticated = !empty(
    $_SESSION['auth']['user']['id']
);
$base = '/unihub-php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= $base ?>/assets/css/app.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/notifications.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<header class="site-header">
    <div class="header-container">

        <a href="<?= $base ?>/" class="brand">
            unihub<span>.</span>
        </a>

        <nav class="main-nav">
            <a href="<?= $base ?>/" class="<?= ($currentPage ?? '') === 'home' ? 'active' : '' ?>">
                Home
            </a>

            <a href="<?= $base ?>/marketplace" class="<?= ($currentPage ?? '') === 'marketplace' ? 'active' : '' ?>">
                Marketplace
            </a>

            <a href="<?= $base ?>/marketplace?type=sellers">
                Sellers
            </a>
        </nav>

        <div class="header-actions">
            <?php if ($isAuthenticated): ?>
                <a href="<?= $base ?>/cart" class="header-account">
                    <i data-lucide="shopping-cart"></i>
                    Cart
                </a>

                <a href="<?= $base ?>/wishlist" class="header-account">
                    <i data-lucide="heart"></i>
                    Wishlist
                </a>
                
                <a href="<?= $base ?>/account" class="header-account">
                    <i data-lucide="user-round"></i>
                    Account
                </a>

                <a href="<?= $base ?>/my-listings" class="header-account">
                    <i data-lucide="package"></i>
                    My Listings
                </a>

                <a href="<?= $base ?>/orders"
                    class="<?= ($currentPage ?? '') === 'orders' ? 'active' : '' ?>">
                    My Orders
                </a>

                <a href="<?= $base ?>/sell" class="button button-header">
                    Sell Item
                </a>

                <form action="<?= $base ?>/logout" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="button button-header">
                        Log out
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= $base ?>/login" class="header-login">
                    Log in
                </a>

                <a href="<?= $base ?>/register" class="button button-header">
                    Get started
                </a>
            <?php endif; ?>
        </div>

    </div>
</header>

<?php
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);
?>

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
    <div class="footer-container">
        <a href="<?= $base ?>/" class="brand footer-brand">
            unihub<span>.</span>
        </a>

        <p>Made for students, powered by community.</p>

        <span class="footer-copy">
            &copy; <?= date('Y') ?> UniHub
        </span>
    </div>
</footer>

<script src="<?= $base ?>/assets/js/app.js"></script>
<script>
    if (window.lucide) {
        window.lucide.createIcons();
    }
</script>

</body>
</html>
