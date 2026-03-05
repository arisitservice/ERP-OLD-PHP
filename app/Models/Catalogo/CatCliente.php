<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatCliente extends Model
{
    use HasFactory;

    protected $connection = "sivica";
    protected $table = "cat_cliente";
    protected $primaryKey = "id_cliente";

    public function fiscales()
    {
        return $this->belongsTo(ClienteDetalle::class, 'id_cliente', 'id_cliente');
    }
}
