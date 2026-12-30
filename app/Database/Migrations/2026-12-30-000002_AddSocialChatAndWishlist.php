<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSocialChatAndWishlist extends Migration
{
    public function up()
    {
        // 1. Add Google OAuth fields to users
        $db = $this->db;
        $userFields = $db->getFieldNames('users');

        $addFields = [];
        if (!in_array('google_id', $userFields, true)) {
            $addFields['google_id'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'email',
            ];
        }
        if (!in_array('avatar_url', $userFields, true)) {
            $addFields['avatar_url'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'phone',
            ];
        }
        if (!in_array('auth_provider', $userFields, true)) {
            $addFields['auth_provider'] = [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'local',
                'after'      => 'role',
            ];
        }
        if (!empty($addFields)) {
            $this->forge->addColumn('users', $addFields);
        }

        // 2. conversations (Buyer <-> Store)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'auto_increment' => true],
            'user_id'         => ['type' => 'INT'],
            'store_id'        => ['type' => 'INT'],
            'product_id'      => ['type' => 'INT', 'null' => true],
            'last_message'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_message_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'store_id']);
        $this->forge->addKey(['store_id', 'last_message_at']);
        $this->forge->createTable('conversations', true);

        // 3. messages
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'auto_increment' => true],
            'conversation_id' => ['type' => 'INT'],
            'sender_id'       => ['type' => 'INT'],
            'sender_role'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'customer'],
            'body'            => ['type' => 'TEXT'],
            'is_read'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['conversation_id', 'id']);
        $this->forge->createTable('messages', true);

        // 4. wishlists
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'user_id'    => ['type' => 'INT'],
            'product_id' => ['type' => 'INT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'product_id']);
        $this->forge->createTable('wishlists', true);

        // 5. product_reviews
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'product_id' => ['type' => 'INT'],
            'user_id'    => ['type' => 'INT'],
            'rating'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'comment'    => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'created_at']);
        $this->forge->createTable('product_reviews', true);
    }

    public function down()
    {
        $this->forge->dropTable('product_reviews', true);
        $this->forge->dropTable('wishlists', true);
        $this->forge->dropTable('messages', true);
        $this->forge->dropTable('conversations', true);
    }
}
