<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Admin\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Connexion en deux temps : l'écran fait choisir la section (rôle), puis demande l'identifiant
     * (nom d'utilisateur ou email) et le mot de passe. Le compte doit appartenir à la section choisie.
     */
    public function login(Request $request): JsonResponse
    {
        $d = $request->validate([
            'identifiant' => ['required_without:email', 'nullable', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'role' => ['nullable', 'string', 'exists:roles,code'],
        ]);
        $login = $d['identifiant'] ?? $d['email'];

        $user = User::where(fn ($q) => $q->where('identifiant', $login)->orWhere('email', $login))
            ->when($d['role'] ?? null, fn ($q, $role) => $q->orderByRaw('role = ? DESC', [$role]))
            ->first();

        if (! $user || ! Hash::check($d['password'], $user->password)) {
            throw new BusinessRuleException('AUTH_FAILED', 'Identifiant ou mot de passe incorrect.', [], 401);
        }
        if (! empty($d['role']) && $user->role !== $d['role']) {
            $section = Role::find($d['role'])?->libelle;
            throw new BusinessRuleException('AUTH_WRONG_SECTION', "Ce compte n'appartient pas à la section « $section ».", [], 403);
        }
        if (! $user->actif) {
            throw new BusinessRuleException('AUTH_DISABLED', 'Ce compte est désactivé.', [], 403);
        }

        return response()->json(['token' => $user->createToken('erp')->plainTextToken, 'user' => $this->profil($user)]);
    }

    public function moi(Request $request): JsonResponse
    {
        return response()->json($this->profil($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(null, 204);
    }

    private function profil(User $user): array
    {
        return $user->only('id', 'name', 'identifiant', 'email', 'role') + ['role_libelle' => $user->roleDetail?->libelle ?? $user->role];
    }
}
