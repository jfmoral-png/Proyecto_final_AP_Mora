<?php

namespace App\Controllers;

use App\Models\Programaciones;
use InvalidArgumentException;

class Programaciones_Controller
{
    public function all(array $filters = [])
    {
        $query = Programaciones::query();
        if (!empty($filters['conductor'])) {
            $query->where('conductor_id', $filters['conductor']);
        }
        if (!empty($filters['vehiculo'])) {
            $query->where('vehiculo_id', $filters['vehiculo']);
        }
        if (!empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }
        if (!empty($filters['fecha'])) {
            $query->where('fecha_salida', $filters['fecha']);
        }
        return $query->orderByDesc('fecha_salida')->get();
    }

    public function getById($id)
    {
        return Programaciones::find($id);
    }

    public function create(array $data)
    {
        $this->validate($data);
        $data['estado'] = 'programado';
        return Programaciones::create($data);
    }

    public function update($id, array $data)
    {
        $programacion = Programaciones::find($id);
        if (!$programacion) {
            return null;
        }

        $merged = array_merge($programacion->toArray(), $data);
        $this->validate($merged);
        $programacion->update($data);
        return $programacion;
    }

    public function delete($id)
    {
        $programacion = Programaciones::find($id);
        if (!$programacion) {
            return false;
        }
        $programacion->delete();
        return true;
    }

    private function validate(array $data)
    {
        foreach (['conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida', 'hora_salida', 'fecha_estimada_llegada'] as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new InvalidArgumentException('El campo ' . $field . ' es obligatorio');
            }
        }

        if (strtotime($data['fecha_estimada_llegada']) < strtotime($data['fecha_salida'])) {
            throw new InvalidArgumentException('La llegada estimada no puede ser anterior a la salida');
        }

        $busy = Programaciones::where('conductor_id', $data['conductor_id'])
            ->whereIn('estado', ['programado', 'en_transito', 'retrasado'])
            ->where('fecha_salida', $data['fecha_salida'])
            ->exists();
        if ($busy) {
            throw new InvalidArgumentException('El conductor ya tiene un viaje activo ese dia');
        }

        $busyVehicle = Programaciones::where('vehiculo_id', $data['vehiculo_id'])
            ->whereIn('estado', ['programado', 'en_transito', 'retrasado'])
            ->where('fecha_salida', $data['fecha_salida'])
            ->exists();
        if ($busyVehicle) {
            throw new InvalidArgumentException('El vehiculo ya tiene un viaje activo ese dia');
        }
    }
}
