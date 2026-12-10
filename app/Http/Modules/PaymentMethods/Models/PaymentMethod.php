<?php

namespace App\Http\Modules\PaymentMethods\Models;

use App\Http\Bases\BaseModel;

class PaymentMethod extends BaseModel
{
    public const CASH = 'cash';

    public const OTHER = 'other';

    /** Tipo → nombre que ve el cliente. "Otro banco" lleva el nombre que escriba el negocio. */
    public const TYPES = [
        self::CASH => 'Efectivo',
        'nequi' => 'Nequi',
        'bancolombia' => 'Bancolombia',
        'daviplata' => 'Daviplata',
        'breb' => 'Bre-B',
        self::OTHER => 'Otro banco',
    ];

    protected $table = 'payment_methods';

    protected $fillable = [
        'type',
        'name',
        'account_number',
        'account_holder',
        'breb_key',
        'qr_path',
        'qr_uploaded_at',
        'require_proof',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'qr_uploaded_at' => 'datetime',
        'require_proof' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    public function isCash(): bool
    {
        return $this->type === self::CASH;
    }
}
