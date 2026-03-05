<?php

namespace App\Mail;

use Auth;
use DB;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NotificaAprobador extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct()
    {
        
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        
        return $this->to("shamara@almacenadoravica.com")
                    ->bcc(["arodriguez@citsolutions.mx"])
                    ->from("notifications@almacenadoravica.com",'ERP VICA')
                    ->subject('NOTIFICACIÓN APROBACIÓN')
                    ->view('email.notificaciones.aprobador');
    }
}
