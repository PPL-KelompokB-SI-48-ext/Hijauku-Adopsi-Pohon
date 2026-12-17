<?php

namespace App\Filament\Manager\Resources\CarePlans\Schemas;

use App\Models\FieldAssignment;
use App\Models\Tree;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CarePlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tree_id')
                    ->label('Pohon')
                    ->placeholder('Pilih pohon...')
                    ->options(function () {
                        return Tree::query()
                            ->with(['species', 'plot'])
                            ->get()
                            ->mapWithKeys(function (Tree $tree) {
                                $label = $tree->code;
                                if ($tree->species) {
                                    $label .= ' - '.$tree->species->name;
                                }
                                if ($tree->plot) {
                                    $label .= ' (Petak '.$tree->plot->code.')';
                                }

                                return [$tree->id => $label];
                            });
                    })
                    ->searchable()
                    ->required()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                        $currentAssignmentId = $get('assignment_id');

                        if (empty($currentAssignmentId)) {
                            return;
                        }

                        $assignment = FieldAssignment::query()->find($currentAssignmentId);

                        if ($assignment && $assignment->tree_id !== null && (int) $assignment->tree_id !== (int) $state) {
                            $set('assignment_id', null);
                        }
                    }),

                Select::make('assignment_id')
                    ->label('Penugasan Lapangan (Opsional)')
                    ->placeholder('Pilih penugasan (opsional)...')
                    ->options(function (Get $get): array {
                        $treeId = $get('tree_id');

                        return FieldAssignment::query()
                            ->with('assignee')
                            ->where(function ($query) use ($treeId): void {
                                if ($treeId) {
                                    $query->where('tree_id', (int) $treeId)
                                        ->orWhereNull('tree_id');
                                } else {
                                    $query->whereNull('tree_id');
                                }
                            })
                            ->get()
                            ->mapWithKeys(function (FieldAssignment $assignment): array {
                                $label = 'TGS-'.str_pad((string) $assignment->id, 4, '0', STR_PAD_LEFT);
                                if ($assignment->assignee) {
                                    $label .= ' ('.$assignment->assignee->name.')';
                                }

                                return [$assignment->id => $label];
                            })
                            ->all();
                    })
                    ->searchable()
                    ->nullable()
                    ->helperText('Rencana bisa langsung dibuat tanpa penugasan (D-001).'),

                DatePicker::make('planned_on')
                    ->label('Tanggal Target')
                    ->required()
                    ->native(false)
                    ->columnSpan(1),

                Select::make('priority')
                    ->label('Prioritas')
                    ->options([
                        'low' => 'Rendah',
                        'normal' => 'Normal',
                        'high' => 'Tinggi',
                        'urgent' => 'Mendesak',
                    ])
                    ->default('normal')
                    ->required()
                    ->columnSpan(1)
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->helperText(fn (string $operation): ?string => $operation !== 'create' ? 'Gunakan aksi "Ubah Prioritas" pada tabel untuk memperbarui prioritas dengan alasan.' : null),

                Textarea::make('action')
                    ->label('Aksi Perawatan')
                    ->placeholder('Contoh: Pemupukan organik berkala dan penggemburan tanah...')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000)
                    ->columnSpanFull()
                    ->helperText('Jelaskan tindakan teknis perawatan yang direncanakan.'),
            ])
            ->columns(2);
    }
}
