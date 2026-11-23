<?php

declare(strict_types=1);

namespace App\Filament\Resources\Boards\Pages;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Filament\Resources\Boards\BoardResource;
use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Models\BoardCase;
use App\Models\CrmCase;
use App\Models\User;
use App\Support\CaseTerminology;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Relaticle\Flowforge\Board;
use Relaticle\Flowforge\BoardResourcePage;
use Relaticle\Flowforge\Column;
use Relaticle\Flowforge\Services\DecimalPosition;

/**
 * The kanban view of one board: every case placed on it, in its column and order.
 */
class ViewBoard extends BoardResourcePage
{
    use InteractsWithRecord;

    protected static string $resource = BoardResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    public function board(Board $board): Board
    {
        return $board
            ->query(fn (): Builder => BoardCase::query()
                ->where('board_id', $this->getRecord()->getKey())
                ->with(['case.customer', 'case.assignee']))
            ->recordTitleAttribute('case.title')
            ->columnIdentifier('status')
            ->positionIdentifier('position')
            ->cardLabel(CaseTerminology::singular())
            ->pluralCardLabel(CaseTerminology::plural())
            ->columns($this->statusColumns())
            ->searchable(['case.title'])
            ->filters([
                SelectFilter::make('assignee_id')
                    ->label('Assignee')
                    ->options(fn (): array => User::query()->assignable()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('case', fn (Builder $cases): Builder => $cases->where('assignee_id', $data['value']))
                        : $query),
                SelectFilter::make('priority')
                    ->label('Priority')
                    ->options(CasePriority::class)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('case', fn (Builder $cases): Builder => $cases->where('priority', $data['value']))
                        : $query),
            ])
            ->cardSchema(fn (Schema $schema): Schema => $schema
                ->components([
                    TextEntry::make('case.customer.name')
                        ->label('Customer')
                        ->placeholder('No customer'),
                    TextEntry::make('case.assignee.name')
                        ->label('Assignee')
                        ->placeholder('Unassigned'),
                    TextEntry::make('case.priority')
                        ->label('Priority')
                        ->badge(),
                    TextEntry::make('case.amount')
                        ->label('Amount')
                        ->money('USD'),
                    TextEntry::make('case.due_date')
                        ->label('Due date')
                        ->date('M j, Y')
                        ->placeholder('No due date'),
                ])
                ->columns(2))
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (BoardCase $record): string => CrmCaseResource::getUrl('edit', ['record' => $record->case_id])),
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (BoardCase $record): string => CrmCaseResource::getUrl('edit', ['record' => $record->case_id])),
                Action::make('unlink')
                    ->label('Unlink')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The record stays in the CRM; it is only removed from this board.')
                    ->action(function (BoardCase $record): void {
                        abort_unless(Gate::allows('update', $record->case), 403);

                        $record->delete();
                    }),
            ])
            ->cardAction('open')
            ->headerToolbar();
    }

    /**
     * Authorization is checked on the server: a forbidden user may not move a
     * card by calling the Livewire method directly.
     */
    public function moveCard(
        string $cardId,
        string $targetColumnId,
        ?string $afterCardId = null,
        ?string $beforeCardId = null
    ): void {
        $card = BoardCase::query()
            ->where('board_id', $this->getRecord()->getKey())
            ->findOrFail($cardId);

        abort_unless(Gate::allows('update', $card->case), 403);

        parent::moveCard($cardId, $targetColumnId, $afterCardId, $beforeCardId);
    }

    /**
     * @return array<int, Column>
     */
    private function statusColumns(): array
    {
        return array_map(
            fn (CaseStatus $status): Column => Column::make($status->value)
                ->label($status->getLabel())
                ->color($status->getColor()),
            CaseStatus::cases(),
        );
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->addCaseAction(),
            EditAction::make(),
        ];
    }

    /**
     * Place existing records on this board; the card starts in the record's
     * current status, at the end of that column.
     */
    private function addCaseAction(): Action
    {
        return Action::make('addCase')
            ->label('Add '.CaseTerminology::lowerSingular())
            ->icon(Heroicon::OutlinedPlus)
            ->schema([
                Select::make('case_ids')
                    ->label(CaseTerminology::plural())
                    ->multiple()
                    ->searchable()
                    ->required()
                    ->options(fn (): array => CrmCase::query()
                        ->whereNotIn('id', BoardCase::query()
                            ->where('board_id', $this->getRecord()->getKey())
                            ->select('case_id'))
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all()),
            ])
            ->action(function (array $data): void {
                $caseIds = array_map('intval', (array) ($data['case_ids'] ?? []));

                DB::transaction(function () use ($caseIds): void {
                    $cases = CrmCase::query()->whereIn('id', $caseIds)->get();

                    foreach ($cases as $case) {
                        if (! Gate::allows('update', $case)) {
                            abort(403);
                        }

                        $status = $case->status->value;

                        BoardCase::query()->create([
                            'board_id' => $this->getRecord()->getKey(),
                            'case_id' => $case->getKey(),
                            'status' => $status,
                            'position' => $this->nextPosition($status),
                        ]);
                    }
                });
            })
            ->successNotificationTitle('Added to the board');
    }

    private function nextPosition(string $status): string
    {
        $last = BoardCase::query()
            ->where('board_id', $this->getRecord()->getKey())
            ->where('status', $status)
            ->max('position');

        return $last === null
            ? DecimalPosition::forEmptyColumn()
            : DecimalPosition::after((string) $last);
    }
}
