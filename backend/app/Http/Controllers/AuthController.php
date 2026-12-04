<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'nullable|required_without:phone|email|unique:users,email',
            'phone'          => 'nullable|required_without:email|string|unique:users,phone',
            'date_naissance' => 'nullable|date|before:today',
            'password'       => 'required|string|min:8|confirmed',
        ]);

        $user = User::create($data);
        $token = $user->createToken('bikis')->plainTextToken;

        // Suggestion d'aidant pour les seniors (seuil modifiable)
        $suggereAidant = $user->date_naissance
            && $user->date_naissance->age >= 60;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'suggere_aidant' => $suggereAidant,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'identifiant' => 'required|string',
            'password'    => 'required|string',
        ]);

        $user = User::where('email', $request->identifiant)
            ->orWhere('phone', $request->identifiant)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'identifiant' => ['Identifiants incorrects.'],
            ]);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('bikis')->plainTextToken,
        ]);
    }

    public function me(Request $request)
    {
        return $request->user();
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'email'          => 'sometimes|nullable|email|unique:users,email,' . $user->id,
            'phone'          => 'sometimes|nullable|string|unique:users,phone,' . $user->id,
            'date_naissance' => 'sometimes|nullable|date|before:today',
        ]);

        $user->update($data);

        return $user;
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté']);
    }
}