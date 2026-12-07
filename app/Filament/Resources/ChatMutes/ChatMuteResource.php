<?php

namespace App\Filament\Resources\ChatMutes;

use App\Filament\Resources\ChatMutes\Pages\CreateChatMute;
use App\Filament\Resources\ChatMutes\Pages\EditChatMute;
use App\Filament\Resources\ChatMutes\Pages\ListChatMutes;
use App\Filament\Resources\ChatMutes\Pages\ViewChatMute;
use App\Filament\Resources\ChatMutes\Schemas\ChatMuteForm;
use App\Filament\Resources\ChatMutes\Schemas\ChatMuteInfolist;
use App\Filament\Resources\ChatMutes\Tables\ChatMutesTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\ChatMute;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ChatMuteResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'community.moderation';

    protected static ?string $model = ChatMute::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSpeakerXMark;

    protected static string|UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Chat mutes';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'mutedByUser'])->latest('id');
    }

    public static function form(Schema $schema): Schema
    {
        return ChatMuteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ChatMuteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChatMutesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatMutes::route('/'),
            'create' => CreateChatMute::route('/create'),
            'view' => ViewChatMute::route('/{record}'),
            'edit' => EditChatMute::route('/{record}/edit'),
        ];
    }
}
