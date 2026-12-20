<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    /**
     * Configuración de PayPal
     * TODO: Reemplazar con tus credenciales reales desde .env
     */
    private $paypalClientId;
    private $paypalSecret;
    private $paypalMode = 'sandbox'; // 'sandbox' o 'live'

    public function __construct()
    {
        // En producción, obtener de variables de entorno
        $this->paypalClientId = env('PAYPAL_CLIENT_ID', 'YOUR_PAYPAL_CLIENT_ID');
        $this->paypalSecret = env('PAYPAL_SECRET', 'YOUR_PAYPAL_SECRET');
        $this->paypalMode = env('PAYPAL_MODE', 'sandbox');
    }

    /**
     * Crear orden de PayPal
     */
    public function createOrder(Request $request): JsonResponse
    {
        try {
            // Validar Client ID configurado
            if ($this->paypalClientId === 'YOUR_PAYPAL_CLIENT_ID') {
                return response()->json([
                    'error' => 'PayPal no configurado',
                    'message' => 'Por favor configura PAYPAL_CLIENT_ID en .env'
                ], 400);
            }

            // Validación más flexible
            $data = $request->all();

            // Validar campos requeridos
            if (empty($data['amount']) || empty($data['items']) || !is_array($data['items'])) {
                return response()->json([
                    'error' => 'Datos incompletos',
                    'message' => 'Faltan amount o items',
                    'received' => $data
                ], 400);
            }

            $accessToken = $this->getPayPalAccessToken();

            if (!$accessToken) {
                return response()->json([
                    'error' => 'Error de autenticación',
                    'message' => 'No se pudo obtener token de PayPal'
                ], 400);
            }

            // Preparar items para PayPal
            $items = [];
            $totalAmount = 0;
            
            foreach ($data['items'] as $item) {
                $itemPrice = isset($item['price']) ? $item['price'] : 0;
                $itemQty = isset($item['quantity']) ? $item['quantity'] : 1;
                $usdPrice = number_format($itemPrice / 3.8, 2, '.', '');
                
                $items[] = [
                    'name' => $item['name'] ?? 'Producto',
                    'sku' => 'SKU-' . ($item['id'] ?? uniqid()),
                    'unit_amount' => [
                        'currency_code' => 'USD',
                        'value' => $usdPrice
                    ],
                    'quantity' => $itemQty
                ];
                
                $totalAmount += (float)$usdPrice * $itemQty;
            }

            // Usar el amount enviado desde frontend
            $usdAmount = number_format($data['amount'], 2, '.', '');

            // Crear orden en PayPal
            $curlRequest = curl_init();

            curl_setopt_array($curlRequest, [
                CURLOPT_URL => $this->getPayPalApiUrl() . '/v2/checkout/orders',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode([
                    'intent' => 'CAPTURE',
                    'purchase_units' => [
                        [
                            'reference_id' => 'MegaMartTech-' . time(),
                            'description' => 'Compra MegaMartTech',
                            'amount' => [
                                'currency_code' => 'USD',
                                'value' => $usdAmount
                            ],
                            'shipping' => [
                                'name' => [
                                    'full_name' => ($data['firstName'] ?? '') . ' ' . ($data['lastName'] ?? '')
                                ],
                                'address' => [
                                    'address_line_1' => $data['address'] ?? 'N/A',
                                    'admin_area_2' => $data['district'] ?? 'N/A',
                                    'admin_area_1' => $data['department'] ?? 'N/A',
                                    'postal_code' => $data['zipcode'] ?? '00000',
                                    'country_code' => 'PE'
                                ]
                            ]
                        ]
                    ],
                    'application_context' => [
                        'brand_name' => 'MegaMartTech',
                        'locale' => 'es-PE',
                        'landing_page' => 'BILLING',
                        'user_action' => 'PAY_NOW',
                        'return_url' => route('checkout'),
                        'cancel_url' => route('checkout')
                    ]
                ]),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $accessToken
                ],
            ]);

            $response = curl_exec($curlRequest);
            $error = curl_error($curlRequest);
            curl_close($curlRequest);

            if ($error) {
                return response()->json([
                    'error' => 'Error en la solicitud',
                    'details' => $error
                ], 400);
            }

            $orderData = json_decode($response, true);

            if (isset($orderData['id'])) {
                return response()->json($orderData);
            } else {
                return response()->json([
                    'error' => 'Error al crear orden',
                    'details' => $orderData
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error del servidor',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Capturar pago de PayPal
     */
    public function captureOrder(Request $request): JsonResponse
    {
        try {
            $orderId = $request->query('order_id');

            if (!$orderId) {
                return response()->json([
                    'error' => 'Falta el ID de la orden'
                ], 400);
            }

            $accessToken = $this->getPayPalAccessToken();

            if (!$accessToken) {
                return response()->json([
                    'error' => 'Error de autenticación',
                    'message' => 'No se pudo obtener token de PayPal'
                ], 400);
            }

            // Capturar orden en PayPal
            $curlRequest = curl_init();

            curl_setopt_array($curlRequest, [
                CURLOPT_URL => $this->getPayPalApiUrl() . '/v2/checkout/orders/' . $orderId . '/capture',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{}',
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $accessToken
                ],
            ]);

            $response = curl_exec($curlRequest);
            $error = curl_error($curlRequest);
            curl_close($curlRequest);

            if ($error) {
                return response()->json([
                    'error' => 'Error en la solicitud',
                    'details' => $error
                ], 400);
            }

            $orderData = json_decode($response, true);

            // Registrar la transacción (opcional)
            // Aquí podrías guardar la información de la transacción en tu BD

            return response()->json([
                'status' => $orderData['status'] ?? 'ERROR',
                'order_id' => $orderData['id'] ?? null,
                'payer' => $orderData['payer'] ?? null,
                'purchase_units' => $orderData['purchase_units'] ?? null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error del servidor',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener token de acceso de PayPal
     */
    private function getPayPalAccessToken(): ?string
    {
        try {
            $curlRequest = curl_init();

            curl_setopt_array($curlRequest, [
                CURLOPT_URL => $this->getPayPalApiUrl() . '/v1/oauth2/token',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
                CURLOPT_USERPWD => $this->paypalClientId . ':' . $this->paypalSecret,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Accept-Language: es_PE'
                ],
            ]);

            $response = curl_exec($curlRequest);
            curl_close($curlRequest);

            $data = json_decode($response, true);

            return $data['access_token'] ?? null;

        } catch (\Exception $e) {
            \Log::error('PayPal Token Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener URL de API de PayPal
     */
    private function getPayPalApiUrl(): string
    {
        return $this->paypalMode === 'sandbox'
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';
    }
}
