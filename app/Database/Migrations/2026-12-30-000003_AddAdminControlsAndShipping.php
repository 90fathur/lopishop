<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminControlsAndShipping extends Migration
{
    public function up()
    {
        // 1. Add suspend & verification columns to stores
        $storeFields = $this->db->getFieldNames('stores');
        $addStore = [];
        if (!in_array('status', $storeFields, true)) {
            $addStore['status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'active',
                'after'      => 'is_active',
            ];
        }
        if (!in_array('suspend_reason', $storeFields, true)) {
            $addStore['suspend_reason'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'status',
            ];
        }
        if (!in_array('is_verified', $storeFields, true)) {
            $addStore['is_verified'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'suspend_reason',
            ];
        }
        if (!empty($addStore)) {
            $this->forge->addColumn('stores', $addStore);
        }

        // 2. shipping_methods table for dynamic enable/disable & pricing
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'service'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'category'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'regular'],
            'base_fee'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'etd_local'   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => '1-2 hari'],
            'etd_outside' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => '3-5 hari'],
            'is_enabled'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'  => ['type' => 'INT', 'default' => 0],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['code', 'service']);
        $this->forge->createTable('shipping_methods', true);

        // Seed defaults if empty
        if ((int)$this->db->table('shipping_methods')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('shipping_methods')->insertBatch([
                [
                    'code' => 'maijek', 'service' => 'motor', 'name' => 'Maijek Instan (Motor)',
                    'category' => 'instant', 'base_fee' => 8000, 'etd_local' => '30-60 menit',
                    'etd_outside' => '-', 'is_enabled' => 1, 'sort_order' => 1, 'updated_at' => $now,
                ],
                [
                    'code' => 'maijek', 'service' => 'mobil', 'name' => 'Maijek Instan (Mobil)',
                    'category' => 'instant', 'base_fee' => 15000, 'etd_local' => '30-90 menit',
                    'etd_outside' => '-', 'is_enabled' => 1, 'sort_order' => 2, 'updated_at' => $now,
                ],
                [
                    'code' => 'jne', 'service' => 'REG', 'name' => 'JNE Reguler',
                    'category' => 'regular', 'base_fee' => 12000, 'etd_local' => '1-2 hari',
                    'etd_outside' => '3-5 hari', 'is_enabled' => 1, 'sort_order' => 3, 'updated_at' => $now,
                ],
                [
                    'code' => 'jnt', 'service' => 'EZ', 'name' => 'J&T Express EZ',
                    'category' => 'regular', 'base_fee' => 11000, 'etd_local' => '1-2 hari',
                    'etd_outside' => '2-4 hari', 'is_enabled' => 1, 'sort_order' => 4, 'updated_at' => $now,
                ],
                [
                    'code' => 'sicepat', 'service' => 'REG', 'name' => 'SiCepat Reguler',
                    'category' => 'regular', 'base_fee' => 10500, 'etd_local' => '1-2 hari',
                    'etd_outside' => '3-5 hari', 'is_enabled' => 1, 'sort_order' => 5, 'updated_at' => $now,
                ],
                [
                    'code' => 'pos', 'service' => 'KILAT', 'name' => 'POS Indonesia Kilat',
                    'category' => 'regular', 'base_fee' => 10000, 'etd_local' => '2-3 hari',
                    'etd_outside' => '4-6 hari', 'is_enabled' => 1, 'sort_order' => 6, 'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('shipping_methods', true);
    }
}
