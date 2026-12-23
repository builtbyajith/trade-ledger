<?php

namespace Database\Seeders;

use App\Models\IndianState;
use Illuminate\Database\Seeder;

class IndianStateSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['code' => '01', 'name' => 'Jammu and Kashmir', 'is_union_territory' => true],
            ['code' => '02', 'name' => 'Himachal Pradesh', 'is_union_territory' => false],
            ['code' => '03', 'name' => 'Punjab', 'is_union_territory' => false],
            ['code' => '04', 'name' => 'Chandigarh', 'is_union_territory' => true],
            ['code' => '05', 'name' => 'Uttarakhand', 'is_union_territory' => false],
            ['code' => '06', 'name' => 'Haryana', 'is_union_territory' => false],
            ['code' => '07', 'name' => 'Delhi', 'is_union_territory' => true],
            ['code' => '08', 'name' => 'Rajasthan', 'is_union_territory' => false],
            ['code' => '09', 'name' => 'Uttar Pradesh', 'is_union_territory' => false],
            ['code' => '10', 'name' => 'Bihar', 'is_union_territory' => false],
            ['code' => '11', 'name' => 'Sikkim', 'is_union_territory' => false],
            ['code' => '12', 'name' => 'Arunachal Pradesh', 'is_union_territory' => false],
            ['code' => '13', 'name' => 'Nagaland', 'is_union_territory' => false],
            ['code' => '14', 'name' => 'Manipur', 'is_union_territory' => false],
            ['code' => '15', 'name' => 'Mizoram', 'is_union_territory' => false],
            ['code' => '16', 'name' => 'Tripura', 'is_union_territory' => false],
            ['code' => '17', 'name' => 'Meghalaya', 'is_union_territory' => false],
            ['code' => '18', 'name' => 'Assam', 'is_union_territory' => false],
            ['code' => '19', 'name' => 'West Bengal', 'is_union_territory' => false],
            ['code' => '20', 'name' => 'Jharkhand', 'is_union_territory' => false],
            ['code' => '21', 'name' => 'Odisha', 'is_union_territory' => false],
            ['code' => '22', 'name' => 'Chhattisgarh', 'is_union_territory' => false],
            ['code' => '23', 'name' => 'Madhya Pradesh', 'is_union_territory' => false],
            ['code' => '24', 'name' => 'Gujarat', 'is_union_territory' => false],
            ['code' => '26', 'name' => 'Dadra and Nagar Haveli and Daman and Diu', 'is_union_territory' => true],
            ['code' => '27', 'name' => 'Maharashtra', 'is_union_territory' => false],
            ['code' => '29', 'name' => 'Karnataka', 'is_union_territory' => false],
            ['code' => '30', 'name' => 'Goa', 'is_union_territory' => false],
            ['code' => '31', 'name' => 'Lakshadweep', 'is_union_territory' => true],
            ['code' => '32', 'name' => 'Kerala', 'is_union_territory' => false],
            ['code' => '33', 'name' => 'Tamil Nadu', 'is_union_territory' => false],
            ['code' => '34', 'name' => 'Puducherry', 'is_union_territory' => true],
            ['code' => '35', 'name' => 'Andaman and Nicobar Islands', 'is_union_territory' => true],
            ['code' => '36', 'name' => 'Telangana', 'is_union_territory' => false],
            ['code' => '37', 'name' => 'Andhra Pradesh', 'is_union_territory' => false],
            ['code' => '38', 'name' => 'Ladakh', 'is_union_territory' => true],
        ];

        foreach ($states as $state) {
            IndianState::updateOrCreate(['code' => $state['code']], $state);
        }
    }
}