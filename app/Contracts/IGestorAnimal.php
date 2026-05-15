<?php

// ✅ CORRECCIÓN ISP — refactor dentro del mismo archivo
// Archivo: app/Contracts/IGestorAnimal.php

namespace App\Contracts;

use App\Domain\Animal;
use App\Domain\RegistroPeso;

/**
 * Contrato de SOLO LECTURA. Los clientes que únicamente consultan datos
 * (reportes, dashboards) dependen exclusivamente de esta interfaz.
 */
interface ILectorAnimal
{
    public function buscarPorArete(string $arete): ?Animal;

    public function listarPorRancho(int $ranchoId): array;

    public function obtenerHistorialPeso(int $animalId): array;

    public function calcularEstadisticasRancho(int $ranchoId): array;
}

/**
 * Contrato de ESCRITURA. Solo lo implementan los clientes que necesitan
 * mutar el estado del dominio.
 */
interface IEscritorAnimal
{
    public function crear(array $datos): Animal;

    public function actualizar(int $id, array $datos): Animal;

    public function eliminar(int $id): void;

    public function agregarRegistroPeso(int $animalId, RegistroPeso $registro): void;

    public function asignarFotografia(int $registroId, string $urlFoto): void;
}

/**
 * Se conserva como alias compuesto para los casos que sí necesitan ambos
 * contratos (un gestor completo). Permite tipificar contra "todo" sin
 * forzar a nadie más a implementar lo que no usa.
 */
interface IGestorAnimal extends ILectorAnimal, IEscritorAnimal {}

/**
 * ReportadorSoloLectura ahora depende ÚNICAMENTE de ILectorAnimal.
 * Desaparecen los 5 stubs con BadMethodCallException.
 */
class ReportadorSoloLectura implements ILectorAnimal
{
    public function buscarPorArete(string $arete): ?Animal
    {
        /* implementación real aquí */
        return null;
    }

    public function listarPorRancho(int $ranchoId): array
    {
        /* implementación real aquí */
        return [];
    }

    public function obtenerHistorialPeso(int $animalId): array
    {
        /* implementación real aquí */
        return [];
    }

    public function calcularEstadisticasRancho(int $ranchoId): array
    {
        /* implementación real aquí */
        return [];
    }
}
