<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Modules\PublicPortal\Models\Announcement;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $navigationLabel = 'Pengumuman';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->schema([
            TextInput::make('title')->label('Judul')->required()->maxLength(200),
            Textarea::make('body')->label('Isi')->rows(6)->required()->columnSpanFull(),
            Toggle::make('is_published')->label('Terbitkan')->default(false),
            DateTimePicker::make('published_at')->label('Waktu terbit')->default(now()),
        ])->columns(2)]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('title')->label('Judul')->searchable(),
            IconColumn::make('is_published')->label('Terbit')->boolean(),
            TextColumn::make('published_at')->label('Waktu terbit')->dateTime('d M Y H:i')->placeholder('-'),
            TextColumn::make('author.name')->label('Penulis')->placeholder('-'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('announcement.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('announcement.manage') ?? false;
    }

    public static function getPages(): array
    {
        return ['index' => ListAnnouncements::route('/'), 'create' => CreateAnnouncement::route('/create'), 'edit' => EditAnnouncement::route('/{record}/edit')];
    }
}
