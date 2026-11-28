<?php

namespace App\Models;

use Database\Factories\WhatsappTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'template_id', 'preview', 'params_count', 'is_active'])]
class WhatsappTemplate extends Model
{
    /** @use HasFactory<WhatsappTemplateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'params_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
