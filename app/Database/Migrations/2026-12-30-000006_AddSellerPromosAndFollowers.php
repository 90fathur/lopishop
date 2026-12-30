<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSellerPromosAndFollowers extends Migration
{
    public function up()
    {
        // 1. Add promo price fields to products
        $pFields = $this->db->getFieldNames('products');
        $addP = [];
        if (!in_array('promo_price', $pFields, true)) {
            $addP['promo_price'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true, 'after' => 'price'];
        }
        if (!in_array('promo_start', $pFields, true)) {
            $addP['promo_start'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'promo_price'];
        }
        if (!in_array('promo_end', $pFields, true)) {
            $addP['promo_end'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'promo_start'];
        }
        if (!empty($addP)) {
            $this->forge->addColumn('products', $addP);
        }

        // 2. Add store_id & free_shipping to vouchers (NULL = global admin voucher)
        $vFields = $this->db->getFieldNames('vouchers');
        $addV = [];
        if (!in_array('store_id', $vFields, true)) {
            $addV['store_id'] = ['type' => 'INT', 'null' => true, 'after' => 'id'];
        }
        if (!in_array('free_shipping', $vFields, true)) {
            $addV['free_shipping'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'discount_type'];
        }
        if (!empty($addV)) {
            $this->forge->addColumn('vouchers', $addV);
        }

        // 3. store_followers table
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'store_id'   => ['type' => 'INT'],
            'user_id'    => ['type' => 'INT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['store_id', 'user_id']);
        $this->forge->createTable('store_followers', true);

        // Seed demo seller promo prices & seller voucher so UI shines immediately
        $mamasa = $this->db->table('stores')->where('slug', 'roastery-kopi-mamasa')->get()->getRowArray();
        if ($mamasa) {
            $mid = (int)$mamasa['id'];
            if ($this->db->table('vouchers')->where('code', 'MAMASA15')->countAllResults() === 0) {
                $this->db->table('vouchers')->insert([
                    'store_id'       => $mid,
                    'code'           => 'MAMASA15',
                    'title'          => 'Diskon Toko 15% Kopi Mamasa',
                    'discount_type'  => 'percent',
                    'free_shipping'  => 0,
                    'discount_value' => 15,
                    'min_spend'      => 40000,
                    'max_discount'   => 20000,
                    'quota'          => 200,
                    'used_count'     => 0,
                    'valid_until'    => date('Y-m-d', strtotime('+6 months')),
                    'is_active'      => 1,
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $now = date('Y-m-d H:i:s');
        $end = date('Y-m-d H:i:s', strtotime('+30 days'));
        $promoSeeds = [
            'kopi-arabika-mamasa-250g'       => 52000,
            'sambal-ikan-roa-mandar-jar'     => 35000,
            'keripik-pisang-manis-mandar'    => 19000,
            'earphone-bluetooth-tws-pro'     => 119000,
        ];
        foreach ($promoSeeds as $slug => $pPrice) {
            $this->db->table('products')
                ->where('slug', $slug)
                ->where('promo_price', null)
                ->update([
                    'promo_price' => $pPrice,
                    'promo_start' => $now,
                    'promo_end'   => $end,
                ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('store_followers', true);
    }
}
