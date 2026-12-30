<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class Promo extends BaseController
{
    private function guard()
    {
        if (!session()->get('lopi_admin_logged')) {
            return redirect()->to('/admin/login');
        }
        return null;
    }

    private function isSeller(): bool
    {
        return (string)(session()->get('lopi_admin_role') ?? '') === 'seller';
    }

    private function sellerStoreIds(): array
    {
        $uid = (int)(session()->get('lopi_admin_id') ?? 0);
        if ($uid <= 0) return [];
        $rows = Database::connect()->table('stores')->select('id')->where('owner_user_id', $uid)->get()->getResultArray();
        return array_map('intval', array_column($rows, 'id'));
    }

    public function index()
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $isSeller = $this->isSeller();
        $myStores = $isSeller ? $this->sellerStoreIds() : [];

        $vb = $db->table('vouchers v')
            ->select('v.*, s.name as store_name')
            ->join('stores s', 's.id = v.store_id', 'left');

        if ($isSeller) {
            $vouchers = empty($myStores) ? [] : $vb->whereIn('v.store_id', $myStores)->orderBy('v.id', 'DESC')->get()->getResultArray();
            $banners = [];
            $stores = empty($myStores) ? [] : $db->table('stores')->select('id, name')->whereIn('id', $myStores)->get()->getResultArray();
        } else {
            $vouchers = $vb->orderBy('v.id', 'DESC')->get()->getResultArray();
            $banners = $db->table('banners')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
            $stores = $db->table('stores')->select('id, name')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        }

        return view('admin/promos', [
            'title'       => $isSeller ? 'Promo & Voucher Toko | LopiShop' : 'Banner & Voucher | LopiShop Admin',
            'pageHeading' => $isSeller ? 'Promo & Voucher Toko Saya' : 'Manajemen Banner Promo & Voucher',
            'banners'     => $banners,
            'vouchers'    => $vouchers,
            'stores'      => $stores,
            'isSeller'    => $isSeller,
        ]);
    }

    public function saveBanner()
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/promos')->with('error', 'Banner Beranda hanya bisa dikelola Admin.');
        }
        $title = trim((string)$this->request->getPost('title'));
        if ($title === '') {
            return redirect()->to('/admin/promos')->with('error', 'Judul banner wajib diisi.');
        }
        Database::connect()->table('banners')->insert([
            'title'      => $title,
            'subtitle'   => trim((string)$this->request->getPost('subtitle')),
            'badge'      => trim((string)($this->request->getPost('badge') ?: 'Promo')),
            'cta_text'   => trim((string)($this->request->getPost('cta_text') ?: 'Lihat Promo')),
            'link_url'   => trim((string)($this->request->getPost('link_url') ?: '#katalog')),
            'bg_style'   => trim((string)($this->request->getPost('bg_style') ?: '#18181b')),
            'sort_order' => (int)$this->request->getPost('sort_order'),
            'is_active'  => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/promos')->with('success', 'Banner promo berhasil ditambahkan.');
    }

    public function toggleBanner(int $id)
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/promos')->with('error', 'Tidak punya akses.');
        }
        $db = Database::connect();
        $b = $db->table('banners')->where('id', $id)->get()->getRowArray();
        if ($b) {
            $db->table('banners')->where('id', $id)->update(['is_active' => !empty($b['is_active']) ? 0 : 1]);
        }
        return redirect()->to('/admin/promos')->with('success', 'Status banner diperbarui.');
    }

    public function deleteBanner(int $id)
    {
        if ($r = $this->guard()) return $r;
        if ($this->isSeller()) {
            return redirect()->to('/admin/promos')->with('error', 'Tidak punya akses.');
        }
        Database::connect()->table('banners')->where('id', $id)->delete();
        return redirect()->to('/admin/promos')->with('success', 'Banner dihapus.');
    }

    public function saveVoucher()
    {
        if ($r = $this->guard()) return $r;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string)$this->request->getPost('code')));
        $title = trim((string)$this->request->getPost('title'));
        if ($code === '' || $title === '') {
            return redirect()->to('/admin/promos')->with('error', 'Kode dan judul voucher wajib diisi.');
        }

        $rawStore = (int)($this->request->getPost('store_id') ?? 0);
        $storeId = $rawStore > 0 ? $rawStore : null;

        if ($this->isSeller()) {
            $myStores = $this->sellerStoreIds();
            if (empty($myStores)) {
                return redirect()->to('/admin/promos')->with('error', 'Akun Anda belum terhubung ke toko manapun.');
            }
            if ($storeId === null || !in_array($storeId, $myStores, true)) {
                $storeId = $myStores[0];
            }
        }

        $db = Database::connect();
        if ($db->table('vouchers')->where('code', $code)->countAllResults() > 0) {
            return redirect()->to('/admin/promos')->with('error', "Kode voucher '{$code}' sudah ada.");
        }
        $db->table('vouchers')->insert([
            'store_id'       => $storeId,
            'code'           => $code,
            'title'          => $title,
            'discount_type'  => $this->request->getPost('discount_type') === 'fixed' ? 'fixed' : 'percent',
            'free_shipping'  => !empty($this->request->getPost('free_shipping')) ? 1 : 0,
            'discount_value' => max(0, (float)$this->request->getPost('discount_value')),
            'min_spend'      => max(0, (float)$this->request->getPost('min_spend')),
            'max_discount'   => max(0, (float)$this->request->getPost('max_discount')),
            'quota'          => max(1, (int)($this->request->getPost('quota') ?: 100)),
            'used_count'     => 0,
            'valid_until'    => trim((string)$this->request->getPost('valid_until')) ?: null,
            'is_active'      => 1,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/promos')->with('success', "Voucher '{$code}' berhasil dibuat.");
    }

    public function toggleVoucher(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $v = $db->table('vouchers')->where('id', $id)->get()->getRowArray();
        if (!$v) {
            return redirect()->to('/admin/promos')->with('error', 'Voucher tidak ditemukan.');
        }
        if ($this->isSeller() && !in_array((int)($v['store_id'] ?? 0), $this->sellerStoreIds(), true)) {
            return redirect()->to('/admin/promos')->with('error', 'Tidak punya akses mengubah voucher ini.');
        }
        $db->table('vouchers')->where('id', $id)->update(['is_active' => !empty($v['is_active']) ? 0 : 1]);
        return redirect()->to('/admin/promos')->with('success', 'Status voucher diperbarui.');
    }

    public function deleteVoucher(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = Database::connect();
        $v = $db->table('vouchers')->where('id', $id)->get()->getRowArray();
        if ($v && $this->isSeller() && !in_array((int)($v['store_id'] ?? 0), $this->sellerStoreIds(), true)) {
            return redirect()->to('/admin/promos')->with('error', 'Tidak punya akses menghapus voucher ini.');
        }
        $db->table('vouchers')->where('id', $id)->delete();
        return redirect()->to('/admin/promos')->with('success', 'Voucher dihapus.');
    }
}
