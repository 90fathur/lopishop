<?php

namespace App\Libraries\Shipping;

/**
 * Kontrak standar semua provider ekspedisi di LopiShop
 * (Kurir Maijek Instan, JNE, J&T, SiCepat, POS, dll.)
 */
interface CourierProviderInterface
{
    public function getCode(): string;

    /**
     * Kembalikan daftar opsi ongkir yang tersedia untuk rute ini.
     * Format tiap item:
     *  - code (e.g. 'maijek')
     *  - service (e.g. 'mai_send_motor')
     *  - name (e.g. 'Maijek Instan (Motor)')
     *  - category ('instant' | 'regular')
     *  - fee (float)
     *  - etd (string)
     */
    public function getRates(array $route): array;
}
