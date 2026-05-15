<?php

// Archivo base: app/Domain/Animal.php
// Clase padre que establece el contrato que LSP exige respetar.

namespace App\Domain;

class Animal
{
    protected array $registrosPeso = [];

    public function __construct(
        public readonly string $numeroArete,
        public readonly string $nombre,
        public readonly string $raza,
        protected float $pesoInicialKg,
    ) {}

    /**
     * Contrato: agrega un registro de peso al historial del animal.
     * Las subclases DEBEN poder ejecutar este método sin lanzar excepciones.
     */
    public function agregarRegistroPeso(RegistroPeso $registro): void
    {
        $this->registrosPeso[] = $registro;
    }

    /**
     * Contrato: retorna la ganancia diaria promedio de peso.
     * Retorna null SOLO si hay menos de 2 registros (insuficiente para calcular).
     */
    public function calcularGananciaDiariaPromedio(): ?float
    {
        if (count($this->registrosPeso) < 2) {
            return null;
        }

        $primero = $this->registrosPeso[0];
        $ultimo = end($this->registrosPeso);

        $diasTranscurridos = $primero->fecha->diffInDays($ultimo->fecha);

        if ($diasTranscurridos === 0) {
            return null;
        }

        return ($ultimo->pesoKg - $primero->pesoKg) / $diasTranscurridos;
    }

    /**
     * Contrato: retorna el ICC en rango válido 1-9.
     */
    public function calcularIndiceCondicionCorporal(): float
    {
        // Implementación simplificada para el laboratorio
        return 5.0;
    }
}
