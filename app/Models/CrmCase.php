<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Support\CaseTerminology;
use Database\Factories\CrmCaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Relaticle\ActivityLog\Concerns\InteractsWithTimeline;
use Relaticle\ActivityLog\Contracts\HasTimeline;
use Relaticle\ActivityLog\Timeline\Sources\RelatedModelSource;
use Relaticle\ActivityLog\Timeline\TimelineBuilder;
use Relaticle\Comments\Concerns\HasComments;
use Relaticle\Comments\Contracts\Commentable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'customer_id',
    'assignee_id',
    'title',
    'kind',
    'status',
    'priority',
    'due_date',
    'amount',
    'description',
])]
class CrmCase extends Model implements Commentable, HasTimeline
{
    /** @use HasFactory<CrmCaseFactory> */
    use HasComments;

    use HasFactory;
    use InteractsWithTimeline;
    use LogsActivity;

    protected $table = 'cases';

    /**
     * Legacy columns are NOT NULL with empty-string defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'description' => '',
        'amount' => 0,
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsToMany<Contact, $this>
     */
    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'case_contacts', 'case_id', 'contact_id');
    }

    /**
     * Boards this case appears on.
     *
     * @return BelongsToMany<Board, $this>
     */
    public function boards(): BelongsToMany
    {
        return $this->belongsToMany(Board::class, 'board_case', 'case_id', 'board_id')
            ->withPivot(['status', 'position'])
            ->withTimestamps();
    }

    /**
     * This case's cards, one per board.
     *
     * @return HasMany<BoardCase, $this>
     */
    public function boardCards(): HasMany
    {
        return $this->hasMany(BoardCase::class, 'case_id');
    }

    /**
     * Only real changes to built-in fields are recorded, and every new entry
     * uses the administrator's record name.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'customer_id',
                'assignee_id',
                'title',
                'kind',
                'status',
                'priority',
                'due_date',
                'amount',
                'description',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName(CaseTerminology::lowerPlural())
            ->setDescriptionForEvent(fn (string $eventName): string => CaseTerminology::singular().' '.$eventName);
    }

    /**
     * The case's own changes plus one entry per comment written on it.
     */
    public function timeline(): TimelineBuilder
    {
        return TimelineBuilder::make($this)
            ->fromActivityLog()
            ->fromRelation('comments', function (RelatedModelSource $source): void {
                $source
                    ->event('created_at', 'comment_created', 'heroicon-o-chat-bubble-left', 'gray')
                    ->title(fn (): string => 'Comment added')
                    ->with(['commenter'])
                    ->description(function ($comment): string {
                        $body = str($comment->body)->stripTags()->squish()->limit(120)->toString();
                        $author = $comment->commenter?->name;

                        return filled($author) ? $author.': '.$body : $body;
                    })
                    ->causer('commenter');
            });
    }

    /**
     * The activity timeline names its subject by the `name` attribute; cases
     * call it `title`, so expose it under both names.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => (string) $this->getAttribute('title'),
        );
    }

    /**
     * Cases that are not resolved or closed.
     *
     * @param  Builder<CrmCase>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', [CaseStatus::Resolved->value, CaseStatus::Closed->value]);
    }

    /**
     * Open cases without an assignee.
     *
     * @param  Builder<CrmCase>  $query
     */
    public function scopeUnassigned(Builder $query): void
    {
        $query->open()->whereNull('assignee_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CaseType::class,
            'status' => CaseStatus::class,
            'priority' => CasePriority::class,
            'due_date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $case): void {
            if ($case->getAttribute('description') === null) {
                $case->setAttribute('description', '');
            }
        });
    }
}
