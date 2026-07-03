<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as PagesLogin;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class Login extends PagesLogin
{
    public function form(Schema $schema): Schema
    {
        // Comment to hide traditional sign in username/password/remember form
        if (env('APP_ENV') !== 'production') {
            return $schema
                ->components([
                    $this->getEmailFormComponent(),
                    $this->getPasswordFormComponent(),
                    $this->getRememberFormComponent(),
                ]);
        } else {
            return $schema
                ->components([
                    // Kosongkan form untuk menyembunyikan form login tradisional
                ]);
        }
    }

    protected function getFormActions(): array
    {
        // Comment to hide traditional sign in button
        if (env('APP_ENV') !== 'production') {
            return [
                $this->getAuthenticateFormAction(),
            ];
        } else {
            return [
                // Kosongkan actions untuk menyembunyikan tombol login tradisional
            ];
        }
    }
}
