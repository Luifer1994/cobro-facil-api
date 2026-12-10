<?php

namespace App\Http\Modules\Expenses\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;

/** Categoría de gasto del negocio: tope diario por ruta (null = sin tope) y si pide foto del recibo. */
class ExpenseCategory extends BaseModel
{
    use Syncable;

    /** Íconos que entiende la app (src/modules/expenses/constants). */
    public const ICONS = ['fuel', 'food', 'phone', 'parking', 'moto', 'other'];

    /** Con las que nace cada negocio (se crean la primera vez que se piden). */
    public const DEFAULTS = [
        ['name' => 'Gasolina', 'icon' => 'fuel', 'daily_cap' => 30000, 'requires_photo' => true],
        ['name' => 'Comida', 'icon' => 'food', 'daily_cap' => 20000, 'requires_photo' => false],
        ['name' => 'Recarga', 'icon' => 'phone', 'daily_cap' => 10000, 'requires_photo' => false],
        ['name' => 'Parqueo', 'icon' => 'parking', 'daily_cap' => 5000, 'requires_photo' => false],
        ['name' => 'Moto', 'icon' => 'moto', 'daily_cap' => null, 'requires_photo' => true],
        ['name' => 'Otro', 'icon' => 'other', 'daily_cap' => null, 'requires_photo' => false],
    ];

    protected $table = 'expense_categories';

    protected $fillable = ['id', 'name', 'icon', 'daily_cap', 'requires_photo', 'is_active', 'sort'];

    protected $casts = [
        'daily_cap' => 'integer',
        'requires_photo' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];
}
