<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddZonesAndSellerApproval extends Migration
{
    public function up()
    {
        // 1. zones (Wilayah dinamis)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('zones', true);

        if ((int)$this->db->table('zones')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('zones')->insertBatch([
                ['name' => 'Polewali Mandar', 'slug' => 'polewali-mandar', 'code' => 'PLM', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Majene',          'slug' => 'majene',          'code' => 'MJN', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Mamasa',          'slug' => 'mamasa',          'code' => 'MMS', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Mamuju',          'slug' => 'mamuju',          'code' => 'MMJ', 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        // 2. zone_id on users (NULL = Superadmin semua wilayah)
        $userFields = $this->db->getFieldNames('users');
        if (!in_array('zone_id', $userFields, true)) {
            $this->forge->addColumn('users', [
                'zone_id' => ['type' => 'INT', 'null' => true, 'after' => 'role'],
            ]);
        }

        // 3. zone_id & approval fields on stores
        $storeFields = $this->db->getFieldNames('stores');
        $addStore = [];
        if (!in_array('zone_id', $storeFields, true)) {
            $addStore['zone_id'] = ['type' => 'INT', 'null' => true, 'after' => 'city'];
        }
        if (!in_array('approval_status', $storeFields, true)) {
            $addStore['approval_status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'approved',
                'after'      => 'status',
            ];
        }
        if (!in_array('approval_note', $storeFields, true)) {
            $addStore['approval_note'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'approval_status'];
        }
        if (!in_array('reviewed_by', $storeFields, true)) {
            $addStore['reviewed_by'] = ['type' => 'INT', 'null' => true, 'after' => 'approval_note'];
        }
        if (!in_array('reviewed_at', $storeFields, true)) {
            $addStore['reviewed_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'reviewed_by'];
        }
        if (!empty($addStore)) {
            $this->forge->addColumn('stores', $addStore);
        }

        // Backfill existing stores to Polewali Mandar if zone_id is null
        $polman = $this->db->table('zones')->where('slug', 'polewali-mandar')->get()->getRowArray();
        if ($polman) {
            $this->db->table('stores')->where('zone_id', null)->update(['zone_id' => (int)$polman['id']]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('zones', true);
    }
}
