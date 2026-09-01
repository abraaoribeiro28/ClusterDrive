<?php

namespace App\Http\Controllers;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Laravel\Socialite\Facades\Socialite;

class GoogleDriveAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/drive'])
            ->with([
                'access_type' => 'offline',
                'prompt' => 'consent'
            ])
            ->redirect();
    }

    public function callback(DriveService $driveService)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $email = $googleUser->getEmail();
            $accessToken = $googleUser->token;
            $refreshToken = $googleUser->refreshToken;

            $connection = ConnectedDrive::updateOrCreate(
                ['email' => $email],
                [
                    'access_token' => $accessToken,
                    'refresh_token' => $refreshToken,
                    'expires_in' => $googleUser->expiresIn,
                    'color' => ConnectedDrive::generateColor()
                ]
            );

            $driveService->forgetCache();

            return redirect('/dashboard')->with('success', 'Conta do Drive conectada com sucesso!');

        } catch (\Exception $e) {
            return redirect('/dashboard')->with('error', 'Falha ao conectar: ' . $e->getMessage());
        }
    }
}
