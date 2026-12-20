<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::all();
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'barcode' => 'nullable|string|max:64|unique:products,barcode',
            'image' => 'nullable',
            'category' => 'required|string',
        ]);

        $data = $request->only(['name', 'description', 'price', 'original_price', 'category', 'stock', 'barcode']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public_direct');
        }

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Producto creado exitosamente.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'barcode' => 'nullable|string|max:64|unique:products,barcode,' . $product->id,
            'image' => 'nullable',
            'category' => 'required|string',
        ]);

        $data = $request->only(['name', 'description', 'price', 'original_price', 'category', 'stock', 'barcode']);

        if ($request->hasFile('image')) {
            // Eliminar imagen anterior si existe
            if ($product->image_path) {
                Storage::disk('public_direct')->delete($product->image_path);
            }
            $data['image_path'] = $request->file('image')->store('products', 'public_direct');
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Producto actualizado exitosamente.');
    }

    public function destroy(Product $product)
    {
        if ($product->image_path) {
            Storage::disk('public_direct')->delete($product->image_path);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Producto eliminado exitosamente.');
    }

    // Método público para mostrar detalles del producto
    public function show(Product $product)
    {
        // Obtener productos relacionados (misma categoría)
        $relatedProducts = Product::where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->take(4)
            ->get();

        return view('productos.show', compact('product', 'relatedProducts'));
    }

    // Método para mostrar productos por categoría con filtros
    public function showCategory($category)
    {
        $minPrice = request('min_price', 0);
        $maxPrice = request('max_price', 100000);
        $sortBy = request('sort', 'name');

        $query = Product::where('category', $category)->where('stock', '>', 0);

        // Filtrar por rango de precios
        if ($minPrice > 0 || $maxPrice < 100000) {
            $query->whereBetween('price', [$minPrice, $maxPrice]);
        }

        // Ordenar
        switch ($sortBy) {
            case 'price-asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price-desc':
                $query->orderBy('price', 'desc');
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            default:
                $query->orderBy('name', 'asc');
        }

        $products = $query->get();

        // Obtener min y max de precios para el filtro (solo de productos con stock)
        $allProducts = Product::where('category', $category)->where('stock', '>', 0)->get();
        $priceMin = $allProducts->min('price') ?? 0;
        $priceMax = $allProducts->max('price') ?? 100000;

        return view('category.show', compact('products', 'category', 'minPrice', 'maxPrice', 'priceMin', 'priceMax', 'sortBy'));
    }

    // Método para procesar la compra y decrementar stock
    public function purchase(Product $product)
    {
        // Verificar que hay stock disponible
        if ($product->stock <= 0) {
            return redirect()->back()->with('error', 'Este producto no tiene stock disponible.');
        }

        // Decrementar el stock
        $product->stock -= 1;
        $product->save();

        // Si el stock llega a 0, eliminar el producto
        if ($product->stock == 0) {
            // Eliminar imagen si existe
            if ($product->image_path) {
                Storage::disk('public_direct')->delete($product->image_path);
            }
            $productName = $product->name;
            $product->delete();
            return redirect()->back()->with('success', 'Compra realizada exitosamente. El producto "' . $productName . '" ha sido eliminado del inventario.');
        }

        return redirect()->back()->with('success', 'Stock actualizado. Stock restante: ' . $product->stock);
    }

    // Método para obtener el stock actual de un producto (API)
    public function getStock(Product $product)
    {
        return response()->json([
            'id' => $product->id,
            'stock' => $product->stock,
            'name' => $product->name
        ]);
    }
}