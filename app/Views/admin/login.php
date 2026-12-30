<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Login Admin | LopiShop') ?></title>
    <style>
        body { margin:0; font-family:system-ui,sans-serif; background:#0f172a; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:16px; }
        .box { background:#fff; width:100%; max-width:380px; border-radius:16px; padding:28px; box-shadow:0 20px 50px rgba(0,0,0,0.3); }
        h1 { margin:0 0 6px; font-size:1.3rem; color:#0f172a; }
        label { display:block; font-size:0.82rem; font-weight:600; margin:12px 0 4px; }
        input { width:100%; box-sizing:border-box; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.92rem; }
        button { width:100%; margin-top:16px; padding:11px; border:none; border-radius:10px; background:#0d9488; color:#fff; font-weight:700; font-size:0.94rem; cursor:pointer; }
        .err { background:#fee2e2; color:#991b1b; padding:9px 12px; border-radius:8px; font-size:0.82rem; margin-top:10px; }
    </style>
</head>
<body>
<div class="box">
    <h1>Lopi<span style="color:#0d9488;">Shop</span> Admin</h1>
    <p style="margin:0;color:#64748b;font-size:0.84rem;">Masuk ke dashboard penjual &amp; integrasi kurir.</p>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="err"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= base_url('admin/login') ?>">
        <label>Email</label>
        <input type="email" name="email" required placeholder="admin@lopishop.id">
        <label>Kata Sandi</label>
        <input type="password" name="password" required placeholder="••••••••">
        <button type="submit">Masuk</button>
    </form>
</div>
</body>
</html>
