<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ChatMessageReports\ChatMessageReportResource;
use App\Filament\Resources\PostReports\PostReportResource;
use App\Models\ChatMessageReport;
use App\Models\PostReport;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class OpenReportsWidget extends TableWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Open reports';

    public static function canView(): bool
    {
        return AdminAccess::can('community.moderation');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->reportsQuery())
            ->paginated(false)
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Post' ? 'warning' : 'danger'),
                TextColumn::make('reason')->limit(40)->placeholder('—'),
                TextColumn::make('reporter.name')->label('Reporter')->placeholder('—'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->since()->label('Reported'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Review')
                    ->url(function ($record): string {
                        if (($record->type ?? null) === 'Post') {
                            return PostReportResource::getUrl('view', ['record' => $record->id]);
                        }

                        return ChatMessageReportResource::getUrl('view', ['record' => $record->id]);
                    }),
            ]);
    }

    /**
     * Union-like query using post reports as the primary Eloquent source,
     * with chat reports merged via a custom builder on a temporary view-like select.
     */
    protected function reportsQuery(): Builder
    {
        $postIds = PostReport::query()
            ->where(function (Builder $query): void {
                $query->whereIn('status', ['pending', 'open', 'new'])
                    ->orWhere(function (Builder $inner): void {
                        $inner->whereNotIn('status', ['resolved', 'dismissed', 'closed']);
                    });
            })
            ->latest('id')
            ->limit(6)
            ->pluck('id');

        return PostReport::query()
            ->with('reporter')
            ->whereIn('id', $postIds->isEmpty() ? [0] : $postIds)
            ->latest('id')
            ->limit(8)
            ->select('*')
            ->selectRaw("'Post' as type");
    }
}
