<?php

declare(strict_types=1);

namespace DealActivity\Models;

use Illuminate\Database\Eloquent\Model;

final class Activity extends Model
{
    protected $table = 'deal_activity';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
