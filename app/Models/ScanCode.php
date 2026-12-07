<?php

namespace App\Models;

use App\Enums\ScanCodeTypeEnum;
use Database\Factories\ScanCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'reference_id', 'code', 'active'])]
class ScanCode extends Model
{
    /** @use HasFactory<ScanCodeFactory> */
    use HasFactory;

    protected $table = 'scan_codes';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => ScanCodeTypeEnum::class,
            'active' => 'boolean',
        ];
    }
}
