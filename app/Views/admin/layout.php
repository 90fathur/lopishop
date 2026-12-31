<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Admin Panel | LopiShop') ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('favicon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --navy: #0e1b38;
            --navy-2: #162b56;
            --teal: #0e1b38;
            --teal-dark: #080f20;
            --amber: #fdb813;
            --rose: #dc2626;
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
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
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            font-size: 13px;
            background: var(--bg);
            color: var(--text);
            display: flex;
            min-height: 100vh;
        }

        .adm-sidebar {
            width: 228px;
            background: var(--navy);
            color: #cbd5e1;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow: hidden;
        }

        .adm-nav {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding-bottom: 20px;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.22) transparent;
        }

        .adm-nav::-webkit-scrollbar {
            width: 5px;
        }

        .adm-nav::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.22);
            border-radius: 999px;
        }

        .form-control {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.875rem;
            color: #0f172a;
            background: #ffffff;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .form-control:focus {
            border-color: #0e1b38;
            box-shadow: 0 0 0 3px rgba(14, 27, 56, 0.12);
        }

        .adm-brand {
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 9px;
            color: #fff;
            text-decoration: none;
            font-weight: 800;
            font-size: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .adm-brand-ico {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: #0e1b38;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 13px;
        }

        .adm-nav-sec {
            padding: 12px 14px 4px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            color: #64748b;
        }

        .adm-nav a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 14px;
            margin: 1px 8px;
            border-radius: 8px;
            text-decoration: none;
            color: #cbd5e1;
            font-size: 12.5px;
            font-weight: 600;
            transition: background .12s, color .12s;
        }

        .adm-nav a i {
            width: 16px;
            text-align: center;
            font-size: 12px;
            opacity: .85;
        }

        .adm-nav a:hover {
            background: var(--navy-2);
            color: #fff;
        }

        .adm-nav a.active {
            background: #162b56;
            color: #fdb813;
            border-left: 3px solid #fdb813;
            padding-left: 11px;
        }

        .adm-badge {
            margin-left: auto;
            background: var(--rose);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 999px;
        }

        .adm-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .adm-top {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .adm-content {
            padding: 18px;
            flex: 1;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--navy);
            border-radius: 7px;
            padding: 6px 11px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
        }

        .btn:hover {
            background: #f8fafc;
        }

        .btn-primary {
            background: var(--teal);
            border-color: var(--teal);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--teal-dark);
        }

        .btn-danger {
            background: #fff1f2;
            border-color: #fda4af;
            color: #be123c;
        }

        .btn-danger:hover {
            background: #ffe4e6;
        }

        .btn-warn {
            background: #fffbeb;
            border-color: #fcd34d;
            color: #92400e;
        }

        .btn-ok {
            background: #ecfdf5;
            border-color: #6ee7b7;
            color: #065f46;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
        }

        .pill-green {
            background: #dcfce7;
            color: #166534;
        }

        .pill-red {
            background: #fee2e2;
            color: #991b1b;
        }

        .pill-amber {
            background: #fef3c7;
            color: #92400e;
        }

        .pill-blue {
            background: #dbeafe;
            color: #1e40af;
        }

        .pill-gray {
            background: #f1f5f9;
            color: #475569;
        }

        .tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .tbl th {
            text-align: left;
            padding: 8px 10px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            font-size: 11px;
            color: var(--muted);
            font-weight: 700;
            white-space: nowrap;
        }

        .tbl td {
            padding: 8px 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .tbl tr:hover td {
            background: #fafcff;
        }

        .inp {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 12px;
            font-family: inherit;
            outline: none;
        }

        .inp:focus {
            border-color: var(--teal);
        }

        .alert {
            padding: 10px 12px;
            border-radius: 9px;
            margin-bottom: 14px;
            font-size: 12px;
            font-weight: 600;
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

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .kpi {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 12px 14px;
        }

        .kpi-label {
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
        }

        .kpi-val {
            font-size: 20px;
            font-weight: 800;
            margin-top: 3px;
            letter-spacing: -0.4px;
        }

        .adm-menu-btn {
            display: none;
            background: #f1f5f9;
            border: 1px solid var(--border);
            border-radius: 8px;
            width: 34px;
            height: 34px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--navy);
            font-size: 15px;
        }

        .adm-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 65;
        }

        .adm-backdrop.open {
            display: block;
        }

        .card {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        @media (max-width: 860px) {
            .adm-menu-btn {
                display: inline-flex;
            }

            .adm-sidebar {
                position: fixed;
                left: 0;
                top: 0;
                bottom: 0;
                z-index: 70;
                transform: translateX(-100%);
                transition: transform .2s ease;
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35);
            }

            .adm-sidebar.open {
                transform: translateX(0);
            }

            .adm-top {
                padding: 10px 12px;
                flex-wrap: wrap;
            }

            .adm-content {
                padding: 12px;
            }

            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .kpi {
                padding: 10px 12px;
            }

            .kpi-val {
                font-size: 18px;
            }

            .tbl th,
            .tbl td {
                padding: 7px 8px;
                font-size: 11.5px;
            }
        }
    </style>
