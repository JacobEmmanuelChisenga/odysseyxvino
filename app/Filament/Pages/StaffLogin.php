<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\AdminAccess;
use App\Support\StaffAccess;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class StaffLogin extends BaseLogin
{
    protected static bool $isDiscovered = false;

    protected static bool $shouldRegisterNavigation = false;

    public function getTitle(): string|Htmlable
    {
        return 'Odyssey X Vino · Staff sign in';
    }

    public function getHeading(): string|Htmlable
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return new HtmlString(
            '<span class="fi-staff-login-kicker">Staff portal</span>'.
            '<span class="fi-staff-login-heading">Welcome back</span>'
        );
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getSubheading();
        }

        return 'Sign in with your Odyssey X Vino staff email to manage wines, bookings, and operations.';
    }

    public function getMaxWidth(): Width|string|null
    {
        return Width::Medium;
    }

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $home = StaffAccess::homeUrl(AdminAccess::user());

            $this->redirect($home ?: Filament::getUrl(), navigate: false);

            return;
        }

        $this->form->fill();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        /** @var SessionGuard $authGuard */
        $authGuard = Filament::auth();
        $authProvider = $authGuard->getProvider();
        $credentials = $this->getCredentialsFromFormData($data);
        $user = $authProvider->retrieveByCredentials($credentials);

        if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
            $this->userUndertakingMultiFactorAuthentication = null;
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if (! $user instanceof User || ! AdminAccess::isStaff($user) || ! StaffAccess::panelId($user)) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            throw ValidationException::withMessages([
                'data.email' => 'This account does not have a staff portal.',
            ]);
        }

        if (! $authGuard->attemptWhen($credentials, function () use ($user): bool {
            return AdminAccess::isStaff($user) && StaffAccess::panelId($user) !== null;
        }, $data['remember'] ?? false)) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
