<?php

namespace App\Filament\Shared\Tables;

use App\Filament\Shared\Actions\ResetTableControls;
use App\Models\Tree;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class WorkflowTableComponents
{
    /**
     * @param  array{
     *     columns: array<int, Column>,
     *     filters: array<int, BaseFilter>,
     *     actions: array<int, Action|ActionGroup>,
     *     searchPlaceholder: string,
     *     emptyHeading: string,
     *     emptyDescription: string,
     *     emptyIcon: string,
     *     defaultSortColumn: string,
     * }  $config
     */
    public static function configureStandardTable(Table $table, array $config): Table
    {
        return $table
            ->columns($config['columns'])
            ->filters($config['filters'], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActionsColumnLabel('Aksi')
            ->recordActions($config['actions'])
            ->searchPlaceholder($config['searchPlaceholder'])
            ->headerActions([
                ResetTableControls::make(),
            ])
            ->emptyStateHeading($config['emptyHeading'])
            ->emptyStateDescription($config['emptyDescription'])
            ->emptyStateIcon($config['emptyIcon'])
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->defaultSort($config['defaultSortColumn'], 'desc');
    }

    public static function treeColumn(): TextColumn
    {
        return TextColumn::make('tree.code')
            ->label('Pohon')
            ->description(fn (Model $record): ?string => $record->tree
                ? ($record->tree->species?->name.' - Petak '.$record->tree->plot?->code)
                : null)
            ->searchable()
            ->sortable();
    }

    public static function reviewStatusColumn(?callable $description = null, bool $sortable = false): TextColumn
    {
        $column = TextColumn::make('status')
            ->label('Status')
            ->badge()
            ->formatStateUsing(fn (string $state): string => match ($state) {
                'submitted', 'diajukan' => 'Diajukan',
                'verified', 'terverifikasi' => 'Terverifikasi',
                'returned', 'dikembalikan' => 'Dikembalikan',
                'draft' => 'Draf',
                default => ucfirst(str_replace('_', ' ', $state)),
            })
            ->color(fn (string $state): string => match ($state) {
                'submitted', 'diajukan' => 'warning',
                'verified', 'terverifikasi' => 'success',
                'returned', 'dikembalikan' => 'danger',
                'draft' => 'gray',
                default => 'gray',
            });

        if ($description !== null) {
            $column->description($description);
        }

        if ($sortable) {
            $column->sortable();
        }

        return $column;
    }

    public static function treeFilter(?callable $optionsResolver = null): SelectFilter
    {
        return SelectFilter::make('tree_id')
            ->label('Pohon')
            ->placeholder('Semua Pohon')
            ->options($optionsResolver ?? fn (): array => Tree::query()
                ->with('species')
                ->orderBy('code')
                ->get()
                ->mapWithKeys(fn (Tree $tree): array => [
                    $tree->id => $tree->code.($tree->species ? ' ('.$tree->species->name.')' : ''),
                ])
                ->all())
            ->searchable()
            ->preload();
    }

    public static function reviewStatusFilter(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label('Status')
            ->placeholder('Semua Status')
            ->options([
                'submitted' => 'Diajukan',
                'verified' => 'Terverifikasi',
                'returned' => 'Dikembalikan',
                'draft' => 'Draf',
            ])
            ->native(false);
    }

    public static function treeInfoField(): TextInput
    {
        return TextInput::make('tree_info')
            ->label('Pohon')
            ->formatStateUsing(fn (Model $record): string => $record->tree
                ? $record->tree->code.' ('.($record->tree->species?->name ?? '-').', Petak '.($record->tree->plot?->code ?? '-').')'
                : '-')
            ->disabled();
    }

    public static function statusInfoField(string $label = 'Status'): TextInput
    {
        return TextInput::make('status_info')
            ->label($label)
            ->formatStateUsing(fn (Model $record): string => match ($record->status) {
                'submitted' => 'Diajukan (Menunggu verifikasi pengelola)',
                'verified' => 'Terverifikasi',
                'returned' => 'Dikembalikan',
                'draft' => 'Draf',
                default => ucfirst((string) $record->status),
            })
            ->disabled();
    }

    public static function verifierInfoField(): TextInput
    {
        return TextInput::make('verifier_info')
            ->label('Diverifikasi / Ditinjau Oleh')
            ->formatStateUsing(fn (Model $record): string => $record->verifier
                ? $record->verifier->name.' pada '.($record->verified_at?->format('d M Y H:i') ?? '-')
                : '-')
            ->disabled()
            ->visible(fn (Model $record): bool => ! empty($record->verified_by));
    }

    public static function photoDownloadField(string $routeName): Placeholder
    {
        return Placeholder::make('photo_download')
            ->label('Bukti Foto Privat')
            ->columnSpanFull()
            ->visible(fn (Model $record): bool => ! empty($record->photo_path))
            ->content(fn (Model $record): HtmlString => new HtmlString(
                '<a href="'.e(route($routeName, $record)).'" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Unduh Bukti Foto</a>'
            ));
    }

    public static function renderAuditSummary(Model $record, bool $includeChanges = true): HtmlString
    {
        $logs = method_exists($record, 'getAuditSummary') ? $record->getAuditSummary() : [];
        if (empty($logs)) {
            return new HtmlString('<p class="text-xs text-gray-500 italic">Belum ada riwayat audit tercatat.</p>');
        }

        $cards = array_map(
            fn (array $log): string => self::renderAuditCard($log, $includeChanges),
            $logs,
        );

        return new HtmlString('<div class="space-y-2 mt-1">'.implode('', $cards).'</div>');
    }

    /**
     * @param  array<int, Component>  $form
     */
    public static function viewAction(string $modalHeading, array $form): ViewAction
    {
        return ViewAction::make('view')
            ->label('Lihat')
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->modalHeading($modalHeading)
            ->form($form);
    }

    /**
     * @param  array{modalHeading: string, modalDescription: string, actionClass: class-string, successTitle: string}  $config
     */
    public static function verifyAction(array $config): Action
    {
        $actionClass = $config['actionClass'];
        $successTitle = $config['successTitle'];

        return Action::make('verify')
            ->label('Verifikasi')
            ->icon(Heroicon::OutlinedCheck)
            ->button()
            ->color('success')
            ->size('xs')
            ->visible(fn (Model $record): bool => auth()->user()?->can('verify', $record) && $record->status === 'submitted')
            ->requiresConfirmation()
            ->modalHeading($config['modalHeading'])
            ->modalDescription($config['modalDescription'])
            ->modalSubmitActionLabel('Ya, Verifikasi')
            ->action(function (Model $record) use ($actionClass, $successTitle): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app($actionClass)->handle($actor, $record);

                Notification::make()
                    ->title($successTitle)
                    ->success()
                    ->send();
            });
    }

    /**
     * @param  array{modalHeading: string, modalDescription: string, placeholder: string, helperText: string, actionClass: class-string, warningTitle: string, reasonLabel?: string, allowedStatuses?: list<string>}  $config
     */
    public static function returnAction(array $config): Action
    {
        $actionClass = $config['actionClass'];
        $warningTitle = $config['warningTitle'];
        $allowedStatuses = $config['allowedStatuses'] ?? ['submitted'];

        return Action::make('return')
            ->label('Kembalikan')
            ->icon(Heroicon::OutlinedXMark)
            ->button()
            ->outlined()
            ->color('danger')
            ->size('xs')
            ->visible(fn (Model $record): bool => auth()->user()?->can('verify', $record) && in_array($record->status, $allowedStatuses, true))
            ->modalHeading($config['modalHeading'])
            ->modalDescription($config['modalDescription'])
            ->modalSubmitActionLabel('Kembalikan Laporan')
            ->form([
                Textarea::make('review_note')
                    ->label($config['reasonLabel'] ?? 'Alasan Pengembalian')
                    ->placeholder($config['placeholder'])
                    ->required()
                    ->minLength(5)
                    ->maxLength(1000)
                    ->rows(3)
                    ->helperText($config['helperText']),
            ])
            ->action(function (Model $record, array $data) use ($actionClass, $warningTitle): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app($actionClass)->handle($actor, $record, $data);

                Notification::make()
                    ->title($warningTitle)
                    ->warning()
                    ->send();
            });
    }

    /**
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        return [
            'low' => 'Rendah',
            'normal' => 'Normal',
            'high' => 'Tinggi',
            'urgent' => 'Mendesak',
        ];
    }

    public static function privatePhotoUpload(string $directory, string $label, string $helperText): FileUpload
    {
        return FileUpload::make('photo')
            ->label($label)
            ->disk('private')
            ->directory($directory)
            ->visibility('private')
            ->preventFilePathTampering()
            ->image()
            ->maxSize(5120)
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->helperText($helperText);
    }

    /**
     * @param  array{modalHeading: string, modalDescription: string, fields: array<int, Component>, reasonPlaceholder: string, actionClass: class-string, successTitle: string}  $config
     */
    public static function correctAction(array $config): Action
    {
        $actionClass = $config['actionClass'];
        $successTitle = $config['successTitle'];

        return Action::make('correct')
            ->label('Koreksi')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->visible(fn (Model $record): bool => auth()->user()?->can('update', $record) && $record->status === 'verified')
            ->modalHeading($config['modalHeading'])
            ->modalDescription($config['modalDescription'])
            ->modalSubmitActionLabel('Simpan Keputusan Koreksi')
            ->form([
                ...$config['fields'],
                Textarea::make('reason')
                    ->label('Alasan Keputusan Koreksi')
                    ->placeholder($config['reasonPlaceholder'])
                    ->required()
                    ->minLength(5)
                    ->maxLength(1000)
                    ->rows(3)
                    ->helperText('Alasan keputusan wajib diisi dan akan dicatat dalam audit log sistem (bukan edit diam-diam).'),
            ])
            ->action(function (Model $record, array $data) use ($actionClass, $successTitle): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app($actionClass)->handle($actor, $record, $data);

                Notification::make()
                    ->title($successTitle)
                    ->success()
                    ->send();
            });
    }

    /**
     * @param  array<string, mixed>  $log
     */
    private static function renderAuditCard(array $log, bool $includeChanges): string
    {
        $badgeColor = match ($log['to_status'] ?? null) {
            'verified' => 'background:#dcfce7; color:#166534; border:1px solid #bbf7d0;',
            'returned' => 'background:#fee2e2; color:#991b1b; border:1px solid #fecaca;',
            'submitted' => 'background:#fef3c7; color:#92400e; border:1px solid #fde68a;',
            default => 'background:#f3f4f6; color:#374151; border:1px solid #e5e7eb;',
        };

        $noteHtml = ! empty($log['note'])
            ? '<div class="text-xs mt-1 text-gray-600 bg-gray-50 p-2 rounded border border-gray-100"><strong>Catatan / Alasan:</strong> '.e((string) $log['note']).'</div>'
            : '';

        $changesHtml = ($includeChanges && ! empty($log['changes']))
            ? '<div class="text-xs mt-1 text-gray-500">Perubahan data: '.e(json_encode($log['changes'], JSON_UNESCAPED_UNICODE)).'</div>'
            : '';

        return sprintf(
            '<div class="p-2.5 rounded-lg border border-gray-200 bg-white shadow-xs">
                <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                    <span class="font-medium text-gray-700">%s (%s)</span>
                    <span>%s</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-xs text-gray-800">%s</span>
                    <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full" style="%s">%s</span>
                </div>
                %s
                %s
            </div>',
            e((string) ($log['actor'] ?? '-')),
            e((string) ($log['role'] ?? '-')),
            e((string) ($log['time'] ?? '-')),
            e((string) ($log['action'] ?? '-')),
            $badgeColor,
            e(ucfirst((string) ($log['to_status'] ?? '-'))),
            $noteHtml,
            $changesHtml,
        );
    }
}
