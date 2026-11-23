<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\Pages;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Relaticle\Comments\Filament\Actions\CommentsAction;

class EditCrmCase extends EditRecord
{
    protected static string $resource = CrmCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CommentsAction::make(),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
