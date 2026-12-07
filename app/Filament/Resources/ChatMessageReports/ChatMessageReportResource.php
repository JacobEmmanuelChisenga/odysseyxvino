<?php

namespace App\Filament\Resources\ChatMessageReports;

use App\Filament\Resources\ChatMessageReports\Pages\EditChatMessageReport;
use App\Filament\Resources\ChatMessageReports\Pages\ListChatMessageReports;
use App\Filament\Resources\ChatMessageReports\Pages\ViewChatMessageReport;
use App\Filament\Resources\ChatMessageReports\Schemas\ChatMessageReportForm;
use App\Filament\Resources\ChatMessageReports\Schemas\ChatMessageReportInfolist;
use App\Filament\Resources\ChatMessageReports\Tables\ChatMessageReportsTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\ChatMessageReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ChatMessageReportResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'community.moderation';

    protected static ?string $model = ChatMessageReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Chat reports';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['message.user', 'reporter'])
            ->latest('id');
    }

    public static function form(Schema $schema): Schema
    {
        return ChatMessageReportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ChatMessageReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChatMessageReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatMessageReports::route('/'),
            'view' => ViewChatMessageReport::route('/{record}'),
            'edit' => EditChatMessageReport::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
