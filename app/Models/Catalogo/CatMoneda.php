<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatMoneda extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_moneda";
    protected $primaryKey = "id_moneda";
}
