<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatRegimenFiscal extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cat_regimen_fiscal";
    protected $primaryKey = "id_regimen_fiscal";
}
