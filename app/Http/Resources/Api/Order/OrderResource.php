<?php
namespace App\Http\Resources\Api\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Api\Cart\CartResource;
class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cart_id' => $this->cart_id,
            'InvoiceNumber' => $this->InvoiceNumber,
            'invoice_year' => $this->invoice_year,
            'cart'           => new CartResource($this->whenLoaded('cart')),
        'payments'       => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
            'method' => $p->payment_method,
            'amount' => (float) $p->amount,
            'status' => $p->status,
        ])),
        ];
    }
}
