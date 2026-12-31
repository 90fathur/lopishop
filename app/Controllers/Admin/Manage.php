<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Manage extends BaseController
{
    private function guard()
    {
        if (!session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin/login');
        }
        return null;
    }

    private function adminZoneId(): ?int
    {
        $z = session()->get('lopi_admin_zone_id');
        return ($z !== null && (int)$z > 0) ? (int)$z : null;
    }

    // ==================== TOKO & SELLER ====================
    public function stores()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $myZone = $this->adminZoneId();
        $zoneFilter = $myZone ?? ((int)($this->request->getGet('zone_id') ?? 0) ?: null);
        $approvalFilter = trim((string)($this->request->getGet('approval') ?? ''));

        $builder = $db->table('stores s')
            ->select('s.*, u.name as owner_name, u.email as owner_email, z.name as zone_name')
            ->select('(SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) as product_count', false)
            ->select('(SELECT COUNT(*) FROM orders o WHERE o.store_id = s.id) as order_count', false)
            ->join('users u', 'u.id = s.owner_user_id', 'left')
            ->join('zones z', 'z.id = s.zone_id', 'left');

        if ($zoneFilter !== null) {
            $builder->where('s.zone_id', $zoneFilter);
        }
        if ($approvalFilter !== '') {
            $builder->where('s.approval_status', $approvalFilter);
        }

        $stores = $builder->orderBy("CASE WHEN s.approval_status = 'pending' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getResultArray();

        $pendingBuilder = $db->table('stores')->where('approval_status', 'pending');
        if ($myZone !== null) {
            $pendingBuilder->where('zone_id', $myZone);
        }
        $pendingCount = (int)$pendingBuilder->countAllResults();

        $users = $db->table('users')->select('id, name, email, role')->orderBy('name', 'ASC')->get()->getResultArray();
        $zones = $db->table('zones')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('admin/stores', [
            'title'          => 'Toko & Seller | LopiShop Admin',
            'pageHeading'    => 'Manajemen Toko, Approval & Suspend Seller',
            'stores'         => $stores,
            'users'          => $users,
            'zones'          => $zones,
            'myZone'         => $myZone,
            'zoneFilter'     => $zoneFilter,
            'approvalFilter' => $approvalFilter,
            'pendingCount'   => $pendingCount,
        ]);
    }

    public function saveStore()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $name = trim((string)$this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to('/admin/stores')->with('error', 'Nama toko wajib diisi.');
        }

        $zoneId = $this->adminZoneId() ?? ((int)($this->request->getPost('zone_id') ?: 0) ?: null);
        $zoneName = trim((string)($this->request->getPost('city') ?: 'Polewali Mandar'));
        if ($zoneId !== null) {
            $z = $db->table('zones')->where('id', $zoneId)->get()->getRowArray();
            if ($z) $zoneName = (string)$z['name'];
        }

        $slug = url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $now = date('Y-m-d H:i:s');

        $db->table('stores')->insert([
            'owner_user_id'   => (int)($this->request->getPost('owner_user_id') ?: 0) ?: null,
            'name'            => $name,
            'slug'            => $slug,
            'phone'           => trim((string)$this->request->getPost('phone')),
            'city'            => $zoneName,
            'zone_id'         => $zoneId,
            'address'         => trim((string)$this->request->getPost('address')),
            'latitude'        => (float)($this->request->getPost('latitude') ?: -3.4324),
            'longitude'       => (float)($this->request->getPost('longitude') ?: 119.3414),
            'is_active'       => 1,
            'status'          => 'active',
            'approval_status' => 'approved',
            'is_verified'     => 1,
            'reviewed_by'     => (int)(session()->get('lopi_admin_id') ?? 0) ?: null,
            'reviewed_at'     => $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return redirect()->to('/admin/stores')->with('success', "Toko '{$name}' berhasil ditambahkan dan langsung disetujui.");
    }

    public function reviewStore(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $store = $db->table('stores')->where('id', $id)->get()->getRowArray();
        if (!$store) {
            return redirect()->to('/admin/stores')->with('error', 'Toko tidak ditemukan.');
        }

        $myZone = $this->adminZoneId();
        if ($myZone !== null && (int)($store['zone_id'] ?? 0) !== $myZone) {
            return redirect()->to('/admin/stores')->with('error', 'Anda hanya berwenang mengelola toko di wilayah Anda.');
        }

        $decision = (string)($this->request->getPost('decision') ?? '');
        $note = trim((string)($this->request->getPost('approval_note') ?? ''));
        $now = date('Y-m-d H:i:s');
        $adminId = (int)(session()->get('lopi_admin_id') ?? 0) ?: null;

        if ($decision === 'approve') {
            $db->table('stores')->where('id', $id)->update([
                'approval_status' => 'approved',
                'approval_note'   => $note !== '' ? $note : 'Disetujui Admin Wilayah',
                'status'          => 'active',
                'is_active'       => 1,
                'is_verified'     => 1,
                'suspend_reason'  => null,
                'reviewed_by'     => $adminId,
                'reviewed_at'     => $now,
                'updated_at'      => $now,
            ]);
            return redirect()->to('/admin/stores')->with('success', "Toko '{$store['name']}' DISETUJUI dan sekarang aktif!");
        }

        $db->table('stores')->where('id', $id)->update([
            'approval_status' => 'rejected',
            'approval_note'   => $note !== '' ? $note : 'Data pendaftaran belum lengkap',
            'status'          => 'suspended',
            'is_active'       => 0,
            'reviewed_by'     => $adminId,
            'reviewed_at'     => $now,
            'updated_at'      => $now,
        ]);
        return redirect()->to('/admin/stores')->with('success', "Pendaftaran toko '{$store['name']}' DITOLAK.");
    }

    public function toggleStoreStatus(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $store = $db->table('stores')->where('id', $id)->get()->getRowArray();
        if (!$store) {
            return redirect()->to('/admin/stores')->with('error', 'Toko tidak ditemukan.');
        }

        $action = (string)($this->request->getPost('action') ?? '');
        $reason = trim((string)($this->request->getPost('suspend_reason') ?? ''));

        if ($action === 'suspend') {
            $db->table('stores')->where('id', $id)->update([
                'status'         => 'suspended',
                'is_active'      => 0,
                'suspend_reason' => $reason !== '' ? $reason : 'Melanggar ketentuan marketplace',
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to('/admin/stores')->with('success', "Toko '{$store['name']}' berhasil di-SUSPEND. Semua produknya disembunyikan dari halaman utama.");
        }

        $db->table('stores')->where('id', $id)->update([
            'status'         => 'active',
            'is_active'      => 1,
            'suspend_reason' => null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/stores')->with('success', "Toko '{$store['name']}' diaktifkan kembali.");
    }

    public function toggleStoreVerify(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $store = $db->table('stores')->where('id', $id)->get()->getRowArray();
        if (!$store) {
            return redirect()->to('/admin/stores')->with('error', 'Toko tidak ditemukan.');
        }
        $next = !empty($store['is_verified']) ? 0 : 1;
        $db->table('stores')->where('id', $id)->update(['is_verified' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/stores')->with('success', $next ? "Toko '{$store['name']}' ditandai Terverifikasi." : "Verifikasi toko '{$store['name']}' dicabut.");
    }

    private function isSeller(): bool
    {
        return (string)(session()->get('lopi_admin_role') ?? '') === 'seller';
    }

    private function sellerStoreIds(): array
    {
        $db = Database::connect();
        $uid = (int)(session()->get('lopi_admin_id') ?? 0);
        if ($uid <= 0) return [];
        $rows = $db->table('stores')->select('id')->where('owner_user_id', $uid)->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    private function uploadProductImage(): ?string
    {
        $file = $this->request->getFile('image_file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        if ($file->getSizeByUnit('mb') > 3) {
            return null;
        }
        $dir = FCPATH . 'uploads/products/';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $newName = 'prod_' . date('ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $file->move($dir, $newName);
        return base_url('uploads/products/' . $newName);
    }

    private function saveGalleryUploads(int $productId, ?string $primaryUrl = null): array
    {
        $db = Database::connect();
        if (!$db->tableExists('product_images')) {
            return [];
        }
        $dir = FCPATH . 'uploads/products/';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $now = date('Y-m-d H:i:s');
        $saved = [];

        $existingMax = (int)($db->table('product_images')
            ->selectMax('sort_order', 'm')
            ->where('product_id', $productId)
            ->get()->getRowArray()['m'] ?? -1);
        $hasPrimary = $db->table('product_images')
            ->where('product_id', $productId)
            ->where('is_primary', 1)
            ->countAllResults() > 0;

        if ($primaryUrl !== null && $primaryUrl !== '') {
            $dup = $db->table('product_images')->where('product_id', $productId)->where('image_url', $primaryUrl)->countAllResults();
            if ($dup === 0) {
                $db->table('product_images')->where('product_id', $productId)->update(['is_primary' => 0]);
                $db->table('product_images')->insert([
                    'product_id' => $productId,
                    'image_url'  => $primaryUrl,
                    'sort_order' => 0,
                    'is_primary' => 1,
                    'created_at' => $now,
                ]);
                $hasPrimary = true;
                $saved[] = $primaryUrl;
            }
        }

        $files = $this->request->getFileMultiple('gallery_files');
        if (is_array($files)) {
            $order = max(0, $existingMax) + 1;
            foreach ($files as $f) {
                if (!$f || !$f->isValid() || $f->hasMoved()) {
                    continue;
                }
                $ext = strtolower($f->getExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }
                if ($f->getSizeByUnit('mb') > 3) {
                    continue;
                }
                $newName = 'prod_' . $productId . '_' . date('ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $f->move($dir, $newName);
                $url = base_url('uploads/products/' . $newName);
                $isPrim = !$hasPrimary ? 1 : 0;
                $db->table('product_images')->insert([
                    'product_id' => $productId,
                    'image_url'  => $url,
                    'sort_order' => $order++,
                    'is_primary' => $isPrim,
                    'created_at' => $now,
                ]);
                if ($isPrim === 1) {
                    $hasPrimary = true;
                }
                $saved[] = $url;
            }
        }

        return $saved;
    }

    // ==================== PRODUK ====================
    public function products()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $isSeller = $this->isSeller();
        $myStores = $isSeller ? $this->sellerStoreIds() : [];
        $myZone = $this->adminZoneId();

        $pb = $db->table('products p')
            ->select('p.*, s.name as store_name, s.status as store_status, s.zone_id, c.name as category_name')
            ->join('stores s', 's.id = p.store_id', 'left')
            ->join('categories c', 'c.id = p.category_id', 'left');

        $sb = $db->table('stores')->select('id, name, status')->orderBy('name', 'ASC');

        if ($isSeller) {
            if (empty($myStores)) {
                $products = [];
                $stores = [];
            } else {
                $products = $pb->whereIn('p.store_id', $myStores)->orderBy('p.id', 'DESC')->get()->getResultArray();
                $stores = $sb->whereIn('id', $myStores)->get()->getResultArray();
            }
        } else {
            if ($myZone !== null) {
                $pb->where('s.zone_id', $myZone);
                $sb->where('zone_id', $myZone);
            }
            $products = $pb->orderBy('p.id', 'DESC')->get()->getResultArray();
            $stores = $sb->get()->getResultArray();
        }

        $categories = $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $galleryMap = [];
        if ($db->tableExists('product_images') && !empty($products)) {
            $pIds = array_map('intval', array_column($products, 'id'));
            $gRows = $db->table('product_images')
                ->whereIn('product_id', $pIds)
                ->orderBy('is_primary', 'DESC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($gRows as $gr) {
                $galleryMap[(int)$gr['product_id']][] = [
                    'id'         => (int)$gr['id'],
                    'image_url'  => (string)$gr['image_url'],
                    'is_primary' => (int)$gr['is_primary'],
                ];
            }
        }
        foreach ($products as &$pr) {
            $pr['gallery'] = $galleryMap[(int)$pr['id']] ?? [];
        }
        unset($pr);

        $varMap = [];
        if ($db->tableExists('product_variants') && !empty($products)) {
            $pIds = array_map('intval', array_column($products, 'id'));
            $vRows = $db->table('product_variants')
                ->whereIn('product_id', $pIds)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($vRows as $vr) {
                $varMap[(int)$vr['product_id']][] = [
                    'id'           => (int)$vr['id'],
                    'variant_name' => (string)$vr['variant_name'],
                    'price'        => (float)$vr['price'],
                    'stock'        => (int)$vr['stock'],
                ];
            }
        }
        foreach ($products as &$pr) {
            $pr['variants'] = $varMap[(int)$pr['id']] ?? [];
        }
        unset($pr);

        return view('admin/products', [
            'title'       => 'Kelola Produk | LopiShop',
            'pageHeading' => $isSeller ? 'Produk Toko Saya' : 'Manajemen Produk',
            'products'    => $products,
            'stores'      => $stores,
            'categories'  => $categories,
            'isSeller'    => $isSeller,
        ]);
    }

    public function saveProduct()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $name = trim((string)$this->request->getPost('name'));
        $storeId = (int)$this->request->getPost('store_id');

        if ($this->isSeller()) {
            $myStores = $this->sellerStoreIds();
            if (!in_array($storeId, $myStores, true)) {
                return redirect()->to('/admin/products')->with('error', 'Anda hanya bisa menambah produk di toko Anda sendiri.');
            }
        }

        if ($name === '' || $storeId <= 0) {
            return redirect()->to('/admin/products')->with('error', 'Nama produk dan toko wajib dipilih.');
        }

        $uploadedUrl = $this->uploadProductImage();
        $imageUrl = $uploadedUrl ?: (trim((string)$this->request->getPost('image')) ?: null);

        $promoRaw = trim((string)($this->request->getPost('promo_price') ?? ''));
        $promoPrice = ($promoRaw !== '' && (float)$promoRaw > 0) ? (float)$promoRaw : null;
        $promoEndRaw = trim((string)($this->request->getPost('promo_end') ?? ''));
        $promoEnd = $promoEndRaw !== '' ? (str_replace('T', ' ', $promoEndRaw) . (strlen($promoEndRaw) === 10 ? ' 23:59:59' : '')) : null;

        $now = date('Y-m-d H:i:s');
        $db->table('products')->insert([
            'store_id'     => $storeId,
            'category_id'  => (int)($this->request->getPost('category_id') ?: 0) ?: null,
            'name'         => $name,
            'slug'         => url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4),
            'description'  => trim((string)$this->request->getPost('description')),
            'price'        => max(0, (float)$this->request->getPost('price')),
            'promo_price'  => $promoPrice,
            'promo_start'  => $promoPrice !== null ? $now : null,
            'promo_end'    => $promoPrice !== null ? $promoEnd : null,
            'weight_grams' => max(100, (int)($this->request->getPost('weight_grams') ?: 500)),
            'stock'        => max(0, (int)$this->request->getPost('stock')),
            'image'        => $imageUrl,
            'is_active'    => 1,
            'sold_count'   => 0,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $newProductId = (int)$db->insertID();
        $gallerySaved = $this->saveGalleryUploads($newProductId, $imageUrl);
        if ($imageUrl === null && !empty($gallerySaved)) {
            $db->table('products')->where('id', $newProductId)->update(['image' => $gallerySaved[0]]);
        }
        return redirect()->to('/admin/products')->with('success', "Produk '{$name}' berhasil ditambahkan.");
    }

    public function updateProduct(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $p = $db->table('products')->where('id', $id)->get()->getRowArray();
        if (!$p) {
            return redirect()->to('/admin/products')->with('error', 'Produk tidak ditemukan.');
        }
        if ($this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return redirect()->to('/admin/products')->with('error', 'Tidak punya akses mengubah produk ini.');
        }

        $uploadedUrl = $this->uploadProductImage();
        $imageInput = trim((string)$this->request->getPost('image'));
        $imageUrl = $uploadedUrl ?: ($imageInput !== '' ? $imageInput : $p['image']);

        $promoRaw = trim((string)($this->request->getPost('promo_price') ?? ''));
        $promoPrice = ($promoRaw !== '' && (float)$promoRaw > 0) ? (float)$promoRaw : null;
        $promoEndRaw = trim((string)($this->request->getPost('promo_end') ?? ''));
        $promoEnd = $promoEndRaw !== '' ? (str_replace('T', ' ', $promoEndRaw) . (strlen($promoEndRaw) === 10 ? ' 23:59:59' : '')) : null;

        $db->table('products')->where('id', $id)->update([
            'name'         => trim((string)$this->request->getPost('name')) ?: $p['name'],
            'category_id'  => (int)($this->request->getPost('category_id') ?: $p['category_id']),
            'price'        => max(0, (float)$this->request->getPost('price')),
            'promo_price'  => $promoPrice,
            'promo_end'    => $promoPrice !== null ? $promoEnd : null,
            'weight_grams' => max(100, (int)($this->request->getPost('weight_grams') ?: 500)),
            'stock'        => max(0, (int)$this->request->getPost('stock')),
            'description'  => trim((string)$this->request->getPost('description')),
            'image'        => $imageUrl,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $gallerySaved = $this->saveGalleryUploads($id, $uploadedUrl ?: ($imageInput !== '' ? $imageInput : null));
        if (empty($imageUrl) && !empty($gallerySaved)) {
            $db->table('products')->where('id', $id)->update(['image' => $gallerySaved[0]]);
        }
        return redirect()->to('/admin/products')->with('success', 'Produk & galeri foto berhasil diperbarui.');
    }

    public function deleteProductImage(int $imageId)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $img = $db->table('product_images')->where('id', $imageId)->get()->getRowArray();
        if (!$img) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Foto tidak ditemukan.']);
        }
        $pid = (int)$img['product_id'];
        $p = $db->table('products')->where('id', $pid)->get()->getRowArray();
        if ($p && $this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Tidak punya akses.']);
        }

        $db->table('product_images')->where('id', $imageId)->delete();
        // If deleted image was primary, promote next available image
        if (!empty($img['is_primary']) || ($p && ($p['image'] ?? '') === $img['image_url'])) {
            $next = $db->table('product_images')->where('product_id', $pid)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($next) {
                $db->table('product_images')->where('id', (int)$next['id'])->update(['is_primary' => 1]);
                $db->table('products')->where('id', $pid)->update(['image' => $next['image_url']]);
            } else {
                $db->table('products')->where('id', $pid)->update(['image' => null]);
            }
        }
        return $this->response->setJSON(['ok' => true]);
    }

    public function setPrimaryProductImage(int $imageId)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $img = $db->table('product_images')->where('id', $imageId)->get()->getRowArray();
        if (!$img) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Foto tidak ditemukan.']);
        }
        $pid = (int)$img['product_id'];
        $p = $db->table('products')->where('id', $pid)->get()->getRowArray();
        if ($p && $this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Tidak punya akses.']);
        }

        $db->table('product_images')->where('product_id', $pid)->update(['is_primary' => 0]);
        $db->table('product_images')->where('id', $imageId)->update(['is_primary' => 1]);
        $db->table('products')->where('id', $pid)->update(['image' => $img['image_url']]);
        return $this->response->setJSON(['ok' => true]);
    }

    public function saveVariant(int $productId)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $p = $db->table('products')->where('id', $productId)->get()->getRowArray();
        if (!$p) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Produk tidak ditemukan.']);
        }
        if ($this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Tidak punya akses.']);
        }
        $vName = trim((string)$this->request->getPost('variant_name'));
        if ($vName === '') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Nama varian wajib diisi.']);
        }
        $db->table('product_variants')->insert([
            'product_id'   => $productId,
            'variant_name' => mb_substr($vName, 0, 100),
            'price'        => max(0, (float)$this->request->getPost('price')),
            'stock'        => max(0, (int)$this->request->getPost('stock')),
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON([
            'ok'      => true,
            'variant' => [
                'id'           => (int)$db->insertID(),
                'variant_name' => $vName,
                'price'        => max(0, (float)$this->request->getPost('price')),
                'stock'        => max(0, (int)$this->request->getPost('stock')),
            ],
        ]);
    }

    public function deleteVariant(int $variantId)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $vr = $db->table('product_variants')->where('id', $variantId)->get()->getRowArray();
        if (!$vr) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }
        $p = $db->table('products')->where('id', (int)$vr['product_id'])->get()->getRowArray();
        if ($p && $this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }
        $db->table('product_variants')->where('id', $variantId)->delete();
        return $this->response->setJSON(['ok' => true]);
    }

    public function toggleProduct(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $p = $db->table('products')->where('id', $id)->get()->getRowArray();
        if (!$p) {
            return redirect()->to('/admin/products')->with('error', 'Produk tidak ditemukan.');
        }
        if ($this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return redirect()->to('/admin/products')->with('error', 'Tidak punya akses.');
        }
        $next = !empty($p['is_active']) ? 0 : 1;
        $db->table('products')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/products')->with('success', $next ? 'Produk diaktifkan.' : 'Produk dinonaktifkan / disembunyikan.');
    }

    public function deleteProduct(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $p = $db->table('products')->where('id', $id)->get()->getRowArray();
        if ($p && $this->isSeller() && !in_array((int)$p['store_id'], $this->sellerStoreIds(), true)) {
            return redirect()->to('/admin/products')->with('error', 'Tidak punya akses.');
        }
        $db->table('products')->where('id', $id)->delete();
        return redirect()->to('/admin/products')->with('success', 'Produk berhasil dihapus.');
    }

    // ==================== PENGGUNA / AKUN ====================
    public function users()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $users = $db->table('users u')
            ->select('u.id, u.name, u.email, u.phone, u.role, u.zone_id, u.status, u.auth_provider, u.avatar_url, u.created_at, z.name as zone_name')
            ->join('zones z', 'z.id = u.zone_id', 'left')
            ->orderBy('u.id', 'DESC')
            ->get()
            ->getResultArray();
        $zones = $db->table('zones')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('admin/users', [
            'title'       => 'Kelola Pengguna | LopiShop Admin',
            'pageHeading' => 'Manajemen Pengguna & Admin Wilayah',
            'users'       => $users,
            'zones'       => $zones,
        ]);
    }

    public function changeUserZone(int $id)
    {
        if ($r = $this->guard()) return $r;
        $raw = trim((string)($this->request->getPost('zone_id') ?? ''));
        $zoneId = ($raw === '' || (int)$raw <= 0) ? null : (int)$raw;
        $db = Database::connect();
        $db->table('users')->where('id', $id)->update([
            'zone_id'    => $zoneId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/users')->with('success', $zoneId === null ? 'Akun diatur ke Semua Wilayah (Superadmin).' : 'Wilayah admin/pengguna berhasil diperbarui.');
    }

    // ==================== WILAYAH / ZONA ====================
    public function zones()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $zones = $db->table('zones z')
            ->select('z.*')
            ->select('(SELECT COUNT(*) FROM stores s WHERE s.zone_id = z.id) as store_count', false)
            ->select("(SELECT COUNT(*) FROM stores s WHERE s.zone_id = z.id AND s.approval_status = 'pending') as pending_count", false)
            ->select("(SELECT COUNT(*) FROM users u WHERE u.zone_id = z.id AND u.role = 'admin') as admin_count", false)
            ->orderBy('z.name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/zones', [
            'title'       => 'Wilayah / Zona | LopiShop Admin',
            'pageHeading' => 'Manajemen Wilayah & Admin Perwilayah',
            'zones'       => $zones,
        ]);
    }

    public function saveZone()
    {
        if ($r = $this->guard()) return $r;
        $name = trim((string)$this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to('/admin/zones')->with('error', 'Nama wilayah wajib diisi.');
        }
        $code = strtoupper(trim((string)($this->request->getPost('code') ?: substr($name, 0, 3))));
        $slug = url_title($name, '-', true);
        $db = Database::connect();
        if ($db->table('zones')->where('slug', $slug)->countAllResults() > 0) {
            return redirect()->to('/admin/zones')->with('error', 'Wilayah tersebut sudah ada.');
        }
        $db->table('zones')->insert([
            'name'       => $name,
            'slug'       => $slug,
            'code'       => $code,
            'is_active'  => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/zones')->with('success', "Wilayah '{$name}' berhasil ditambahkan.");
    }

    public function toggleZone(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $z = $db->table('zones')->where('id', $id)->get()->getRowArray();
        if (!$z) {
            return redirect()->to('/admin/zones')->with('error', 'Wilayah tidak ditemukan.');
        }
        $next = !empty($z['is_active']) ? 0 : 1;
        $db->table('zones')->where('id', $id)->update(['is_active' => $next]);
        return redirect()->to('/admin/zones')->with('success', ($next ? 'Mengaktifkan ' : 'Menonaktifkan ') . "wilayah {$z['name']}.");
    }

    public function toggleUserStatus(int $id)
    {
        if ($r = $this->guard()) return $r;
        if ($id === (int)session()->get('lopi_admin_id')) {
            return redirect()->to('/admin/users')->with('error', 'Tidak bisa suspend akun admin yang sedang dipakai.');
        }
        $db = Database::connect();
        $u = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (!$u) {
            return redirect()->to('/admin/users')->with('error', 'User tidak ditemukan.');
        }
        $next = ($u['status'] ?? 'active') === 'active' ? 'suspended' : 'active';
        $db->table('users')->where('id', $id)->update(['status' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/users')->with('success', "Status akun '{$u['name']}' diubah menjadi {$next}.");
    }

    public function changeUserRole(int $id)
    {
        if ($r = $this->guard()) return $r;
        $role = (string)($this->request->getPost('role') ?? 'customer');
        if (!in_array($role, ['customer', 'seller', 'admin'], true)) {
            return redirect()->to('/admin/users')->with('error', 'Role tidak valid.');
        }
        $db = Database::connect();
        $db->table('users')->where('id', $id)->update(['role' => $role, 'updated_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/users')->with('success', "Role pengguna berhasil diubah menjadi {$role}.");
    }

    // ==================== PESANAN ====================
    public function orders()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $statusFilter = trim((string)($this->request->getGet('status') ?? ''));

        $builder = $db->table('orders o')
            ->select('o.*, s.name as store_name, s.zone_id, sh.tracking_code, sh.status as ship_status, sh.driver_name, sh.driver_plate')
            ->join('stores s', 's.id = o.store_id', 'left')
            ->join('shipments sh', 'sh.order_id = o.id', 'left');

        if ($this->isSeller()) {
            $myStores = $this->sellerStoreIds();
            if (empty($myStores)) {
                return view('admin/orders', [
                    'title'        => 'Pesanan Toko | LopiShop',
                    'pageHeading'  => 'Pesanan Masuk Toko Saya',
                    'orders'       => [],
                    'statusFilter' => $statusFilter,
                ]);
            }
            $builder->whereIn('o.store_id', $myStores);
        } else {
            $myZone = $this->adminZoneId();
            if ($myZone !== null) {
                $builder->where('s.zone_id', $myZone);
            }
        }

        if ($statusFilter !== '') {
            $builder->where('o.order_status', $statusFilter);
        }

        $orders = $builder->orderBy('o.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('admin/orders', [
            'title'        => 'Kelola Pesanan | LopiShop Admin',
            'pageHeading'  => 'Daftar Pesanan & Pengiriman',
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function updateOrderStatus(int $id)
    {
        if ($r = $this->guard()) return $r;
        $status = trim((string)$this->request->getPost('order_status'));
        $allowed = ['pending', 'paid', 'processing', 'searching_driver', 'shipped', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return redirect()->back()->with('error', 'Status pesanan tidak valid.');
        }
        $db = Database::connect();
        $db->table('orders')->where('id', $id)->update([
            'order_status' => $status,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        if ($status === 'completed') {
            \App\Libraries\WalletService::creditOrderToSeller($id);
        }

        // Push Notification FCM bersuara ke HP pembeli
        try {
            $ord = $db->table('orders')->select('user_id, invoice_no')->where('id', $id)->get()->getRowArray();
            if ($ord && !empty($ord['user_id'])) {
                $labelMap = [
                    'paid'             => 'Pembayaran Dikonfirmasi',
                    'processing'       => 'Pesanan Sedang Diproses',
                    'searching_driver' => 'Mencari Kurir Maijek',
                    'shipped'          => 'Pesanan Sedang Dikirim 🚚',
                    'completed'        => 'Pesanan Selesai! Beri Ulasan ⭐',
                    'cancelled'        => 'Pesanan Dibatalkan',
                ];
                $notifTitle = $labelMap[$status] ?? 'Update Status Pesanan';
                (new \App\Libraries\FcmService())->sendToUser(
                    (int)$ord['user_id'],
                    $notifTitle,
                    "Status invoice {$ord['invoice_no']} sekarang: " . strtoupper($status),
                    ['type' => 'order_status', 'invoice_no' => (string)$ord['invoice_no'], 'status' => $status]
                );
            }
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', "Status pesanan diubah menjadi '{$status}'.");
    }

    // ==================== EKSPEDISI & PENGIRIMAN ====================
    public function shipping()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $methods = $db->table('shipping_methods')->orderBy('sort_order', 'ASC')->get()->getResultArray();

        return view('admin/shipping', [
            'title'       => 'Ekspedisi & Pengiriman | LopiShop Admin',
            'pageHeading' => 'Pengaturan Ekspedisi & Pengiriman',
            'methods'     => $methods,
        ]);
    }

    public function toggleShipping(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $m = $db->table('shipping_methods')->where('id', $id)->get()->getRowArray();
        if (!$m) {
            return redirect()->to('/admin/shipping')->with('error', 'Ekspedisi tidak ditemukan.');
        }
        $next = !empty($m['is_enabled']) ? 0 : 1;
        $db->table('shipping_methods')->where('id', $id)->update([
            'is_enabled' => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/shipping')->with('success', ($next ? 'Mengaktifkan ' : 'Menonaktifkan ') . $m['name'] . '.');
    }

    public function updateShipping(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $db->table('shipping_methods')->where('id', $id)->update([
            'base_fee'    => max(0, (float)$this->request->getPost('base_fee')),
            'etd_local'   => trim((string)($this->request->getPost('etd_local') ?: '-')),
            'etd_outside' => trim((string)($this->request->getPost('etd_outside') ?: '-')),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/shipping')->with('success', 'Tarif & estimasi ekspedisi berhasil diperbarui.');
    }
}
