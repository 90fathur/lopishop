<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWalletAndWithdrawals extends Migration
{
    public function up()
    {
        // 1. Add balance to stores
        $sFields = $this->db->getFieldNames('stores');
        if (!in_array('balance', $sFields, true)) {
            $this->forge->addColumn('stores', [
                'balance' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'is_verified'],
            ]);
        }

        // 2. Add settlement columns to orders
        $oFields = $this->db->getFieldNames('orders');
        $addO = [];
        if (!in_array('platform_fee_amount', $oFields, true)) {
            $addO['platform_fee_amount'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'after' => 'total_amount'];
        }
        if (!in_array('seller_net_amount', $oFields, true)) {
            $addO['seller_net_amount'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'after' => 'platform_fee_amount'];
        }
        if (!in_array('settled_to_wallet', $oFields, true)) {
            $addO['settled_to_wallet'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'seller_net_amount'];
        }
        if (!empty($addO)) {
            $this->forge->addColumn('orders', $addO);
        }

        // 3. store_wallet_logs
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'store_id'      => ['type' => 'INT'],
            'order_id'      => ['type' => 'INT', 'null' => true],
            'type'          => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'credit'],
            'amount'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'balance_after' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'note'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['store_id', 'id']);
        $this->forge->createTable('store_wallet_logs', true);

        // 4. withdrawals
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'auto_increment' => true],
            'store_id'       => ['type' => 'INT'],
            'user_id'        => ['type' => 'INT'],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'bank_name'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'account_number' => ['type' => 'VARCHAR', 'constraint' => 60],
            'account_holder' => ['type' => 'VARCHAR', 'constraint' => 120],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'admin_note'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'processed_by'   => ['type' => 'INT', 'null' => true],
            'processed_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['store_id', 'status']);
        $this->forge->createTable('withdrawals', true);

        // 5. Default commission settings
        $now = date('Y-m-d H:i:s');
        $defaults = [
            'platform_commission_type'  => 'percent',
            'platform_commission_value' => '3',
            'min_withdraw_amount'       => '20000',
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
        $this->forge->dropTable('withdrawals', true);
        $this->forge->dropTable('store_wallet_logs', true);
    }
}
