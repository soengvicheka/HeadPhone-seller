<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Sony WH-1000XM5',
                'brand' => 'Sony',
                'description' => 'Industry-leading noise cancellation with Auto NC Optimizer. Crystal clear hands-free calling with 4 beamforming microphones. Up to 30-hour battery life with quick charging.',
                'price' => 349.99,
                'image' => 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?w=500',
                'category' => 'Over-Ear',
                'stock' => 25,
                'features' => json_encode(['ANC', '30hr battery', 'Bluetooth 5.2', 'Multipoint', 'Speak-to-Chat', 'Hi-Res Audio']),
            ],
            [
                'name' => 'Apple AirPods Max',
                'brand' => 'Apple',
                'description' => 'Computational audio. Custom acoustic design. H1 chip. Active Noise Cancellation. Transparency mode. Spatial audio with dynamic head tracking.',
                'price' => 549.00,
                'image' => 'https://images.unsplash.com/photo-1625245488600-f03fef636a3c?w=500',
                'category' => 'Over-Ear',
                'stock' => 15,
                'features' => json_encode(['ANC', '20hr battery', 'Spatial Audio', 'H1 Chip', 'Transparency Mode', 'Computational Audio']),
            ],
            [
                'name' => 'Bose QuietComfort Ultra',
                'brand' => 'Bose',
                'description' => 'World-class noise cancellation. Immersive audio. CustomTune technology adapts to your ears. All-day comfort with plush ear cushions.',
                'price' => 429.00,
                'image' => 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?w=500',
                'category' => 'Over-Ear',
                'stock' => 20,
                'features' => json_encode(['ANC', '24hr battery', 'CustomTune', 'Immersive Audio', 'Aware Mode', 'Bluetooth 5.3']),
            ],
            [
                'name' => 'Sennheiser Momentum 4',
                'brand' => 'Sennheiser',
                'description' => 'Audiophile-inspired 42mm transducer systems. Adaptive noise cancellation. Up to 60-hour battery life. Crystal-clear calls with four digital beamforming microphones.',
                'price' => 379.95,
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500',
                'category' => 'Over-Ear',
                'stock' => 18,
                'features' => json_encode(['ANC', '60hr battery', 'Audiophile Sound', 'BT 5.2', 'Touch Control', 'App Support']),
            ],
            [
                'name' => 'Samsung Galaxy Buds2 Pro',
                'brand' => 'Samsung',
                'description' => '24-bit Hi-Fi sound. Active Noise Cancellation. 360 Audio. IPX7 water resistant. Comfortable, ergonomic design.',
                'price' => 229.99,
                'image' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=500',
                'category' => 'Earbuds',
                'stock' => 30,
                'features' => json_encode(['ANC', '5hr battery', '24-bit Hi-Fi', '360 Audio', 'IPX7', 'Wireless Charging']),
            ],
            [
                'name' => 'Jabra Elite 85t',
                'brand' => 'Jabra',
                'description' => 'Advanced ANC with dual chipset. 12mm speakers. 6-microphone technology. Semi-open design for all-day comfort.',
                'price' => 249.99,
                'image' => 'https://images.unsplash.com/photo-1598331668826-20cecc596b86?w=500',
                'category' => 'Earbuds',
                'stock' => 22,
                'features' => json_encode(['ANC', '5.5hr battery', '6-Mic', 'Wireless Charging', 'IPX4', 'Multipoint']),
            ],
            [
                'name' => 'Beats Studio Pro',
                'brand' => 'Beats',
                'description' => 'Custom acoustic platform. Lossless Audio via USB-C. Enhanced Apple compatibility. Up to 40 hours of battery life.',
                'price' => 349.99,
                'image' => 'https://images.unsplash.com/photo-1484704849700-f032a568e944?w=500',
                'category' => 'Over-Ear',
                'stock' => 16,
                'features' => json_encode(['ANC', '40hr battery', 'Lossless Audio', 'USB-C', 'Spatial Audio', 'Foldable']),
            ],
            [
                'name' => 'Audio-Technica ATH-M50x',
                'brand' => 'Audio-Technica',
                'description' => 'Critically acclaimed sonic precision. Professional-grade earpad and headband material. Detachable cables.',
                'price' => 149.00,
                'image' => 'https://images.unsplash.com/photo-1613040809024-b4ef7ba99bc3?w=500',
                'category' => 'Studio',
                'stock' => 35,
                'features' => json_encode(['Wired', '45mm drivers', 'Detachable Cable', 'Studio Monitor', 'Foldable', '1/8" plug']),
            ],
            [
                'name' => 'Beyerdynamic DT 770 Pro',
                'brand' => 'Beyerdynamic',
                'description' => '250 ohms impedance for studio use. Single-sided cable. Soft skin earpads. Made in Germany.',
                'price' => 159.00,
                'image' => 'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=500',
                'category' => 'Studio',
                'stock' => 20,
                'features' => json_encode(['Wired', '250 ohm', 'Studio Grade', 'Germany Made', 'Single Cable', 'Threaded 3.5mm']),
            ],
            [
                'name' => 'HyperX Cloud Alpha',
                'brand' => 'HyperX',
                'description' => 'Dual chamber drivers. Memory foam ear cushions. Detachable noise-cancelling microphone. Durable aluminum frame.',
                'price' => 99.99,
                'image' => 'https://images.unsplash.com/photo-1612287230202-1ff1d85d1bdf?w=500',
                'category' => 'Gaming',
                'stock' => 40,
                'features' => json_encode(['Wired', 'Dual Chamber', 'Detachable Mic', '7.1 Surround', 'PC/Console', 'Aluminum Frame']),
            ],
            [
                'name' => 'Razer BlackShark V2 Pro',
                'brand' => 'Razer',
                'description' => 'Razer TriForce Titanium 50mm drivers. HyperClear Supercardioid Mic. THX Spatial Audio. 70hr battery.',
                'price' => 159.99,
                'image' => 'https://images.unsplash.com/photo-1541140532154-b024d705b90a?w=500',
                'category' => 'Gaming',
                'stock' => 25,
                'features' => json_encode(['Wireless', 'THX Spatial', '70hr battery', 'Supercardioid Mic', 'Razer Synapse', 'Lightweight']),
            ],
            [
                'name' => 'SteelSeries Arctis Nova Pro',
                'brand' => 'SteelSeries',
                'description' => 'Nova Pro Acoustic System. Active Noise Cancellation. Multi-system Connect. OLED display on ear cup.',
                'price' => 349.99,
                'image' => 'https://images.unsplash.com/photo-1593152167544-085d3b9c4938?w=500',
                'category' => 'Gaming',
                'stock' => 12,
                'features' => json_encode(['Wireless', 'OLED Display', 'ANC', 'Multi-System', 'GameDAC', 'Swappable Battery']),
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
