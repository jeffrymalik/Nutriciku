<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Email terverifikasi dan S&K versi terbaru sudah disetujui. */
class EnsureReadyToOrder
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Verifikasi email Anda sebelum memesan.', 'code' => 'email_unverified'], 403);
        }

        if (! $user->hasAcceptedCurrentTerms()) {
            return response()->json(['message' => 'Setujui Syarat & Ketentuan terbaru sebelum memesan.', 'code' => 'terms_required'], 403);
        }

        return $next($request);
    }
}
