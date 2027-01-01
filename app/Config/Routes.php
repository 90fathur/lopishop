<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Storefront LopiShop
$routes->get('/', 'Home::index');
$routes->get('product/(:segment)', 'Shop::product/$1');
$routes->post('product/(:num)/review', 'Shop::addReview/$1');
$routes->post('cart/add', 'Shop::addToCart');
$routes->get('cart/remove/(:num)', 'Shop::removeCart/$1');
$routes->get('checkout', 'Shop::checkout');
$routes->post('checkout/place', 'Shop::placeOrder');
$routes->get('track/(:segment)', 'Shop::track/$1');
$routes->get('bayar/(:segment)', 'Payment::show/$1');
$routes->get('wishlist', 'Wishlist::index');
$routes->get('kebijakan-privasi', 'Legal::privacy');
$routes->get('syarat-ketentuan', 'Legal::terms');
$routes->get('toko/(:segment)', 'StorePage::show/$1');
$routes->get('pesanan-saya', 'BuyerOrders::index');
$routes->post('pesanan-saya/(:num)/selesai', 'BuyerOrders::complete/$1');
$routes->post('pesanan-saya/(:num)/batal', 'BuyerOrders::cancel/$1');
$routes->get('daftar-toko', 'SellerRegister::index');
$routes->post('daftar-toko', 'SellerRegister::submit');

// Buyer Login via Google Account
$routes->get('auth/login', 'AuthGoogle::login');
$routes->get('auth/google', 'AuthGoogle::redirect');
$routes->get('auth/google/callback', 'AuthGoogle::callback');
$routes->post('auth/google/credential', 'AuthGoogle::credential');
$routes->get('auth/logout', 'AuthGoogle::logout');

// API (Multi-Ekspedisi, Webhook Maijek, Live Chat, Wishlist)
$routes->group('api', static function ($routes) {
    $routes->post('shipping/rates', 'Api\Shipping::rates');
    $routes->post('webhooks/maijek', 'Api\Webhooks::maijek');

    $routes->get('chat/conversations', 'Chat::conversations');
    $routes->post('chat/start', 'Chat::start');
    $routes->get('chat/messages/(:num)', 'Chat::messages/$1');
    $routes->post('chat/send', 'Chat::send');

    $routes->post('wishlist/toggle', 'Wishlist::toggle');
    $routes->post('store/follow', 'StorePage::toggleFollow');
    $routes->post('addresses/save', 'AddressBook::save');
    $routes->post('addresses/delete/(:num)', 'AddressBook::delete/$1');
    $routes->get('payment/status/(:segment)', 'Payment::status/$1');
    $routes->post('voucher/check', 'Api\V1\Marketplace::checkVoucher');

    // REST API v1 (Persiapan Aplikasi Android / Flutter LopiShop)
    $routes->group('v1', ['namespace' => 'App\Controllers\Api\V1'], static function ($routes) {
        $routes->get('bootstrap', 'Marketplace::bootstrap');
        $routes->post('auth/google', 'Marketplace::googleAuth');
        $routes->get('products', 'Marketplace::products');
        $routes->get('products/(:segment)', 'Marketplace::productDetail/$1');
        $routes->get('stores', 'Marketplace::stores');
        $routes->get('stores/(:segment)', 'Marketplace::storeDetail/$1');
        $routes->post('stores/(:num)/follow', 'Marketplace::toggleStoreFollow/$1');
        $routes->post('voucher/check', 'Marketplace::checkVoucher');
        $routes->post('shipping/rates', 'Marketplace::shippingRates');
        $routes->post('orders/create', 'Marketplace::createOrder');
        $routes->get('orders/my', 'Marketplace::myOrders');
        $routes->post('orders/(:num)/cancel', 'Marketplace::cancelOrder/$1');
        $routes->post('orders/(:num)/complete', 'Marketplace::completeOrder/$1');
        $routes->get('orders/payment-status/(:segment)', 'Marketplace::paymentStatus/$1');
        $routes->get('orders/track/(:segment)', 'Marketplace::trackOrder/$1');
        $routes->post('products/(:num)/review', 'Marketplace::addReview/$1');
        $routes->get('chat/conversations', 'Marketplace::chatConversations');
        $routes->post('chat/start', 'Marketplace::chatStart');
        $routes->get('chat/(:num)/messages', 'Marketplace::chatMessages/$1');
        $routes->post('chat/(:num)/send', 'Marketplace::chatSend/$1');
        $routes->get('notifications/summary', 'Marketplace::notificationsSummary');
        $routes->get('notifications/promos', 'Marketplace::promoNotifications');
        $routes->post('fcm/token', 'Marketplace::saveFcmToken');
        $routes->post('account/delete', 'Marketplace::deleteAccount');
    });
});

