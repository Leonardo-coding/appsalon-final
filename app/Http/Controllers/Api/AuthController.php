<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** Valida las credenciales y entrega un token de acceso. */
    public function login(Request $request)
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $usuario = User::where('email', $datos['email'])->first();

        // Mensaje genérico: no revela si el correo existe
        if (! $usuario || ! Hash::check($datos['password'], $usuario->password)
            || ! $usuario->activo || ! $usuario->confirmado) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        return response()->json([
            'token'      => $usuario->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
            'usuario'    => [
                'id'     => $usuario->id,
                'nombre' => $usuario->nombre,
                'email'  => $usuario->email,
                'admin'  => $usuario->admin,
            ],
        ]);
    }

    /** Revoca solo el token con el que se hizo la petición. */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }
}
