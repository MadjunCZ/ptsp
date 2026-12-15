<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    public function getHeading(): string|Htmlable
    {
        return 'Login Panel Petugas PTSP';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masuk untuk mengelola permohonan, master layanan, laporan, dan user.';
    }

    /**
     * Mengisi otomatis kredensial demo saat tombol akun di halaman login diklik.
     */
    public function fillDemo(string $email): void
    {
        $this->form->fill([
            'email'    => $email,
            'password' => 'password123',
            'remember' => true,
        ]);
    }
}