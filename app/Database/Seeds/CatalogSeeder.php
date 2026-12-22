<?php

/**
 * FILE: CatalogSeeder.php
 *
 * PURPOSE:
 * Idempotently populates optical categories, brands, sample eyewear & contact
 * lens products, multi-angle images, and live stock counts for Optical Stop.
 *
 * RESPONSIBILITIES:
 * 1. Seed Spectacles, Sunglasses, and Contact Lenses categories.
 * 2. Seed optical eyewear brands.
 * 3. Seed realistic optical products with dimensions, materials, prices,
 *    multi-angle local SVG assets, and varied stock levels (In Stock, Low Stock, Out of Stock).
 *
 * CONNECTED MODEL:
 * CategoryModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 3 catalog seeder.
 */
class CatalogSeeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Inserts categories, brands, products, images, and stock rows safely.
     *
     * WHY IT IS REQUIRED:
     * Provides realistic optical products for Phase 3 browsing, filtering, and testing.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Categories
        $categories = [
            ['name' => 'Spectacles', 'slug' => 'spectacles', 'description' => 'Precision optical frames for single-vision, progressive, and blue-light lenses.', 'display_order' => 1],
            ['name' => 'Sunglasses', 'slug' => 'sunglasses', 'description' => 'UV400 and polarized sun protection frames ready for power or plano tint.', 'display_order' => 2],
            ['name' => 'Contact Lenses', 'slug' => 'contact-lenses', 'description' => 'Breathable silicone hydrogel daily, monthly, and astigmatism lenses.', 'display_order' => 3],
        ];

        $catIds = [];
        foreach ($categories as $cat) {
            $row = $this->db->table('categories')->where('slug', $cat['slug'])->get()->getRowArray();
            if ($row) {
                $catIds[$cat['slug']] = (int) $row['id'];
            } else {
                $cat['is_active']  = 1;
                $cat['created_at'] = $now;
                $cat['updated_at'] = $now;
                $this->db->table('categories')->insert($cat);
                $catIds[$cat['slug']] = (int) $this->db->insertID();
            }
        }

        // 2. Brands
        $brands = [
            ['name' => 'Vincent Chase', 'slug' => 'vincent-chase', 'country' => 'India', 'description' => 'Contemporary everyday acetate and stainless steel eyewear.'],
            ['name' => 'John Jacobs', 'slug' => 'john-jacobs', 'country' => 'Italy', 'description' => 'Hand-finished Italian acetate and Japanese titanium frames.'],
            ['name' => 'AirFlex Optics', 'slug' => 'airflex-optics', 'country' => 'Japan', 'description' => 'Featherweight TR90 and beta-titanium frames for all-day comfort.'],
            ['name' => 'Solis Polar', 'slug' => 'solis-polar', 'country' => 'USA', 'description' => 'High-contrast polarized sunglasses built for driving and glare protection.'],
            ['name' => 'AquaSight', 'slug' => 'aquasight', 'country' => 'Germany', 'description' => 'High-oxygen silicone hydrogel contact lenses.'],
        ];

        $brandIds = [];
        foreach ($brands as $brand) {
            $row = $this->db->table('brands')->where('slug', $brand['slug'])->get()->getRowArray();
            if ($row) {
                $brandIds[$brand['slug']] = (int) $row['id'];
            } else {
                $brand['is_active']  = 1;
                $brand['created_at'] = $now;
                $brand['updated_at'] = $now;
                $this->db->table('brands')->insert($brand);
                $brandIds[$brand['slug']] = (int) $this->db->insertID();
            }
        }

        // 3. Products
        $products = [
            [
                'category' => 'spectacles', 'brand' => 'john-jacobs',
                'sku' => 'OS-SP-1001', 'name' => 'Obsidian Rectangle Acetate Frame', 'slug' => 'obsidian-rectangle-acetate-frame',
                'short_description' => 'Hand-polished matte black Italian acetate rectangle frame with spring hinges.',
                'description' => 'Designed for crisp office and everyday clarity, the Obsidian Rectangle pairs high-density cellulose acetate with stainless steel core wires and balanced nose pads.',
                'frame_shape' => 'Rectangle', 'frame_material' => 'Acetate', 'frame_color' => 'Matte Black', 'frame_size' => 'Medium',
                'lens_width_mm' => 52, 'bridge_width_mm' => 18, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'men', 'age_group' => 'adults',
                'cost_price' => 1450.00, 'mrp' => 3490.00, 'selling_price' => 2790.00, 'discount_percent' => 20,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 42,
                'stock' => 18, 'reorder_level' => 5, 'img_prefix' => 'rect-obsidian',
            ],
            [
                'category' => 'spectacles', 'brand' => 'vincent-chase',
                'sku' => 'OS-SP-1002', 'name' => 'Heritage Tortoise Round Eyeglasses', 'slug' => 'heritage-tortoise-round-eyeglasses',
                'short_description' => 'Warm tortoise keyhole-bridge round frame suited for oval and square faces.',
                'description' => 'A timeless intellectual silhouette crafted from lightweight plant-based acetate with anti-corrosive rivets and comfortable temple tips.',
                'frame_shape' => 'Round', 'frame_material' => 'Acetate', 'frame_color' => 'Tortoise Brown', 'frame_size' => 'Medium',
                'lens_width_mm' => 49, 'bridge_width_mm' => 20, 'temple_length_mm' => 140, 'rim_type' => 'Full-Rim',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 980.00, 'mrp' => 2490.00, 'selling_price' => 1990.00, 'discount_percent' => 20,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 38,
                'stock' => 14, 'reorder_level' => 5, 'img_prefix' => 'round-tortoise',
            ],
            [
                'category' => 'spectacles', 'brand' => 'vincent-chase',
                'sku' => 'OS-SP-1003', 'name' => 'Velvet Crimson Cat-Eye Frame', 'slug' => 'velvet-crimson-cat-eye-frame',
                'short_description' => 'Uplifted sculpted cat-eye eyeglasses crafted for expressive everyday styling.',
                'description' => 'Flattering brow-line geometry balanced with ultra-slim temples and hypoallergenic nose bridge support.',
                'frame_shape' => 'Cat-Eye', 'frame_material' => 'Acetate', 'frame_color' => 'Crimson Burgundy', 'frame_size' => 'Medium',
                'lens_width_mm' => 51, 'bridge_width_mm' => 17, 'temple_length_mm' => 138, 'rim_type' => 'Full-Rim',
                'gender' => 'women', 'age_group' => 'adults',
                'cost_price' => 1100.00, 'mrp' => 2790.00, 'selling_price' => 2290.00, 'discount_percent' => 18,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 19,
                'stock' => 4, 'reorder_level' => 5, 'img_prefix' => 'cateye-crimson',
            ],
            [
                'category' => 'spectacles', 'brand' => 'airflex-optics',
                'sku' => 'OS-SP-1004', 'name' => 'AeroPure Titanium Rimless Frame', 'slug' => 'aeropure-titanium-rimless-frame',
                'short_description' => 'Ultra-light 11g Japanese beta-titanium rimless optical frame.',
                'description' => 'Engineered for executives and long-hour screen wearers seeking virtually weightless comfort with adjustable silicone nose pads.',
                'frame_shape' => 'Rimless', 'frame_material' => 'Titanium', 'frame_color' => 'Gunmetal Silver', 'frame_size' => 'Wide',
                'lens_width_mm' => 54, 'bridge_width_mm' => 18, 'temple_length_mm' => 145, 'rim_type' => 'Rimless',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 2200.00, 'mrp' => 4990.00, 'selling_price' => 4190.00, 'discount_percent' => 16,
                'warranty_months' => 24, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 27,
                'stock' => 9, 'reorder_level' => 4, 'img_prefix' => 'rimless-titanium',
            ],
            [
                'category' => 'spectacles', 'brand' => 'airflex-optics',
                'sku' => 'OS-SP-1005', 'name' => 'Junior Flex TR90 Active Frame', 'slug' => 'junior-flex-tr90-active-frame',
                'short_description' => 'Bend-resistant Swiss TR90 kids optical frame in cobalt blue.',
                'description' => 'Flexible memory-polymer frame built to survive school, playground, and study sessions safely with soft temple grips.',
                'frame_shape' => 'Round', 'frame_material' => 'TR90', 'frame_color' => 'Cobalt Blue', 'frame_size' => 'Narrow',
                'lens_width_mm' => 45, 'bridge_width_mm' => 16, 'temple_length_mm' => 128, 'rim_type' => 'Full-Rim',
                'gender' => 'kids', 'age_group' => 'kids',
                'cost_price' => 650.00, 'mrp' => 1690.00, 'selling_price' => 1390.00, 'discount_percent' => 18,
                'warranty_months' => 12, 'is_featured' => 0, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 15,
                'stock' => 12, 'reorder_level' => 5, 'img_prefix' => 'kids-flex',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'solis-polar',
                'sku' => 'OS-SG-2001', 'name' => 'Highway Gold Polarized Aviator', 'slug' => 'highway-gold-polarized-aviator',
                'short_description' => 'TAC polarized UV400 teardrop aviator for glare-free daytime driving.',
                'description' => 'Eliminates harsh road and water reflections with multi-layer polarized TAC lenses inside a slim gold stainless-steel chassis.',
                'frame_shape' => 'Aviator', 'frame_material' => 'Stainless Steel', 'frame_color' => 'Brushed Gold', 'frame_size' => 'Wide',
                'lens_width_mm' => 58, 'bridge_width_mm' => 14, 'temple_length_mm' => 145, 'rim_type' => 'Full-Rim',
                'gender' => 'men', 'age_group' => 'adults',
                'cost_price' => 1350.00, 'mrp' => 3290.00, 'selling_price' => 2590.00, 'discount_percent' => 21,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 51,
                'stock' => 22, 'reorder_level' => 6, 'img_prefix' => 'sun-aviator',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'solis-polar',
                'sku' => 'OS-SG-2002', 'name' => 'Coastal Slate Polarized Wayfarer', 'slug' => 'coastal-slate-polarized-wayfarer',
                'short_description' => 'Classic square wayfarer sunglasses with emerald-tint UV400 protection.',
                'description' => 'Versatile polarized sun frame compatible with prescription sun lenses, featuring sturdy 5-barrel hinges.',
                'frame_shape' => 'Wayfarer', 'frame_material' => 'TR90', 'frame_color' => 'Matte Black', 'frame_size' => 'Medium',
                'lens_width_mm' => 54, 'bridge_width_mm' => 18, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1100.00, 'mrp' => 2690.00, 'selling_price' => 2190.00, 'discount_percent' => 19,
                'warranty_months' => 12, 'is_featured' => 0, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 31,
                'stock' => 0, 'reorder_level' => 5, 'img_prefix' => 'sun-wayfarer',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'john-jacobs',
                'sku' => 'OS-SG-2003', 'name' => 'Riviera Oversized Cat-Eye Sun', 'slug' => 'riviera-oversized-cat-eye-sun',
                'short_description' => 'Gradient plum UV400 lenses framed in sculpted charcoal acetate.',
                'description' => 'Wide-coverage UV400 fashion sunglasses designed for full periorbital sun shielding and refined resort elegance.',
                'frame_shape' => 'Cat-Eye', 'frame_material' => 'Acetate', 'frame_color' => 'Charcoal Plum', 'frame_size' => 'Wide',
                'lens_width_mm' => 55, 'bridge_width_mm' => 17, 'temple_length_mm' => 140, 'rim_type' => 'Full-Rim',
                'gender' => 'women', 'age_group' => 'adults',
                'cost_price' => 1600.00, 'mrp' => 3790.00, 'selling_price' => 2990.00, 'discount_percent' => 21,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 14,
                'stock' => 7, 'reorder_level' => 4, 'img_prefix' => 'sun-oversized',
            ],
            [
                'category' => 'contact-lenses', 'brand' => 'aquasight',
                'sku' => 'OS-CL-3001', 'name' => 'HydroClear Daily Disposable (30 Pack)', 'slug' => 'hydroclear-daily-disposable-30-pack',
                'short_description' => 'High-moisture daily silicone hydrogel lenses with UV blocking.',
                'description' => 'Breathable 58% water-content daily disposable contact lenses offering fresh sterile comfort from morning to night.',
                'frame_shape' => 'Contact Lens', 'frame_material' => 'Silicone Hydrogel', 'frame_color' => 'Clear Tint', 'frame_size' => 'Standard',
                'lens_width_mm' => 14, 'bridge_width_mm' => 8, 'temple_length_mm' => null, 'rim_type' => 'Contact Lens',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 780.00, 'mrp' => 1450.00, 'selling_price' => 1250.00, 'discount_percent' => 14,
                'warranty_months' => 0, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 64,
                'stock' => 30, 'reorder_level' => 10, 'img_prefix' => 'cl-hydro-daily',
            ],
            [
                'category' => 'contact-lenses', 'brand' => 'aquasight',
                'sku' => 'OS-CL-3002', 'name' => 'AquaToric Monthly Astigmatism (6 Pack)', 'slug' => 'aquatoric-monthly-astigmatism-6-pack',
                'short_description' => 'Axis-stabilized monthly toric lenses for crisp astigmatism correction.',
                'description' => 'Precision prism-ballast geometry keeps cylinder orientation stable through rapid eye movement and screen focus.',
                'frame_shape' => 'Contact Lens', 'frame_material' => 'Silicone Hydrogel', 'frame_color' => 'Visibility Blue', 'frame_size' => 'Standard',
                'lens_width_mm' => 14, 'bridge_width_mm' => 9, 'temple_length_mm' => null, 'rim_type' => 'Contact Lens',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1150.00, 'mrp' => 2100.00, 'selling_price' => 1850.00, 'discount_percent' => 12,
                'warranty_months' => 0, 'is_featured' => 0, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 18,
                'stock' => 3, 'reorder_level' => 5, 'img_prefix' => 'cl-toric-monthly',
            ],
        ];

        foreach ($products as $item) {
            $imgPrefix = $item['img_prefix'];
            $angles    = $item['category'] === 'contact-lenses'
                ? [
                    ['file' => $imgPrefix . '-front.jpg', 'label' => 'Studio Pack View', 'primary' => 1, 'order' => 1],
                    ['file' => $imgPrefix . '-side.svg', 'label' => 'Lens Profile Blueprint', 'primary' => 0, 'order' => 2],
                ]
                : [
                    ['file' => $imgPrefix . '-front.jpg', 'label' => '0° Front Studio', 'primary' => 1, 'order' => 1],
                    ['file' => $imgPrefix . '-detail.jpg', 'label' => 'Bridge & Hinge Macro', 'primary' => 0, 'order' => 2],
                    ['file' => $imgPrefix . '-3q.svg', 'label' => '45° Fit Blueprint', 'primary' => 0, 'order' => 3],
                    ['file' => $imgPrefix . '-side.svg', 'label' => '90° Temple Blueprint', 'primary' => 0, 'order' => 4],
                ];

            $existing = $this->db->table('products')->where('sku', $item['sku'])->get()->getRowArray();
            if ($existing) {
                $existingId = (int) $existing['id'];
                $hasLegacy  = $this->db->table('product_images')
                    ->where('product_id', $existingId)
                    ->like('image_path', '-front.svg', 'before')
                    ->countAllResults();

                if ($hasLegacy > 0) {
                    $this->db->table('product_images')->where('product_id', $existingId)->delete();
                    foreach ($angles as $angle) {
                        $this->db->table('product_images')->insert([
                            'product_id'  => $existingId,
                            'image_path'  => 'assets/images/products/' . $angle['file'],
                            'angle_label' => $angle['label'],
                            'is_primary'  => $angle['primary'],
                            'sort_order'  => $angle['order'],
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                    }
                }

                continue;
            }

            $stockQty     = $item['stock'];
            $reorderLevel = $item['reorder_level'];

            $this->db->table('products')->insert([
                'category_id'       => $catIds[$item['category']],
                'brand_id'          => $brandIds[$item['brand']],
                'sku'               => $item['sku'],
                'name'              => $item['name'],
                'slug'              => $item['slug'],
                'short_description' => $item['short_description'],
                'description'       => $item['description'],
                'frame_shape'       => $item['frame_shape'],
                'frame_material'    => $item['frame_material'],
                'frame_color'       => $item['frame_color'],
                'frame_size'        => $item['frame_size'],
                'lens_width_mm'     => $item['lens_width_mm'],
                'bridge_width_mm'   => $item['bridge_width_mm'],
                'temple_length_mm'  => $item['temple_length_mm'],
                'rim_type'          => $item['rim_type'],
                'gender'            => $item['gender'],
                'age_group'         => $item['age_group'],
                'cost_price'        => $item['cost_price'],
                'mrp'               => $item['mrp'],
                'selling_price'     => $item['selling_price'],
                'discount_percent'  => $item['discount_percent'],
                'warranty_months'   => $item['warranty_months'],
                'is_featured'       => $item['is_featured'],
                'is_best_seller'    => $item['is_best_seller'],
                'is_new_arrival'    => $item['is_new_arrival'],
                'is_active'         => 1,
                'units_sold'        => $item['units_sold'],
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $productId = (int) $this->db->insertID();

            $this->db->table('product_stock')->insert([
                'product_id'        => $productId,
                'quantity_on_hand'  => $stockQty,
                'reorder_level'     => $reorderLevel,
                'last_purchased_at' => date('Y-m-d H:i:s', strtotime('-18 days')),
                'last_sold_at'      => $item['units_sold'] > 0 ? date('Y-m-d H:i:s', strtotime('-2 days')) : null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            foreach ($angles as $angle) {
                $this->db->table('product_images')->insert([
                    'product_id'  => $productId,
                    'image_path'  => 'assets/images/products/' . $angle['file'],
                    'angle_label' => $angle['label'],
                    'is_primary'  => $angle['primary'],
                    'sort_order'  => $angle['order'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}
