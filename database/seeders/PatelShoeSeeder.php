<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PatelShoeSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@patelshoeline.com'],
            [
                'name' => 'Patel Admin',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '9999999999',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'shop@patelshoeline.com'],
            [
                'name' => 'Ramesh Patel',
                'password' => 'password',
                'role' => 'customer',
                'user_type' => 'shop',
                'phone' => '9876543210',
                'shop_name' => 'Patel Demo Footwear',
                'city' => 'Agra',
                'state' => 'Uttar Pradesh',
                'address' => '12 Sadar Market, Agra',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'sales@patelshoeline.com'],
            [
                'name' => 'Sales Executive',
                'password' => 'password',
                'role' => 'sales_executive',
                'user_type' => 'individual',
                'phone' => '9123456780',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'subadmin@patelshoeline.com'],
            [
                'name' => 'Sub Admin',
                'password' => 'password',
                'role' => 'sub_admin',
                'user_type' => 'individual',
                'phone' => '9123456781',
                'is_active' => true,
            ]
        );

        $defs = [
            ['Men', 'men'],
            ['Women', 'women'],
            ['Boys', 'boys'],
            ['Girls', 'girls'],
            ['Kids', 'kids'],
            ['Infants', 'infants'],
            ['Unisex', 'unisex'],
            ['Sports', 'sports'],
            ['Formal', 'formal'],
            ['Casual', 'casual'],
            ['Ethnic', 'ethnic'],
            ['Safety & Industrial', 'safety'],
            ['Outdoor & Adventure', 'outdoor'],
            ['Comfort & Orthopedic', 'comfort'],
        ];

        foreach ($defs as $i => [$name, $type]) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'type' => $type,
                    'description' => $name.' footwear for Patel Shoe Line',
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );

            Product::updateOrCreate(
                ['sku' => 'PSL-'.strtoupper($type).'-01'],
                [
                    'category_id' => $category->id,
                    'name' => 'Patel '.$name.' Classic',
                    'slug' => 'patel-'.Str::slug($name).'-classic',
                    'description' => 'Premium '.$name.' footwear by Patel Shoe Line.',
                    'brand' => 'Patel Shoe Line',
                    'gender' => in_array($type, ['sports','formal','casual','ethnic','safety','outdoor','comfort'], true) ? 'unisex' : $type,
                    'style' => in_array($type, ['sports','formal','casual','ethnic','safety','outdoor','comfort'], true) ? $type : 'casual',
                    'price' => 999 + ($i * 50),
                    'sale_price' => null,
                    'stock' => 25 + $i,
                    'is_featured' => $i < 4,
                    'is_active' => true,
                ]
            );
        }
    }
}
