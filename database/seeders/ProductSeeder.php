<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            // Smartphones
            [
                'name' => 'Galaxy S22 Ultra',
                'description' => 'Smartphone premium con cámara de 108MP y S Pen incluido.',
                'price' => 1200.00,
                'original_price' => 1800.00,
                'category' => 'smartphones',
                'stock' => 15,
                'image_path' => null,
            ],
            [
                'name' => 'Galaxy M13 (4GB|64GB)',
                'description' => 'Smartphone económico con batería de larga duración.',
                'price' => 380.00,
                'original_price' => 450.00,
                'category' => 'smartphones',
                'stock' => 25,
                'image_path' => null,
            ],
            [
                'name' => 'Galaxy M33 (4GB|64GB)',
                'description' => 'Smartphone con pantalla AMOLED y triple cámara.',
                'price' => 620.00,
                'original_price' => 750.00,
                'category' => 'smartphones',
                'stock' => 12,
                'image_path' => null,
            ],
            [
                'name' => 'Galaxy M53 (4GB|64GB)',
                'description' => 'Smartphone con procesador octa-core y 5G.',
                'price' => 1160.00,
                'original_price' => 1400.00,
                'category' => 'smartphones',
                'stock' => 8,
                'image_path' => null,
            ],
            [
                'name' => 'Galaxy S22 Ultra Pro',
                'description' => 'Versión premium del S22 Ultra con más almacenamiento.',
                'price' => 2480.00,
                'original_price' => 3000.00,
                'category' => 'smartphones',
                'stock' => 5,
                'image_path' => null,
            ],
            // Auriculares
            [
                'name' => 'Sony WH-1000XM5',
                'description' => 'Auriculares inalámbricos con cancelación de ruido.',
                'price' => 400.00,
                'original_price' => 500.00,
                'category' => 'auriculares',
                'stock' => 20,
                'image_path' => null,
            ],
            [
                'name' => 'JBL Tune 750',
                'description' => 'Auriculares Bluetooth con batería de larga duración.',
                'price' => 200.00,
                'original_price' => 280.00,
                'category' => 'auriculares',
                'stock' => 30,
                'image_path' => null,
            ],
            [
                'name' => 'Apple AirPods Pro',
                'description' => 'Auriculares premium con sonido de calidad superior.',
                'price' => 550.00,
                'original_price' => 650.00,
                'category' => 'auriculares',
                'stock' => 18,
                'image_path' => null,
            ],
            [
                'name' => 'Beats Solo Pro',
                'description' => 'Auriculares con control de ruido adaptativo.',
                'price' => 450.00,
                'original_price' => 550.00,
                'category' => 'auriculares',
                'stock' => 10,
                'image_path' => null,
            ],
            // Teclados
            [
                'name' => 'Logitech MX Keys',
                'description' => 'Teclado inalámbrico de aluminio con retroiluminación.',
                'price' => 180.00,
                'original_price' => 220.00,
                'category' => 'teclados',
                'stock' => 22,
                'image_path' => null,
            ],
            [
                'name' => 'Corsair K95 RGB',
                'description' => 'Teclado mecánico gaming con switches cherry MX.',
                'price' => 320.00,
                'original_price' => 400.00,
                'category' => 'teclados',
                'stock' => 14,
                'image_path' => null,
            ],
            [
                'name' => 'Razer BlackWidow',
                'description' => 'Teclado gaming profesional con iluminación RGB.',
                'price' => 280.00,
                'original_price' => 350.00,
                'category' => 'teclados',
                'stock' => 16,
                'image_path' => null,
            ],
            [
                'name' => 'Apple Magic Keyboard',
                'description' => 'Teclado inalámbrico compacto para Mac.',
                'price' => 150.00,
                'original_price' => 180.00,
                'category' => 'teclados',
                'stock' => 28,
                'image_path' => null,
            ],
            // Periféricos (Ratones)
            [
                'name' => 'Logitech MX Master 3S',
                'description' => 'Ratón profesional inalámbrico de precisión.',
                'price' => 120.00,
                'original_price' => 150.00,
                'category' => 'perifericos',
                'stock' => 24,
                'image_path' => null,
            ],
            [
                'name' => 'Razer DeathAdder V3',
                'description' => 'Ratón gaming con sensor de 30,000 DPI.',
                'price' => 90.00,
                'original_price' => 120.00,
                'category' => 'perifericos',
                'stock' => 32,
                'image_path' => null,
            ],
            [
                'name' => 'SteelSeries Rival 600',
                'description' => 'Ratón gaming con sensor dual.',
                'price' => 110.00,
                'original_price' => 140.00,
                'category' => 'perifericos',
                'stock' => 19,
                'image_path' => null,
            ],
            [
                'name' => 'Apple Magic Mouse',
                'description' => 'Ratón inalámbrico multitáctil para Mac.',
                'price' => 100.00,
                'original_price' => 130.00,
                'category' => 'perifericos',
                'stock' => 26,
                'image_path' => null,
            ],
            // Laptops
            [
                'name' => 'MacBook Pro 16"',
                'description' => 'Laptop profesional con chip M2 Max.',
                'price' => 3500.00,
                'original_price' => 4200.00,
                'category' => 'laptops',
                'stock' => 7,
                'image_path' => null,
            ],
            [
                'name' => 'ASUS ROG Zephyrus G14',
                'description' => 'Laptop gaming ultraportátil con RTX 4090.',
                'price' => 2800.00,
                'original_price' => 3500.00,
                'category' => 'laptops',
                'stock' => 9,
                'image_path' => null,
            ],
            [
                'name' => 'Dell XPS 15',
                'description' => 'Laptop profesional con pantalla OLED.',
                'price' => 2200.00,
                'original_price' => 2700.00,
                'category' => 'laptops',
                'stock' => 11,
                'image_path' => null,
            ],
            [
                'name' => 'Lenovo ThinkPad X1 Carbon',
                'description' => 'Laptop empresarial con batería de larga duración.',
                'price' => 1800.00,
                'original_price' => 2200.00,
                'category' => 'laptops',
                'stock' => 13,
                'image_path' => null,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}