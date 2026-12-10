<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Settings extends Model
{
    protected $fillable = [
        'business_name',
        'business_email',
        'business_phone',
        'business_address',
        'business_logo',
        'business_gst',
        'business_hsn_code',
        'show_business_name',
        'show_business_email',
        'show_business_phone',
        'show_business_address',
        'show_business_logo',
        'show_business_gst',
        'show_business_hsn_code',
        'clp_minimum_spend',
        'clp_reward_per_points_value',
        'clp_points_per_minimum_spend',
        'api_token',
        'bearer_token',
        'ebill_sent_whatsapp',
        'metrial_manage_type',
        'whatsapp_connect_access',
    ];
}
