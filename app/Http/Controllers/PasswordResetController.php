<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordResetController extends Controller
{
    // Cik minūtes kods ir derīgs
    private const VALID_MINUTES = 30;

    // 1. solis: lietotājs ievada e-pastu, saņem kodu
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);

            // Datubāzē glabājam tikai koda šifrējumu
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($code), 'created_at' => now()]
            );

            $text = "Sveiki!\n\n"
                . "Tavs Abono paroles atjaunošanas kods: {$code}\n"
                . "Kods ir derīgs " . self::VALID_MINUTES . " minūtes.\n\n"
                . "Ja tu to nepieprasīji, ignorē šo e-pastu.";

            Mail::raw($text, function ($m) use ($user) {
                $m->to($user->email)->subject('Abono paroles atjaunošana');
            });
        }

        // Vienmēr tāda pati atbilde, lai nevarētu uzzināt, kuri e-pasti ir reģistrēti
        return response()->json([
            'message' => 'Ja šāds konts pastāv, kods ir nosūtīts uz e-pastu.',
        ]);
    }

    // 2. solis: kods + jaunā parole
    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'code' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $row = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->first();

        $valid = $row
            && Carbon::parse($row->created_at)->gt(now()->subMinutes(self::VALID_MINUTES))
            && Hash::check($data['code'], $row->token);

        $user = $valid ? User::where('email', $data['email'])->first() : null;

        if (! $user) {
            return response()->json([
                'message' => 'Kods nav derīgs vai ir beidzies.',
                'errors' => ['code' => ['Kods nav derīgs vai ir beidzies.']],
            ], 422);
        }

        $user->password = $data['password'];
        $user->save();

        $user->tokens()->delete(); // izraksta no visām ierīcēm
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return response()->json(['message' => 'Parole nomainīta.']);
    }
}