<?php
// Script para asignar imágenes a cada producto
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Product;
use Illuminate\Support\Facades\DB;

// Lista de imágenes disponibles
$images = [
    'fono1.png',
    'f1.png',
    'f2.png',
    'f3.png',
    'f4.png',
    'reloj1.png',
    'reloj2.png',
    'teclaazul.png',
    't1.png',
    'C1.png',
    'C2.png',
    'C3.png',
    'C4.png',
    'l1.png',
    '1160.png',
    'clean.jpg',
    'clean2.jpg',
    'clean3.jpg',
    'i.png',
    'o.png',
    'r.png',
    's.png',
    'sa.png'
];

// Obtener todos los productos ordenados por ID
$products = Product::orderBy('id')->get();
$imageIndex = 0;

foreach ($products as $product) {
    // Asignar una imagen diferente, repitiendo si es necesario
    $image = $images[$imageIndex % count($images)];
    
    // Actualizar el producto
    $product->update(['image_path' => $image]);
    
    echo "✓ Producto #{$product->id} ({$product->name}): {$image}\n";
    
    $imageIndex++;
}

echo "\n✓ Todas las imágenes han sido asignadas correctamente.\n";
