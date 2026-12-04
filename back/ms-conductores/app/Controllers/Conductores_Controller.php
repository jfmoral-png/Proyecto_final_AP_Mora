<?php

namespace App\Controllers;

use App\Models\Conductores;
use Illuminate\Database\Eloquent\Collection;

class Conductores_Controller
{
    public function getAllConductores()
    {
        return Conductores::orderBy('id')->get();
    }

    public function getConductorById($id)
    {
        $conductor = Conductores::find($id);
        return $conductor;
    }

    public function createConductor($data)
    {
        $this->validateConductor($data);
        $data['estado'] = $data['estado'] ?? 'disponible';
        $conductor = Conductores::create($data);
        return $conductor;
    }

    public function updateConductor($id, $data)
    {
        $conductor = Conductores::find($id);
        if ($conductor) {
            $this->validateConductor($data, $id);
            $conductor->update($data);
            return $conductor;
        }
        return null;
    }

    public function deleteConductor($id)
    {
        $conductor = Conductores::find($id);
        if ($conductor) {
            $conductor->delete();
            return true;
        }
        return false;
    }

    public function search($documento = null, $licencia = null, $estado = null)
    {
        $query = Conductores::query();

        if ($documento !== null && $documento !== '') {
            $query->where('documento', 'like', '%' . $documento . '%');
        }
        if ($licencia !== null && $licencia !== '') {
            $query->where('numero_licencia', 'like', '%' . $licencia . '%');
        }
        if ($estado !== null && $estado !== '') {
            $query->where('estado', $estado);
        }

        return $query->orderBy('id')->get();
    }

    public function changeStatus($id, $estado)
    {
        if (!in_array($estado, ['disponible', 'en_ruta', 'inactivo'], true)) {
            throw new \InvalidArgumentException('No se pudo actualizar el conductor: selecciona un estado válido.');
        }

        $conductor = Conductores::find($id);
        if (!$conductor) {
            return null;
        }

        $conductor->estado = $estado;
        $conductor->save();
        return $conductor;
    }

    private function validateConductor(array $data, $ignoreId = null)
    {
        if (isset($data['fecha_vencimiento_licencia']) &&
            strtotime($data['fecha_vencimiento_licencia']) === false) {
            throw new \InvalidArgumentException('No se pudo guardar el conductor: la fecha de vencimiento de la licencia no es válida.');
        }

        if (isset($data['documento'])) {
            $query = Conductores::where('documento', $data['documento']);
            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }
            if ($query->exists()) {
                throw new \InvalidArgumentException('No se pudo guardar el conductor: ese número de documento ya está registrado.');
            }
        }

        if (isset($data['numero_licencia'])) {
            $query = Conductores::where('numero_licencia', $data['numero_licencia']);
            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }
            if ($query->exists()) {
                throw new \InvalidArgumentException('No se pudo guardar el conductor: ese número de licencia ya está registrado.');
            }
        }
    }
}