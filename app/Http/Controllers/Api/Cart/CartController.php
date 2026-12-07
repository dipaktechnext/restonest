<?php
namespace App\Http\Controllers\Api\Cart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Cart\AddCartItemRequest;
use App\Http\Requests\Api\Cart\SetDiscountRequest;
use App\Http\Requests\Api\Cart\SetTaxRequest;
use App\Http\Requests\Api\Cart\StoreCartRequest;
use App\Http\Requests\Api\Cart\UpdateCartItemRequest;
use App\Http\Resources\Api\Cart\CartResource;
use App\Services\Api\Cart\CartService;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CartController extends Controller
{
    use ApiResponse;
    public function __construct(private CartService $cartService)
    {
    }

    public function show(int $tableId): JsonResponse
    {
        if (!RestaurantTable::whereKey($tableId)->exists()) {
            return $this->err('Table not found', 404);
        }

        $cart = $this->cartService->getForTable($tableId);

        if (!$cart) {
            return response()->json([
                'status'  => true,
                'data'    => null,
                'message' => 'No active cart for this table',
            ]);
        }

        return $this->ok($cart);
    }

    public function store(StoreCartRequest $request, int $tableId): JsonResponse
    {
        if (!RestaurantTable::whereKey($tableId)->exists()) {
            return $this->err('Table not found', 404);
        }

        $cart = $this->cartService->storeForTable($tableId, $request->validated());

        return $this->ok($cart, 'Cart updated');
    }

    public function addItem(AddCartItemRequest $request, int $tableId): JsonResponse
    {
        $cart = $this->cartService->addItem($tableId, $request->validated());

        return $this->ok($cart, 'Item added to cart', 201);
    }

    public function updateItem(UpdateCartItemRequest $request, int $tableId, int $itemId): JsonResponse
    {
        $cart = $this->cartService->updateItem($tableId, $itemId, $request->validated());

        return $this->ok($cart, 'Item updated');
    }

    public function removeItem(int $tableId, int $itemId): JsonResponse
    {
        $cart = $this->cartService->removeItem($tableId, $itemId);

        return $this->ok($cart, 'Item removed');
    }

    public function setDiscount(SetDiscountRequest $request, int $tableId): JsonResponse
    {
        $cart = $this->cartService->setDiscount($tableId, $request->validated());

        return $this->ok($cart, 'Discount applied');
    }

    public function setTax(SetTaxRequest $request, int $tableId): JsonResponse
    {
        $cart = $this->cartService->setTax($tableId, $request->validated());

        return $this->ok($cart, 'Tax updated');
    }

    public function checkout(int $tableId): JsonResponse
    {
        $cart = $this->cartService->checkout($tableId);

        return $this->ok($cart, 'Order placed successfully');
    }

    public function clear(int $tableId): JsonResponse
    {
        $this->cartService->clear($tableId);

        return response()->json(['status' => true, 'message' => 'Cart cleared']);
    }

    // ── Response helpers ──

    private function ok($cart, string $message = null, int $code = 200): JsonResponse
    {
        $payload = [
            'status' => true,
            'data'   => new CartResource($this->loadRelations($cart)),
        ];
        if ($message) {
            $payload['message'] = $message;
        }
        return response()->json($payload, $code);
    }

    private function loadRelations($cart)
    {
        return $cart->load([
            'items.addons',
            'items.menu:id,name,image',
            'table:id,table_number,name,status',
            'waiter:id,name,phone',
            'customer:id,name,phone',
        ]);
    }

    private function err(string $msg, int $code = 422): JsonResponse
    {
        return response()->json(['status' => false, 'message' => $msg], $code);
    }
}