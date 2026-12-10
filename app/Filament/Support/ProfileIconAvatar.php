<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/** A generic profile icon (Heroicons "user", the icon set Filament already uses) instead of the user's initials. */
class ProfileIconAvatar implements AvatarProvider
{
    public function get(Model $record): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#0f1110"/>'
            .'<g transform="translate(8 8)" fill="none" stroke="#f4f2ec" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'
            .'<path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></g></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
