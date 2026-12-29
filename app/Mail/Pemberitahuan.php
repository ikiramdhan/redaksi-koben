<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class Pemberitahuan extends Mailable
{
    public function __construct(public string $judul, public string $isi, public string $tautan, public string $tombol = 'Buka aplikasi') {}

    public function build(): self
    {
        return $this->subject($this->judul)->view('mail.pemberitahuan');
    }
}
