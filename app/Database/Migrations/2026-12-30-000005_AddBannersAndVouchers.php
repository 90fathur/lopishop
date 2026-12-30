<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBannersAndVouchers extends Migration
{
    public function up()
    {
        // 1. banners (Hero slider dinamis)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'subtitle'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'badge'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'cta_text'   => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Belanja Sekarang'],
            'link_url'   => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => '#katalog'],
            'bg_style'   => ['type' => 'VARCHAR', 'constraint' => 180, 'default' => 'linear-gradient(135deg, #0f172a 0%, #115e59 100%)'],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('banners', true);

        if ((int)$this->db->table('banners')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('banners')->insertBatch([
                [
                    'title'      => 'Belanja Produk Mandar & UMKM Pilihan, Sampai Lebih Cepat!',
                    'subtitle'   => 'Live Chat Penjual, Login Akun Google satu klik, kirim instan via Kurir Maijek serta JNE, J&T, SiCepat & POS.',
                    'badge'      => 'Marketplace Lokal Generasi Baru',
                    'cta_text'   => 'Belanja Sekarang',
                    'link_url'   => '#katalog',
                    'bg_style'   => 'linear-gradient(135deg, #0f172a 0%, #115e59 100%)',
                    'sort_order' => 1,
                    'is_active'  => 1,
                    'created_at' => $now,
                ],
                [
                    'title'      => 'Pakai Kode LOPI10 — Diskon 10% Belanja Hari Ini!',
                    'subtitle'   => 'Minimal belanja Rp 50.000, berlaku untuk semua toko aktif. Juga tersedia kode HEMAT5K potongan Rp 5.000.',
                    'badge'      => 'Promo Spesial LopiShop',
                    'cta_text'   => 'Klaim di Checkout',
                    'link_url'   => '#katalog',
                    'bg_style'   => 'linear-gradient(135deg, #7c2d12 0%, #b45309 100%)',
                    'sort_order' => 2,
                    'is_active'  => 1,
                    'created_at' => $now,
                ],
            ]);
        }

        // 2. vouchers (Kode diskon)
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 140],
            'discount_type'  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'percent'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'min_spend'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'max_discount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'          => ['type' => 'INT', 'default' => 100],
            'used_count'     => ['type' => 'INT', 'default' => 0],
            'valid_until'    => ['type' => 'DATE', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('vouchers', true);

        if ((int)$this->db->table('vouchers')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('vouchers')->insertBatch([
                [
                    'code' => 'LOPI10', 'title' => 'Diskon 10% Semua Produk',
                    'discount_type' => 'percent', 'discount_value' => 10, 'min_spend' => 50000,
                    'max_discount' => 25000, 'quota' => 500, 'used_count' => 0,
                    'valid_until' => date('Y-m-d', strtotime('+6 months')), 'is_active' => 1, 'created_at' => $now,
                ],
                [
                    'code' => 'HEMAT5K', 'title' => 'Potongan Langsung Rp 5.000',
                    'discount_type' => 'fixed', 'discount_value' => 5000, 'min_spend' => 30000,
                    'max_discount' => 5000, 'quota' => 500, 'used_count' => 0,
                    'valid_until' => date('Y-m-d', strtotime('+6 months')), 'is_active' => 1, 'created_at' => $now,
                ],
            ]);
        }

        // 3. Add voucher columns to orders
        $orderFields = $this->db->getFieldNames('orders');
        $addOrder = [];
        if (!in_array('voucher_code', $orderFields, true)) {
            $addOrder['voucher_code'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'shipping_fee'];
        }
        if (!in_array('discount_amount', $orderFields, true)) {
            $addOrder['discount_amount'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'after' => 'voucher_code'];
        }
        if (!empty($addOrder)) {
            $this->forge->addColumn('orders', $addOrder);
        }
    }

    public function down()
    {
        $this->forge->dropTable('vouchers', true);
        $this->forge->dropTable('banners', true);
    }
}
