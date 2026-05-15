<?php

// ✅ CORRECCIÓN OCP — refactor dentro del mismo archivo
// Archivo: app/Services/ReporteService.php

namespace App\Services;

use App\Models\Animal;

/**
 * Contrato común para cualquier generador de reportes.
 * Para agregar un nuevo tipo de reporte basta con crear otra clase que
 * implemente esta interfaz y registrarla — NO se modifica ReporteService.
 */
interface GeneradorReporte
{
    public function generar(int $ranchoId): array;
}

/**
 * Cerrado a modificación, abierto a extensión: el mapa de generadores se
 * inyecta por constructor. Para soportar 'resumen_mensual' se registra una
 * nueva clase desde el ServiceProvider sin tocar este archivo.
 */
class ReporteService
{
    /**
     * @param  array<string, GeneradorReporte>  $generadores
     */
    public function __construct(private array $generadores = []) {}

    public function registrar(string $tipo, GeneradorReporte $generador): void
    {
        $this->generadores[$tipo] = $generador;
    }

    public function generar(string $tipo, int $ranchoId): array
    {
        if (! isset($this->generadores[$tipo])) {
            throw new \InvalidArgumentException("Tipo de reporte desconocido: {$tipo}");
        }

        return $this->generadores[$tipo]->generar($ranchoId);
    }
}

class ReporteProgresoPeso implements GeneradorReporte
{
    public function generar(int $ranchoId): array
    {
        $animales = Animal::where('rancho_id', $ranchoId)->with('registrosPeso')->get();

        return $animales->map(fn ($a) => [
            'animal' => $a->nombre,
            'arete' => $a->numero_arete,
            'gdp_kg' => $a->calcularGananciaDiariaPromedio(),
        ])->toArray();
    }
}

class ReporteCondicionCorporal implements GeneradorReporte
{
    public function generar(int $ranchoId): array
    {
        $animales = Animal::where('rancho_id', $ranchoId)->get();

        return $animales->map(fn ($a) => [
            'animal' => $a->nombre,
            'icc' => $a->calcularIndiceCondicionCorporal(),
        ])->toArray();
    }
}

class ReporteInventario implements GeneradorReporte
{
    public function generar(int $ranchoId): array
    {
        return Animal::where('rancho_id', $ranchoId)
            ->select('nombre', 'numero_arete', 'raza_id', 'sexo')
            ->get()->toArray();
    }
}
