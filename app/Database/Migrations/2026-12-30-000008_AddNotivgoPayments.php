<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNotivgoPayments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'auto_increment' => true],
            'order_id'        => ['type' => 'INT'],
            'invoice_no'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'gateway'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'notivgo'],
            'order_ref'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'qris_payload'    => ['type' => 'TEXT', 'null' => true],
            'qris_png_base64' => ['type' => 'LONGTEXT', 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'paid_at'         => ['type' => 'DATETIME', 'null' => true],
            'paid_via'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'expires_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_ref');
        $this->forge->addKey('order_id');
        $this->forge->addKey('invoice_no');
        $this->forge->createTable('payment_transactions', true);

        // Ensure default settings rows exist for NotivGo Opsi 1
        $now = date('Y-m-d H:i:s');
        $defaults = [
            'notivgo_enabled' => '0',
            'notivgo_api_key' => '',
            'notivgo_qris_id' => '14',
        ];
        foreach ($defaults as $k => $v) {
            if ($this->db->table('settings')->where('setting_key', $k)->countAllResults() === 0) {
                $this->db->table('settings')->insert([
                    'setting_key'   => $k,
                    'setting_value' => $v,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('payment_transactions', true);
    }
}
