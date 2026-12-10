<?php

namespace App\Http\Modules\Payments\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;

/** Nota rápida del "no pagó": se toca en vez de escribir. Las más usadas salen primero. */
class VisitNote extends BaseModel
{
    use Syncable;

    /** Con las que nace cada negocio (se crean la primera vez que se piden). */
    public const DEFAULTS = [
        'No estaba', 'No tenía para la cuota', 'Pasa mañana', 'Vuelva en la tarde', 'Está enfermo', 'Negocio cerrado',
    ];

    protected $table = 'visit_notes';

    protected $fillable = ['id', 'text', 'uses', 'is_active', 'created_by'];

    protected $casts = ['uses' => 'integer', 'is_active' => 'boolean'];
}
