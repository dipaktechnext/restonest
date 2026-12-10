<?php

namespace App\Http\Resources\Api\Settings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettingsResource extends JsonResource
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
            'business_name' => $this->business_name,
            'business_email' => $this->business_email,
            'business_phone' => $this->business_phone,
            'business_address' => $this->business_address,
            'business_logo' => $this->business_logo,
            'business_gst' => $this->business_gst,
            'business_hsn_code' => $this->business_hsn_code,
            'show_business_name' => $this->show_business_name,
            'show_business_email' => $this->show_business_email,
            'show_business_phone' => $this->show_business_phone,
            'show_business_address' => $this->show_business_address,
            'show_business_logo' => $this->show_business_logo,
            'show_business_gst' => $this->show_business_gst,
            'show_business_hsn_code' => $this->show_business_hsn_code,
            'clp_minimum_spend' => $this->clp_minimum_spend,
            'clp_reward_per_points_value' => $this->clp_reward_per_points_value,
            'clp_points_per_minimum_spend' => $this->clp_points_per_minimum_spend,
            'api_token' => $this->api_token,
            'bearer_token' => $this->bearer_token,
            'metrial_manage_type' => $this->metrial_manage_type,
            'ebill_sent_whatsapp' => $this->ebill_sent_whatsapp,
            'whatsapp_connect_access' => $this->whatsapp_connect_access,
        ];
    }
}
