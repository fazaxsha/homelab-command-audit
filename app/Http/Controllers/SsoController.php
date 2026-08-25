<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * SSO ringan — menerima token HMAC dari identity provider (portal/hub).
 * Token = base64url(json{username, exp}) + "." + HMAC-SHA256(secret).
 * Hanya token valid (signature + belum expired ≤30s) yang diterima.
 */
class SsoController extends Controller
{
    public function autoLogin(Request $request, ?string $username = null)
    {
        $token = $request->query('token');
        if (!$token) {
            abort(403, 'Token SSO hilang.');
        }

        $secret = env('SSO_SECRET');
        if (!$secret) {
            abort(500, 'SSO secret tidak dikonfigurasi.');
        }

        // Pecah payload.signature
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            abort(403, 'Format token tidak valid.');
        }
        [$payload, $sig] = $parts;

        $expected = hash_hmac('sha256', $payload, $secret);
        if (!hash_equals($expected, $sig)) {
            abort(403, 'Signature token tidak valid.');
        }

        $decoded = self::b64urlDecode($payload);
        $data = json_decode($decoded, true);
        if (!$data || !isset($data['username'], $data['exp'])) {
            abort(403, 'Payload token tidak valid.');
        }
        if ((int) $data['exp'] < time()) {
            abort(403, 'Token kadaluarsa.');
        }
        if (($username !== null) && ($data['username'] !== $username)) {
            abort(403, 'Username tidak cocok.');
        }

        $user = User::where('username', $data['username'])->first();
        if (!$user) {
            abort(403, 'User tidak ditemukan.');
        }

        Auth::login($user, false);
        request()->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private static function b64urlDecode(string $s): string
    {
        $pad = strlen($s) % 4;
        if ($pad) {
            $s .= str_repeat('=', 4 - $pad);
        }
        return base64_decode(strtr($s, '-_', '+/')) ?: '';
    }
}