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
        $this->validate($merged, $id);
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

    private function validate(array $data, $ignoreId = null)
    {
        foreach (['conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida', 'hora_salida', 'fecha_estimada_llegada'] as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                $fieldNames = [
                    'conductor_id' => 'conductor',
                    'vehiculo_id' => 'vehículo',
                    'ruta_id' => 'ruta',
                    'fecha_salida' => 'fecha de salida',
                    'hora_salida' => 'hora de salida',
                    'fecha_estimada_llegada' => 'fecha estimada de llegada',
                ];
                throw new InvalidArgumentException('No se pudo guardar la programación: el campo ' . $fieldNames[$field] . ' es obligatorio.');
            }
        }

        if (strtotime($data['fecha_estimada_llegada']) < strtotime($data['fecha_salida'])) {
            throw new InvalidArgumentException('No se pudo guardar la programación: la fecha estimada de llegada no puede ser anterior a la fecha de salida.');
        }

        $busy = Programaciones::where('conductor_id', $data['conductor_id'])
            ->whereIn('estado', ['programado', 'en_transito', 'retrasado'])
            ->where('fecha_salida', $data['fecha_salida'])
            ->when($ignoreId !== null, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
        if ($busy) {
            throw new InvalidArgumentException('No se puede programar el viaje: el conductor seleccionado ya tiene un viaje activo en esa fecha. Elige otro conductor o una fecha diferente.');
        }

        $busyVehicle = Programaciones::where('vehiculo_id', $data['vehiculo_id'])
            ->whereIn('estado', ['programado', 'en_transito', 'retrasado'])
            ->where('fecha_salida', $data['fecha_salida'])
            ->when($ignoreId !== null, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
        if ($busyVehicle) {
            throw new InvalidArgumentException('No se puede programar el viaje: el vehículo seleccionado ya tiene un viaje activo en esa fecha. Elige otro vehículo o una fecha diferente.');
        }
    }
}