// Admin & Seller Panel
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attempt');
    $routes->get('logout', 'Auth::logout');

    $routes->get('/', 'Dashboard::index');
    $routes->get('chat', 'Chat::index');
    $routes->get('chat/messages/(:num)', 'Chat::messages/$1');
    $routes->post('chat/send', 'Chat::send');

    // Pesanan
    $routes->get('orders', 'Manage::orders');
    $routes->post('orders/(:num)/status', 'Manage::updateOrderStatus/$1');
    $routes->post('orders/(:num)/call-maijek', 'Dashboard::callMaijek/$1');
    $routes->post('orders/(:num)/tracking', 'Dashboard::updateTracking/$1');

    // Toko & Seller (Approval, Suspend, Verifikasi)
    $routes->get('stores', 'Manage::stores');
    $routes->post('stores/save', 'Manage::saveStore');
    $routes->post('stores/(:num)/review', 'Manage::reviewStore/$1');
    $routes->post('stores/(:num)/status', 'Manage::toggleStoreStatus/$1');
    $routes->post('stores/(:num)/verify', 'Manage::toggleStoreVerify/$1');

    // Wilayah / Zona
    $routes->get('zones', 'Manage::zones');
    $routes->post('zones/save', 'Manage::saveZone');
    $routes->post('zones/(:num)/toggle', 'Manage::toggleZone/$1');

    // Produk
    $routes->get('products', 'Manage::products');
    $routes->post('products/save', 'Manage::saveProduct');
    $routes->post('products/(:num)/update', 'Manage::updateProduct/$1');
    $routes->post('products/(:num)/toggle', 'Manage::toggleProduct/$1');
    $routes->post('products/(:num)/delete', 'Manage::deleteProduct/$1');
    $routes->post('products/images/(:num)/delete', 'Manage::deleteProductImage/$1');
    $routes->post('products/images/(:num)/primary', 'Manage::setPrimaryProductImage/$1');
    $routes->post('products/(:num)/variants/save', 'Manage::saveVariant/$1');
    $routes->post('products/variants/(:num)/delete', 'Manage::deleteVariant/$1');

    // Banner Promo & Voucher Diskon
    $routes->get('promos', 'Promo::index');
    $routes->post('promos/banner/save', 'Promo::saveBanner');
    $routes->post('promos/banner/(:num)/toggle', 'Promo::toggleBanner/$1');
    $routes->post('promos/banner/(:num)/delete', 'Promo::deleteBanner/$1');
    $routes->post('promos/voucher/save', 'Promo::saveVoucher');
    $routes->post('promos/voucher/(:num)/toggle', 'Promo::toggleVoucher/$1');
    $routes->post('promos/voucher/(:num)/delete', 'Promo::deleteVoucher/$1');

    // Notifikasi Promo / Iklan In-App APK
    $routes->get('broadcast', 'Broadcast::index');
    $routes->post('broadcast/send', 'Broadcast::send');
    $routes->post('broadcast/(:num)/toggle', 'Broadcast::toggle/$1');
    $routes->post('broadcast/(:num)/delete', 'Broadcast::delete/$1');

    // Keuangan, Saldo Toko, Komisi & Withdraw + Laporan CSV
    $routes->get('finance', 'Finance::index');
    $routes->post('finance/withdraw', 'Finance::requestWithdraw');
    $routes->post('finance/withdraw/(:num)/review', 'Finance::reviewWithdraw/$1');
    $routes->post('finance/commission', 'Finance::saveCommission');
    $routes->get('reports', 'Finance::reports');
    $routes->get('reports/csv', 'Finance::exportCsv');

    // Pengguna / Akun (Google & Lokal)
    $routes->get('users', 'Manage::users');
    $routes->post('users/(:num)/status', 'Manage::toggleUserStatus/$1');
    $routes->post('users/(:num)/role', 'Manage::changeUserRole/$1');
    $routes->post('users/(:num)/zone', 'Manage::changeUserZone/$1');

    // Ekspedisi & Pengiriman
    $routes->get('shipping', 'Manage::shipping');
    $routes->post('shipping/(:num)/toggle', 'Manage::toggleShipping/$1');
    $routes->post('shipping/(:num)/update', 'Manage::updateShipping/$1');

    $routes->get('settings', 'Dashboard::settings');
    $routes->post('settings', 'Dashboard::saveSettings');
    $routes->post('settings/test-wa', 'Dashboard::testCloudChat');
    $routes->get('profile', 'Profile::index');
    $routes->post('profile/save', 'Profile::updateProfile');
    $routes->post('profile/password', 'Profile::updatePassword');
});
