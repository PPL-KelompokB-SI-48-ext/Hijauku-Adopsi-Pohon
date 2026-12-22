<?php

namespace App\Filament\Manager\Resources\AdoptionRequests\Tables;

use App\Actions\Adoptions\DecideAdoptionRequestAction;
use App\Filament\Shared\Tables\ListControls;
use App\Models\AdoptionRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdoptionRequestsTable
{
    private const STATUSES = [
        'submitted' => 'Menunggu Keputusan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'withdrawn' => 'Ditarik',
    ];

    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari pemohon atau kode pohon...')
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->placeholder('Semua Status')
                    ->native(false)
                    ->options(self::STATUSES),
            ])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                ViewAction::make()->label('Lihat')->authorize('view')->modalHeading('Detail permohonan adopsi')
                    ->schema([
                        TextEntry::make('tree.code')->label('Kode pohon')->placeholder('Belum ada'),
                        TextEntry::make('requester.name')->label('Pemohon')->placeholder('Belum ada'),
                        TextEntry::make('reason')->label('Alasan pengajuan')->placeholder('Belum ada'),
                        TextEntry::make('reviewer.name')->label('Pemeriksa')->placeholder('Belum ada'),
                        TextEntry::make('decision_reason')->label('Alasan keputusan')->placeholder('Belum ada'),
                    ]),
                self::decision('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Permohonan Adopsi')
                    ->modalDescription('Apakah Anda yakin ingin menyetujui permohonan adopsi ini?')
                    ->modalSubmitActionLabel('Ya, Setujui'),

                self::decision('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->modalHeading('Tolak Permohonan Adopsi')
                    ->modalDescription('Masukkan alasan penolakan permohonan adopsi.')
                    ->modalSubmitActionLabel('Tolak Permohonan')
                    ->schema([
                        Textarea::make('decision_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('Tuliskan alasan penolakan...')
                            ->required()
                            ->maxLength(1000)
                            ->rows(4),
                    ]),
            ])
            ->emptyStateHeading('Belum ada permohonan adopsi')
            ->emptyStateDescription('Permohonan adopsi dari warga akan muncul di halaman ini.')
            ->defaultSort('created_at', 'desc');
    }

    private static function decision(string $name): Action
    {
        return Action::make($name)
            ->button()
            ->size('xs')
            ->visible(fn (AdoptionRequest $record): bool => $record->status === 'submitted'
                && (bool) auth()->user()?->can('review', $record))
            ->action(function (AdoptionRequest $record, array $data) use ($name): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                $decision = $name === 'approve'
                    ? ['decision' => 'approved']
                    : ['decision' => 'rejected', 'decision_reason' => $data['decision_reason'] ?? null];

                app(DecideAdoptionRequestAction::class)->handle($actor, $record, $decision);
            });
    }

    private static function columns(): array
    {
        return [
            TextColumn::make('requester.name')
                ->label('Nama Pemohon')
                ->searchable()
                ->sortable(),

            TextColumn::make('tree.code')
                ->label('Kode Pohon')
                ->description(fn (AdoptionRequest $record): ?string => $record->tree?->species?->name)
                ->searchable()
                ->sortable(),

            TextColumn::make('reason')
                ->label('Alasan Pengajuan')
                ->limit(60)
                ->wrap(),

            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'draft'
                    ? 'Draf'
                    : (self::STATUSES[$state] ?? str($state)->headline()->toString()))
                ->color(fn (string $state): string => match ($state) {
                    'draft' => 'gray',
                    'submitted' => 'warning',
                    'approved' => 'success',
                    'rejected', 'withdrawn' => 'danger',
                    default => 'gray',
                }),

            TextColumn::make('decision_reason')
                ->label('Alasan Keputusan')
                ->state(fn (AdoptionRequest $record): string => $record->decision_reason ?: '-')
                ->limit(60)
                ->wrap(),

            TextColumn::make('created_at')
                ->label('Tanggal Pengajuan')
                ->dateTime('d M Y H:i')
                ->sortable(),
        ];
    }
}
