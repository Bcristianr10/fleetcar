<?php

namespace App\Models;

use Database\Factories\ExternalServiceFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['external_service_id', 'name', 'file_url', 'disk', 'date'])]
class ExternalServiceFile extends Model
{
    /** @use HasFactory<ExternalServiceFileFactory> */
    use HasFactory;

    protected $table = 'external_service_files';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function externalService(): BelongsTo
    {
        return $this->belongsTo(ExternalService::class, 'external_service_id');
    }
}
