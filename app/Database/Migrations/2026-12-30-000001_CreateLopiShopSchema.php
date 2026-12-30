<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLopiShopSchema extends Migration
{
    public function up()
    {
        // users
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'customer'],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users', true);

        // stores (multi-vendor)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'owner_user_id' => ['type' => 'INT', 'null' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 140],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 160],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'city'          => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Polewali Mandar'],
            'address'       => ['type' => 'TEXT', 'null' => true],
            'latitude'      => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'longitude'     => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'logo'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('owner_user_id');
        $this->forge->createTable('stores', true);

        // categories
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'icon'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'fa-box'],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('categories', true);

        // products
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'auto_increment' => true],
            'store_id'     => ['type' => 'INT'],
            'category_id'  => ['type' => 'INT', 'null' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'price'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'weight_grams' => ['type' => 'INT', 'default' => 500],
            'stock'        => ['type' => 'INT', 'default' => 0],
            'image'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sold_count'   => ['type' => 'INT', 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['store_id', 'is_active']);
        $this->forge->addKey('category_id');
        $this->forge->createTable('products', true);

        // orders
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'auto_increment' => true],
            'invoice_no'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'user_id'          => ['type' => 'INT', 'null' => true],
            'store_id'         => ['type' => 'INT'],
            'recipient_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'recipient_phone'  => ['type' => 'VARCHAR', 'constraint' => 30],
            'shipping_address' => ['type' => 'TEXT'],
            'shipping_city'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'shipping_lat'     => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'shipping_lng'     => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'courier_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'courier_service'  => ['type' => 'VARCHAR', 'constraint' => 60],
            'courier_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'shipping_fee'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'payment_method'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'cod'],
            'payment_status'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unpaid'],
            'order_status'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_no');
        $this->forge->addKey(['store_id', 'order_status']);
        $this->forge->createTable('orders', true);

        // order_items
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'auto_increment' => true],
            'order_id'     => ['type' => 'INT'],
            'product_id'   => ['type' => 'INT'],
            'product_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'price'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'qty'          => ['type' => 'INT', 'default' => 1],
            'weight_grams' => ['type' => 'INT', 'default' => 500],
            'subtotal'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->createTable('order_items', true);

        // shipments
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'auto_increment' => true],
            'order_id'           => ['type' => 'INT'],
            'provider'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'courier_service'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'tracking_code'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'external_ref'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'waiting_pickup'],
            'driver_name'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'driver_phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'driver_plate'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'driver_lat'         => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'driver_lng'         => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
            'proof_pickup_url'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'proof_delivery_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_event'         => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'last_payload'       => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addKey('tracking_code');
        $this->forge->createTable('shipments', true);

        // webhook_logs
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'auto_increment' => true],
            'provider'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'event'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'signature_valid' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'payload'         => ['type' => 'TEXT', 'null' => true],
            'response_note'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('webhook_logs', true);

        // settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('settings', true);
    }

    public function down()
    {
        foreach (['settings', 'webhook_logs', 'shipments', 'order_items', 'orders', 'products', 'categories', 'stores', 'users'] as $tbl) {
            $this->forge->dropTable($tbl, true);
        }
    }
}
