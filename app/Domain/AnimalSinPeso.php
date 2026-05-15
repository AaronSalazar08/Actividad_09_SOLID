<?php

// ✅ CORRECCIÓN LSP — refactor dentro del mismo archivo
// Archivo: app/Domain/AnimalSinPeso.php

namespace App\Domain;

/**
 * Capacidad mínima: todo animal puede identificarse.
 */
interface AnimalIdentificable
{
    public function getNumeroArete(): string;

    public function getNombre(): string;
}

/**
 * Capacidad extendida: solo los animales con historial de peso pueden
 * registrar pesos, calcular GDP y calcular ICC. El código cliente que
 * necesite estas operaciones tipifica contra AnimalConPeso, no contra
 * AnimalIdentificable, por lo que NUNCA recibe un AnimalSinPeso aquí.
 */
interface AnimalConPeso extends AnimalIdentificable
{
    public function agregarRegistroPeso(RegistroPeso $registro): void;

    public function calcularGananciaDiariaPromedio(): ?float;

    public function calcularIndiceCondicionCorporal(): float;
}

/**
 * AnimalSinPeso ya NO hereda de Animal — eso era el origen de la violación.
 * Implementa únicamente la capacidad que sí puede cumplir (identificación),
 * con lo que es imposible llamarle métodos que romperían su contrato.
 */
class AnimalSinPeso implements AnimalIdentificable
{
    public function __construct(
        public readonly string $numeroArete,
        public readonly string $nombre,
        public readonly string $raza,
    ) {}

    public function getNumeroArete(): string
    {
        return $this->numeroArete;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }
}
