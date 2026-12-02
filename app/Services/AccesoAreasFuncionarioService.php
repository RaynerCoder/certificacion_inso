<?php

namespace App\Services;

use App\Models\User;

class AccesoAreasFuncionarioService
{
    /**
     * Devuelve las áreas a las que puede acceder el usuario.
     * Un valor null representa acceso global para administradores.
     *
     * @return array<int>|null
     */
    public function idsAreasVisibles(?User $usuario = null): ?array
    {
        $usuario ??= auth()->user();

        if (! $usuario) {
            return [];
        }

        if ($usuario->esSuperAdministrador() || $usuario->tieneRol('administrador')) {
            return null;
        }

        $funcionario = $usuario->funcionario()->first();

        if (! $funcionario) {
            return [];
        }

        return $funcionario->funcionariosCargos()
            ->whereHas('cargo', fn ($cargo) => $cargo
                ->where('estado', 1)
                ->whereHas('area', fn ($area) => $area->where('estado', 1)))
            ->with('cargo:id,id_area')
            ->get()
            ->pluck('cargo.id_area')
            ->filter()
            ->map(fn ($idArea) => (int) $idArea)
            ->unique()
            ->values()
            ->all();
    }
}
