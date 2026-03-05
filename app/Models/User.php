<?php

namespace App\Models;

use Auth;
use Exception;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $connection = "sivica";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'id_cliente',
        'id_supplier',
        'password',
        'id_rol',
        'access_app',
        'estatus',
        'created_by',
        'created_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @return array
     **/
    public function getEstatus() : array
    {
        switch ($this->estatus) {
            case 0:
                return [
                    'value' => 0,
                    'color' => "red",
                    'label' => "BAJA"
                ];
                break;
            case 1:
                return [
                    'value' => 1,
                    'color' => "green",
                    'label' => "ACTIVO"
                ];
                break;
            case 2:
                return [
                    'value' => 2,
                    'color' => "yellow",
                    'label' => "BLOQUEADO"
                ];
                break;
        }
    }

    /**
     * 
     * 
     * @access public
     * @return \Illuminate\Http\Response | bool
     */
    public function isAdmin(): \Illuminate\Http\Response | bool
    {
        try {
            $user = User::findOrFail(Auth::user()->id);
            if ($user) {
                return is_null($user->id_rol_erp) ? false : ($user->id_rol_erp == 1 ? true : false);
            } else {
                throw new Exception("User doesn't exist.");
            }
        } catch (Exception $e) {
            return warningResponse($e->getMessage());
        }
    }

    /**
     * 
     * 
     * @access public
     * @return \Illuminate\Http\Response | bool
     */
    public function isManager(): \Illuminate\Http\Response | bool
    {
        try {
            $user = User::findOrFail(Auth::user()->id);
            if ($user) {
                return is_null($user->id_rol_erp) ? false : ($user->id_rol_erp == 2 ? true : false);
            } else {
                throw new Exception("User doesn't exist.");
            }
        } catch (Exception $e) {
            return warningResponse($e->getMessage());
        }
    }
}
