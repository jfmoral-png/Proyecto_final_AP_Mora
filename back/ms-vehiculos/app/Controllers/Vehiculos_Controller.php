<?php

namespace App\Controllers;

use App\Models\Vehiculos;
use InvalidArgumentException;

class Vehiculos_Controller
{
    public function getAllVehiculos()
    {
        $vehiculos = Vehiculos::all();
        return $vehiculos;
    }

    public function getVehiculoById($id)
    {
        $vehiculo = Vehiculos::find($id);
        return $vehiculo;
    }

    public function createVehiculo($data)
    {
        $this->validateVehiculo($data);
        $data['estado'] = $data['estado'] ?? 'disponible';
        $vehiculo = Vehiculos::create($data);
        return $vehiculo;
    }

    public function updateVehiculo($id, $data)
    {
        $vehiculo = Vehiculos::find($id);
        if ($vehiculo) {
            $this->validateVehiculo($data, $id);
            $vehiculo->update($data);
            return $vehiculo;
        }
        return null;
    }

    public function estado_vehiculo($id)
    {
        $vehiculo = Vehiculos::find($id);
        if ($vehiculo) {
            return $vehiculo->estado;
        }
        return null;
    }

    public function deleteVehiculo($id)
    {
        $vehiculo = Vehiculos::find($id);
        if ($vehiculo) {
            $vehiculo->delete();
            return true;
        }
        return false;
    }

    public function search($placa = null, $estado = null, $tipo = null)
    {
        $query = Vehiculos::query();

        if ($placa !== null && $placa !== '') {
            $query->where('placa', 'like', '%' . $placa . '%');
        }
        if ($estado !== null && $estado !== '') {
            $query->where('estado', $estado);
        }
        if ($tipo !== null && $tipo !== '') {
            $query->where('tipo_vehiculo', 'like', '%' . $tipo . '%');
        }

        return $query->orderBy('id')->get();
    }

    public function changeStatus($id, $estado)
    {
        if (!in_array($estado, ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'], true)) {
            throw new InvalidArgumentException('No se pudo actualizar el vehículo: selecciona un estado válido.');
        }

        $vehiculo = Vehiculos::find($id);
        if (!$vehiculo) {
            return null;
        }

        $vehiculo->estado = $estado;
        $vehiculo->save();
        return $vehiculo;
    }

    private function validateVehiculo(array $data, $ignoreId = null)
    {
        if (isset($data['capacidad_carga']) && (float) $data['capacidad_carga'] <= 0) {
            throw new InvalidArgumentException('No se pudo guardar el vehículo: la capacidad de carga debe ser mayor que cero.');
        }

        if (isset($data['placa'])) {
            $query = Vehiculos::where('placa', $data['placa']);
            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }
            if ($query->exists()) {
                throw new InvalidArgumentException('No se pudo guardar el vehículo: esa placa ya está registrada.');
            }
        }
    }
}