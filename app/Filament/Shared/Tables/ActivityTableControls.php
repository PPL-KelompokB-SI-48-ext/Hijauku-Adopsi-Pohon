<?php

namespace App\Filament\Shared\Tables;

use App\Models\Activity;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class ActivityTableControls
{
    public const DISPLAY_DATE_FORMAT = 'd M Y, H:i';

    public const DISPLAY_END_TIME_FORMAT = 'H:i';

    /**
     * @return array<string, string>
     */
    public static function kindLabels(): array
    {
        return [
            'care' => 'Perawatan',
            'planting' => 'Penanaman',
            'maintenance' => 'Pemeliharaan',
            'socialization' => 'Sosialisasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            'draft' => 'Draf',
            'open' => 'Terbuka',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public static function kindColumn(): TextColumn
    {
        return TextColumn::make('kind')
            ->label('Jenis')
            ->badge()
            ->formatStateUsing(fn (string $state): string => self::kindLabels()[$state] ?? ucfirst(str_replace('_', ' ', $state)))
            ->color(fn (string $state): string => match ($state) {
                'care' => 'info',
                'planting' => 'success',
                'maintenance' => 'warning',
                'socialization' => 'gray',
                default => 'primary',
            });
    }

    public static function kindFilter(): SelectFilter
    {
        return SelectFilter::make('kind')
            ->label('Jenis')
            ->placeholder('Semua Jenis')
            ->options(self::kindLabels())
            ->native(false);
    }

    public static function scheduleColumn(): TextColumn
    {
        return TextColumn::make('schedule')
            ->label('Jadwal Pelaksanaan')
            ->state(fn (Activity $record): string => $record->starts_at->format(self::DISPLAY_DATE_FORMAT)
                .' - '.$record->ends_at->format(self::DISPLAY_END_TIME_FORMAT).' WIB');
    }

    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')
            ->label('Status')
            ->badge()
            ->formatStateUsing(fn (string $state): string => self::statusLabels()[$state] ?? ucfirst(str_replace('_', ' ', $state)))
            ->color(fn (string $state): string => match ($state) {
                'draft' => 'warning',
                'open' => 'success',
                'completed' => 'gray',
                'cancelled' => 'danger',
                default => 'info',
            });
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label('Status')
            ->placeholder('Semua Status')
            ->options(self::statusLabels())
            ->native(false);
    }

    /**
     * @return array<int, TextInput|Checkbox>
     */
    public static function quotaFormComponents(Activity $record, string $label, string $helperText): array
    {
        $activeCount = $record->registrations()->where('status', '!=', 'cancelled')->count();

        return [
            TextInput::make('quota')
                ->label($label)
                ->numeric()
                ->minValue(1)
                ->maxValue(65535)
                ->default($record->quota)
                ->helperText($helperText)
                ->validationMessages([
                    'numeric' => 'Kuota berupa bilangan positif bila diisi.',
                    'min' => 'Kuota berupa bilangan positif bila diisi.',
                ]),
            Checkbox::make('confirm_quota_change')
                ->label('Saya mengonfirmasi perubahan kuota kegiatan ini.')
                ->visible($activeCount > 0)
                ->helperText("Perhatian: Kegiatan ini sudah memiliki {$activeCount} pendaftar. Konfirmasi diperlukan untuk mengubah kuota."),
        ];
    }

    public static function reasonTextarea(
        string $label,
        string $placeholder,
        string $helperText,
        string $entityLabel,
    ): Textarea {
        return Textarea::make('reason')
            ->label($label)
            ->required()
            ->minLength(5)
            ->maxLength(500)
            ->placeholder($placeholder)
            ->helperText($helperText)
            ->validationMessages([
                'required' => "{$entityLabel} wajib diisi.",
                'min' => "{$entityLabel} minimal 5 karakter.",
                'max' => "{$entityLabel} tidak boleh melebihi 500 karakter.",
            ]);
    }

    /**
     * @param  array{
     *   label: string,
     *   icon: string,
     *   color: string,
     *   visible: Closure,
     *   heading: string,
     *   description: string,
     *   submitLabel: string,
     *   form: array<int, mixed>|Closure,
     *   actionClass: class-string,
     *   notificationTitle: string,
     *   dangerNotification?: bool
     * }  $config
     */
    public static function lifecycleAction(string $name, array $config): Action
    {
        $actionClass = $config['actionClass'];
        $notificationTitle = $config['notificationTitle'];
        $dangerNotification = $config['dangerNotification'] ?? false;

        return Action::make($name)
            ->label($config['label'])
            ->icon($config['icon'])
            ->color($config['color'])
            ->visible($config['visible'])
            ->modalHeading($config['heading'])
            ->modalDescription($config['description'])
            ->modalSubmitActionLabel($config['submitLabel'])
            ->form($config['form'])
            ->action(function (Activity $record, array $data) use ($actionClass, $notificationTitle, $dangerNotification): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app($actionClass)->handle($actor, $record, $data);

                $notification = Notification::make()->title($notificationTitle);
                $dangerNotification ? $notification->danger() : $notification->success();
                $notification->send();
            });
    }

    /**
     * @param  class-string  $resourceClass
     */
    public static function filteredResourceAction(string $name, string $label, string $icon, string $color, string $resourceClass): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (): bool => auth()->user()?->isManager() ?? false)
            ->url(fn (Activity $record): string => $resourceClass::getUrl('index', [
                'tableFilters' => [
                    'activity_id' => [
                        'value' => $record->getKey(),
                    ],
                ],
            ]));
    }
}
