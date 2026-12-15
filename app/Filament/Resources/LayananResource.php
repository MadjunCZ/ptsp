<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LayananResource\Pages;
use App\Models\Layanan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class LayananResource extends Resource
{
    protected static ?string $model = Layanan::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Master Layanan';
    protected static ?string $modelLabel = 'Layanan';
    protected static ?string $pluralModelLabel = 'Master Layanan';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('layanan.view'));
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('layanan.manage'));
    }

    public static function canEdit($record): bool
    {
        return static::canCreate();
    }

    public static function canDelete($record): bool
    {
        return static::canCreate();
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Layanan::where('is_active', true)->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama Layanan')
                ->columns(2)
                ->schema([
                    Select::make('kategori_seksi')
                        ->label('Kategori Seksi / Penyelenggara')
                        ->options(Layanan::KATEGORI_OPTIONS)
                        ->searchable()
                        ->required(),
                    TextInput::make('estimasi_sla')
                        ->label('Estimasi Waktu (SLA)')
                        ->default('3 Hari Kerja')
                        ->required(),
                    TextInput::make('nama')
                        ->label('Nama Jenis Layanan')
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('biaya')
                        ->label('Biaya Layanan')
                        ->default('Tanpa Biaya / Gratis')
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Aktif di Portal Publik')
                        ->default(true),
                ]),

            Section::make('Persyaratan & Dokumen Wajib')
                ->columns(2)
                ->schema([
                    Repeater::make('syarat')
                        ->label('Daftar Persyaratan')
                        ->schema([
                            TextInput::make('uraian')->label('Uraian Syarat')->required(),
                        ])
                        ->addActionLabel('+ Tambah Syarat')
                        ->defaultItems(1),

                    Repeater::make('dokumen_wajib')
                        ->label('Dokumen Wajib Diunggah')
                        ->schema([
                            TextInput::make('nama_dokumen')->label('Nama Dokumen')->required(),
                            Select::make('format')
                                ->options(['PDF' => 'PDF Saja', 'PDF/JPG/PNG' => 'PDF / JPG / PNG'])
                                ->default('PDF/JPG/PNG')
                                ->required(),
                        ])
                        ->addActionLabel('+ Tambah Dokumen')
                        ->defaultItems(1),
                ]),

            Section::make('Alur Pelayanan (SOP)')
                ->schema([
                    Repeater::make('alur_pelayanan')
                        ->label('Tahapan SOP')
                        ->schema([
                            Textarea::make('tahap')->label('Deskripsi Tahap')->rows(2)->required(),
                        ])
                        ->addActionLabel('+ Tambah Tahap')
                        ->defaultItems(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kategori_seksi')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', $state))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('nama')
                    ->label('Jenis Layanan')
                    ->weight('bold')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('estimasi_sla')->label('SLA')->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->disabled(fn (): bool => ! static::canCreate()),
            ])
            ->filters([
                SelectFilter::make('kategori_seksi')->label('Seksi')->options(Layanan::KATEGORI_OPTIONS),
                TernaryFilter::make('is_active')->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLayanans::route('/'),
            'create' => Pages\CreateLayanan::route('/create'),
            'edit'   => Pages\EditLayanan::route('/{record}/edit'),
        ];
    }
}