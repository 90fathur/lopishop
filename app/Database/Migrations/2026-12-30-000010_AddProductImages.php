<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductImages extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'product_id' => ['type' => 'INT'],
            'image_url'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'sort_order']);
        $this->forge->createTable('product_images', true);

        // Backfill existing products.image into product_images so nothing is lost
        $products = $this->db->table('products')
            ->select('id, image')
            ->where('image IS NOT NULL', null, false)
            ->where('image !=', '')
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        foreach ($products as $p) {
            $exists = $this->db->table('product_images')
                ->where('product_id', (int)$p['id'])
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('product_images')->insert([
                    'product_id' => (int)$p['id'],
                    'image_url'  => (string)$p['image'],
                    'sort_order' => 0,
                    'is_primary' => 1,
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('product_images', true);
    }
}
