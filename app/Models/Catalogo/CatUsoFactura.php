<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatUsoFactura extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_uso_factura";
    protected $primaryKey = "id_uso";
}
