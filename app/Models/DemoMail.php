<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan email yang "terkirim" di lingkungan lokal (kotak surat demo). */
class DemoMail extends Model
{
    protected $fillable = ['to', 'subject', 'html'];
}
