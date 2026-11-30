<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KycFileController extends Controller
{
    public function __invoke(Request $request, User $user, string $jenis): StreamedResponse
    {
        abort_unless($request->user()->is($user) || $request->user()->is_admin, 403);

        $path = $jenis === 'ktp' ? $user->ktp_path : $user->selfie_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
