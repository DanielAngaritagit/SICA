# Diccionario de Datos - Sistema SICA (Sistema de Control de Asistencia)

Este documento describe la estructura de la base de datos utilizada por el sistema SICA para la gestión de empleados, horarios y control de asistencia.

## Tablas del Sistema

### 1. `empleados`
Almacena la información básica de los trabajadores registrados en el sistema.

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único del empleado (Clave Primaria). |
| `documento` | VARCHAR(50) | Número de identificación (Cédula/DNI). Debe ser único. |
| `id_reloj` | VARCHAR(50) | Identificador en Reloj Control (Principal). |
| `nombre_completo` | VARCHAR(150) | Nombre y apellidos del empleado. |
| `cargo` | VARCHAR(100) | Cargo u ocupación en la empresa. |
| `email` | VARCHAR(100) | Correo electrónico de contacto. |
| `estado` | VARCHAR(10) | Estado actual: 'activo' o 'inactivo'. |
| `id_horario` | INTEGER | FK al horario base asignado (`horarios.id`). |
| `created_at` | TIMESTAMP | Fecha y hora de creación del registro. |

---


### 2. `horarios`
Define los horarios base o administrativos del sistema.

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único del horario (Clave Primaria). |
| `nombre` | VARCHAR(100) | Nombre descriptivo (ej: "Administrativo General"). |
| `entrada_teorica` | TIME | Hora de entrada estándar. |
| `salida_teorica` | TIME | Hora de salida estándar. |
| `created_at` | TIMESTAMP | Fecha y hora de creación del registro. |

---

### 3. `empleado_horarios` (Turnos Rotativos)
Gestiona la asignación de horarios específicos por periodos de tiempo, permitiendo turnos rotativos y horas personalizadas.

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único. |
| `id_empleado` | INTEGER | FK a `empleados.id`. |
| `id_horario` | INTEGER | FK a `horarios.id`. |
| `fecha_inicio` | DATE | Fecha desde la cual aplica este horario. |
| `fecha_fin` | DATE | Fecha hasta la cual aplica este horario. |
| `entrada_am` | TIME | Hora personalizada de entrada (Mañana). |
| `salida_am` | TIME | Hora personalizada de salida (Mañana). |
| `entrada_pm` | TIME | Hora personalizada de entrada (Tarde). |
| `salida_pm` | TIME | Hora personalizada de salida (Tarde). |
| `created_at` | TIMESTAMP | Fecha y hora de creación. |

---

### 4. `asistencia`
Registra las marcaciones reales de los empleados y el cálculo de puntualidad.

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único. |
| `id_empleado` | INTEGER | FK a `empleados.id`. |
| `fecha` | DATE | Fecha de la jornada laboral. |
| `hora_e1` | TIME | Primera entrada real (Mañana). |
| `hora_s1` | TIME | Primera salida real (Almuerzo/Fin Mañana). |
| `hora_e2` | TIME | Segunda entrada real (Retorno Almuerzo). |
| `hora_s2` | TIME | Segunda salida real (Fin Jornada). |
| `t_hora_e1` | TIME | Hora teórica de entrada aplicada. |
| `t_hora_s1` | TIME | Hora teórica de salida 1 aplicada. |
| `t_hora_e2` | TIME | Hora teórica de entrada 2 aplicada. |
| `t_hora_s2` | TIME | Hora teórica de salida 2 aplicada. |
| `origen_entrada` | VARCHAR(50) | Dispositivo o medio de la entrada. |
| `origen_salida` | VARCHAR(50) | Dispositivo o medio de la salida. |
| `es_tarde` | BOOLEAN | Indica si llegó tarde en la mañana (E1). |
| `es_tarde_pm` | BOOLEAN | Indica si llegó tarde en la tarde (E2). |
| `falta_marca` | BOOLEAN | Indica si falta alguna marcación obligatoria. |
| `observaciones` | TEXT | Comentarios adicionales sobre la jornada. |
| `created_at` | TIMESTAMP | Registro de auditoría. |

---

### 5. `usuarios`
Cuentas de acceso al sistema administrativo.

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único. |
| `usuario` | VARCHAR(50) | Nombre de usuario para login. |
| `password` | VARCHAR(255) | Hash de la contraseña. |
| `nombre` | VARCHAR(100) | Nombre del usuario administrativo. |
| `rol` | VARCHAR(20) | Nivel de acceso: 'super_admin' (Super Administrador), 'admin' (Jefe de Gestión Tecnologica), 'rrhh' (Gestión Humana). |
| `created_at` | TIMESTAMP | Fecha de registro. |

---

### 6. `empleado_relojes`
Asocia múltiples códigos de identificación de reloj control a un mismo empleado (para casos donde un usuario tiene varios IDs en diferentes dispositivos o registros).

| Campo | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | SERIAL | Identificador único. |
| `id_empleado` | INTEGER | FK a `empleados.id`. |
| `id_reloj` | VARCHAR(50) | ID o código del empleado dentro del dispositivo de reloj control. |
| `created_at` | TIMESTAMP | Fecha de asociación. |

---

## Relaciones Principales
- **Un Empleado** tiene **Varios Códigos de Reloj** (`empleado_relojes`).
- **Un Empleado** tiene **Muchos Registros de Asistencia**.
- **Un Empleado** puede tener **Un Horario Base** y ** Horarios Rotativos** asignados por periodos.