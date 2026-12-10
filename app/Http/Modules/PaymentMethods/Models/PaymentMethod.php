<?php

namespace App\Http\Modules\PaymentMethods\Models;

use App\Http\Bases\BaseModel;

class PaymentMethod extends BaseModel
{
    public const CASH_NAME = 'Efectivo';

    /** Imágenes que puede llevar un medio: campo del request → columna. */
    public const IMAGES = [
        'logo' => 'logo_path',
        'qr' => 'qr_path',
    ];

    protected $table = 'payment_methods';

    protected $fillable = [
        'name',
        'is_system',
        'account_number',
        'account_holder',
        'logo_path',
        'logo_uploaded_at',
        'qr_path',
        'qr_uploaded_at',
        'require_proof',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'logo_uploaded_at' => 'datetime',
        'qr_uploaded_at' => 'datetime',
        'require_proof' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];
}
