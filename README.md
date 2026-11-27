# AppSalon – Sistema de Gestión de Citas para Salón de Belleza

**Proyecto final – Programación orientada a la web**
**Entrega final – Semana 16**

Autor: Leonardo Martinez Chavez
Repositorio: https://github.com/Leonardo-coding/appsalon-final

AppSalon es una aplicación web para gestionar un salón de belleza. Los clientes se registran, consultan el catálogo de servicios y reservan citas eligiendo varios servicios, una fecha y una hora disponible. El administrador gestiona servicios, usuarios, horarios y citas desde un panel, consulta reportes con gráficas y exporta la información a PDF y CSV. Además, el sistema expone una API REST protegida con tokens.

---

## Tecnologías

| Componente | Tecnología |
|---|---|
| Lenguaje | PHP 8.2 o superior (desarrollado con PHP 8.3) |
| Framework | Laravel 12 (arquitectura MVC) |
| Base de datos | MySQL / MariaDB (incluida en XAMPP) |
| Autenticación de la API | Laravel Sanctum (tokens Bearer) |
| Exportación a PDF | barryvdh/laravel-dompdf |
| Plantillas | Blade |
| Interfaz | Bootstrap 5.3 (por CDN) |
| Gráficas | Chart.js 4 (archivo local en `public/js`) |
| Dependencias | Composer |
| Control de versiones | Git / GitHub |

---

## Requisitos previos

- PHP 8.2 o superior con las extensiones `zip`, `mbstring`, `openssl`, `pdo_mysql`, `fileinfo` y `gd`. En XAMPP casi todas vienen activas; `zip` se activa quitando el `;` de la línea `extension=zip` en `php.ini`.
- Composer 2.x
- MySQL o MariaDB en ejecución (panel de XAMPP)
- Git
- Conexión a internet para instalar dependencias y cargar Bootstrap por CDN

---

## Instalación

1. **Clonar el repositorio:**

   ```
   cd C:\xampp\htdocs
   git clone https://github.com/Leonardo-coding/appsalon.git appsalon
   cd appsalon
   ```

2. **Instalar las dependencias de PHP** (incluye Laravel, Sanctum y dompdf):

   ```
   composer install
   ```

3. **Crear la configuración y generar la clave de la aplicación:**

   ```
   copy .env.example .env
   php artisan key:generate
   ```

4. **Iniciar MySQL** desde el panel de XAMPP y crear una base de datos vacía llamada `appsalon` (cotejamiento `utf8mb4_unicode_ci`) desde phpMyAdmin (`http://localhost/phpmyadmin`).

5. **Revisar la conexión** en el archivo `.env` (si el MySQL de tu equipo tiene contraseña para `root`, escríbela en `DB_PASSWORD`):

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=appsalon
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. **Crear las tablas y cargar los datos de prueba.** Hay dos opciones:

   - **Opción A (recomendada):** con las migraciones y el seeder de Laravel:

     ```
     php artisan migrate --seed
     ```

   - **Opción B:** importar el script `database/appsalon.sql` desde la pestaña **Importar** de phpMyAdmin, con la base `appsalon` seleccionada.

7. **Iniciar el servidor de desarrollo:**

   ```
   php artisan serve
   ```

   Abrir <http://127.0.0.1:8000>

> **Correos:** por defecto `MAIL_MAILER=log`, así que los correos de confirmación, modificación y cancelación de citas no se envían: se escriben en `storage/logs/laravel.log`. Para enviarlos de verdad basta con configurar un servidor SMTP en el `.env`.

> **Alternativa sin MySQL (solo para demostración):** en el `.env` se puede usar `DB_CONNECTION=sqlite` (comentando las demás líneas `DB_...`) y ejecutar `php artisan migrate --seed`; Laravel ofrece crear el archivo `database/database.sqlite`.

---

## Usuarios de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@appsalon.com` | `Admin123` |
| Cliente | `cliente@appsalon.com` | `Cliente123` |
| Clientes adicionales | `laura.gomez@example.com`, `carlos.perez@example.com`, `marta.rodriguez@example.com`, `andres.torres@example.com` | `Cliente123` |

Los datos de prueba incluyen 8 servicios, el horario del salón (lunes a sábado, de 9:00 a 18:00; domingo cerrado) y 11 citas de ejemplo en distintos estados.

---

## Funcionalidades

### Autenticación y seguridad
- Registro con validación en el servidor, inicio y cierre de sesión.
- Contraseñas con hash bcrypt, regeneración de la sesión, mensaje de error genérico en el login y límite de 5 intentos por minuto.
- Roles de cliente y administrador, controlados por el middleware `AdminMiddleware`.
- Una cuenta desactivada por el administrador pierde el acceso de inmediato (middleware `UsuarioActivo`) y se revocan sus tokens de la API.

### Servicios
- Catálogo público con nombre, precio, duración y descripción.
- CRUD de servicios solo para administradores. Un servicio con citas asociadas no se puede eliminar (se puede desactivar) y los servicios inactivos no aparecen en el catálogo ni para reservar.

### Citas (clientes)
- Reserva de una cita con **varios servicios**, calendario de fecha y horas disponibles calculadas según la duración total.
- **Validación de disponibilidad:** no se permiten citas que se solapen, fuera del horario del salón, en días cerrados ni en horas que ya pasaron.
- «Mis citas» con próximas e historial, modificación y cancelación (solo de citas activas que no han empezado).
- Correos de confirmación, modificación y cancelación.

