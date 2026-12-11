<?php

namespace App\Http\Modules\Audit\Models;

use App\Http\Bases\BaseModel;

/** Un movimiento de la bitácora. Solo se crea: editar o borrar falla (aquí y en la base, ver App\Support\AuditSchema). */
class AuditLog extends BaseModel
{
    public const UPDATED_AT = null;

    public const CATEGORIES = [
        'payments' => 'Cobros',
        'loans' => 'Créditos',
        'voids' => 'Anulaciones',
        'clients' => 'Clientes',
        'expenses' => 'Gastos',
        'cash' => 'Caja',
        'config' => 'Configuración',
        'users' => 'Usuarios y roles',
        'sync' => 'Sincronización',
    ];

    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id', 'user_name', 'category', 'action', 'summary', 'detail', 'subject_type', 'subject_id',
        'collection_route_id', 'changes', 'via', 'ip', 'occurred_at',
    ];

    protected $casts = [
        'changes' => 'array',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('La bitácora no se edita.'));
        static::deleting(fn () => throw new \LogicException('La bitácora no se borra.'));
    }
}
