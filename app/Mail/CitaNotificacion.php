<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CitaNotificacion extends Mailable
{
    use Queueable, SerializesModels;

    /** $tipo: confirmada | modificada | cancelada */
    public function __construct(public Appointment $cita, public string $tipo = 'confirmada')
    {
    }

    public function envelope(): Envelope
    {
        $asuntos = [
            'confirmada' => 'Confirmación de tu cita en AppSalon',
            'modificada' => 'Tu cita en AppSalon fue modificada',
            'cancelada'  => 'Tu cita en AppSalon fue cancelada',
        ];

        return new Envelope(subject: $asuntos[$this->tipo] ?? $asuntos['confirmada']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cita');
    }
}