# BovWeight CR — Lab Diagnóstico y Reparación SOLID

## IF7100 Ingeniería del Software | UCR Sede Guanacaste

---

## 1. Comandos de terminal para inicializar la estructura

Ejecutar en orden desde la raíz del proyecto Laravel:

```bash
# ── Modelos Eloquent (con migración incluida) ──────────────────────────────
php artisan make:model Animal -m
php artisan make:model RegistroPeso -m

# ── Carpetas manuales (Services, Domain, Contracts) ───────────────────────
mkdir -p app/Services
mkdir -p app/Domain
mkdir -p app/Contracts

# ── Caso 1 — SRP ──────────────────────────────────────────────────────────
touch app/Services/AnimalService.php

# ── Caso 2 — OCP ──────────────────────────────────────────────────────────
touch app/Services/ReporteService.php

# ── Caso 3 — LSP ──────────────────────────────────────────────────────────
touch app/Domain/Animal.php
touch app/Domain/RegistroPeso.php
touch app/Domain/AnimalSinPeso.php

# ── Caso 4 — ISP ──────────────────────────────────────────────────────────
touch app/Contracts/IGestorAnimal.php

# ── Caso 5 — DIP ──────────────────────────────────────────────────────────
touch app/Services/EstimadorPesoService.php
```

---

## 2. Estructura del proyecto

```
app/
├── Contracts/
│   └── IGestorAnimal.php        ← ISP: interfaz gorda (Caso 4)
│
├── Domain/                      ← Clases de dominio puro (sin Eloquent)
│   ├── Animal.php               ← Clase base con contratos LSP
│   ├── AnimalSinPeso.php        ← LSP: subclase que rompe contratos (Caso 3)
│   └── RegistroPeso.php         ← Value object del dominio
│
├── Models/                      ← Modelos Eloquent (capa de persistencia)
│   ├── Animal.php               ← Generado con make:model
│   └── RegistroPeso.php         ← Generado con make:model
│
└── Services/
    ├── AnimalService.php        ← SRP: clase dios / múltiples responsabilidades (Caso 1)
    ├── ReporteService.php       ← OCP: switch que crece con cada nuevo tipo (Caso 2)
    └── EstimadorPesoService.php ← DIP: dependencia concreta hardcodeada (Caso 5)
```

> **Nota sobre la doble clase Animal:**
> `app/Domain/Animal.php` es una clase de dominio puro (POPO) usada en los casos LSP e ISP.
> `app/Models/Animal.php` es el modelo Eloquent usado por AnimalService y EstimadorPesoService.
> Son namespaces distintos: `App\Domain\Animal` vs `App\Models\Animal`.

---

## 3. Resumen de violaciones por archivo

| Archivo                             | Principio violado | Señal de alarma                                                   |
| ----------------------------------- | ----------------- | ----------------------------------------------------------------- |
| `Services/AnimalService.php`        | **SRP**           | Un método hace validación + email + PDF                           |
| `Services/ReporteService.php`       | **OCP**           | `switch` que hay que abrir para cada nuevo tipo                   |
| `Domain/AnimalSinPeso.php`          | **LSP**           | Métodos heredados lanzan excepciones o retornan valores inválidos |
| `Contracts/IGestorAnimal.php`       | **ISP**           | Interfaz gorda con escritura y lectura mezcladas; stubs vacíos    |
| `Services/EstimadorPesoService.php` | **DIP**           | URL hardcodeada, `Http::` concreto en lógica de negocio           |

---

## 4. Orden sugerido para completar el lab

1. Leer el código de cada archivo sin modificarlo.
2. Completar la **ficha de análisis** del documento del lab antes de corregir.
3. Implementar la corrección en ramas separadas: `feature/fix-srp`, `feature/fix-ocp`, etc.
4. Verificar con preguntas diagnósticas de la Sección 1 del lab.

---

## 5. Fichas de Análisis — Respuestas por Caso

---

### Caso 1 — SRP · `app/Services/AnimalService.php`

**Principio:** Una clase/módulo debe tener una única razón para cambiar.

