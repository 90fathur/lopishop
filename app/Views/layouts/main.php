<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'LopiShop — Belanja Lokal, Kirim ke Mana Saja') ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('favicon.png') ?>">
    <meta property="og:site_name" content="LopiShop">
    <meta property="og:type" content="<?= esc($og['type'] ?? 'website') ?>">
    <meta property="og:title" content="<?= esc($og['title'] ?? ($title ?? 'LopiShop — Belanja Lokal, Kirim ke Mana Saja')) ?>">
    <meta property="og:description" content="<?= esc($og['description'] ?? 'Marketplace lokal modern dengan Live Chat, Login Google, QRIS NotivGo, dan Kurir Instan Maijek.') ?>">
    <meta property="og:image" content="<?= esc($og['image'] ?? base_url('assets/img/lopishop-logo.png')) ?>">
    <meta property="og:url" content="<?= esc($og['url'] ?? current_url()) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --navy: #18181b;
            --navy-soft: #27272a;
            --teal: #0e1b38;
            --teal-dark: #080f20;
            --teal-light: #f1f5f9;
            --gold: #fdb813;
            --gold-dark: #e5a000;
            --gold-light: #fff8e7;
            --amber: #f59e0b;
            --rose: #dc2626;
            --bg: #f4f5f6;
            --card: #ffffff;
            --border: #e5e7eb;
            --text: #18181b;
            --muted: #52525b;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 6px 18px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 16px 36px rgba(0, 0, 0, 0.14);
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            overflow-x: hidden;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: inherit;
        }

        /* Promo top ribbon */
        .promo-strip {
            background: #18181b;
            color: #e4e4e7;
            font-size: 0.74rem;
            padding: 6px 16px;
        }

        .promo-strip-inner {
            max-width: 1220px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .promo-strip a {
            color: #99f6e4;
            text-decoration: none;
            font-weight: 600;
        }

        .promo-strip a:hover {
            text-decoration: underline;
        }

        /* Main sticky header */
        .topbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            color: var(--navy);
            padding: 12px 16px;
            position: sticky;
            top: 0;
            z-index: 60;
            border-bottom: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
        }

        .topbar-inner {
            max-width: 1220px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            text-decoration: none;
            font-weight: 800;
            font-size: 1.32rem;
            letter-spacing: -0.5px;
            color: var(--navy);
        }

        .brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #0e1b38;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1rem;
        }

        .search-form {
            flex: 1;
            min-width: 220px;
            display: flex;
            align-items: center;
            background: #f8fafc;
            border-radius: 12px;
            overflow: hidden;
            border: 1.5px solid #cbd5e1;
            transition: border-color .15s, box-shadow .15s;
        }

        .search-form:focus-within {
            border-color: var(--teal);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
        }

        .search-form input {
            flex: 1;
            border: none;
            background: transparent;
            color: var(--navy);
            padding: 10px 14px;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
        }

        .search-form button {
            border: none;
            background: var(--teal);
            color: #fff;
            padding: 10px 18px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background .15s;
        }

        .search-form button:hover {
            background: var(--teal-dark);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 10px;
            background: #f8fafc;
            color: var(--navy);
            border: 1px solid var(--border);
            cursor: pointer;
            transition: all .15s;
            font-family: inherit;
        }

        .nav-btn:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
        }

        .nav-btn-icon {
            padding: 8px 11px;
            position: relative;
        }

        .nav-btn-google {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #0f172a;
        }

        .nav-btn-google:hover {
            border-color: #4285f4;
            background: #f8fafc;
        }

        .badge-count {
            background: var(--rose);
            color: #fff;
            border-radius: 999px;
            padding: 1px 6px;
            font-size: 0.68rem;
            font-weight: 800;
            min-width: 18px;
            text-align: center;
        }

        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            border-radius: 999px;
            padding: 4px 10px 4px 4px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--teal-dark);
            text-decoration: none;
        }

        .user-chip img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            object-fit: cover;
        }

        .container {
            max-width: 1220px;
            margin: 0 auto;
            padding: 20px 16px 64px;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 0.86rem;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .alert-success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }

        .alert-error {
            background: #fff1f2;
            color: #9f1239;
            border: 1px solid #fda4af;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: linear-gradient(135deg, var(--teal), var(--teal-dark));
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 18px;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            transition: transform .12s, box-shadow .15s;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(13, 148, 136, 0.28);
        }

        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: #fff;
            color: var(--teal-dark);
            border: 1.5px solid var(--teal);
            border-radius: 10px;
            padding: 9px 16px;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
        }

        .btn-outline:hover {
            background: #f0fdfa;
        }

        /* Modern footer */
        .site-footer {
            background: var(--navy);
            color: #cbd5e1;
            padding: 36px 16px 24px;
            margin-top: 24px;
        }

        .footer-inner {
            max-width: 1220px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 28px;
            padding-bottom: 24px;
            border-bottom: 1px solid #1e293b;
        }

        .footer-title {
            color: #fff;
            font-weight: 800;
            font-size: 0.92rem;
            margin: 0 0 10px;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
            font-size: 0.82rem;
            line-height: 2;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: #5eead4;
        }

        .courier-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .courier-pill {
            background: #1e293b;
            border: 1px solid #334155;
            color: #e2e8f0;
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .footer-bottom {
            max-width: 1220px;
            margin: 16px auto 0;
            font-size: 0.76rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Floating Live Chat Widget */
        .chat-fab {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 90;
            background: #0e1b38;
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 12px 18px;
            font-size: 0.9rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 12px 30px rgba(13, 148, 136, 0.42);
            font-family: inherit;
            transition: transform .15s;
        }

        .chat-fab:hover {
            transform: translateY(-2px) scale(1.02);
        }

        .chat-panel {
            position: fixed;
            right: 22px;
            bottom: 84px;
            z-index: 95;
            width: 360px;
            max-width: calc(100vw - 28px);
            height: 490px;
            max-height: calc(100vh - 110px);
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-lg);
            display: none;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-panel.open {
            display: flex;
        }

        .chat-header {
            background: #18181b;
            color: #fff;
            padding: 13px 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .chat-header-title {
            font-weight: 800;
            font-size: 0.92rem;
        }

        .chat-header-sub {
            font-size: 0.72rem;
            color: #99f6e4;
        }

        .chat-body {
            flex: 1;
            overflow-y: auto;
            background: #f8fafc;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .chat-bubble {
            max-width: 82%;
            padding: 9px 12px;
            border-radius: 14px;
            font-size: 0.82rem;
            line-height: 1.45;
            word-break: break-word;
        }

        .chat-bubble.me {
            align-self: flex-end;
            background: var(--teal);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .chat-bubble.them {
            align-self: flex-start;
            background: #fff;
            color: var(--navy);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
        }

        .chat-time {
            font-size: 0.65rem;
            opacity: 0.72;
            margin-top: 3px;
            text-align: right;
        }

        .chat-conv-item {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 12px;
            cursor: pointer;
            transition: border-color .15s;
        }

        .chat-conv-item:hover {
            border-color: var(--teal);
            background: #f0fdfa;
        }

        .chat-quick {
            display: flex;
            gap: 6px;
            padding: 6px 10px;
            overflow-x: auto;
            background: #fff;
            border-top: 1px solid #f1f5f9;
        }

        .chat-quick button {
            white-space: nowrap;
            border: 1px solid #99f6e4;
            background: #f0fdfa;
            color: var(--teal-dark);
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
        }

        .chat-input-bar {
            display: flex;
            gap: 8px;
            padding: 10px;
            background: #fff;
            border-top: 1px solid var(--border);
        }

        .chat-input-bar input {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 0.84rem;
            outline: none;
            font-family: inherit;
        }

        .chat-input-bar input:focus {
            border-color: var(--teal);
        }

        .chat-input-bar button {
            background: var(--teal);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 0 14px;
            cursor: pointer;
            font-weight: 700;
        }

        @media (max-width: 720px) {
            .promo-strip-inner {
                font-size: 0.7rem;
                gap: 6px;
                justify-content: center;
                text-align: center;
            }

            .topbar {
                padding: 10px 12px;
            }

            .topbar-inner {
                gap: 10px;
            }

            .brand {
                font-size: 1.15rem;
                order: 1;
            }

            .brand-icon {
                width: 32px;
                height: 32px;
                font-size: 0.92rem;
                border-radius: 10px;
            }

            .nav-actions {
                order: 2;
                margin-left: auto;
                gap: 6px;
            }

            .nav-btn {
                padding: 7px 9px;
                font-size: 0.78rem;
            }

            .search-form {
                order: 3;
                width: 100%;
                flex-basis: 100%;
                min-width: 0;
            }

            .search-form input {
                padding: 9px 11px;
                font-size: 0.84rem;
            }

            .search-form button {
                padding: 9px 13px;
            }

            .container {
                padding: 14px 10px 80px;
            }

            .card {
                padding: 14px;
                border-radius: 14px;
            }

            .site-footer {
                padding: 26px 14px 90px;
            }

            .nav-label-hide {
                display: none;
            }

            .chat-fab {
                right: 12px;
                bottom: 14px;
                padding: 11px 14px;
                font-size: 0.84rem;
            }

            .chat-panel {
                right: 10px;
                left: 10px;
                width: auto;
                max-width: none;
                bottom: 72px;
                height: 70vh;
            }
        }
    </style>
</head>

<body>
    <?php
    $loggedUserId = (int)(session()->get('lopi_user_id') ?? 0);
    $loggedUserName = (string)(session()->get('lopi_user_name') ?? '');
    $loggedUserAvatar = (string)(session()->get('lopi_user_avatar') ?? '');
    $isAdminPath = str_starts_with(trim(uri_string(), '/'), 'admin');
    ?>
    <div class="promo-strip">
        <div class="promo-strip-inner">
            <div><i class="fa-solid fa-bolt" style="color:#fbbf24;"></i> <strong>Gratis Konsultasi &amp; Chat Penjual</strong> • Pengiriman Instan via <strong>Kurir Maijek</strong> + JNE, J&amp;T, SiCepat, POS</div>
            <div style="display:flex;gap:14px;align-items:center;">
                <a href="<?= base_url('daftar-toko') ?>"><i class="fa-solid fa-circle-plus"></i> Daftar Buka Toko</a>
                <a href="<?= base_url('admin') ?>"><i class="fa-solid fa-store"></i> Login Seller / Admin</a>
            </div>
        </div>
    </div>

    <header class="topbar">
        <div class="topbar-inner">
            <a href="<?= base_url('/') ?>" class="brand">
                <img src="<?= base_url('assets/img/lopishop-logo.png') ?>" alt="LopiShop" width="36" height="36" style="border-radius:10px;display:block;flex-shrink:0;">
                <span>Lopi<span style="color: var(--teal);">Shop</span></span>
            </a>
            <?php if ($loggedUserId > 0): ?>
                <a href="<?= base_url('pesanan-saya') ?>" class="nav-btn nav-btn-icon" title="Pesanan Saya">
                    <i class="fa-solid fa-box-open" style="color:var(--navy);"></i>
                    <span class="nav-label-hide">Pesanan</span>
                </a>
            <?php endif; ?>
            <form action="<?= base_url('/') ?>" method="get" class="search-form">
                <input type="text" name="q" value="<?= esc($q ?? '') ?>" placeholder="Cari kopi, oleh-oleh Mandar, fashion, elektronik...">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> <span class="nav-label-hide">Cari</span></button>
            </form>
            <div class="nav-actions">
                <a href="<?= base_url('wishlist') ?>" class="nav-btn nav-btn-icon" title="Wishlist Favorit">
                    <i class="fa-regular fa-heart" style="color:var(--rose);"></i>
                    <span class="nav-label-hide">Favorit</span>
                </a>
                <a href="<?= base_url('checkout') ?>" class="nav-btn" title="Keranjang Belanja">
                    <i class="fa-solid fa-cart-shopping" style="color:var(--teal-dark);"></i>
                    <span class="nav-label-hide">Keranjang</span>
                    <?php if (!empty($cartCount)): ?>
                        <span class="badge-count"><?= (int)$cartCount ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($loggedUserId > 0): ?>
                    <div class="user-chip">
                        <?php if ($loggedUserAvatar !== ''): ?>
                            <img src="<?= esc($loggedUserAvatar) ?>" alt="<?= esc($loggedUserName) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-circle-user" style="font-size:1.3rem;"></i>
                        <?php endif; ?>
                        <span class="nav-label-hide"><?= esc(mb_strimwidth($loggedUserName, 0, 14, '…')) ?></span>
                        <a href="<?= base_url('auth/logout') ?>" title="Keluar" style="color:#64748b;margin-left:3px;"><i class="fa-solid fa-right-from-bracket"></i></a>
                    </div>
                <?php else: ?>
                    <a href="<?= base_url('auth/login') ?>" class="nav-btn nav-btn-google">
                        <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.1 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
                            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.1 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.3 0-9.7-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
                            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
                        </svg>
                        <span>Masuk</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div>
                <div style="display:flex;align-items:center;gap:8px;color:#fff;font-weight:800;font-size:1.15rem;margin-bottom:8px;">
                    <img src="<?= base_url('assets/img/lopishop-logo.png') ?>" alt="LopiShop" width="32" height="32" style="border-radius:9px;display:block;flex-shrink:0;">
                    <span>Lopi<span style="color:#5eead4;">Shop</span></span>
                </div>
                <p style="font-size:0.82rem;line-height:1.65;color:#94a3b8;margin:0;">
                    Marketplace lokal modern untuk produk UMKM &amp; kebutuhan harian pilihan. Cepat dalam kota bersama <strong>Maijek Instan</strong>, luas ke seluruh Nusantara.
                </p>
            </div>
            <div>
                <h4 class="footer-title">Layanan Pelanggan</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('/') ?>">Katalog Produk</a></li>
                    <li><a href="<?= base_url('wishlist') ?>">Wishlist Saya</a></li>
                    <li><a href="<?= base_url('checkout') ?>">Keranjang &amp; Checkout</a></li>
                    <li><a href="javascript:void(0)" onclick="openLopiChat()">Live Chat Penjual</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-title">Penjual &amp; Mitra</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('admin') ?>">Dashboard Admin / Seller</a></li>
                    <li><a href="<?= base_url('admin/chat') ?>">Inbox Chat Pembeli</a></li>
                    <li><a href="<?= base_url('admin/settings') ?>">Pengaturan API Maijek &amp; Google</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-title">Ekspedisi Didukung</h4>
                <div class="courier-pills">
                    <span class="courier-pill" style="background:#0f766e;border-color:#14b8a6;">Maijek Instan</span>
                    <span class="courier-pill">JNE</span>
                    <span class="courier-pill">J&amp;T</span>
                    <span class="courier-pill">SiCepat</span>
                    <span class="courier-pill">POS</span>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> <strong>LopiShop</strong>. Hak cipta dilindungi.</span>
            <span>Login cepat &amp; aman didukung <strong>Google Account</strong></span>
        </div>
    </footer>

    <?php if (!$isAdminPath): ?>
        <!-- Floating Chat Widget -->
        <button type="button" class="chat-fab" onclick="toggleLopiChat()" aria-label="Buka Chat Penjual">
            <i class="fa-solid fa-comments"></i>
            <span>Chat</span>
        </button>

        <div id="lopiChatPanel" class="chat-panel" role="dialog" aria-label="Live Chat LopiShop">
            <div class="chat-header">
                <div>
                    <div class="chat-header-title" id="lopiChatTitle">Chat Penjual LopiShop</div>
                    <div class="chat-header-sub" id="lopiChatSub">Respon cepat • Tanya stok &amp; pengiriman</div>
                </div>
                <div style="display:flex;gap:6px;align-items:center;">
                    <button type="button" id="lopiChatBackBtn" onclick="showChatList()" style="display:none;background:rgba(255,255,255,0.16);border:none;color:#fff;width:28px;height:28px;border-radius:8px;cursor:pointer;" title="Daftar Obrolan">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <button type="button" onclick="toggleLopiChat()" style="background:rgba(255,255,255,0.16);border:none;color:#fff;width:28px;height:28px;border-radius:8px;cursor:pointer;" title="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
            <div id="lopiChatBody" class="chat-body"></div>
            <div id="lopiChatQuick" class="chat-quick" style="display:none;">
                <button type="button" onclick="quickSendChat('Halo, apakah stok ini masih tersedia?')">Stok tersedia?</button>
                <button type="button" onclick="quickSendChat('Bisa kirim instan pakai Kurir Maijek hari ini?')">Kirim Maijek?</button>
                <button type="button" onclick="quickSendChat('Boleh minta info estimasi pengiriman?')">Estimasi kirim?</button>
            </div>
            <form id="lopiChatForm" class="chat-input-bar" style="display:none;" onsubmit="return sendLopiChat(event)">
                <input type="text" id="lopiChatInput" placeholder="Tulis pesan ke penjual..." autocomplete="off">
                <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
            </form>
        </div>

        <script>
            const LOPI_BASE = '<?= rtrim(base_url(), '/') ?>';
            const LOPI_LOGGED = <?= $loggedUserId > 0 ? 'true' : 'false' ?>;
            let lopiActiveConvId = null;
            let lopiPollTimer = null;

            function escHtml(s) {
                return String(s || '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [c]));
            }

            function toggleLopiChat() {
                const panel = document.getElementById('lopiChatPanel');
                if (panel.classList.contains('open')) {
                    panel.classList.remove('open');
                    stopChatPoll();
                } else {
                    openLopiChat();
                }
            }

            function stopChatPoll() {
                if (lopiPollTimer) {
                    clearInterval(lopiPollTimer);
                    lopiPollTimer = null;
                }
            }

            function openLopiChat(storeId = null, productId = null) {
                const panel = document.getElementById('lopiChatPanel');
                panel.classList.add('open');

                if (!LOPI_LOGGED) {
                    stopChatPoll();
                    document.getElementById('lopiChatBackBtn').style.display = 'none';
                    document.getElementById('lopiChatQuick').style.display = 'none';
                    document.getElementById('lopiChatForm').style.display = 'none';
                    document.getElementById('lopiChatTitle').textContent = 'Masuk untuk Chat';
                    document.getElementById('lopiChatSub').textContent = 'Gunakan Akun Google Anda';
                    document.getElementById('lopiChatBody').innerHTML = `
            <div style="text-align:center;margin:auto;padding:18px;">
                <div style="width:58px;height:58px;border-radius:18px;background:#f0fdfa;color:#0d9488;display:inline-flex;align-items:center;justify-content:center;font-size:1.6rem;margin-bottom:12px;">
                    <i class="fa-solid fa-comments"></i>
                </div>
                <div style="font-weight:800;font-size:0.98rem;margin-bottom:6px;color:#0f172a;">Chat Langsung ke Penjual</div>
                <p style="font-size:0.8rem;color:#64748b;margin:0 0 16px;">Masuk dengan akun Google agar riwayat chat, wishlist, dan pesanan Anda tersimpan aman.</p>
                <a href="${LOPI_BASE}/auth/login" class="btn-primary" style="width:100%;">
                    <i class="fa-brands fa-google"></i> Masuk dengan Google
                </a>
            </div>`;
                    return;
                }

                if (storeId) {
                    startChatWithStore(storeId, productId || 0);
                } else {
                    showChatList();
                }
            }

            async function showChatList() {
                stopChatPoll();
                lopiActiveConvId = null;
                document.getElementById('lopiChatBackBtn').style.display = 'none';
                document.getElementById('lopiChatQuick').style.display = 'none';
                document.getElementById('lopiChatForm').style.display = 'none';
                document.getElementById('lopiChatTitle').textContent = 'Obrolan Saya';
                document.getElementById('lopiChatSub').textContent = 'Pilih toko untuk mulai chat';
                const body = document.getElementById('lopiChatBody');
                body.innerHTML = '<div style="text-align:center;color:#64748b;font-size:0.82rem;padding:24px;">Memuat obrolan...</div>';

                const res = await fetch(`${LOPI_BASE}/api/chat/conversations`);
                const data = await res.json();
                if (!data.ok) {
                    body.innerHTML = `<div style="color:#9f1239;font-size:0.82rem;padding:16px;">${escHtml(data.message || 'Gagal memuat chat')}</div>`;
                    return;
                }

                let html = '';
                if (data.conversations && data.conversations.length) {
                    html += '<div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.4px;">Riwayat Chat</div>';
                    data.conversations.forEach(c => {
                        html += `<div class="chat-conv-item" onclick="loadChatMessages(${c.id})">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                    <strong style="font-size:0.84rem;color:#0f172a;">${escHtml(c.store_name || 'Toko')}</strong>
                    ${c.unread_count > 0 ? `<span class="badge-count">${c.unread_count}</span>` : ''}
                </div>
                <div style="font-size:0.75rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">${escHtml(c.last_message || '')}</div>
            </div>`;
                    });
                }

                if (data.stores && data.stores.length) {
                    html += '<div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.4px;margin-top:8px;">Mulai Chat Toko</div>';
                    data.stores.forEach(s => {
                        html += `<div class="chat-conv-item" onclick="startChatWithStore(${s.id}, 0)">
                <div style="font-size:0.84rem;font-weight:700;color:#0f766e;"><i class="fa-solid fa-store"></i> ${escHtml(s.name)}</div>
                <div style="font-size:0.72rem;color:#64748b;">${escHtml(s.city || '')} • Klik untuk kirim pesan</div>
            </div>`;
                    });
                }

                body.innerHTML = html || '<div style="text-align:center;color:#64748b;font-size:0.82rem;padding:24px;">Belum ada toko aktif.</div>';
            }

            async function startChatWithStore(storeId, productId) {
                const fd = new FormData();
                fd.append('store_id', storeId);
                fd.append('product_id', productId || 0);
                const res = await fetch(`${LOPI_BASE}/api/chat/start`, {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                if (!data.ok) {
                    alert(data.message || 'Gagal membuka obrolan.');
                    return;
                }
                loadChatMessages(data.conversation_id);
            }

            async function loadChatMessages(convId, silent = false) {
                lopiActiveConvId = convId;
                document.getElementById('lopiChatBackBtn').style.display = 'inline-flex';
                document.getElementById('lopiChatQuick').style.display = 'flex';
                document.getElementById('lopiChatForm').style.display = 'flex';
                const body = document.getElementById('lopiChatBody');
                if (!silent) body.innerHTML = '<div style="text-align:center;color:#64748b;font-size:0.82rem;padding:24px;">Memuat pesan...</div>';

                const res = await fetch(`${LOPI_BASE}/api/chat/messages/${convId}`);
                const data = await res.json();
                if (!data.ok) return;

                document.getElementById('lopiChatTitle').textContent = data.conversation.store_name || 'Toko LopiShop';
                document.getElementById('lopiChatSub').textContent = data.conversation.product_name ?
                    ('Tanya: ' + data.conversation.product_name) :
                    (data.conversation.store_city || 'Online • Siap membantu');

                let html = '';
                if (!data.messages.length) {
                    html = '<div style="text-align:center;color:#64748b;font-size:0.78rem;margin:auto;padding:18px;">Belum ada pesan. Sapa penjual atau gunakan tombol pertanyaan cepat di bawah!</div>';
                } else {
                    data.messages.forEach(m => {
                        const cls = m.sender_role === 'customer' ? 'me' : 'them';
                        const time = (m.created_at || '').slice(11, 16);
                        html += `<div class="chat-bubble ${cls}">${escHtml(m.body)}<div class="chat-time">${escHtml(time)}</div></div>`;
                    });
                }
                body.innerHTML = html;
                body.scrollTop = body.scrollHeight;

                stopChatPoll();
                lopiPollTimer = setInterval(() => {
                    if (lopiActiveConvId && document.getElementById('lopiChatPanel').classList.contains('open')) {
                        loadChatMessages(lopiActiveConvId, true);
                    }
                }, 5000);
            }

            async function quickSendChat(text) {
                if (!lopiActiveConvId) return;
                document.getElementById('lopiChatInput').value = text;
                await sendLopiChat();
            }

            async function sendLopiChat(e) {
                if (e) e.preventDefault();
                const input = document.getElementById('lopiChatInput');
                const text = input.value.trim();
                if (!text || !lopiActiveConvId) return false;
                input.value = '';
                const fd = new FormData();
                fd.append('conversation_id', lopiActiveConvId);
                fd.append('body', text);
                await fetch(`${LOPI_BASE}/api/chat/send`, {
                    method: 'POST',
                    body: fd
                });
                await loadChatMessages(lopiActiveConvId, true);
                return false;
            }

            async function toggleWishlist(btn, productId) {
                const fd = new FormData();
                fd.append('product_id', productId);
                const res = await fetch(`${LOPI_BASE}/api/wishlist/toggle`, {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                if (!data.ok) {
                    if (data.need_login) {
                        window.location.href = `${LOPI_BASE}/auth/login`;
                        return;
                    }
                    alert(data.message || 'Gagal menyimpan wishlist.');
                    return;
                }
                const icon = btn.querySelector('i');
                if (data.saved) {
                    btn.classList.add('saved');
                    if (icon) {
                        icon.classList.remove('fa-regular');
                        icon.classList.add('fa-solid');
                    }
                } else {
                    btn.classList.remove('saved');
                    if (icon) {
                        icon.classList.remove('fa-solid');
                        icon.classList.add('fa-regular');
                    }
                }
            }
        </script>
    <?php endif; ?>
</body>

</html>