</head>

<body>
    <?php
    $cur = trim(uri_string(), '/');
    $admRole = (string)(session()->get('lopi_admin_role') ?? 'admin');
    $isSellerRole = $admRole === 'seller';
    $unreadCount = 0;
    $pendingStoreCount = 0;
    $myZoneId = session()->get('lopi_admin_zone_id');
    $myZoneName = (string)(session()->get('lopi_admin_zone_name') ?: 'Semua Wilayah');
    try {
        $admDb = \Config\Database::connect();
        $unreadCount = (int)$admDb->table('messages')
            ->where('sender_role', 'customer')
            ->where('is_read', 0)
            ->countAllResults();
        if ($admDb->fieldExists('approval_status', 'stores')) {
            $pb = $admDb->table('stores')->where('approval_status', 'pending');
            if ($myZoneId !== null && (int)$myZoneId > 0) {
                $pb->where('zone_id', (int)$myZoneId);
            }
            $pendingStoreCount = (int)$pb->countAllResults();
        }
    } catch (\Throwable $e) {
    }
    ?>
    <div id="admBackdrop" class="adm-backdrop" onclick="toggleAdmSidebar()"></div>
    <aside id="admSidebar" class="adm-sidebar">
        <a href="<?= base_url('admin') ?>" class="adm-brand">
            <img src="<?= base_url('assets/img/lopishop-logo.png') ?>" alt="LopiShop" width="30" height="30" style="border-radius:8px;display:block;flex-shrink:0;">
            <span>Lopi<span style="color:#fdb813;">Shop</span> Admin</span>
        </a>
        <nav class="adm-nav">
            <div class="adm-nav-sec">Utama</div>
            <a href="<?= base_url('admin') ?>" class="<?= $cur === 'admin' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="<?= base_url('admin/orders') ?>" class="<?= str_starts_with($cur, 'admin/orders') ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt"></i> Pesanan
            </a>
            <a href="<?= base_url('admin/chat') ?>" class="<?= str_starts_with($cur, 'admin/chat') ? 'active' : '' ?>">
                <i class="fa-solid fa-comments"></i> Inbox Chat
                <?php if ($unreadCount > 0): ?><span class="adm-badge"><?= $unreadCount ?></span><?php endif; ?>
            </a>

            <div class="adm-nav-sec">Marketplace</div>
            <?php if (!$isSellerRole): ?>
                <a href="<?= base_url('admin/stores') ?>" class="<?= str_starts_with($cur, 'admin/stores') ? 'active' : '' ?>">
                    <i class="fa-solid fa-store"></i> Toko &amp; Seller
                    <?php if ($pendingStoreCount > 0): ?><span class="adm-badge" style="background:#f59e0b;color:#0f172a;"><?= $pendingStoreCount ?></span><?php endif; ?>
                </a>
                <a href="<?= base_url('admin/zones') ?>" class="<?= str_starts_with($cur, 'admin/zones') ? 'active' : '' ?>">
                    <i class="fa-solid fa-map-location-dot"></i> Wilayah / Zona
                </a>
            <?php endif; ?>
            <a href="<?= base_url('admin/products') ?>" class="<?= str_starts_with($cur, 'admin/products') ? 'active' : '' ?>">
                <i class="fa-solid fa-box-open"></i> <?= $isSellerRole ? 'Produk Saya' : 'Produk' ?>
            </a>
            <a href="<?= base_url('admin/promos') ?>" class="<?= str_starts_with($cur, 'admin/promos') ? 'active' : '' ?>">
                <i class="fa-solid fa-tags"></i> <?= $isSellerRole ? 'Promo & Voucher' : 'Banner & Voucher' ?>
            </a>
            <?php if (!$isSellerRole): ?>
                <a href="<?= base_url('admin/broadcast') ?>" class="<?= str_starts_with($cur, 'admin/broadcast') ? 'active' : '' ?>">
                    <i class="fa-solid fa-bullhorn"></i> Notif Promo (APK)
                </a>
            <?php endif; ?>
            <a href="<?= base_url('admin/finance') ?>" class="<?= str_starts_with($cur, 'admin/finance') ? 'active' : '' ?>">
                <i class="fa-solid fa-wallet"></i> <?= $isSellerRole ? 'Saldo & Tarik Dana' : 'Keuangan & Withdraw' ?>
            </a>
            <?php if (!$isSellerRole): ?>
                <a href="<?= base_url('admin/reports') ?>" class="<?= str_starts_with($cur, 'admin/reports') ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-line"></i> Laporan &amp; CSV
                </a>
                <a href="<?= base_url('admin/users') ?>" class="<?= str_starts_with($cur, 'admin/users') ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i> Pengguna / Akun
                </a>

                <div class="adm-nav-sec">Pengiriman &amp; Sistem</div>
                <a href="<?= base_url('admin/shipping') ?>" class="<?= str_starts_with($cur, 'admin/shipping') ? 'active' : '' ?>">
                    <i class="fa-solid fa-truck-fast"></i> Ekspedisi &amp; Kurir
                </a>
                <a href="<?= base_url('admin/settings') ?>" class="<?= str_starts_with($cur, 'admin/settings') ? 'active' : '' ?>">
                    <i class="fa-solid fa-gear"></i> API Maijek &amp; Google
                </a>
            <?php endif; ?>

            <div class="adm-nav-sec">Akses Cepat</div>
            <a href="<?= base_url('admin/profile') ?>" class="<?= str_starts_with($cur, 'admin/profile') ? 'active' : '' ?>">
                <i class="fa-solid fa-user-shield"></i> Profil &amp; Password
            </a>
            <a href="<?= base_url('/') ?>" target="_blank">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Toko
            </a>
            <a href="<?= base_url('admin/logout') ?>" style="color:#fda4af;">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </nav>
    </aside>

    <div class="adm-main">
        <header class="adm-top">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <button type="button" class="adm-menu-btn" onclick="toggleAdmSidebar()" aria-label="Buka Menu"><i class="fa-solid fa-bars"></i></button>
                <div style="font-weight:800;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($pageHeading ?? 'Admin Panel LopiShop') ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span class="pill pill-blue"><i class="fa-solid fa-location-dot"></i> <?= esc($myZoneName) ?></span>
                <span class="pill pill-green"><i class="fa-solid fa-circle" style="font-size:6px;"></i> <?= esc(session()->get('lopi_admin_name') ?: 'Admin') ?></span>
                <a href="<?= base_url('admin/logout') ?>" class="btn btn-danger"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </div>
        </header>
        <main class="adm-content">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
    <script>
        function toggleAdmSidebar() {
            document.getElementById('admSidebar').classList.toggle('open');
            document.getElementById('admBackdrop').classList.toggle('open');
        }
    </script>
</body>

</html>