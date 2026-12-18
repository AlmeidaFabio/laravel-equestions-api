<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'name',
        'normalized_name',
    ];

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    /**
     * As questões mantêm o nome canônico do assunto em uma coluna de texto.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'subject', 'name');
    }
}
