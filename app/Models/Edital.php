<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Edital extends Model
{
    use HasFactory;

    protected $table = 'editais';

    protected $fillable = [
        'title',
        'description',
    ];

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'edital_question');
    }
}
