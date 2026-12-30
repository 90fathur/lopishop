<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductVariantsAndCloudChat extends Migration
{
    public function up()
    {
        // 1. product_variants
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'auto_increment' => true],
            'product_id'   => ['type' => 'INT'],
            'variant_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'price'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'stock'        => ['type' => 'INT', 'default' => 0],
            'sku'          => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'is_active']);
        $this->forge->createTable('product_variants', true);

        // 2. Add variant_id & variant_name to order_items
        $oiFields = $this->db->getFieldNames('order_items');
        $addOi = [];
        if (!in_array('variant_id', $oiFields, true)) {
            $addOi['variant_id'] = ['type' => 'INT', 'null' => true, 'after' => 'product_id'];
        }
        if (!in_array('variant_name', $oiFields, true)) {
            $addOi['variant_name'] = ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'product_name'];
        }
        if (!empty($addOi)) {
            $this->forge->addColumn('order_items', $addOi);
        }

        // 3. Default CloudChat WA settings
        $now = date('Y-m-d H:i:s');
        foreach ([
            'cloudchat_enabled' => '0',
            'cloudchat_api_key' => '',
            'admin_wa_phone'    => '',
        ] as $k => $v) {
            if ($this->db->table('settings')->where('setting_key', $k)->countAllResults() === 0) {
                $this->db->table('settings')->insert([
                    'setting_key'   => $k,
                    'setting_value' => $v,
                    'updated_at'    => $now,
                ]);
            }
        }

        // 4. Seed demo variants for Kopi Arabika Mamasa & Sarung Sutera Mandar
        $kopi = $this->db->table('products')->where('slug', 'kopi-arabika-mamasa-250g')->get()->getRowArray();
        if ($kopi && $this->db->table('product_variants')->where('product_id', (int)$kopi['id'])->countAllResults() === 0) {
            $pid = (int)$kopi['id'];
            $this->db->table('product_variants')->insertBatch([
                ['product_id' => $pid, 'variant_name' => '250g Biji Sangrai',  'price' => 52000, 'stock' => 20, 'sku' => 'KPM-BJ250', 'is_active' => 1, 'created_at' => $now],
                ['product_id' => $pid, 'variant_name' => '250g Bubuk Halus',   'price' => 52000, 'stock' => 25, 'sku' => 'KPM-BH250', 'is_active' => 1, 'created_at' => $now],
                ['product_id' => $pid, 'variant_name' => '500g Bubuk Sedang',  'price' => 98000, 'stock' => 12, 'sku' => 'KPM-BS500', 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        $sarung = $this->db->table('products')->where('slug', 'sarung-sutera-mandar-eksklusif')->get()->getRowArray();
        if ($sarung && $this->db->table('product_variants')->where('product_id', (int)$sarung['id'])->countAllResults() === 0) {
            $pid = (int)$sarung['id'];
            $this->db->table('product_variants')->insertBatch([
                ['product_id' => $pid, 'variant_name' => 'Merah Marun', 'price' => 285000, 'stock' => 5, 'sku' => 'SSM-MR', 'is_active' => 1, 'created_at' => $now],
                ['product_id' => $pid, 'variant_name' => 'Hitam Emas',  'price' => 295000, 'stock' => 4, 'sku' => 'SSM-HE', 'is_active' => 1, 'created_at' => $now],
                ['product_id' => $pid, 'variant_name' => 'Biru Laut',   'price' => 285000, 'stock' => 6, 'sku' => 'SSM-BL', 'is_active' => 1, 'created_at' => $now],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('product_variants', true);
    }
}
