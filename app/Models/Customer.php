<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'company', 'email', 'phone', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $table = 'customers';

    /**
     * Legacy columns are NOT NULL with empty-string defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'company' => '',
        'email' => '',
        'phone' => '',
        'notes' => '',
    ];

    /**
     * @return HasMany<CrmCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(CrmCase::class);
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $customer): void {
            foreach (['company', 'email', 'phone', 'notes'] as $attribute) {
                if ($customer->getAttribute($attribute) === null) {
                    $customer->setAttribute($attribute, '');
                }
            }
        });
    }
}
