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
            throw new InvalidArgumentException('No se puede iniciar este viaje porque ya está cancelado o finalizado.');
        }
        return $this->registerState($programacionId, 'en_transito', null);
    }

    public function updateState($programacionId, $estado, $novedad = null)
    {
        $allowed = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];
        if (!in_array($estado, $allowed, true)) {
            throw new InvalidArgumentException('No se pudo actualizar el viaje: selecciona un estado válido.');
        }

        $latest = $this->latest($programacionId);
        if ($estado === 'cancelado' && $latest && $latest->estado === 'finalizado') {
            throw new InvalidArgumentException('No se puede cancelar este viaje porque ya está finalizado.');
        }
        if ($estado === 'finalizado' && (!$latest || !in_array($latest->estado, ['en_transito', 'retrasado'], true))) {
            throw new InvalidArgumentException('No se puede finalizar este viaje porque todavía no se ha iniciado.');
        }
        if ($estado === 'en_transito' && $latest && $latest->estado === 'cancelado') {
            throw new InvalidArgumentException('No se puede iniciar este viaje porque está cancelado.');
        }
        return $this->registerState($programacionId, $estado, $novedad);
    }

    public function registerNovelty($programacionId, $novedad)
    {
        if (!is_string($novedad) || trim($novedad) === '') {
            throw new InvalidArgumentException('Escribe una novedad antes de guardarla.');
        }
        $latest = $this->latest($programacionId);
        if (!$latest) {
            throw new InvalidArgumentException('No se encontró el viaje para registrar la novedad.');
        }
        if ($latest->estado === 'cancelado') {
            throw new InvalidArgumentException('No se puede registrar una novedad porque este viaje está cancelado.');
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
            throw new InvalidArgumentException('No se encontró la programación asociada a este viaje.');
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