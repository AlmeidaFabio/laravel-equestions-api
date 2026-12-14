<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'question',
        'answer',
        'topic',
        'subject',
        'explanation',
    ];

    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }

    public function editais()
    {
        return $this->belongsToMany(Edital::class, 'edital_question');
    }

    /**
     * Dados seguros para listagens públicas: sem gabarito e sem explicação.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'topic' => $this->topic,
            'subject' => $this->subject,
            'options' => $this->options
                ->map(fn (Option $option) => [
                    'id' => $option->id,
                    'text' => $option->text,
                ])
                ->values()
                ->all(),
        ];
    }
}
