
<?php

$base = '/unihub-php';

$path = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) ?: '/';

$path = preg_replace(
    '#^' . preg_quote($base, '#') . '#',
    '',
    $path
);

$path = rtrim($path, '/') ?: '/';

$method = strtoupper(
    $_SERVER['REQUEST_METHOD'] ?? 'GET'
);

$authService = new MySqlAuthService();
$emailService = new EmailService();

$supabase = new SupabaseClient();

$home = new HomeController();
$marketplace = new MarketplaceController();
$product = new ProductController($supabase);
$auth = new AuthController($authService, $emailService);
$profile = new ProfileController();
$listing = new ListingController();
$cart = new CartController();
$checkout = new CheckoutController();
$wishlist = new WishlistController();
$seller = new SellerController();
$address = new AddressController();
$buyerOrders = new BuyerOrderController();
$sellerOrders = new SellerOrderController();
$sellerReview = new SellerReviewController();
$support = new SupportController();
$notification = new NotificationController();


// HOME — LANDING PAGE
if ($method === 'GET' && $path === '/') {

    $home->index();


// MARKETPLACE
} elseif ($method === 'GET' && $path === '/marketplace') {

    $marketplace->index();


// AUTH — LOGIN
} elseif ($method === 'GET' && $path === '/login') {

    $auth->loginForm();

} elseif ($method === 'POST' && $path === '/login') {

    $auth->login();


// AUTH — REGISTER
} elseif ($method === 'GET' && $path === '/register') {

    $auth->registerForm();

} elseif ($method === 'POST' && $path === '/register') {

    $auth->register();


// AUTH — EMAIL VERIFICATION
} elseif ($method === 'GET' && $path === '/verify-email') {

    $auth->verifyEmailForm();

} elseif ($method === 'POST' && $path === '/verify-email') {

    $auth->verifyEmail();

} elseif (
    $method === 'POST' &&
    $path === '/verify-email/resend'
) {

    $auth->resendVerification();


// AUTH — LOGOUT
} elseif ($method === 'POST' && $path === '/logout') {

    $auth->logout();


// PRODUCT — CART / FAVOURITE ACTIONS
} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/listing/([0-9a-fA-F-]{36})/(cart|favorite)$#',
        $path,
        $matches
    )
) {
    $product->saveAction($matches[1]);


// PRODUCT — DETAILS
} elseif (
    $method === 'GET' &&
    preg_match(
        '#^/listing/([0-9a-fA-F-]{36})$#',
        $path,
        $matches
    )
) {
    $product->show($matches[1]);



// AUTH — FORGOT PASSWORD
} elseif (
    $method === 'GET' &&
    $path === '/forgot-password'
) {

    $auth->forgotPasswordForm();

} elseif (
    $method === 'POST' &&
    $path === '/forgot-password'
) {

    $auth->requestPasswordReset();


// AUTH — VERIFY RESET OTP
} elseif (
    $method === 'GET' &&
    $path === '/verify-reset-otp'
) {

    $auth->verifyResetOtpForm();

} elseif (
    $method === 'POST' &&
    $path === '/verify-reset-otp'
) {

    $auth->verifyResetOtp();


// AUTH — RESET PASSWORD
} elseif (
    $method === 'GET' &&
    $path === '/reset-password'
) {

    $auth->resetPasswordForm();

} elseif (
    $method === 'POST' &&
    $path === '/reset-password'
) {

    $auth->resetPassword();

// ACCOUNT
} elseif (
    $method === 'GET' && 
    $path === '/account'
) {
    
    $profile->index();

} elseif (
    $method === 'POST' && 
    $path === '/account/update'
) {

    $profile->update();

// SELL ITEM
} elseif (
    $method === 'GET' && 
    $path === '/sell'
) {

    $listing->create();

} elseif (
    $method === 'POST' && 
    $path === '/sell'
) {

    $listing->store();

// MY LISTINGS
} elseif (
    $method === 'GET' && 
    $path === '/my-listings'
) {

    $listing->index();

} elseif (
    $method === 'GET' && 
    $path === '/my-listings/edit'
) {

    $listing->edit();

} elseif (
    $method === 'POST' && 
    $path === '/my-listings/update'
) {

    $listing->update();

} elseif (
    $method === 'POST' && 
    $path === '/my-listings/archive'
) {

    $listing->archive();

} elseif (
    $method === 'POST' && 
    $path === '/my-listings/unarchive'
) {

    $listing->unarchive();

} elseif (
    $method === 'POST' && 
    $path === '/my-listings/delete'
) {

    $listing->delete();

// CART
} elseif (
    $method === 'GET' &&
    $path === '/cart'
) {

    $cart->index();

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/cart/remove/([0-9a-fA-F-]{36})$#',
        $path,
        $matches
    )
) {

    $cart->remove($matches[1]);


} elseif (
    $method === 'POST' &&
    $path === '/checkout'
) {

    $checkout->index();

} elseif (
    $method === 'POST' &&
    $path === '/checkout/submit'
) {

    $checkout->submit();


} elseif (
    $method === 'GET' && 
    $path === '/wishlist'
) {

    $wishlist->index();

} elseif (
    $method === 'POST' &&
    preg_match('#^/wishlist/remove/([0-9a-fA-F-]{36})$#', $path, $matches)
) {
    $wishlist->remove($matches[1]);

// SELLER PROFILE
} elseif (
    $method === 'GET' &&
    preg_match(
        '#^/seller/([0-9a-fA-F-]{36})$#',
        $path,
        $matches
    )
) {

    $seller->show($matches[1]);

// SHOP INFORMATION
} elseif (
    $method === 'GET' &&
    $path === '/shop/edit'
) {

    $seller->edit();

} elseif (
    $method === 'POST' &&
    $path === '/shop/update'
) {

    $seller->update();

// ADDRESSES
} elseif (
    $method === 'GET' &&
    $path === '/addresses'
) {
    $address->index();

} elseif (
    $method === 'POST' &&
    $path === '/addresses'
) {
    $address->store();

} elseif (
    $method === 'POST' &&
    preg_match('#^/addresses/update/([0-9]+)$#', $path, $matches)
) {
    $address->update($matches[1]);

} elseif (
    $method === 'POST' &&
    preg_match('#^/addresses/delete/([0-9]+)$#', $path, $matches)
) {
    $address->delete($matches[1]);

// SELLER REVIEWS
} elseif (
    $method === 'GET' &&
    preg_match(
        '#^/orders/([0-9a-fA-F-]{36})/review$#',
        $path,
        $matches
    )
) {

    $sellerReview->create($matches[1]);

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/orders/([0-9a-fA-F-]{36})/review$#',
        $path,
        $matches
    )
) {

    $sellerReview->store($matches[1]);


// BUYER ORDERS
} elseif (
    $method === 'GET' &&
    $path === '/orders'
) {

    $buyerOrders->index();


} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/orders/([0-9a-fA-F-]{36})/cancel$#',
        $path,
        $matches
    )
) {

    $buyerOrders->cancel($matches[1]);

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/orders/([0-9a-fA-F-]{36})/confirm-receipt$#',
        $path,
        $matches
    )
) {

    $buyerOrders->confirmReceipt($matches[1]);


// SELLER ORDERS
} elseif (
    $method === 'GET' &&
    $path === '/seller-orders'
) {

    $sellerOrders->index();

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/seller-orders/([0-9a-fA-F-]{36})/respond$#',
        $path,
        $matches
    )
) {

    $sellerOrders->respond($matches[1]);


} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/seller-orders/([0-9a-fA-F-]{36})/handover$#',
        $path,
        $matches
    )
) {

    $sellerOrders->handover($matches[1]);

// NOTIFICATIONS

} elseif (
    $method === 'GET' &&
    $path === '/notifications'
) {

    $notification->index();

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/notifications/([0-9a-fA-F-]{36})/read$#',
        $path,
        $matches
    )
) {

    $notification->markRead($matches[1]);

} elseif (
    $method === 'POST' &&
    $path === '/notifications/read-all'
) {

    $notification->markAllRead();


// HELP & SUPPORT

} elseif (
    $method === 'GET' &&
    $path === '/support'
) {

    $support->index();

} elseif (
    $method === 'GET' &&
    $path === '/support/new'
) {

    $support->create();

} elseif (
    $method === 'POST' &&
    $path === '/support/new'
) {

    $support->store();

} elseif (
    $method === 'GET' &&
    preg_match(
        '#^/support/ticket/([0-9a-fA-F-]{36})$#',
        $path,
        $matches
    )
) {

    $support->show($matches[1]);

} elseif (
    $method === 'POST' &&
    preg_match(
        '#^/support/ticket/([0-9a-fA-F-]{36})/reply$#',
        $path,
        $matches
    )
) {

    $support->reply($matches[1]);

    















// 404
} else {

    http_response_code(404);

    view('errors/404', [
        'pageTitle' => 'Halaman tidak dijumpai',
    ]);
}
