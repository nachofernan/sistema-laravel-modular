<?php

namespace App\Mail\SeguimientoOC;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso «se solicita el OK» de un área para una OC. Lo dispara a mano quien edita la OC, desde la tarjeta de OK.
 * Lleva solo datos simples (no el modelo): la OC vive en otra base y el mail se arma dentro del job de la cola.
 */
class SolicitudOk extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $numeroOc,
        public ?string $proveedor,
        public string $area,
        public string $solicitante,
        public ?string $fechaPedidoDocumentacion,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Se solicita el OK de {$this->area} para la OC {$this->numeroOc}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.seguimientooc.solicitud-ok');
    }
}
