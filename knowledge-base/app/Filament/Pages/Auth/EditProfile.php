<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as PagesEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;

class EditProfile extends PagesEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getAvatarFormComponent(),
                $this->getNameFormComponent(),
                // $this->getEmailFormComponent(),
            ]);
    }

    public function getAvatarFormComponent()
    {
        return FileUpload::make('avatar')
            ->label('Profile Photo')
            ->avatar()
            ->disk(env('STORAGE_DISK'))
            ->directory('profiles')
            ->image()
            ->maxSize(1024)
            ->maxFiles(1);
    }
}
