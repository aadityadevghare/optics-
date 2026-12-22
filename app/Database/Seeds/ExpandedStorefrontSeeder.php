<?php

/**
 * FILE: ExpandedStorefrontSeeder.php
 *
 * PURPOSE:
 * Idempotently enriches the Optical Stop storefront with 5 additional international
 * optical houses (10 brands total) and 12 curated eyewear & contact lens SKUs
 * (22 total live products) backed by photorealistic product photography.
 *
 * RESPONSIBILITIES:
 * 1. Insert 5 additional luxury eyewear houses into `brands` safely.
 * 2. Insert 12 distinct eyewear/contact SKUs with stock and realistic photos.
 * 3. Guarantee full, engaging homepage carousels & rich `/shop` filter results.
 *
 * CONNECTED MODEL:
 * ProductModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent expanded storefront catalog seeder.
 */
class ExpandedStorefrontSeeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Adds extra luxury brands and products only when their slug/SKU is absent.
     *
     * WHY IT IS REQUIRED:
     * Populates a commercial-grade catalog for storefront browsing without
     * breaking existing Phase 3 baseline unit tests.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $catRows = $this->db->table('categories')->get()->getResultArray();
        $catIds  = [];
        foreach ($catRows as $row) {
            $catIds[$row['slug']] = (int) $row['id'];
        }
        if ($catIds === []) {
            return;
        }

        // 5 Additional Luxury Eyewear Houses (10 Total Brands)
        $extraBrands = [
            ['name' => 'Lenskraft Atelier', 'slug' => 'lenskraft-atelier', 'country' => 'France', 'description' => 'Architectural Parisian cellulose acetate and sculpted geometric frames.'],
            ['name' => 'Persol Craft Heritage', 'slug' => 'persol-craft-heritage', 'country' => 'Italy', 'description' => 'Iconic keyhole-bridge silhouettes and anti-glare mineral polarized sun optics.'],
            ['name' => 'Titanium Zero Tokyo', 'slug' => 'titanium-zero-tokyo', 'country' => 'Japan', 'description' => 'Sub-10g weightless beta-titanium wires and ergonomic nose-pad craft.'],
            ['name' => 'Rove & Meridian', 'slug' => 'rove-meridian', 'country' => 'UK', 'description' => 'Translucent crystal champagne acetate and contemporary city optics.'],
            ['name' => 'ClearVue Clinical', 'slug' => 'clearvue-clinical', 'country' => 'Switzerland', 'description' => 'Hydrating monthly & daily lenses and flexible TR90 clinical eyewear.'],
        ];

        $brandRows = $this->db->table('brands')->get()->getResultArray();
        $brandIds  = [];
        foreach ($brandRows as $bRow) {
            $brandIds[$bRow['slug']] = (int) $bRow['id'];
        }

        foreach ($extraBrands as $brand) {
            if (! isset($brandIds[$brand['slug']])) {
                $brand['is_active']  = 1;
                $brand['created_at'] = $now;
                $brand['updated_at'] = $now;
                $this->db->table('brands')->insert($brand);
                $brandIds[$brand['slug']] = (int) $this->db->insertID();
            }
        }

        // 12 Additional Photorealistic Eyewear & Contact Lens SKUs
        $products = [
            [
                'category' => 'spectacles', 'brand' => 'rove-meridian',
                'sku' => 'OS-SP-1006', 'name' => 'Lumen Crystal Champagne Square', 'slug' => 'lumen-crystal-champagne-square',
                'short_description' => 'Translucent crystal-clear champagne square frame for effortless daily brilliance.',
                'description' => 'Milled from luminous crystal clear cellulose acetate with brushed silver temple core wires and cushioned spring hinges.',
                'frame_shape' => 'Rectangle', 'frame_material' => 'Acetate', 'frame_color' => 'Crystal Clear', 'frame_size' => 'Medium',
                'lens_width_mm' => 52, 'bridge_width_mm' => 17, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1220.00, 'mrp' => 2990.00, 'selling_price' => 2490.00, 'discount_percent' => 17,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 58,
                'stock' => 24, 'reorder_level' => 6, 'primary_img' => 'assets/images/featured-pedestals.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'titanium-zero-tokyo',
                'sku' => 'OS-SP-1007', 'name' => 'Sienna Rose Gold Wire Round', 'slug' => 'sienna-rose-gold-wire-round',
                'short_description' => 'Featherlight brushed rose-gold titanium round eyeglasses with floating nose pads.',
                'description' => 'Crafted in Sabae from corrosion-proof beta-titanium wire with gentle temple tension suited for all-day focus.',
                'frame_shape' => 'Round', 'frame_material' => 'Titanium', 'frame_color' => 'Rose Gold', 'frame_size' => 'Medium',
                'lens_width_mm' => 49, 'bridge_width_mm' => 19, 'temple_length_mm' => 140, 'rim_type' => 'Full-Rim',
                'gender' => 'women', 'age_group' => 'adults',
                'cost_price' => 1850.00, 'mrp' => 4490.00, 'selling_price' => 3690.00, 'discount_percent' => 18,
                'warranty_months' => 24, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 46,
                'stock' => 15, 'reorder_level' => 4, 'primary_img' => 'assets/images/products/round-tortoise-detail.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'lenskraft-atelier',
                'sku' => 'OS-SP-1008', 'name' => 'Verona Emerald Sculpted Cat-Eye', 'slug' => 'verona-emerald-sculpted-cat-eye',
                'short_description' => 'Deep emerald marbled acetate cat-eye frame with lifted outer brow geometry.',
                'description' => 'Parisian beveled upper rim lines catch ambient light while dark green botanical tortoise swirls warm every complexion.',
                'frame_shape' => 'Cat-Eye', 'frame_material' => 'Acetate', 'frame_color' => 'Emerald Tortoise', 'frame_size' => 'Medium',
                'lens_width_mm' => 51, 'bridge_width_mm' => 17, 'temple_length_mm' => 140, 'rim_type' => 'Full-Rim',
                'gender' => 'women', 'age_group' => 'adults',
                'cost_price' => 1480.00, 'mrp' => 3490.00, 'selling_price' => 2890.00, 'discount_percent' => 17,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 33,
                'stock' => 11, 'reorder_level' => 4, 'primary_img' => 'assets/images/products/cateye-crimson-detail.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'lenskraft-atelier',
                'sku' => 'OS-SP-1009', 'name' => 'Bastille Geometric Gold Rim', 'slug' => 'bastille-geometric-gold-rim',
                'short_description' => 'Champagne gold & espresso tortoiseshell architectural hexagonal frame.',
                'description' => 'Modern faceted metal chassis paired with tortoise acetate windsor inner rims for sharp editorial character.',
                'frame_shape' => 'Round', 'frame_material' => 'Stainless Steel', 'frame_color' => 'Champagne Gold', 'frame_size' => 'Medium',
                'lens_width_mm' => 50, 'bridge_width_mm' => 18, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1650.00, 'mrp' => 3990.00, 'selling_price' => 3290.00, 'discount_percent' => 18,
                'warranty_months' => 18, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 41,
                'stock' => 19, 'reorder_level' => 5, 'primary_img' => 'assets/images/hero-titanium-ribbon.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'titanium-zero-tokyo',
                'sku' => 'OS-SP-1010', 'name' => 'Osaka 9g Rimless Executive', 'slug' => 'osaka-9g-rimless-executive',
                'short_description' => 'Sub-10g weightless rimless optical bridge built for 10-hour screen clarity.',
                'description' => 'Precision compression-mounted Japanese titanium temples eliminate rim distraction and nose pressure.',
                'frame_shape' => 'Rimless', 'frame_material' => 'Titanium', 'frame_color' => 'Brushed Silver', 'frame_size' => 'Wide',
                'lens_width_mm' => 54, 'bridge_width_mm' => 18, 'temple_length_mm' => 145, 'rim_type' => 'Rimless',
                'gender' => 'men', 'age_group' => 'adults',
                'cost_price' => 2400.00, 'mrp' => 5490.00, 'selling_price' => 4590.00, 'discount_percent' => 16,
                'warranty_months' => 24, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 37,
                'stock' => 14, 'reorder_level' => 4, 'primary_img' => 'assets/images/products/rimless-titanium-front.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'rove-meridian',
                'sku' => 'OS-SP-1011', 'name' => 'Mayfair Matte Indigo Rectangle', 'slug' => 'mayfair-matte-indigo-rectangle',
                'short_description' => 'Everyday tailored rectangular frame in velvety matte midnight ink.',
                'description' => 'Clean work-to-weekend optical frame balanced for single-vision and progressive lenses.',
                'frame_shape' => 'Rectangle', 'frame_material' => 'Acetate', 'frame_color' => 'Matte Black', 'frame_size' => 'Medium',
                'lens_width_mm' => 53, 'bridge_width_mm' => 17, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'men', 'age_group' => 'adults',
                'cost_price' => 1050.00, 'mrp' => 2690.00, 'selling_price' => 2190.00, 'discount_percent' => 19,
                'warranty_months' => 12, 'is_featured' => 0, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 62,
                'stock' => 28, 'reorder_level' => 6, 'primary_img' => 'assets/images/products/rect-obsidian-front.jpg',
            ],
            [
                'category' => 'spectacles', 'brand' => 'clearvue-clinical',
                'sku' => 'OS-SP-1012', 'name' => 'Junior Cloud Flexible TR90', 'slug' => 'junior-cloud-flexible-tr90',
                'short_description' => 'Featherlight bend-safe polymer optical frame crafted for growing school wearers.',
                'description' => 'Non-slip matte temples and impact-resilient frame rims engineered specifically for pediatric fit.',
                'frame_shape' => 'Round', 'frame_material' => 'TR90', 'frame_color' => 'Cobalt Blue', 'frame_size' => 'Narrow',
                'lens_width_mm' => 46, 'bridge_width_mm' => 15, 'temple_length_mm' => 130, 'rim_type' => 'Full-Rim',
                'gender' => 'kids', 'age_group' => 'kids',
                'cost_price' => 700.00, 'mrp' => 1890.00, 'selling_price' => 1490.00, 'discount_percent' => 21,
                'warranty_months' => 12, 'is_featured' => 0, 'is_best_seller' => 0, 'is_new_arrival' => 1, 'units_sold' => 21,
                'stock' => 16, 'reorder_level' => 5, 'primary_img' => 'assets/images/products/kids-flex-front.jpg',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'persol-craft-heritage',
                'sku' => 'OS-SG-2004', 'name' => 'Amalfi Champagne Gold Sun Aviator', 'slug' => 'amalfi-champagne-gold-sun-aviator',
                'short_description' => 'Heritage double-bridge gold aviator with anti-glare UV400 green-amber lenses.',
                'description' => 'Refined sculpted brow-bar metal frame shielding coastal sunlight and sharp asphalt glare.',
                'frame_shape' => 'Aviator', 'frame_material' => 'Stainless Steel', 'frame_color' => 'Champagne Gold', 'frame_size' => 'Wide',
                'lens_width_mm' => 58, 'bridge_width_mm' => 14, 'temple_length_mm' => 145, 'rim_type' => 'Full-Rim',
                'gender' => 'men', 'age_group' => 'adults',
                'cost_price' => 1750.00, 'mrp' => 4290.00, 'selling_price' => 3490.00, 'discount_percent' => 19,
                'warranty_months' => 18, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 49,
                'stock' => 20, 'reorder_level' => 5, 'primary_img' => 'assets/images/products/sun-aviator-front.jpg',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'persol-craft-heritage',
                'sku' => 'OS-SG-2005', 'name' => 'Monte Carlo Polarized Wayfarer', 'slug' => 'monte-carlo-polarized-wayfarer',
                'short_description' => 'Rich dark tortoise-accented polarized wayfarers ready for prescription sun lenses.',
                'description' => 'Heavy 5-barrel hinges and contoured nasal rest built for bright outdoor weekends.',
                'frame_shape' => 'Wayfarer', 'frame_material' => 'Acetate', 'frame_color' => 'Matte Black', 'frame_size' => 'Medium',
                'lens_width_mm' => 54, 'bridge_width_mm' => 18, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1450.00, 'mrp' => 3690.00, 'selling_price' => 2990.00, 'discount_percent' => 19,
                'warranty_months' => 12, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 44,
                'stock' => 17, 'reorder_level' => 5, 'primary_img' => 'assets/images/products/sun-wayfarer-front.jpg',
            ],
            [
                'category' => 'sunglasses', 'brand' => 'lenskraft-atelier',
                'sku' => 'OS-SG-2006', 'name' => 'Soleil Oversized Sculpted Sun', 'slug' => 'soleil-oversized-sculpted-sun',
                'short_description' => 'Runway oversized dark plum gradient sunglasses crafted for statement coverage.',
                'description' => 'UV400 gradient tint gently transitions from deep twilight upper shade to clear lower sightlines.',
                'frame_shape' => 'Cat-Eye', 'frame_material' => 'Acetate', 'frame_color' => 'Charcoal Plum', 'frame_size' => 'Wide',
                'lens_width_mm' => 56, 'bridge_width_mm' => 17, 'temple_length_mm' => 142, 'rim_type' => 'Full-Rim',
                'gender' => 'women', 'age_group' => 'adults',
                'cost_price' => 1700.00, 'mrp' => 4190.00, 'selling_price' => 3390.00, 'discount_percent' => 19,
                'warranty_months' => 12, 'is_featured' => 0, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 29,
                'stock' => 13, 'reorder_level' => 4, 'primary_img' => 'assets/images/products/sun-oversized-front.jpg',
            ],
            [
                'category' => 'contact-lenses', 'brand' => 'clearvue-clinical',
                'sku' => 'OS-CL-3003', 'name' => 'ClearVue Hydroluxe Monthly (6 Pack)', 'slug' => 'clearvue-hydroluxe-monthly-6-pack',
                'short_description' => 'Swiss-formulated breathable monthly lenses locking moisture through long workdays.',
                'description' => 'High oxygen-transmissible silicone hydrogel polymers minimize dry-eye fatigue under air conditioning.',
                'frame_shape' => 'Contact Lens', 'frame_material' => 'Silicone Hydrogel', 'frame_color' => 'Clear Tint', 'frame_size' => 'Standard',
                'lens_width_mm' => 14, 'bridge_width_mm' => 8, 'temple_length_mm' => null, 'rim_type' => 'Contact Lens',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 960.00, 'mrp' => 1950.00, 'selling_price' => 1650.00, 'discount_percent' => 15,
                'warranty_months' => 0, 'is_featured' => 1, 'is_best_seller' => 1, 'is_new_arrival' => 0, 'units_sold' => 72,
                'stock' => 38, 'reorder_level' => 10, 'primary_img' => 'assets/images/products/cl-hydro-daily-front.jpg',
            ],
            [
                'category' => 'contact-lenses', 'brand' => 'clearvue-clinical',
                'sku' => 'OS-CL-3004', 'name' => 'ClearVue Oxygen Daily Toric (30 Pack)', 'slug' => 'clearvue-oxygen-daily-toric-30-pack',
                'short_description' => 'Astigmatism-stabilized daily disposable lenses with soothing saline blister pack.',
                'description' => 'Fresh sterile daily wear for crisp cylinder alignment with zero nightly cleaning hassle.',
                'frame_shape' => 'Contact Lens', 'frame_material' => 'Silicone Hydrogel', 'frame_color' => 'Visibility Blue', 'frame_size' => 'Standard',
                'lens_width_mm' => 14, 'bridge_width_mm' => 8, 'temple_length_mm' => null, 'rim_type' => 'Contact Lens',
                'gender' => 'unisex', 'age_group' => 'adults',
                'cost_price' => 1350.00, 'mrp' => 2690.00, 'selling_price' => 2290.00, 'discount_percent' => 15,
                'warranty_months' => 0, 'is_featured' => 0, 'is_best_seller' => 1, 'is_new_arrival' => 1, 'units_sold' => 35,
                'stock' => 25, 'reorder_level' => 8, 'primary_img' => 'assets/images/products/cl-toric-monthly-front.jpg',
            ],
        ];

        foreach ($products as $item) {
            $existing = $this->db->table('products')->where('sku', $item['sku'])->get()->getRowArray();
            if ($existing) {
                continue;
            }

            $this->db->table('products')->insert([
                'category_id'       => $catIds[$item['category']] ?? reset($catIds),
                'brand_id'          => $brandIds[$item['brand']] ?? reset($brandIds),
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
                'quantity_on_hand'  => $item['stock'],
                'reorder_level'     => $item['reorder_level'],
                'last_purchased_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
                'last_sold_at'      => date('Y-m-d H:i:s', strtotime('-1 days')),
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            $this->db->table('product_images')->insert([
                'product_id'  => $productId,
                'image_path'  => $item['primary_img'],
                'angle_label' => '0° Front Studio',
                'is_primary'  => 1,
                'sort_order'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }
}
