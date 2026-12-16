<?php

namespace App\Filament\Resources\Complaints;

use App\Filament\Resources\Complaints\Pages\ListComplaints;
use App\Modules\PublicPortal\Models\Complaint;
use App\Modules\PublicPortal\Models\ComplaintReply;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;

    protected static ?string $navigationLabel = 'Pengaduan Masyarakat';

    protected static ?string $modelLabel = 'Pengaduan';

    protected static ?string $pluralModelLabel = 'Pengaduan Masyarakat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 21;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('ticket_number')->label('Tiket'),
                TextEntry::make('user.name')->label('Pengadu'),
                TextEntry::make('subject')->label('Subjek'),
                TextEntry::make('status')->label('Status'),
                TextEntry::make('message')->label('Isi')->columnSpanFull(),
            ])->columns(2),
            RepeatableEntry::make('replies')->label('Balasan')->schema([
                TextEntry::make('user.name')->label('Oleh'),
                TextEntry::make('message')->label('Pesan'),
                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('user'))->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('ticket_number')->label('Tiket')->searchable(),
            TextColumn::make('user.name')->label('Pengadu'),
            TextColumn::make('subject')->label('Subjek')->searchable(),
            TextColumn::make('status')->label('Status')->badge()
                ->color(fn (string $state): string => match ($state) {
                    'selesai' => 'success', 'diproses' => 'warning', default => 'danger',
                }),
            TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options(['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai']),
        ])->recordActions([
            ViewAction::make(),
            Action::make('reply')
                ->label('Balas')
                ->visible(fn (): bool => auth()->user()?->can('complaint.reply') ?? false)
                ->form([
                    Textarea::make('message')->label('Balasan')->required(),
                    Select::make('status')->label('Status pengaduan')
                        ->options(['diproses' => 'Diproses', 'selesai' => 'Selesai'])->default('diproses'),
                ])
                ->action(function (Complaint $record, array $data): void {
                    ComplaintReply::create([
                        'complaint_id' => $record->id,
                        'user_id' => auth()->id(),
                        'message' => $data['message'],
                    ]);

                    $record->forceFill(['status' => $data['status']])->save();

                    Notification::make()->title('Balasan terkirim')->success()->send();
                }),
        ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->canAny(['complaint.reply', 'announcement.manage']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListComplaints::route('/')];
    }
}
