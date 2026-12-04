<?php

namespace App\Controllers;

use App\Models\Rutas;
use Illuminate\Database\Eloquent\Collection;

class Rutas_Controller
{
    public function getAllRutas()
    {
        $rutas = Rutas::all();
        return $rutas;
    }

    public function getRutaById($id)
    {
        $ruta = Rutas::find($id);
        return $ruta;
    }

    public function createRuta($data)
    {
        if (!isset($data['distancia']) || (float) $data['distancia'] <= 0) {
            throw new \InvalidArgumentException('No se pudo guardar la ruta: la distancia debe ser mayor que cero.');
        }
        if (empty($data['ciudad_origen']) || empty($data['ciudad_destino'])) {
            throw new \InvalidArgumentException('No se pudo guardar la ruta: indica la ciudad de origen y la ciudad de destino.');
        }
        $exists = Rutas::where('ciudad_origen', $data['ciudad_origen'] ?? '')
            ->where('ciudad_destino', $data['ciudad_destino'] ?? '')
            ->exists();
        if ($exists) {
            throw new \InvalidArgumentException('No se pudo guardar la ruta: ya existe una ruta con ese origen y destino.');
        }
        $ruta = Rutas::create($data);
        return $ruta;
    }

    public function updateRuta($id, $data)
    {
        $ruta = Rutas::find($id);
        if ($ruta) {
            if (isset($data['distancia']) && (float) $data['distancia'] <= 0) {
                throw new \InvalidArgumentException('No se pudo guardar la ruta: la distancia debe ser mayor que cero.');
            }
            $origin = $data['ciudad_origen'] ?? $ruta->ciudad_origen;
            $destination = $data['ciudad_destino'] ?? $ruta->ciudad_destino;
            if (empty($origin) || empty($destination)) {
                throw new \InvalidArgumentException('No se pudo guardar la ruta: indica la ciudad de origen y la ciudad de destino.');
            }
            $exists = Rutas::where('ciudad_origen', $origin)
                ->where('ciudad_destino', $destination)
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                throw new \InvalidArgumentException('No se pudo guardar la ruta: ya existe una ruta con ese origen y destino.');
            }
            $ruta->update($data);
            return $ruta;
        }
        return null;
    }

    public function deleteRuta($id)
    {
        $ruta = Rutas::find($id);
        if ($ruta) {
            $ruta->delete();
            return true;
        }
        return false;
    }

    public function search($ciudad = null)
    {
        $query = Rutas::query();
        if ($ciudad !== null && $ciudad !== '') {
            $query->where(function ($query) use ($ciudad) {
                $query->where('ciudad_origen', 'like', '%' . $ciudad . '%')
                    ->orWhere('ciudad_destino', 'like', '%' . $ciudad . '%');
            });
        }
        return $query->orderBy('id')->get();
    }
}