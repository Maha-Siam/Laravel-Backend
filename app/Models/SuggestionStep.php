<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuggestionStep extends Model
{
    protected $fillable = [
        'suggestion_id',
        'step_number',
        'description',
    ];

    public function suggestion(): BelongsTo
    {
        return $this->belongsTo(RecipeSuggestion::class, 'suggestion_id');
    }
}
