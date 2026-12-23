<?php

namespace Database\Seeders;

use App\Models\ShopSetting;
use Illuminate\Database\Seeder;

class ShopSettingSeeder extends Seeder
{
    public function run(): void
    {
        ShopSetting::updateOrCreate(['id' => 1], [
            'shop_name' => 'Sri Murugan PVC & Hardware',
            'gstin' => '33AAAAA0000A1Z5',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'address' => '124, Avinashi Road, Peelamedu, Coimbatore - 641004, Tamil Nadu',
            'phone' => '+91 98422 00000',
            'bank_name' => 'State Bank of India',
            'account_no' => '30000000000',
            'ifsc_code' => 'SBIN0000001',
            'upi_id' => 'srimuruganpvc@sbi',
            'eway_inter_state_limit' => 50000.00,
            'eway_intra_state_limit' => 100000.00,
            'eway_intra_use_50k' => false,
            'default_retail_format' => 'thermal_80mm',
            'default_wholesale_format' => 'a4',
            'label_format' => 'thermal_50x25',
            'auto_print_on_save' => true,
        ]);
    }
}