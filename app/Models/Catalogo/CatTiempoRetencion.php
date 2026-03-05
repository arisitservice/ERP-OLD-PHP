<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatTiempoRetencion extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_tiempo_retencion";
}
