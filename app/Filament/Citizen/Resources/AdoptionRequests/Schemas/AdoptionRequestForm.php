<?php

namespace App\Filament\Citizen\Resources\AdoptionRequests\Schemas;

use App\Models\Tree;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AdoptionRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = auth()->user();

        $options = $user instanceof User
            ? Tree::query()
                ->eligibleForAdoptionRequest($user)
                ->with('species')
                ->get()
                ->mapWithKeys(fn (Tree $tree) => [
                    $tree->id => $tree->code.' - '.$tree->species->name,
                ])
                ->all()
            : [];

        return $schema->components([
            Select::make('tree_id')
                ->label('Pohon')
                ->helperText(
                    'Pilih pohon yang tersedia dan belum memiliki permohonan aktif dari akun Anda.'
                )
                ->options($options)
                ->searchable()
                ->required(),

            Textarea::make('reason')
                ->label('Alasan Adopsi')
                ->placeholder(
                    'Tuliskan alasan Anda ingin mengadopsi pohon ini.'
                )
                ->required()
                ->maxLength(1000),
        ]);
    }
}
