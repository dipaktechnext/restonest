<?php

namespace App\Http\Resources\Api\Auth;

use App\Services\Api\Auth\TokenAuthenticationResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TokenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TokenAuthenticationResult $result */
        $result = $this->resource;

        return [
            'token' => $result->accessToken->plainTextToken,
            'token_type' => 'Bearer',
            'tenant_id' => $result->tenant->id,
            'user' => [
                'id' => $result->user->id,
                'name' => $result->user->name,
                'email' => $result->user->email,
            ],
        ];
    }
}
