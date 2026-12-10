<?php
namespace App\Filament\Resources;

use App\Filament\Concerns\Gated;
use App\Models\ActivityLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ActivityLogResource extends Resource
{
    use Gated;
    protected static ?string $model = ActivityLog::class;
    protected static string $perm = 'settings.manage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'Activity log';

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            Tables\Columns\TextColumn::make('user_id')->label('User')->state(fn (ActivityLog $r) => $r->user_id ? \App\Models\User::find($r->user_id)?->name : 'system'),
            Tables\Columns\TextColumn::make('action')->badge()->searchable(),
            Tables\Columns\TextColumn::make('subject_id')->label('Record #'),
            Tables\Columns\TextColumn::make('ip'),
        ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array { return ['index' => ActivityLogResource\Pages\ListActivityLogs::route('/')]; }
}
