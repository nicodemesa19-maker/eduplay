<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'display_name', 'description', 'total_levels'];

    public function studentProgress()
    {
        return $this->hasMany(StudentGameProgress::class);
    }
}