**Violación identificada:** El método `registrar()` mezcla tres responsabilidades completamente distintas en un solo lugar: validación y persistencia del animal, envío de email al propietario, y generación del PDF de registro.

```php
public function registrar(array $datos): Animal
{
    // Responsabilidad 1 — Lógica de negocio
    if (empty($datos['numero_arete'])) { ... }
    $animal = Animal::create([...]);

    // Responsabilidad 2 — Notificación por email
    Mail::raw($cuerpoEmail, function ($message) { ... });

    // Responsabilidad 3 — Generación de PDF
    $pdf = Pdf::loadView('reportes.registro_animal', [...]);
}
```

**Ficha de análisis:**

**1. ¿Cuántos actores distintos tienen razones para pedir cambios a esta clase?**
Tres actores distintos: el equipo de negocio (reglas de validación del animal), el equipo de comunicaciones (formato o proveedor del email) y el equipo de reportes (diseño o librería del PDF).

**2. Ejes de cambio (cada razón independiente para cambiar):**

- Eje 1: Lógica de negocio → validaciones y persistencia del animal
- Eje 2: Notificación por email → plantilla HTML, librería Mail, proveedor SMTP
- Eje 3: Generación de PDF → librería DomPDF, vista Blade, ruta de almacenamiento

**3. Para probar unitariamente la validación del arete, ¿qué habría que mockear?**
Habría que mockear tres dependencias que no tienen nada que ver con la validación: el modelo Eloquent `Animal` (persistencia), la fachada `Mail` (correo) y la fachada `Pdf` (generación de documento). Sin separarlas, es imposible probar solo la lógica de negocio en aislamiento.

**Consecuencia real:**
Cambiar la plantilla HTML del reporte PDF obliga a abrir el mismo archivo donde vive la lógica de validación del arete. Un error de sintaxis, un merge conflict mal resuelto, o una importación rota puede tumbar el registro del animal aunque el PDF no tenga nada que ver. Los tres actores compiten sobre el mismo método.

---

### Caso 2 — OCP · `app/Services/ReporteService.php`

**Principio:** Abierto para extensión, cerrado para modificación.

**Violación identificada:** El método `generar()` usa un `switch` que obliga a abrir y modificar `ReporteService` cada vez que el negocio solicita un nuevo tipo de reporte.

```php
public function generar(string $tipo, int $ranchoId): array
{
    switch ($tipo) {
        case 'progreso_peso':     return $this->generarReporteProgresoPeso($ranchoId);
        case 'condicion_corporal':return $this->generarReporteCondicionCorporal($ranchoId);
        case 'inventario':        return $this->generarReporteInventario($ranchoId);
        // Agregar 'resumen_mensual' → hay que abrir este archivo
        default: throw new \InvalidArgumentException(...);
    }
}
```

**Ficha de análisis:**

**1. ¿Cuántos archivos habría que modificar para agregar el tipo `resumen_mensual`?**
Uno: hay que abrir `ReporteService.php`, agregar un nuevo `case` en el `switch` y escribir el método privado `generarReporteResumenMensual()`. Cada adición toca código que ya funciona y arriesga romper los tipos existentes.

**2. ¿Qué abstracción permitiría agregar nuevos tipos sin tocar `ReporteService`?**
Una interfaz `GeneradorReporte` con un método `generar(int $ranchoId): array`. Cada tipo de reporte sería una clase separada que implementa esa interfaz: `ReporteProgresoPeso`, `ReporteCondicionCorporal`, `ReporteInventario`, `ReporteResumenMensual`, etc.

**3. ¿Cómo debería `ReporteService` recibir el generador correcto?**
Mediante inyección por constructor o por un Factory. `ReporteService` recibiría un `GeneradorReporte` ya resuelto sin conocer el tipo concreto. El Factory se encargaría de instanciar la clase correcta según el string `$tipo`, dejando `ReporteService` completamente cerrado a modificaciones.

**Consecuencia real:**
Cada nueva categoría de reporte (ResumenMensual, ReporteVeterinario, ReporteExportacion) obliga a abrir y modificar esta clase. Un bug introducido al agregar el nuevo caso puede romper los tipos ya existentes. Los tests existentes quedan frágiles ante cada extensión.

