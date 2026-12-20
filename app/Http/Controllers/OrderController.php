<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /**
     * Guardar un nuevo pedido después del pago
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'payment_method' => 'required|string',
                'transaction_id' => 'required|string|unique:orders',
                'total_amount' => 'required|numeric|min:0.01',
                'customer_name' => 'required|string',
                'customer_email' => 'required|email',
                'customer_phone' => 'required|string',
                'address' => 'required|string',
                'department' => 'required|string',
                'district' => 'required|string',
                'zipcode' => 'nullable|string',
                'reference' => 'nullable|string',
                'notes' => 'nullable|string',
                'shipping_method' => 'required|string|in:free,express',
                'items' => 'required|array',
            ]);

            // Iniciar transacción para validar y procesar stock
            DB::beginTransaction();

            try {
                // Validar que hay stock suficiente para todos los productos
                $items = $validated['items'];
                $insufficientStock = false;
                $errorMessage = '';

                foreach ($items as $item) {
                    $product = Product::find($item['id']);
                    
                    if (!$product) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Producto no encontrado: ' . $item['name']
                        ], 404);
                    }

                    // Validar stock
                    if ($product->stock < $item['quantity']) {
                        $insufficientStock = true;
                        $errorMessage = "Stock insuficiente para '{$product->name}'. Disponible: {$product->stock}, Solicitado: {$item['quantity']}";
                        break;
                    }
                }

                if ($insufficientStock) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'type' => 'stock_error'
                    ], 409);
                }

                // Procesar cada producto: decrementar stock y eliminar si llega a 0
                foreach ($items as $item) {
                    $product = Product::find($item['id']);
                    $newStock = $product->stock - $item['quantity'];
                    
                    if ($newStock <= 0) {
                        // Eliminar imagen si existe
                        if ($product->image_path) {
                            Storage::disk('public_direct')->delete($product->image_path);
                        }
                        // Eliminar producto
                        $product->delete();
                    } else {
                        // Actualizar stock
                        $product->stock = $newStock;
                        $product->save();
                    }
                }

                // Calcular costo de envío
                $shipping_cost = $validated['shipping_method'] === 'express' ? 25.00 : 0;

                // Crear el pedido
                $order = Order::create([
                    'user_id' => auth()->id(),
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'completed',
                    'transaction_id' => $validated['transaction_id'],
                    'total_amount' => $validated['total_amount'],
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'address' => $validated['address'],
                    'department' => $validated['department'],
                    'district' => $validated['district'],
                    'zipcode' => $validated['zipcode'],
                    'reference' => $validated['reference'],
                    'notes' => $validated['notes'],
                    'shipping_method' => $validated['shipping_method'],
                    'shipping_cost' => $shipping_cost,
                    'items' => $validated['items'],
                    'order_status' => 'pending'
                ]);

                // Commit de la transacción
                DB::commit();

                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'message' => 'Pedido guardado exitosamente y stock actualizado'
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar el pedido: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Ver todos los pedidos del usuario autenticado
     */
    public function index()
    {
        $orders = Order::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    /**
     * Ver detalles de un pedido específico
     */
    public function show(Order $order)
    {
        // Verificar que el usuario es el dueño del pedido
        if ($order->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        return view('orders.show', compact('order'));
    }
}

