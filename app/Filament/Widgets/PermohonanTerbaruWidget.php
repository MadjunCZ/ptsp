<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\PermohonanMasuk;
use App\Models\Permohonan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PermohonanTerbaruWidget extends TableWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Permohonan Terbaru')
            ->query(PermohonanMasuk::getScopedQuery()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('no_tiket')->label('No. Tiket')->weight('bold'),
                TextColumn::make('nama_lengkap')->label('Pemohon'),
                TextColumn::make('layanan.kategori_seksi')
                    ->label('Seksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => str_replace('_', ' ', $state ?? '-')),
                TextColumn::make('layanan.nama')->label('Jenis Layanan')->limit(40),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Permohonan $r): string => $r->display_status)
                    ->color(fn (string $state): string => match ($state) {
                        Permohonan::STATUS_SELESAI   => 'success',
                        Permohonan::STATUS_PROSES    => 'info',
                        Permohonan::STATUS_DITERIMA  => 'primary',
                        Permohonan::STATUS_PERBAIKAN => 'danger',
                        default                      => 'warning',
                    }),
            ])
            ->recordActions([
                Action::make('proses')
                    ->label('Detail')
                    ->url(fn (Permohonan $record): string => PermohonanMasuk::getUrl(['ticket' => $record->no_tiket])),
            ]);
    }
}