### Panel de administración
- **Dashboard:** citas de hoy, pendientes, clientes activos, ingresos del mes, ingresos por cobrar y servicios más reservados.
- **Agenda** por día y por semana.
- **Citas:** búsqueda por cliente, filtros por estado y rango de fechas, y cambio de estado.
- **Usuarios:** búsqueda y filtros, activar o desactivar cuentas y cambiar el rol.
- **Horarios:** apertura, cierre y días de atención.
- **Servicios:** CRUD completo.

### Reportes
- Reporte de citas e ingresos por período, con resumen, ticket promedio y detalle.
- Gráficas de ingresos por día o mes, citas por estado y servicios más solicitados.
- Exportación a **PDF** y a **CSV** (compatible con Excel).

### API REST
Las respuestas son JSON y las rutas protegidas usan `Authorization: Bearer <token>`.

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| GET | `/api/servicios` | Público | Lista los servicios activos |
| POST | `/api/login` | Público | Entrega un token de acceso |
| POST | `/api/logout` | Token | Revoca el token actual |
| GET | `/api/disponibilidad` | Token | Horas libres para una fecha y unos servicios |
| GET | `/api/citas/usuario/{id}` | Token | Citas de un usuario (propias, o cualquiera si es administrador) |
| POST | `/api/citas` | Token | Crea una cita |
| PUT | `/api/citas/{id}` | Token | Modifica una cita |
| DELETE | `/api/citas/{id}` | Token | Cancela una cita |

---

## Seguridad aplicada

| Riesgo | Medida |
|---|---|
| CSRF | Token `@csrf` en todos los formularios web |
| XSS | Escape automático de Blade (`{{ }}`) |
| Inyección SQL | Eloquent y consultas preparadas |
| Contraseñas | Hash bcrypt (cast `hashed` del modelo) |
| Asignación masiva | `$fillable` en los modelos; `admin` nunca se toma del formulario |
| Acceso no autorizado | Middleware `auth`, `admin` y `UsuarioActivo`; las citas solo las ve y modifica su dueño o un administrador |
| Fuerza bruta | `throttle` en el login web y en el de la API |
| Reservas simultáneas | Transacción con bloqueo y nueva comprobación de disponibilidad al guardar |
| Inyección de fórmulas en Excel | Los valores del CSV que empiezan por `=`, `+`, `-` o `@` se escapan |
| API | Tokens Sanctum; los errores se devuelven siempre en JSON |

---

## Base de datos

| Tabla | Descripción |
|---|---|
| `usuarios` | Cuentas: nombre, apellido, correo único, contraseña, teléfono, `admin`, `confirmado`, `activo`, `token` |
| `servicios` | Catálogo: nombre, precio, descripción, duración (minutos), `activo` |
| `citas` | Reservas: fecha, hora, `usuarioId`, total, duración y estado (`pendiente`, `confirmada`, `completada`, `cancelada`) |
| `citasServicios` | Tabla intermedia entre citas y servicios |
| `horarios` | Horario de atención por día de la semana |
| `personal_access_tokens` | Tokens de la API (Sanctum) |

**Relaciones:** `citas.usuarioId → usuarios.id` (borrado en cascada); `citasServicios.citaId → citas.id` (cascada); `citasServicios.servicioId → servicios.id` (restringido: no se elimina un servicio con citas).

---

## Estructura del proyecto (MVC)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php            # Registro, login y logout
│   │   ├── ServiceController.php         # Catálogo y CRUD de servicios
│   │   ├── AppointmentController.php     # Reserva y gestión de citas del cliente
│   │   ├── AdminController.php           # Dashboard, agenda, citas, usuarios y horarios
│   │   ├── ReportController.php          # Reportes, PDF y CSV
│   │   └── Api/                          # AuthController, ServicioController, CitaController
│   ├── Middleware/                       # AdminMiddleware, UsuarioActivo
│   ├── Requests/                         # RegisterRequest, LoginRequest, ServiceRequest, AppointmentRequest
│   └── Resources/                        # ServicioResource, CitaResource (JSON de la API)
├── Mail/CitaNotificacion.php
├── Models/                               # User, Service, Appointment, AppointmentService, Horario
└── Support/Disponibilidad.php            # Cálculo de horas libres y solapamientos
database/
├── migrations/                           # Estructura de las tablas
├── seeders/DatabaseSeeder.php            # Datos de prueba
└── appsalon.sql                          # Script SQL completo
resources/views/                          # layouts, auth, servicios, citas, admin, reportes, emails, errors
routes/
├── web.php                               # Rutas web
└── api.php                               # Rutas de la API
public/js/chart.umd.js                    # Chart.js
docs/                                     # Manual técnico y manual de usuario (PDF)
```

---

## Documentación

- `docs/Manual_Tecnico_AppSalon.pdf`: arquitectura, diagrama de la base de datos, documentación de la API, seguridad e instalación.
- `docs/Manual_Usuario_AppSalon.pdf`: guía de uso para clientes y administradores.

---

## Limitaciones conocidas y mejoras futuras

- Los correos se registran en el log; falta configurar un servidor SMTP para el envío real.
- La recuperación de contraseña por correo y la confirmación de cuenta por token no están implementadas: las cuentas nuevas se marcan como confirmadas automáticamente. Las columnas `confirmado` y `token` ya existen para añadirlas.
- El salón atiende una cita a la vez (no se modelan varios empleados o puestos).
- Bootstrap se carga por CDN, por lo que las páginas necesitan internet para verse con estilos.
