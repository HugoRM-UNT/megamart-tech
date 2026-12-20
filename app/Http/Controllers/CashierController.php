<?php

namespace App\Http\Controllers;

use App\Mail\ReceiptMail;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;

class CashierController extends Controller
{
    private const TAX_RATE = 0.18;

    public function index()
    {
        return view('cashier.index');
    }
    public function lookupDocument(Request $request)
    {
        $document = preg_replace('/\D/', '', $request->query('document', ''));
        $isRuc = strlen($document) === 11;
        $isDni = strlen($document) === 8;

        if (!$isRuc && !$isDni) {
            return response()->json(['success' => false, 'message' => 'Documento inválido.'], 422);
        }

        $endpoint = $isRuc
            ? "https://app.apiinti.dev/api/v1/ruc/{$document}"
            : "https://app.apiinti.dev/api/v1/dni/{$document}";

        $token = trim((string) config('services.apidni.token'));
        $verifySsl = config('services.apidni.verify', true);
        $timeout = config('services.apidni.timeout', 10);

        if ($token === '') {
            return response()->json([
                'success' => false,
                'message' => 'Falta configurar APIDNI_TOKEN en el archivo .env.',
            ], 500);
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout($timeout)
                ->withOptions(['verify' => $verifySsl])
                ->get($endpoint);
        } catch (ConnectionException $exception) {
            if (! str_contains($exception->getMessage(), 'cURL error 60') || $verifySsl === false) {
                report($exception);

                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo conectar con el servicio de consulta de documentos.',
                ], 502);
            }

            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout($timeout)
                ->withOptions(['verify' => false])
                ->get($endpoint);
        }

        $payload = $response->json();
        $serviceMessage = $payload['respuesta'] ?? $payload['message'] ?? null;
        $serviceSuccess = (bool) ($payload['success'] ?? false);
        $serviceCode = (int) ($payload['codigo'] ?? 0);
        $data = $payload['data'] ?? [];

        if (in_array($response->status(), [401, 403], true)) {
            return response()->json([
                'success' => false,
                'message' => $serviceMessage ?: 'APIDNI rechazó el token configurado. Verifica si está vigente y activo.',
            ], 401);
        }

        if (!$response->ok() || (! $serviceSuccess && $serviceCode <= 0)) {
            if (is_string($serviceMessage) && str_contains(mb_strtolower($serviceMessage), 'token')) {
                return response()->json([
                    'success' => false,
                    'message' => $serviceMessage,
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => $serviceMessage ?? 'No se encontró información para ese documento.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->normalizeDocumentData(is_array($data) ? $data : []),
        ]);
    }

    private function normalizeDocumentData(array $data): array
    {
        return [
            'dni' => $data['dni'] ?? $data['numDocumento'] ?? $data['numeroDocumento'] ?? null,
            'ruc' => $data['ruc'] ?? null,
            'nombres' => $data['nombres'] ?? null,
            'apellido_paterno' => $data['apellido_paterno'] ?? $data['apellidoPaterno'] ?? null,
            'apellido_materno' => $data['apellido_materno'] ?? $data['apellidoMaterno'] ?? null,
            'nombre_completo' => $data['nombre_completo'] ?? $data['nombreCompleto'] ?? null,
            'razon_social' => $data['razon_social'] ?? $data['razonSocial'] ?? null,
            'nombre_comercial' => $data['nombre_comercial'] ?? $data['nombreComercial'] ?? null,
            'tipo_contribuyente' => $data['tipo_contribuyente'] ?? $data['tipoContribuyente'] ?? null,
            'condicion' => $data['condicion'] ?? null,
            'estado' => $data['estado'] ?? null,
            'activo' => $data['activo'] ?? null,
            'direccion' => $data['direccion'] ?? null,
            'ubigeo' => $data['ubigeo'] ?? null,
            'distrito' => $data['distrito'] ?? null,
            'provincia' => $data['provincia'] ?? null,
            'departamento' => $data['departamento'] ?? null,
            'fecha_inscripcion' => $data['fecha_inscripcion'] ?? $data['fechaInscripcion'] ?? null,
            'fecha_nacimiento' => $data['fecha_nacimiento'] ?? $data['fechaNacimiento'] ?? null,
            'genero' => $data['genero'] ?? null,
            'restriccion' => $data['restriccion'] ?? null,
        ];
    }

    private function buildReceiptNumber(Sale $sale): string
    {
        return 'B001-' . str_pad((string) $sale->id, 8, '0', STR_PAD_LEFT);
    }

    private function splitGrossAmount(float $grossAmount): array
    {
        $netAmount = round($grossAmount / (1 + self::TAX_RATE), 2);
        $taxAmount = round($grossAmount - $netAmount, 2);

        return [
            'net' => $netAmount,
            'tax' => $taxAmount,
        ];
    }

    public function searchProduct(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('query', ''));

        if ($query === '') {
            return response()->json(['success' => true, 'products' => []]);
        }

        $products = Product::query()
            ->where('stock', '>', 0)
            ->where(function ($builder) use ($query) {
                $builder->where('name', 'like', '%' . $query . '%')
                    ->orWhere('barcode', 'like', '%' . $query . '%')
                    ->orWhere('id', is_numeric($query) ? (int) $query : 0)
                    ->orWhere('category', 'LIKE', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'price' => (float) $product->price,
                'stock' => (int) $product->stock,
            ]);

        return response()->json(['success' => true, 'products' => $products]);
    }

    public function calculateTotals(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'string'],
        ]);

        $items = json_decode($validated['items'], true);

        if (!is_array($items) || count($items) === 0) {
            return response()->json([
                'success' => true,
                'gross_total' => 0,
                'subtotal' => 0,
                'igv_total' => 0,
            ]);
        }

        $grossTotal = 0;
        foreach ($items as $item) {
            $price = (float) ($item['price'] ?? 0);
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $grossTotal += round($price * $quantity, 2);
        }

        $grossTotal = round($grossTotal, 2);
        $grossBreakdown = $this->splitGrossAmount($grossTotal);

        return response()->json([
            'success' => true,
            'gross_total' => $grossTotal,
            'subtotal' => $grossBreakdown['net'],
            'igv_total' => $grossBreakdown['tax'],
        ]);
    }

    public function storeSale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_document' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'payment_method' => ['required', 'string', 'in:cash,card,digital_wallet,mixed'],
            'items' => ['required', 'string'],
            'payments' => ['required', 'string'],
        ]);

        $items = json_decode($validated['items'], true);
        $payments = json_decode($validated['payments'], true);

        if (!is_array($items) || count($items) === 0) {
            return response()->json(['success' => false, 'message' => 'Agrega al menos un producto.'], 422);
        }

        if (!is_array($payments) || count($payments) === 0) {
            return response()->json(['success' => false, 'message' => 'Agrega al menos un pago.'], 422);
        }

        try {
            $sale = DB::transaction(function () use ($validated, $items, $payments) {
                $productIds = collect($items)->pluck('product_id')->map(fn ($id) => (int) $id)->all();
                $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

                if ($products->count() !== count($productIds)) {
                    abort(422, 'Uno o más productos no existen.');
                }

                $grossSubtotal = 0;
                $saleItems = [];

                foreach ($items as $item) {
                    $product = $products[(int) $item['product_id']];
                    $quantity = max(1, (int) ($item['quantity'] ?? 1));

                    if ($product->stock < $quantity) {
                        abort(409, 'Stock insuficiente para ' . $product->name . '.');
                    }

                    $lineTotal = round(((float) $product->price) * $quantity, 2);
                    $grossSubtotal += $lineTotal;

                    $saleItems[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'barcode' => $product->barcode,
                        'quantity' => $quantity,
                        'unit_price' => (float) $product->price,
                        'line_total' => $lineTotal,
                    ];

                    $product->decrement('stock', $quantity);
                }

                $totalPayments = collect($payments)->sum('amount');
                $grossBreakdown = $this->splitGrossAmount($grossSubtotal);

                if (round($totalPayments, 2) < round($grossSubtotal, 2)) {
                    abort(422, 'El pago total debe cubrir la venta.');
                }

                $sale = Sale::create([
                    'user_id' => Auth::id(),
                    'customer_name' => $validated['customer_name'],
                    'customer_document' => $validated['customer_document'] ?? null,
                    'subtotal' => $grossBreakdown['net'],
                    'discount_total' => 0,
                    'total_amount' => $grossSubtotal,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'completed',
                    'notes' => $validated['notes'] ?? null,
                    'change_amount' => round($totalPayments - $grossSubtotal, 2),
                    'sale_status' => 'completed',
                    'sold_at' => now(),
                ]);

                foreach ($saleItems as $saleItem) {
                    SaleItem::create(['sale_id' => $sale->id] + $saleItem);
                }

                foreach ($payments as $payment) {
                    SalePayment::create([
                        'sale_id' => $sale->id,
                        'method' => $payment['method'],
                        'amount' => $payment['amount'],
                        'reference' => $payment['reference'] ?? null,
                        'metadata' => ['origin' => 'cashier'],
                    ]);
                }

                return $sale->load(['items', 'payments']);
            });

            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'receipt_number' => $this->buildReceiptNumber($sale),
                'receipt_url' => route('cashier.sales.receipt', ['sale' => $sale->id]),
                'send_receipt_url' => route('cashier.sales.receipt.email', ['sale' => $sale->id]),
                'message' => 'Venta registrada correctamente.',
            ]);
        } catch (\Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function reports(Request $request)
    {
        $range = $request->get('range', 'day');
        $from = $request->get('from');
        $to = $request->get('to');

        [$start, $end] = match ($range) {
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
            'custom' => [
                $from ? Carbon::parse($from)->startOfDay() : now()->startOfDay(),
                $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $sales = Sale::with(['payments', 'items'])
            ->whereBetween('sold_at', [$start, $end])
            ->orderByDesc('sold_at')
            ->get();

        $summary = [
            'sales_count' => $sales->count(),
            'total_amount' => $sales->sum('total_amount'),
            'cash_amount' => $sales->sum(fn (Sale $sale) => $sale->payments->where('method', 'cash')->sum('amount')),
            'card_amount' => $sales->sum(fn (Sale $sale) => $sale->payments->where('method', 'card')->sum('amount')),
            'wallet_amount' => $sales->sum(fn (Sale $sale) => $sale->payments->where('method', 'digital_wallet')->sum('amount')),
        ];

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->selectRaw('sale_items.product_name, SUM(sale_items.quantity) as total_quantity, SUM(sale_items.line_total) as total_amount')
            ->whereBetween('sales.sold_at', [$start, $end])
            ->groupBy('sale_items.product_name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get();

        return view('cashier.reports', compact('range', 'start', 'end', 'sales', 'summary', 'topProducts'));
    }
    public function saleItems(Sale $sale)
    {
        $items = $sale->items()   // o SaleItem::where('sale_id', $sale->id)->get()
            ->select('product_name', 'barcode', 'quantity', 'unit_price', 'line_total')
            ->get();

        return response()->json(['items' => $items]);
    }

    public function previewReceipt(Sale $sale)
    {
        $sale->load(['items', 'payments', 'cashier']);

        $taxBreakdown = $this->splitGrossAmount((float) $sale->total_amount);
        $receiptNumber = $this->buildReceiptNumber($sale);

        return view('cashier.receipt', compact('sale', 'receiptNumber', 'taxBreakdown'));
    }

    public function receiptPdf(Sale $sale)
    {
        $sale->load(['items', 'payments', 'cashier']);

        $taxBreakdown = $this->splitGrossAmount((float) $sale->total_amount);
        $receiptNumber = $this->buildReceiptNumber($sale);

        // Ancho de ticket térmico (80mm) con alto variable según la cantidad de items.
        $paperHeight = 480 + ($sale->items->count() * 34);
        $pdf = Pdf::loadView('cashier.receipt', [
            'sale' => $sale,
            'receiptNumber' => $receiptNumber,
            'taxBreakdown' => $taxBreakdown,
        ])->setPaper([0, 0, 226.77, $paperHeight], 'portrait');

        return $pdf->stream($receiptNumber . '.pdf');
    }

    public function sendReceiptEmail(Request $request, Sale $sale): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $sale->load(['items', 'payments', 'cashier']);

        $taxBreakdown = $this->splitGrossAmount((float) $sale->total_amount);
        $receiptNumber = $this->buildReceiptNumber($sale);

        $paperHeight = 480 + ($sale->items->count() * 34);
        $pdf = Pdf::loadView('cashier.receipt', [
            'sale' => $sale,
            'receiptNumber' => $receiptNumber,
            'taxBreakdown' => $taxBreakdown,
        ])->setPaper([0, 0, 226.77, $paperHeight], 'portrait');

        $directory = storage_path('app/receipts');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filePath = $directory . DIRECTORY_SEPARATOR . $receiptNumber . '.pdf';
        file_put_contents($filePath, $pdf->output());

        try {
            Mail::to($validated['email'])->send(new ReceiptMail($sale, $filePath, $receiptNumber));

            @unlink($filePath);

            $mailDriver = config('mail.default');
            if (in_array($mailDriver, ['log', 'array'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El correo no se entregó a un destinatario real porque el sistema está usando el driver de correo "' . $mailDriver . '". Configura SMTP para enviarlo de verdad.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Boleta enviada correctamente.',
            ]);
        } catch (\Throwable $exception) {
            @unlink($filePath);
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar la boleta.',
            ], 500);
        }
    }
}