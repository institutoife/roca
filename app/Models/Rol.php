<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    use HasFactory;
    public function detalles()
    {
        return $this->hasMany(Detallerol::class);
    }

    public function participantesHabilitados(): Builder
    {
        return Hermano::where('estado', 1)
            // El registro 1 representa «sin asignar» en el generador del rol.
            ->where('id', '<>', 1)
            ->has('papeles')
            ->where(function (Builder $query) {
                $participa = fn (Builder $detalles) => $detalles
                    ->where('rol_id', $this->id)->where('estado', 1);

                $query->whereHas('presidedetalles', $participa)
                    ->orWhereHas('ministradetalles', $participa);
            })
            ->orderBy('apellidos')->orderBy('nombre');
    }

    public function scopeConDetalleHabilitado(Builder $query): Builder
    {
        return $query->where('estado', 1)
            ->whereHas('detalles', fn (Builder $detalles) => $detalles->where('estado', 1));
    }
}
