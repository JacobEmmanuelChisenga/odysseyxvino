<?php

namespace App\Http\Responses;

use App\Support\AdminAccess;
use App\Support\StaffAccess;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class StaffLoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $home = StaffAccess::homeUrl(AdminAccess::user());

        return redirect()->intended($home ?: Filament::getUrl());
    }
}
