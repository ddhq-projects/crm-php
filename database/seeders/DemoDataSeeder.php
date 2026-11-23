<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Models\Board;
use App\Models\BoardCase;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Relaticle\Comments\Models\Comment;
use Relaticle\Flowforge\Services\DecimalPosition;

/**
 * A reproducible demo set for local and testing environments.
 *
 * Everything goes through the existing factories and models, so observers,
 * the timeline and the Activity Log fill up exactly as they do in real use.
 * The set is skipped outside local/testing and is a no-op once customers exist,
 * which keeps a repeated `db:seed` from duplicating rows.
 */
class DemoDataSeeder extends Seeder
{
    private const CUSTOMERS = 30;

    private const CONTACTS_LINKED = 30;

    private const CONTACTS_WITHOUT_CUSTOMER = 6;

    private const CASES = 32;

    private const CASE_CONTACTS = 30;

    private const BOARDS = 4;

    private const COMMENTS = 32;

    private const REPLIES = 8;

    private const MENTIONS = 20;

    private const REACTIONS = 20;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Skipping demo data outside local/testing.');

            return;
        }

        if (Customer::query()->exists()) {
            $this->command?->warn('Demo data is already present; nothing was seeded.');

            return;
        }

        $staff = $this->seedUsers();
        $customers = Customer::factory()->count(self::CUSTOMERS)->create();
        $contacts = $this->seedContacts($customers);
        $cases = $this->seedCases($customers, $staff);
        $this->seedCaseContacts($cases, $contacts);
        $boards = $this->seedBoards();
        $this->seedBoardCards($boards, $cases);
        $this->seedComments($cases, $staff);

        $this->command?->info('Demo data ready: customers, contacts, cases, boards, comments and activity.');
    }

    /**
     * Top the local administrator up to 24 accounts: three more administrators,
     * eighteen staff and two inactive client-role users.
     *
     * @return Collection<int, User>
     */
    private function seedUsers(): Collection
    {
        User::factory()->admin()->count(3)->create();
        User::factory()->count(18)->create();
        User::factory()->client()->inactive()->count(2)->create();

        return User::query()->assignable()->get();
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Contact>
     */
    private function seedContacts(Collection $customers): Collection
    {
        $contacts = new Collection;

        foreach ($customers->take(self::CONTACTS_LINKED) as $customer) {
            $contacts->push(Contact::factory()->forCustomer($customer)->create());
        }

        return $contacts->merge(Contact::factory()->count(self::CONTACTS_WITHOUT_CUSTOMER)->create());
    }

    /**
     * Every case status, type and priority is represented: the enums are cycled
     * over the set instead of picked at random.
     *
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, User>  $staff
     * @return Collection<int, CrmCase>
     */
    private function seedCases(Collection $customers, Collection $staff): Collection
    {
        $statuses = CaseStatus::cases();
        $types = CaseType::cases();
        $priorities = CasePriority::cases();

        $cases = new Collection;

        for ($index = 0; $index < self::CASES; $index++) {
            $cases->push(CrmCase::factory()->create([
                'customer_id' => $customers[$index % $customers->count()]->getKey(),
                'assignee_id' => $index % 8 === 0 ? null : $staff[$index % $staff->count()]->getKey(),
                'kind' => $types[$index % count($types)],
                'status' => $statuses[$index % count($statuses)],
                'priority' => $priorities[$index % count($priorities)],
                'due_date' => $index % 5 === 0 ? null : now()->addDays($index)->toDateString(),
            ]));
        }

        return $cases;
    }

    /**
     * @param  Collection<int, CrmCase>  $cases
     * @param  Collection<int, Contact>  $contacts
     */
    private function seedCaseContacts(Collection $cases, Collection $contacts): void
    {
        foreach ($cases->take(self::CASE_CONTACTS)->values() as $index => $case) {
            $case->contacts()->attach($contacts[$index % $contacts->count()]->getKey());
        }
    }

    /**
     * @return Collection<int, Board>
     */
    private function seedBoards(): Collection
    {
        $names = ['Sales pipeline', 'Delivery', 'Support', 'Renewals'];

        return new Collection(array_map(
            fn (string $name): Board => Board::factory()->create(['name' => $name]),
            $names,
        ));
    }

    /**
     * Each case gets one card in its own status column; four of them also appear
     * on a second board. Positions are appended per board and column.
     *
     * @param  Collection<int, Board>  $boards
     * @param  Collection<int, CrmCase>  $cases
     */
    private function seedBoardCards(Collection $boards, Collection $cases): void
    {
        $positions = [];

        foreach ($cases->values() as $index => $case) {
            $this->placeCard($boards[$index % $boards->count()], $case, $positions);
        }

        foreach ($cases->take(self::BOARDS)->values() as $index => $case) {
            $this->placeCard($boards[($index + 1) % $boards->count()], $case, $positions);
        }
    }

    /**
     * @param  array<string, string>  $positions
     */
    private function placeCard(Board $board, CrmCase $case, array &$positions): void
    {
        $status = $case->status->value;
        $key = $board->getKey().':'.$status;

        $position = isset($positions[$key])
            ? DecimalPosition::after($positions[$key])
            : DecimalPosition::forEmptyColumn();

        BoardCase::query()->create([
            'board_id' => $board->getKey(),
            'case_id' => $case->getKey(),
            'status' => $status,
            'position' => $position,
        ]);

        $positions[$key] = $position;
    }

    /**
     * Twenty-four top-level comments plus eight replies, with mentions and
     * reactions on the first twenty comments.
     *
     * @param  Collection<int, CrmCase>  $cases
     * @param  Collection<int, User>  $staff
     */
    private function seedComments(Collection $cases, Collection $staff): void
    {
        $comments = new Collection;

        for ($index = 0; $index < self::COMMENTS - self::REPLIES; $index++) {
            $case = $cases[$index % $cases->count()];
            $author = $staff[$index % $staff->count()];

            $comments->push($case->comments()->create([
                'body' => '<p>'.fake()->sentence(12).'</p>',
                'commenter_id' => $author->getKey(),
                'commenter_type' => $author->getMorphClass(),
            ]));
        }

        for ($index = 0; $index < self::REPLIES; $index++) {
            /** @var Comment $parent */
            $parent = $comments[$index];
            $author = $staff[($index + 5) % $staff->count()];

            $comments->push($parent->commentable->comments()->create([
                'body' => '<p>'.fake()->sentence(10).'</p>',
                'parent_id' => $parent->getKey(),
                'commenter_id' => $author->getKey(),
                'commenter_type' => $author->getMorphClass(),
            ]));
        }

        foreach ($comments->take(self::MENTIONS)->values() as $index => $comment) {
            $mentioned = $staff[($index + 3) % $staff->count()];

            $comment->mentions()->attach($mentioned->getKey());
        }

        $reactions = ['thumbs_up', 'heart', 'celebrate', 'laugh'];

        foreach ($comments->take(self::REACTIONS)->values() as $index => $comment) {
            $reactor = $staff[($index + 7) % $staff->count()];

            $comment->reactions()->create([
                'commenter_id' => $reactor->getKey(),
                'commenter_type' => $reactor->getMorphClass(),
                'reaction' => $reactions[$index % count($reactions)],
            ]);
        }
    }
}
