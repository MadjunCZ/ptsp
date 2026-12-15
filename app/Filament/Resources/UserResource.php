<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Layanan;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';
    protected static ?string $navigationLabel = 'Manajemen User';
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('user.manage'));
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) User::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Akun Petugas & Penugasan Role')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nama Lengkap')->required(),
                    TextInput::make('username')->label('Username / NIP')->unique(ignoreRecord: true),
                    TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                    Select::make('seksi')
                        ->label('Unit / Seksi')
                        ->options(Layanan::KATEGORI_OPTIONS)
                        ->default('SEKJEN')
                        ->required(),
                    Select::make('roles')
                        ->label('Role Akses (Super Admin / PTSP / Operator Seksi / Pimpinan)')
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->preload()
                        ->required(),
                    TextInput::make('password')
                        ->label('Kata Sandi')
                        ->password()
                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create'),
                    Toggle::make('is_active')
                        ->label('Akun Aktif')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Petugas')->weight('bold')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('seksi')->label('Unit / Seksi')->badge(),
                TextColumn::make('roles.name')->label('Role')->badge()->color('success'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}