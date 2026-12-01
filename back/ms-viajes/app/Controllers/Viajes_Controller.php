<?php

namespace App\Controllers;

use App\Models\Viajes;
use InvalidArgumentException;

class Viajes_Controller
{
    public function all($estado = null)
    {
        $query = Viajes::query();
        if ($estado !== null && $estado !== '') {
            $query->where('estado', $estado);
        }
        return $query->orderBy('fecha')->orderBy('hora')->get();
    }

    public function history($programacionId)
    {
        return Viajes::where('programacion_viaje_id', $programacionId)
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get();
    }

    public function start($programacionId)
    {
        $latest = $this->latest($programacionId);
        if ($latest && in_array($latest->estado, ['cancelado', 'finalizado'], true)) {
            throw new InvalidArgumentException('El viaje no puede iniciarse en su estado actual');
        }
        return $this->registerState($programacionId, 'en_transito', null);
    }

    public function updateState($programacionId, $estado, $novedad = null)
    {
        $allowed = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];
        if (!in_array($estado, $allowed, true)) {
            throw new InvalidArgumentException('Estado de viaje no valido');
        }

        $latest = $this->latest($programacionId);
        if ($estado === 'cancelado' && $latest && $latest->estado === 'finalizado') {
            throw new InvalidArgumentException('No se puede cancelar un viaje finalizado');
        }
        if ($estado === 'finalizado' && (!$latest || !in_array($latest->estado, ['en_transito', 'retrasado'], true))) {
            throw new InvalidArgumentException('Solo se puede finalizar un viaje iniciado');
        }
        if ($estado === 'en_transito' && $latest && $latest->estado === 'cancelado') {
            throw new InvalidArgumentException('No se puede iniciar un viaje cancelado');
        }
        return $this->registerState($programacionId, $estado, $novedad);
    }

    public function registerNovelty($programacionId, $novedad)
    {
        if (!is_string($novedad) || trim($novedad) === '') {
            throw new InvalidArgumentException('La novedad es obligatoria');
        }
        $latest = $this->latest($programacionId);
        if (!$latest) {
            throw new InvalidArgumentException('No existe una programacion de viaje');
        }
        if ($latest->estado === 'cancelado') {
            throw new InvalidArgumentException('No se pueden registrar novedades en un viaje cancelado');
        }
        return $this->registerState($programacionId, $latest->estado, $novedad);
    }

    public function finish($programacionId)
    {
        return $this->updateState($programacionId, 'finalizado', null);
    }

    private function latest($programacionId)
    {
        return Viajes::where('programacion_viaje_id', $programacionId)
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->first();
    }

    private function registerState($programacionId, $estado, $novedad)
    {
        if (!is_numeric($programacionId) || (int) $programacionId <= 0) {
            throw new InvalidArgumentException('La programacion no existe');
        }
        return Viajes::create([
            'programacion_viaje_id' => (int) $programacionId,
            'fecha' => date('Y-m-d'),
            'hora' => date('H:i:s'),
            'estado' => $estado,
            'novedad' => $novedad,
        ]);
    }
}