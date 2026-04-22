<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Exports\OrdersExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Facades\Shop;

class OrderController extends Controller
{
    /**
     * Store a newly created resource in storage.
     * Public endpoint for Checkout.
     */
    public function store(Request $request)
    {
        $request->validate([
            'billingData.name' => 'required|string',
            'billingData.email' => 'required|email',
            'billingData.address' => 'required|string',
            'billingData.document_type' => 'nullable|string',
            'billingData.document_number' => 'nullable|string',
            'paymentMethod' => 'required|string|in:tarjeta,yape',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            // Delegar la lógica al Facade Shop
            $order = Shop::placeOrder($request->all(), auth('sanctum')->user());

            return response()->json($order, 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error al procesar el pedido', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display a listing of the resource.
     * Admin endpoint.
     */
    public function index(Request $request)
    {
        $query = Order::with('items');

        // Si el usuario no es admin, ver solo sus pedidos
        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        $orders = $query->latest()->paginate(10);

        return response()->json($orders);
    }

    /**
     * Export orders to Excel.
     */
    public function export(Request $request)
    {
         if ($request->user()->role !== 'admin') {
             return response()->json(['message' => 'No autorizado'], 403);
        }

        return Excel::download(new OrdersExport($request->all()), 'pedidos.xlsx');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        $order = Order::with(['items.product', 'user'])->findOrFail($id);

        // Verificar permisos: Admin o dueño del pedido
        if ($request->user()->role !== 'admin' && $order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        return response()->json($order);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:Pendiente,Pagado,Procesando,Completado,Cancelado',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json($order);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json(['message' => 'Pedido eliminado']);
    }

    /**
     * Listar pedidos del usuario autenticado (Mi Historial)
     */
    public function myOrders(Request $request)
    {
        $orders = $request->user()->orders()
            ->with(['items.product'])
            ->latest()
            ->paginate(10);

        return response()->json($orders);
    }
}
