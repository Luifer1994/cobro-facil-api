<?php

namespace App\Http\Modules\CollectionRoutes\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;
use App\Http\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CollectionRoute extends BaseModel
{
    use Syncable;

    /** Color en el mapa: la app los traduce a sus tokens (--route-*). */
    public const COLORS = ['emerald', 'gold', 'blue', 'red', 'purple'];

    protected $table = 'collection_routes';

    protected $fillable = [
        'name',
        'color',
        'max_loan_amount',
        'max_portfolio',
        'is_active',
    ];

    protected $casts = [
        'max_loan_amount' => 'integer',
        'max_portfolio' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Quiénes la cobran. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_route_user');
    }
}