---

### Caso 3 — LSP · `app/Domain/AnimalSinPeso.php`

**Principio:** Las subclases deben ser sustituibles por su clase base sin alterar el comportamiento.

**Violación identificada:** `AnimalSinPeso` hereda de `Animal` pero rompe tres contratos que la clase padre promete cumplir siempre.

```php
// Contrato 1 roto: lanza excepción SIEMPRE — el padre promete que nunca lanza
public function agregarRegistroPeso(RegistroPeso $registro): void
{
    throw new \LogicException('No se puede agregar un registro...');
}

// Contrato 2 roto: retorna null SIEMPRE — el padre solo retorna null con < 2 registros
public function calcularGananciaDiariaPromedio(): ?float
{
    return null;
}

// Contrato 3 roto: retorna -1.0 — fuera del rango válido 1-9 que promete el padre
public function calcularIndiceCondicionCorporal(): float
{
    return -1.0;
}
```

**Ficha de análisis:**

**1. ¿Cuál es el contrato que `Animal` promete con `agregarRegistroPeso()`?**
Que cualquier objeto de tipo `Animal` puede recibir un `RegistroPeso` y almacenarlo en su historial sin lanzar excepciones. El código cliente que recibe una referencia `Animal` confía en que ese método siempre funciona sin importar la subclase concreta.

**2. ¿Debería `AnimalSinPeso` heredar de `Animal`?**
No. El problema es que `AnimalSinPeso` no puede cumplir el contrato de `Animal`. La alternativa es no usar herencia: crear una jerarquía basada en interfaces donde cada clase implemente solo las capacidades que realmente puede ejercer.

**3. Jerarquía alternativa que no viola LSP:**

```
interface AnimalIdentificable
    getNumeroArete(): string
    getNombre(): string

interface AnimalConPeso extends AnimalIdentificable
    agregarRegistroPeso(RegistroPeso): void
    calcularGananciaDiariaPromedio(): ?float
    calcularIndiceCondicionCorporal(): float

class AnimalAdulto      implements AnimalConPeso       ← implementa todo
class AnimalRecienNacido implements AnimalIdentificable ← solo lo que puede cumplir
```

El código cliente que necesita pesar un animal tipifica contra `AnimalConPeso` y nunca recibirá un `AnimalRecienNacido` donde no corresponde.

**Consecuencia real:**
Cualquier código que use la referencia `Animal` y llame `agregarRegistroPeso()` recibirá una excepción en tiempo de ejecución cuando el objeto sea `AnimalSinPeso`. Los tests pasan con `Animal` pero fallan con `AnimalSinPeso`. Se necesita `instanceof` para saber qué se puede llamar, lo que es señal inequívoca de LSP violado.

---

### Caso 4 — ISP · `app/Contracts/IGestorAnimal.php`

**Principio:** Los clientes no deben depender de interfaces que no utilizan.

**Violación identificada:** `IGestorAnimal` mezcla operaciones de escritura y lectura en un único contrato. `ReportadorSoloLectura` solo necesita leer, pero está forzado a implementar cinco métodos de escritura con stubs vacíos.

```php
interface IGestorAnimal
{
    // Escritura — ReportadorSoloLectura NUNCA usará estos
    public function crear(array $datos): Animal;
    public function actualizar(int $id, array $datos): Animal;
    public function eliminar(int $id): void;
    public function agregarRegistroPeso(...): void;
    public function asignarFotografia(...): void;

    // Lectura — lo único que ReportadorSoloLectura necesita
    public function buscarPorArete(string $arete): ?Animal;
    public function listarPorRancho(int $ranchoId): array;
    public function obtenerHistorialPeso(int $animalId): array;
    public function calcularEstadisticasRancho(int $ranchoId): array;
}
```

**Ficha de análisis:**

**1. ¿Cuántos métodos implementa `ReportadorSoloLectura` con stubs?**
Cinco: `crear()`, `actualizar()`, `eliminar()`, `agregarRegistroPeso()` y `asignarFotografia()`. Todos lanzan `BadMethodCallException` porque `ReportadorSoloLectura` nunca debió depender de ellos.

