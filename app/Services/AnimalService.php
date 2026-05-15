<?php

// ✅ CORRECCIÓN SRP — refactor dentro del mismo archivo
// Archivo: app/Services/AnimalService.php

namespace App\Services;

use App\Models\Animal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Responsabilidad ÚNICA: validar y persistir el animal.
 * Las notificaciones y la generación de PDF se delegan a colaboradores
 * inyectados por constructor.
 */
class AnimalService
{
    public function __construct(
        private NotificadorRegistroAnimal $notificador,
        private GeneradorPdfRegistroAnimal $pdfGenerador,
    ) {}

    public function registrar(array $datos): Animal
    {
        $this->validar($datos);

        $animal = Animal::create([
            'numero_arete' => $datos['numero_arete'],
            'nombre' => $datos['nombre'],
            'raza_id' => $datos['raza_id'],
            'rancho_id' => $datos['rancho_id'],
            'peso_inicial_kg' => $datos['peso_inicial_kg'],
            'fecha_nacimiento' => $datos['fecha_nacimiento'],
        ]);

        $propietario = DB::table('propietarios')
            ->where('rancho_id', $datos['rancho_id'])->first();

        $this->notificador->notificarRegistro($animal, $propietario);
        $rutaPdf = $this->pdfGenerador->generar($animal, $propietario);

        $animal->update(['ruta_pdf_registro' => $rutaPdf]);

        return $animal;
    }

    /**
     * @param  array<string,mixed>  $datos
     */
    private function validar(array $datos): void
    {
        if (empty($datos['numero_arete'])) {
            throw new \InvalidArgumentException('El arete es obligatorio.');
        }
        if ($datos['peso_inicial_kg'] <= 0) {
            throw new \InvalidArgumentException('El peso inicial debe ser positivo.');
        }
    }
}

/**
 * Responsabilidad ÚNICA: enviar el correo de registro al propietario.
 */
class NotificadorRegistroAnimal
{
    public function notificarRegistro(Animal $animal, object $propietario): void
    {
        $cuerpoEmail = '<h1>Registro exitoso</h1>';
        $cuerpoEmail .= '<p>Animal: '.$animal->nombre.'</p>';
        $cuerpoEmail .= '<p>Arete: '.$animal->numero_arete.'</p>';
        $cuerpoEmail .= '<p>Peso inicial: '.$animal->peso_inicial_kg.' kg</p>';

        Mail::raw($cuerpoEmail, function ($message) use ($propietario) {
            $message->to($propietario->email)
                ->subject('BovWeight CR — Nuevo animal registrado');
        });
    }
}

/**
 * Responsabilidad ÚNICA: generar el PDF del registro y devolver su ruta relativa.
 */
class GeneradorPdfRegistroAnimal
{
    public function generar(Animal $animal, object $propietario): string
    {
        $pdf = Pdf::loadView('reportes.registro_animal', [
            'animal' => $animal,
            'propietario' => $propietario,
            'fecha' => now()->format('d/m/Y H:i'),
        ]);

        $rutaPdf = 'registros/'.$animal->numero_arete.'_'.now()->timestamp.'.pdf';
        $pdf->save(storage_path('app/public/'.$rutaPdf));

        return $rutaPdf;
    }
}
