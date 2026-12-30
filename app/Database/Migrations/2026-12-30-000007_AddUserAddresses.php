<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserAddresses extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'auto_increment' => true],
            'user_id'         => ['type' => 'INT'],
            'label'           => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Rumah'],
            'recipient_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'recipient_phone' => ['type' => 'VARCHAR', 'constraint' => 30],
            'shipping_city'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'shipping_address'=> ['type' => 'TEXT'],
            'shipping_lat'    => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'shipping_lng'    => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'is_default'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_default']);
        $this->forge->createTable('user_addresses', true);
    }

    public function down()
    {
        $this->forge->dropTable('user_addresses', true);
    }
}
