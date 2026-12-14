<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quiz extends Model
{
    protected $fillable = [
        'user_id',
        'client_id',
        'completed_at',
        'questions',
        'answers',
        'subjects',
        'score',
        'total_questions',
        'time_spent',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'questions' => 'array',
        'answers' => 'array',
        'subjects' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
