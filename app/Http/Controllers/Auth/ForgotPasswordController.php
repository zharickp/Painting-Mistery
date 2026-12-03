<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordCodeMail;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $request->validate(['correo' => ['required', 'email']]);

        // Máximo 3 códigos cada 10 minutos desde el mismo equipo, para que no se
        // use el formulario para llenar de correos a alguien.
        $llave = 'codigo:' . $request->ip();
        if (RateLimiter::tooManyAttempts($llave, 3)) {
            $minutos = (int) ceil(RateLimiter::availableIn($llave) / 60);
            return back()->withInput()->withErrors(['correo' => "Ya pediste varios códigos. Espera {$minutos} " . ($minutos === 1 ? 'minuto' : 'minutos') . ' para pedir otro.']);
        }
        RateLimiter::hit($llave, 600);

        $usuario = Usuario::where('correo', $request->correo)->first();
        // Siempre mostramos el mismo mensaje para no revelar si el correo existe
        if ($usuario) {
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $usuario->update([
                'codigo_verificacion' => $code,
                'vencimiento_codigo'   => now()->addMinutes(15),
            ]);
            RateLimiter::clear($this->llaveCodigo($usuario->correo));

            try {
                Mail::to($usuario->correo)->send(
                    new ResetPasswordCodeMail($code, $usuario->primer_nombre)
                );
            } catch (\Throwable $e) {
                Log::error('No se pudo enviar el código para cambiar la contraseña: ' . $e->getMessage());
                $usuario->update(['codigo_verificacion' => null, 'vencimiento_codigo' => null]);

                return back()->withInput()->withErrors(['correo' => 'No pudimos enviar el código. Intenta más tarde.']);
            }
        }

        $request->session()->put('reset_email', $request->correo);
        $request->session()->forget('reset_verificado');

        return redirect()->route('password.reset')
            ->with('success', 'Si ese correo está registrado, recibirás un código en minutos.');
    }

    /**
     * Recuperar contraseña en dos pasos:
     *   1. El usuario escribe el código que le llegó al correo (verificarCodigo).
     *   2. Con el código ya verificado, elige la nueva contraseña (reset).
     */
    public function showResetForm(Request $request): View|RedirectResponse
    {
        $correo = $request->session()->get('reset_email');
        if (! $correo) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password', [
            'correo'     => $correo,
            'verificado' => $this->codigoVerificado($request) !== null,
        ]);
    }

    public function verificarCodigo(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']], [
            'code.required' => 'Escribe el código que te llegó al correo.',
            'code.size'     => 'El código tiene 6 números.',
        ]);

        $usuario = Usuario::where('correo', $request->session()->get('reset_email'))->first();

        if (! $usuario || ! $usuario->codigo_verificacion) {
            return back()->withErrors(['code' => 'Solicitud inválida. Vuelve a intentarlo.']);
        }

        if (now()->isAfter($usuario->vencimiento_codigo)) {
            return back()->withErrors(['code' => 'El código venció. Solicita uno nuevo.']);
        }

        // Con 5 intentos fallidos el código se anula y hay que pedir uno nuevo.
        if (! hash_equals((string) $usuario->codigo_verificacion, $request->code)) {
            $llave = $this->llaveCodigo($usuario->correo);
            RateLimiter::hit($llave, 900);

            if (RateLimiter::attempts($llave) >= 5) {
                $usuario->update(['codigo_verificacion' => null, 'vencimiento_codigo' => null]);
                RateLimiter::clear($llave);

                return back()->withErrors(['code' => 'Escribiste mal el código varias veces y se anuló. Solicita uno nuevo.']);
            }

            return back()->withErrors(['code' => 'El código no es correcto.']);
        }

        RateLimiter::clear($this->llaveCodigo($usuario->correo));
        $request->session()->put('reset_verificado', $usuario->correo);

        return redirect()->route('password.reset');
    }

    public function reset(Request $request): RedirectResponse
    {
        $usuario = $this->codigoVerificado($request);
        if (! $usuario) {
            $request->session()->forget('reset_verificado');

            return redirect()->route('password.reset')->withErrors(['code' => 'Primero verifica el código.']);
        }

        $request->validate([
            'password' => ['required', 'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols()
            ],
        ]);

        $usuario->update([
            'password'            => $request->password,
            'codigo_verificacion' => null,
            'vencimiento_codigo'  => null,
        ]);

        $request->session()->forget(['reset_email', 'reset_verificado']);

        return redirect()->route('login')
            ->with('success', 'Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    /**
     * Usuario cuyo código ya se verificó en esta sesión y sigue vigente
     * (el código se borra al cambiar la contraseña y vence a los 15 minutos).
     */
    private function codigoVerificado(Request $request): ?Usuario
    {
        $correo = $request->session()->get('reset_verificado');
        if (! $correo || $correo !== $request->session()->get('reset_email')) {
            return null;
        }

        $usuario = Usuario::where('correo', $correo)->first();
        if (! $usuario?->codigo_verificacion || now()->isAfter($usuario->vencimiento_codigo)) {
            return null;
        }

        return $usuario;
    }

    /** Llave para contar los intentos fallidos del código de un correo. */
    private function llaveCodigo(string $correo): string
    {
        return 'codigo-fallido:' . Str::lower($correo);
    }
}
