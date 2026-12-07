<?php

namespace App\Models;

use Database\Factories\CompanyWorkshopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['company_id', 'workshop_id'])]
class CompanyWorkshop extends Pivot
{
    /** @use HasFactory<CompanyWorkshopFactory> */
    use HasFactory;

    protected $table = 'company_workshop';

    public $timestamps = false;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }
}
