<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['customer_id', 'name', 'job_title', 'email', 'phone', 'notes'])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * Legacy columns are NOT NULL with empty-string defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'job_title' => '',
        'email' => '',
        'phone' => '',
        'notes' => '',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsToMany<CrmCase, $this>
     */
    public function cases(): BelongsToMany
    {
        return $this->belongsToMany(CrmCase::class, 'case_contacts', 'contact_id', 'case_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $contact): void {
            foreach (['job_title', 'email', 'phone', 'notes'] as $attribute) {
                if ($contact->getAttribute($attribute) === null) {
                    $contact->setAttribute($attribute, '');
                }
            }
        });
    }
}
