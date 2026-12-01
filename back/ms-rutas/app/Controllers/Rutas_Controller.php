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
            throw new \InvalidArgumentException('La distancia debe ser mayor a cero');
        }
        $exists = Rutas::where('ciudad_origen', $data['ciudad_origen'] ?? '')
            ->where('ciudad_destino', $data['ciudad_destino'] ?? '')
            ->exists();
        if ($exists) {
            throw new \InvalidArgumentException('La ruta ya existe');
        }
        $ruta = Rutas::create($data);
        return $ruta;
    }

    public function updateRuta($id, $data)
    {
        $ruta = Rutas::find($id);
        if ($ruta) {
            if (isset($data['distancia']) && (float) $data['distancia'] <= 0) {
                throw new \InvalidArgumentException('La distancia debe ser mayor a cero');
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