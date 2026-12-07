<?php

namespace App\Filament\Resources\PostReports;

use App\Filament\Resources\PostReports\Pages\EditPostReport;
use App\Filament\Resources\PostReports\Pages\ListPostReports;
use App\Filament\Resources\PostReports\Pages\ViewPostReport;
use App\Filament\Resources\PostReports\Schemas\PostReportForm;
use App\Filament\Resources\PostReports\Schemas\PostReportInfolist;
use App\Filament\Resources\PostReports\Tables\PostReportsTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\PostReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PostReportResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = 'community.moderation';

    protected static ?string $model = PostReport::class;

    protected static ?string $navigationLabel = 'Post reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['post.user', 'post.media', 'reporter']);
    }

    public static function form(Schema $schema): Schema
    {
        return PostReportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PostReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPostReports::route('/'),
            'view' => ViewPostReport::route('/{record}'),
            'edit' => EditPostReport::route('/{record}/edit'),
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
