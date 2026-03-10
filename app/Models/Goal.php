<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Goal extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'target_amount',
        'current_amount',
        'target_date',
        'color',
        'icon',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'target_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function progressPercentage(): float
    {
        if ($this->target_amount <= 0) {
            return 100;
        }
        
        $percentage = ($this->current_amount / $this->target_amount) * 100;
        return round(min($percentage, 100), 2);
    }
}
