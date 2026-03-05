<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatMotivoCancela extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_motivo_cancela";
    protected $primaryKey = "id_motivo";
}
