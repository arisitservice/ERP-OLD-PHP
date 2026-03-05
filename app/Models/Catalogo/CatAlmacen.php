<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Model;

class CatAlmacen extends Model
{
    protected $connection = "sivica";
    protected $table = "cat_almacen";
    protected $primaryKey = "id_almacen";
}
