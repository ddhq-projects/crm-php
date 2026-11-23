<?php

namespace App\Filament\Resources\CrmCases\Pages;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmCases extends ListRecords
{
    protected static string $resource = CrmCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
