<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Enums\OrderStatus;
use Exception;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;

class CheckoutService
{
    public function __construct(
        protected CartService $cartService,
        protected InventoryService $inventoryService,
        protected PaymentService $paymentService,
        protected ShippingService $shippingService,
        protected GreenterService $greenterService,
        protected InvoiceService $invoiceService
    ) {}

    public function processCheckout(array $data, ?User $user)
    {
        return DB::transaction(function () use ($data, $user) {
            $billing = $data['billingData'];
            $itemsInput = $data['items'];
            $paymentMethod = $data['paymentMethod'];
            $paymentData = $data['paymentData'] ?? null;

            // 1. Cargar items en el CartService (Singleton) para validación y cálculo
            $this->cartService->loadItems($itemsInput);

            // 2. Obtener totales calculados por el backend
            $total = $this->cartService->getTotal();
            $items = $this->cartService->items(); // Items con precios reales

            $status = ($paymentMethod === 'tarjeta') ? 'Pagado' : 'Pendiente';

            $order = Order::create([
                'user_id' => $user ? $user->id : null,
                'customer_name' => $billing['name'],
                'customer_email' => $billing['email'],
                'customer_document_type' => $billing['document_type'] ?? null,
                'customer_document_number' => $billing['document_number'] ?? null,
                'customer_address' => $billing['address'],
                'total' => $total,
                'status' => $status,
                'payment_method' => $paymentMethod,
                'payment_info' => $paymentData,
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ]);
                
                // Opcional: Descontar stock aquí
                // $this->inventoryService->decrementStock($item['product_id'], $item['quantity']);
            }

            return $order->load('items');
        });
    }
}
