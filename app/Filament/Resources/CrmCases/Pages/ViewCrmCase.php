<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmCases\Pages;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Relaticle\Comments\Filament\Actions\CommentsAction;

class ViewCrmCase extends ViewRecord
{
    protected static string $resource = CrmCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CommentsAction::make(),
            EditAction::make(),
        ];
    }
}
