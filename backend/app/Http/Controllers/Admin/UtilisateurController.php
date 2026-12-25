<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class UtilisateurController extends CrudController
{
    protected string $model = User::class;

    protected array $recherche = ['name', 'email'];

    protected array $with = ['roleDetail'];

    protected string $tri = 'name';

    protected function preparer(array $donnees): array
    {
        return array_filter($donnees, fn ($v, $k) => $k !== 'password' || filled($v), ARRAY_FILTER_USE_BOTH);
    }

    protected function regles(?Model $existant): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'identifiant' => ['required', 'string', 'max:50', Rule::unique('utilisateurs')->where('role', request('role'))->ignore($existant)],
            'email' => ['required', 'email', 'max:150', Rule::unique('utilisateurs')->ignore($existant)],
            'role' => ['required', 'exists:roles,code'],
            'password' => [$existant ? 'nullable' : 'required', 'string', 'min:6'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }
}
