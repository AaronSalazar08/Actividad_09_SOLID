<?php

// ✅ CORRECCIÓN DIP — refactor dentro del mismo archivo
// Archivo: app/Services/EstimadorPesoService.php

namespace App\Services;

use App\Models\Animal;
use App\Models\RegistroPeso;
use Illuminate\Support\Facades\Http;

/**
 * Abstracción: el alto nivel (EstimadorPesoService) depende SOLO de esto.
 * Cambiar Flask por FastAPI, gRPC o un fake en tests no toca la lógica
 * de negocio: basta con proveer otra implementación.
 */
interface ClienteEstimacionML
{
    /**
     * @param  array<int,string>  $urlsFotos
     * @return array{estimated_weight_kg: float, confidence: float}
     */
    public function estimarPeso(array $urlsFotos, string $raza, int $edadMeses): array;
}

/**
 * Módulo de ALTO NIVEL: lógica de negocio (validar, coordinar, persistir).
 * Ya NO conoce HTTP, ni la URL del microservicio, ni el formato de la
 * respuesta cruda — esos detalles viven detrás de ClienteEstimacionML.
 */
class EstimadorPesoService
{
    public function __construct(private ClienteEstimacionML $clienteML) {}

    public function estimar(int $animalId, array $urlsFotos): RegistroPeso
    {
        if (empty($urlsFotos)) {
            throw new \InvalidArgumentException('Se requiere al menos una fotografía.');
        }
        if (count($urlsFotos) > 5) {
            throw new \InvalidArgumentException('Máximo 5 fotografías por sesión.');
        }

        $animal = Animal::findOrFail($animalId);

        $datos = $this->clienteML->estimarPeso(
            $urlsFotos,
            $animal->raza->nombre,
            $animal->calcularEdadEnMeses(),
        );

        return RegistroPeso::create([
            'animal_id' => $animalId,
            'peso_kg' => $datos['estimated_weight_kg'],
            'confianza_porcentaje' => $datos['confidence'] * 100,
            'metodo_estimacion' => 'yolov8',
            'fecha' => now(),
        ]);
    }
}

/**
 * Módulo de BAJO NIVEL: detalle de infraestructura. Implementa la
 * abstracción y encapsula la llamada HTTP al microservicio Flask.
 * La URL llega desde configuración, no hardcodeada.
 */
class ClienteFlaskML implements ClienteEstimacionML
{
    public function __construct(private string $baseUrl) {}

    public function estimarPeso(array $urlsFotos, string $raza, int $edadMeses): array
    {
        $respuesta = Http::timeout(30)->post($this->baseUrl.'/estimate', [
            'image_urls' => $urlsFotos,
            'breed' => $raza,
            'age_months' => $edadMeses,
        ]);

        if (! $respuesta->successful()) {
            throw new \RuntimeException('El servicio de estimación ML no respondió correctamente.');
        }

        return $respuesta->json();
    }
}