**2. Si se agrega `actualizarRaza(int $id, int $razaId)` a `IGestorAnimal`, ¿cuántos archivos habría que tocar?**
Todos los que implementan `IGestorAnimal`. En este caso mínimo, dos archivos: `ReportadorSoloLectura` (que tendría que agregar otro stub inútil) y cualquier otra implementación concreta existente. En un proyecto real con varias implementaciones, el impacto se multiplica por cada clase.

**3. ¿En cuántas interfaces descompondría `IGestorAnimal`? Nombres propuestos:**
En dos interfaces cohesivas siguiendo el patrón Command/Query:

- `ILectorAnimal` → `buscarPorArete()`, `listarPorRancho()`, `obtenerHistorialPeso()`, `calcularEstadisticasRancho()`
- `IEscritorAnimal` → `crear()`, `actualizar()`, `eliminar()`, `agregarRegistroPeso()`, `asignarFotografia()`

`ReportadorSoloLectura` implementaría solo `ILectorAnimal` y no sabría que `IEscritorAnimal` existe.

**Consecuencia real:**
`ReportadorSoloLectura` implementa una interfaz que incluye operaciones de escritura que nunca usará. Cada vez que se añade un método a `IGestorAnimal` se rompe la implementación de `ReportadorSoloLectura`, que debe agregar un stub vacío o lanzar `UnsupportedOperation`. El acoplamiento innecesario se propaga a cada nuevo implementador.

---

### Caso 5 — DIP · `app/Services/EstimadorPesoService.php`

**Principio:** Los módulos de alto nivel no deben depender de módulos de bajo nivel. Ambos deben depender de abstracciones.

**Violación identificada:** `EstimadorPesoService` (lógica de negocio de alto nivel) depende directamente del cliente HTTP concreto de Laravel y de la URL hardcodeada del microservicio Flask, que es un detalle de infraestructura de bajo nivel.

```php
class EstimadorPesoService
{
    // Detalle de infraestructura hardcodeado en la lógica de negocio
    private string $mlServiceUrl = 'http://localhost:5000';

    public function estimar(int $animalId, array $urlsFotos): RegistroPeso
    {
        // ...validaciones de negocio...

        // Dependencia concreta: imposible testear sin Flask real
        $respuesta = Http::timeout(30)
            ->post($this->mlServiceUrl . '/estimate', [...]);
    }
}
```

**Ficha de análisis:**

**1. Módulo de alto nivel y módulo de bajo nivel:**

- **Alto nivel:** `EstimadorPesoService` — contiene la lógica de negocio (validar fotos, coordinar la estimación, persistir el resultado)
- **Bajo nivel:** el cliente `Http::` apuntando a `http://localhost:5000` — detalle de infraestructura sobre cómo se comunica físicamente con Flask

**2. ¿Cuántos pasos se necesitarían para escribir un test unitario de `estimar()` sin levantar Flask?**
Sin refactorizar son al menos cuatro pasos forzados: levantar el servidor Flask real o interceptar la fachada `Http` con `Http::fake()`, configurar la respuesta simulada manualmente, asegurarse de que la URL hardcodeada coincida, y aislar los efectos secundarios en BD. Es frágil, costoso y acoplado a infraestructura — exactamente lo que un test unitario no debería requerir.

**3. Nombre de la interfaz que debería interponerse:**
`EstimadorMLInterface` o `ClienteEstimacionPeso`. Tendría un único método: `estimarPeso(array $urlsFotos, string $raza, int $edadMeses): array`. `EstimadorPesoService` dependería de esa abstracción vía inyección de constructor, y `ClienteFlaskML` sería la implementación concreta intercambiable por un mock en los tests.

**Consecuencia real:**
Es imposible probar `EstimadorPesoService` con una prueba unitaria sin levantar el servidor Python/Flask real. Cambiar el microservicio ML (de Flask a FastAPI, o de HTTP a gRPC) obliga a modificar la lógica de negocio. El servicio de alto nivel conoce detalles de infraestructura que no le corresponden.
