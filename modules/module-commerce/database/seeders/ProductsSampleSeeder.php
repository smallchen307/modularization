<?php

namespace Modules\Commerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\ProductVariant;

class ProductsSampleSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => '經典棉質 T-shirt',
                'slug' => 'classic-tee',
                'description' => '100% 純棉，親膚透氣，四季皆宜。',
                'variants' => [
                    ['sku' => 'TEE-BLK-M', 'name' => '黑色 / M', 'price' => 590, 'stock' => 50],
                    ['sku' => 'TEE-BLK-L', 'name' => '黑色 / L', 'price' => 590, 'stock' => 40],
                ],
            ],
            [
                'name' => '帆布托特包',
                'slug' => 'canvas-tote',
                'description' => '耐磨帆布材質，容量大，日常必備。',
                'variants' => [
                    ['sku' => 'TOTE-NAT', 'name' => '原色',   'price' => 890,  'stock' => 30],
                    ['sku' => 'TOTE-NVY', 'name' => '海軍藍', 'price' => 890,  'stock' => 25],
                ],
            ],
        ];

        foreach ($products as $i => $p) {
            // Product 有 SoftDeletes — withTrashed 避免重跑 UNIQUE slug 撞。
            $product = Product::withTrashed()->where('slug', $p['slug'])->first();
            if ($product) {
                if ($product->trashed()) {
                    $product->restore();
                }
            } else {
                $product = Product::create([
                    'slug' => $p['slug'],
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'is_active' => true,
                    'sort' => $i + 1,
                ]);
            }
            foreach ($p['variants'] as $j => $v) {
                ProductVariant::firstOrCreate(
                    ['sku' => $v['sku']],
                    [
                        'product_id' => $product->id,
                        'name'       => $v['name'],
                        'price'      => $v['price'],
                        'stock'      => $v['stock'],
                        'is_active'  => true,
                        'sort'       => $j + 1,
                    ],
                );
            }
        }
    }
}
