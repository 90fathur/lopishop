<?php

namespace App\Controllers;

class Legal extends BaseController
{
    public function privacy(): string
    {
        $cart = session()->get('lopi_cart') ?? [];
        return view('legal/privacy', [
            'title'     => 'Kebijakan Privasi | LopiShop',
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }

    public function terms(): string
    {
        $cart = session()->get('lopi_cart') ?? [];
        return view('legal/terms', [
            'title'     => 'Syarat & Ketentuan | LopiShop',
            'cartCount' => array_sum(array_column($cart, 'qty')),
        ]);
    }
}
