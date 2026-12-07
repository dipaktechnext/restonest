<?php
namespace App\Http\Controllers\Api\Order;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Order\StoreOrderRequest;
use App\Http\Requests\Api\Order\UpdateOrderRequest;
use App\Http\Resources\Api\Order\OrderResource;
use App\Services\Api\Order\OrderService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private OrderService $orderService)
    {
    }

    /**
     * List orders.
     *
     * Default: today's orders.
     * Optional: ?date=YYYY-MM-DD | ?year=YYYY | ?from=&to=
     */
    public function index(Request $request): JsonResponse
{
    $filters = $request->only(['date', 'year', 'from', 'to']);

    $orders = $this->orderService->list(
        date: $filters['date'] ?? null,
        year: $filters['year'] ?? null,
        from: $filters['from'] ?? null,
        to:   $filters['to']   ?? null,
    );
    return $this->successResponse(OrderResource::collection($orders));
}

    /**
     * Orders for a specific table (default: today).
     */
    public function byTable(Request $request, int $tableId): JsonResponse
    {
        $orders = $this->orderService->listForTable(
            $tableId,
            date: $request->query('date'),
            year: $request->query('year'),
        );

        return $this->successResponse(
            OrderResource::collection($orders),
            "Orders for table #{$tableId} fetched."
        );
    }

    /**
     * Show order by ID.
     */
    public function show(string $id): JsonResponse
    {
        $order = $this->orderService->find($id);

        if (! $order) {
            return $this->errorResponse('Order not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(new OrderResource($order));
    }

    /**
     * Show order by InvoiceNumber.
     */
    public function showByInvoice(string $invoiceNumber): JsonResponse
    {
        $order = $this->orderService->find($invoiceNumber, byInvoice: true);

        if (! $order) {
            return $this->errorResponse('Order not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(new OrderResource($order));
    }

    /**
     * Create order manually (from existing cart).
     */
  public function store(StoreOrderRequest $request): JsonResponse
{
    $order = $this->orderService->create($request->validated());
    return $this->successResponse(new OrderResource($order->load('cart')),Response::HTTP_CREATED);
}

    /**
     * Checkout an active cart → create order + invoice.
     */
    public function checkout(int $tableId): JsonResponse
    {
        $order = $this->orderService->checkoutCart($tableId);

        return $this->successResponse(
            new OrderResource($order->load('cart.items', 'cart.table', 'cart.customer')),
            'Order placed successfully.'
        );
    }

    /**
     * Update order (invoice fields).
     */
    public function update(UpdateOrderRequest $request, string $id): JsonResponse
    {
        $order = $this->orderService->update($id, $request->validated());

        if (! $order) {
            return $this->errorResponse('Order not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(
            new OrderResource($order->load('cart')),
            'Order updated.'
        );
    }

    /**
     * Delete order.
     */
    public function destroy(string $id): JsonResponse
    {
        $deleted = $this->orderService->delete($id);

        if (! $deleted) {
            return $this->errorResponse('Order not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse(null, 'Order deleted.');
    }
}