<?php

namespace App\Http\Controllers;

use App\Support\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->user_type === 'staff' && $user->status) {
            $home = StaffAccess::homePath($user);

            if ($home) {
                return redirect()->intended($home);
            }
        }

        return view('portal', [
            'user' => $user,
            'staffHome' => $user ? StaffAccess::homePath($user) : null,
            'staffLoginUrl' => StaffAccess::loginUrl(),
            'adminLoginUrl' => StaffAccess::adminLoginUrl(),
            'adminHomePath' => StaffAccess::adminHomePath(),
        ]);
    }
}
