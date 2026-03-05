<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatUnidadMedida extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_unidad_medida";
    protected $primaryKey = "id_unidad";
}
