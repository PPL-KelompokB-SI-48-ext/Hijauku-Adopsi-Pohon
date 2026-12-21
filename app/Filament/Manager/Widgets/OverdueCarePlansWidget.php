<?php

namespace App\Filament\Manager\Widgets;

use App\Actions\CarePlans\UpdateCarePlanPriority;
use App\Filament\Manager\Resources\CarePlans\CarePlanResource;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\CarePlan;
use App\Models\Site;
use App\Models\Tree;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class OverdueCarePlansWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isManager();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                CarePlan::query()
                    ->overdue()
                    ->with(['tree.species', 'tree.plot.site', 'assignment.assignee'])
            )
            ->heading('Perawatan Perlu Perhatian')
            ->description('Jadwal perawatan pohon prioritas tinggi')
            ->headerActions([
                Action::make('view_all_plans')
                    ->label('Lihat Semua Agenda →')
                    ->link()
                    ->color('primary')
                    ->url(fn (): string => CarePlanResource::getUrl('index')),
            ])
            ->columns(self::columns())
            ->filters(self::filters())
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                self::viewAction(),
                ActionGroup::make([self::changePriorityAction()])
                    ->icon(Heroicon::OutlinedEllipsisHorizontal)
                    ->color('gray')
                    ->size('xs'),
            ])
            ->emptyStateHeading('Tidak ada rencana perawatan terlambat')
            ->emptyStateDescription('Semua rencana perawatan berjalan sesuai target atau telah terverifikasi.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false)
            ->defaultSort('planned_on', 'asc');
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('tree.code')
                ->label('Pohon')
                ->description(fn (CarePlan $record): ?string => $record->tree
                    ? trim(($record->tree->species?->name ?? '').' • Petak '.($record->tree->plot?->code ?? '-'))
                    : null)
                ->wrap(),

            TextColumn::make('action')
                ->label('Rencana / Target')
                ->limit(32)
                ->wrap(),

            TextColumn::make('planned_on')
                ->label('Tenggat')
                ->date('d M Y')
                ->color('danger'),

            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (string $state, CarePlan $record): string => $record->isOverdue()
                    ? 'Terlambat'
                    : match ($state) {
                        'draft' => 'Draf',
                        'published' => 'Terbit',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => ucfirst($state),
                    })
                ->color(fn (string $state, CarePlan $record): string => $record->isOverdue()
                    ? 'danger'
                    : match ($state) {
                        'draft' => 'gray',
                        'published' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    private static function filters(): array
    {
        return [
            SelectFilter::make('tree_id')
                ->label('Pohon')
                ->placeholder('Semua Pohon')
                ->options(fn () => Tree::query()->pluck('code', 'id'))
                ->searchable(),

            SelectFilter::make('site_id')
                ->label('Lokasi')
                ->placeholder('Semua Lokasi')
                ->options(fn () => Site::query()->pluck('name', 'id'))
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        $query->whereHas('tree.plot', fn (Builder $q) => $q->where('site_id', $data['value']));
                    }

                    return $query;
                })
                ->searchable(),
        ];
    }

    private static function viewAction(): ViewAction
    {
        return ViewAction::make('view')
            ->label('Lihat')
            ->link()
            ->color('primary')
            ->size('xs')
            ->modalHeading('Detail Rencana Perawatan')
            ->form([
                WorkflowTableComponents::treeInfoField(),
                TextInput::make('site_info')
                    ->label('Lokasi')
                    ->formatStateUsing(fn (CarePlan $record): string => $record->tree?->plot?->site?->name ?? '-')
                    ->disabled(),
                DatePicker::make('planned_on')
                    ->label('Tanggal Target')
                    ->disabled(),
                TextInput::make('priority_info')
                    ->label('Prioritas')
                    ->formatStateUsing(fn (CarePlan $record): string => WorkflowTableComponents::priorityOptions()[$record->priority ?? 'normal'] ?? 'Normal')
                    ->disabled(),
                Textarea::make('action')
                    ->label('Rencana / Target Tindakan')
                    ->rows(3)
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }

    private static function changePriorityAction(): Action
    {
        return Action::make('change_priority')
            ->label('Ubah Prioritas')
            ->icon(Heroicon::OutlinedFlag)
            ->modalHeading('Ubah Prioritas Rencana Terlambat')
            ->modalDescription('Perbarui prioritas tindakan untuk rencana yang terlambat ini.')
            ->modalSubmitActionLabel('Simpan Prioritas')
            ->form([
                Select::make('priority')
                    ->label('Tingkat Prioritas')
                    ->options(WorkflowTableComponents::priorityOptions())
                    ->default(fn (CarePlan $record): string => $record->priority ?? 'normal')
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan Perubahan')
                    ->placeholder('Contoh: Rencana terlambat membutuhkan penanganan segera...')
                    ->required()
                    ->minLength(3)
                    ->maxLength(500)
                    ->rows(3)
                    ->helperText('Alasan perubahan akan tercatat dalam audit log sistem.'),
            ])
            ->action(function (CarePlan $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(UpdateCarePlanPriority::class)->handle($actor, $record, $data);

                Notification::make()
                    ->title('Prioritas berhasil diperbarui.')
                    ->success()
                    ->send();
            });
    }
}
