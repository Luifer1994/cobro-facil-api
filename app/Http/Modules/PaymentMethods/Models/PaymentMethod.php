<?php

namespace App\Http\Modules\PaymentMethods\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;

class PaymentMethod extends BaseModel
{
    use Syncable;

    public const CASH_NAME = 'Efectivo';

    /** Imágenes que puede llevar un medio: campo del request → ancho máximo y calidad al optimizar. */
    public const IMAGES = [
        'logo' => ['max_width' => 400, 'quality' => 80],
        'qr' => ['max_width' => 1000, 'quality' => 90],
    ];

    public const BUCKET_FOLDER = 'payment-methods';

    protected $table = 'payment_methods';

    protected $fillable = [
        'name',
        'is_system',
        'account_number',
        'account_holder',
        'logo_url',
        'logo_uploaded_at',
        'qr_url',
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
