# Kairos Backend (`kairos-backend`)

> *"Las mejores conexiones suceden en el momento oportuno, el instante adecuado en el que algo especial sucede."*

API REST y servidor de eventos en tiempo real construido en **Laravel 13** para impulsar la aplicación móvil **Kairos (`kairos-mobile`)**, diseñado bajo principios estrictos de **privacidad por diseño**, **verificación de usuarios reales sin almacenamiento biométrico** y **presencia efímera por zonas difusas (`Geohash` + `TTL`)**.

---

## 1. Fundamentos del MVP en el Servidor

1. **Puerta de Confianza sin base de datos biométrica:** El servidor almacena únicamente el estado booleano `is_verified` y `verified_at` tras superar la validación facial **1:1** con prueba de vida. Si el usuario cambia su foto principal (`POST /api/profile/avatar`), el backend restablece automáticamente `is_verified = false` para exigir una nueva validación.
2. **Privacidad de Ubicación (Modo Activo Efímero):** El servidor nunca recibe ni guarda historial de coordenadas GPS exactas en MySQL. La disponibilidad temporal opera por zona difusa (`geohash`) en memoria (**Redis**) con expiración automática (`EXPIRE` de 1 a 2 horas) y desconexión inmediata en un toque.
3. **Doble Consentimiento y Redes Protegidas:** Las redes personales (`social_links`: Instagram / WhatsApp) se almacenan protegidas y jamás se exponen en listados públicos de cercanía; solo se revelan voluntariamente dentro de una conexión aceptada (*match*).

---

## 2. Arquitectura Cliente ↔ Servidor

![Arquitectura Cliente-Servidor de Kairos](docs/arquitectura-cliente-servidor.svg)

```mermaid
flowchart LR
    subgraph Flutter["Flutter (MVVM + Repository + Riverpod)"]
        UI["Views (Widgets)"] --> VM["ViewModels (Notifiers / AsyncNotifiers)"]
        VM --> Repo["Repositories"]
        Repo --> LocalSvc["Services On-Device (Cámara, ML Kit, GPS → Geohash)"]
    end

    subgraph Laravel["Laravel 13 Backend"]
        API["REST API + Laravel Sanctum"]
        WS["Laravel Reverb (WebSockets)"]
        Redis[("Redis (Presencia Geohash + TTL & Queues)")]
        MySQL[("MySQL (Usuarios, Perfiles, Matches, Mensajes)")]
    end

    Repo -- "HTTPS REST (Dio + Bearer)" --> API
    Repo -- "WebSocket Tiempo Real" --> WS
    API --> MySQL
    API --> Redis
    WS --> Redis
```

### Mapa de Integración entre Capas

| Capa en Cliente (`kairos-mobile`) | Protocolo / Transporte | Componente en Backend (`kairos-backend`) |
| :--- | :--- | :--- |
| `AuthRepository` / `ProfileRepository` | HTTPS REST (`Dio` + Token Bearer) | **Laravel Sanctum** + Controladores API + **MySQL** |
| `VerificationRepository` (Selfie 1:1) | Validación *on-device* / efímera + `POST /api/verify` | Endpoint protegido que marca `is_verified = true` (cero vectores guardados) |
| `ActiveModeRepository` + `Notifier` | `POST /api/active-mode/*` (`geohash`) + WebSocket | **Redis** (presencia + `TTL`) + **Laravel Reverb** (`presence-zone.{geohash}`) |
| `ConnectionsRepository` / `ChatRepository` | REST para acciones + WebSocket para eventos en vivo | **Laravel Reverb** (canales privados) + **Queues** (Notificaciones Push FCM) |

---

## 3. Paquetes y Tecnologías Instaladas

### Producción (`require` en `composer.json`)
| Paquete | Versión | Propósito en Kairos |
| :--- | :--- | :--- |
| `php` | `^8.3` (`8.4.28` en Laragon) | Runtime principal del servidor |
| `laravel/framework` | `^13.17` (`13.49.0`) | Núcleo HTTP, Eloquent ORM, Validaciones, Storage, Colas y Broadcasting |
| `laravel/sanctum` | `^4.0` (`4.5.0`) | Autenticación por tokens Bearer personales (`personal_access_tokens`) para la app móvil |
| `laravel/tinker` | `^3.0` | Consola interactiva REPL para inspección y diagnóstico |

### Desarrollo y Calidad (`require-dev` en `composer.json`)
| Paquete | Versión | Propósito |
| :--- | :--- | :--- |
| `pestphp/pest` y `pest-plugin-laravel` | `^5.5` / `^5.0` | Suite de pruebas funcionales y de integración para endpoints REST |
| `laravel/pint` | `^1.27` | Formateador de código estándar PSR-12 / Laravel |
| `laravel/pail` | `^1.2.5` | Inspección en tiempo real de logs desde consola |
| `laravel/boost` y `laravel/pao` | `^2.2` / `^1.0.6` | Herramientas de soporte de desarrollo asistido |
| `fakerphp/faker` y `mockery/mockery` | `^1.23` / `^1.6` | Generación de datos de prueba en `UserFactory` y mocks |

*(Paquetes previstos en las siguientes fases del plan: `laravel/reverb` para WebSockets nativos y extensión `phpredis` / `predis/predis` para presencia efímera con `TTL`).*

---

## 4. Estructura Trabajada del Proyecto

```text
kairos-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── AuthController.php          # Registro, login, perfil autenticado (/me) y logout
│   │   │       └── ProfileController.php       # Actualización de perfil/intereses/intención y subida de avatar
│   │   ├── Requests/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginRequest.php            # Validación y normalización de email en inicio de sesión
│   │   │   │   └── RegisterRequest.php         # Validación de registro, unicidad de email y contraseña segura
│   │   │   └── Profile/
│   │   │       ├── UpdateProfileRequest.php    # Validación de bio, intent permitido, intereses (máx. 10) y redes
│   │   │       └── UploadAvatarRequest.php     # Validación de imagen (jpg, jpeg, png, webp hasta 5 MB)
│   │   └── Resources/
│   │       └── AuthUserResource.php            # Serialización JSON uniforme + resolución dinámica de URL de avatar
│   └── Models/
│       └── User.php                            # Modelo Authenticatable con HasApiTokens, casts JSON e INTENTS
├── bootstrap/
│   └── app.php                                 # Configuración de rutas API y renderizado JSON de excepciones
├── database/
│   ├── factories/
│   │   └── UserFactory.php                     # Estados de prueba: withCompletedProfile() e identityVerified()
│   └── migrations/
│       ├── 0001_01_01_000000_create_users_table.php
│       ├── 0001_01_01_000001_create_cache_table.php
│       ├── 0001_01_01_000002_create_jobs_table.php
│       ├── 2026_12_29_000001_add_kairos_profile_fields_to_users_table.php
│       └── 2026_12_29_052457_create_personal_access_tokens_table.php
├── docs/
│   └── arquitectura-cliente-servidor.svg       # Diagrama vectorial Cliente ↔ Servidor del MVP
├── routes/
│   └── api.php                                 # Definición de rutas REST públicas y protegidas con auth:sanctum
└── tests/
    └── Feature/
        └── AuthAndProfileApiTest.php           # 8 pruebas funcionales (54 aserciones) de Auth, Perfil y Avatar
```

---

## 5. Endpoints REST Implementados (Fase 1)

Todas las rutas bajo `/api/*` responden con `Accept: application/json`:

| Método | Ruta | Autenticación | Descripción |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Pública | Crea usuario con `is_verified = false` y devuelve `{ message, token, user }`. |
| `POST` | `/api/auth/login` | Pública (`throttle:10,1`) | Valida credenciales y emite token Bearer de Sanctum `{ message, token, user }`. |
| `GET` | `/api/auth/me` | `Bearer Token` | Retorna el recurso actualizado del usuario autenticado (`AuthUserResource`). |
| `POST` | `/api/auth/logout` | `Bearer Token` | Revoca el token de acceso actual en `personal_access_tokens`. |
| `PUT` | `/api/profile` | `Bearer Token` | Actualiza `name`, `bio`, `intent` (`amistad`, `charlar`, `networking`, `evento`), `interests` deduplicados y `social_links` privados. |
| `POST` | `/api/profile/avatar` | `Bearer Token` | Guarda nueva foto en disco `public/avatars`, elimina el archivo anterior, reinicia `is_verified = false` y resuelve `avatar_url` con el host real de la petición. |

---

## 6. Plan de Acción del MVP en Backend (Por Fases)

### ✅ Fase 1 — Base, Autenticación y Perfil Inicial *(Completada y Verificada)*
- [x] Instalación y configuración de **Laravel Sanctum** (`php artisan install:api`) y enlace simbólico `public/storage`.
- [x] Migración extendida de `users` en MySQL (`is_verified`, `verified_at`, `bio`, `avatar_url`, `intent`, `interests`, `social_links`).
- [x] Endpoints REST `/api/auth/register`, `/api/auth/login`, `/api/auth/me`, `/api/auth/logout`, `PUT /api/profile` y `POST /api/profile/avatar`.
- [x] Cobertura de pruebas automatizadas en Pest (`AuthAndProfileApiTest`).

### ⏳ Fase 2 — Puerta de Confianza (Verificación Facial 1:1)
- [ ] Implementar endpoint protegido `POST /api/verify` (y middleware `verified.identity`) que marque `is_verified = true` y `verified_at = now()` tras superar la prueba de vida y comparación facial 1:1, sin persistir imágenes de selfie ni vectores biométricos en disco o base de datos.
- [ ] Restringir el acceso a cualquier ruta del Modo Activo exclusivamente a cuentas con `is_verified = true`.

### ⏳ Fase 3 — Modo Activo Efímero (`Geohash` + `TTL` + Reverb/Redis)
- [ ] Instalar y configurar **Laravel Reverb** (`php artisan install:broadcasting`) y conexión a **Redis**.
- [ ] Implementar `POST /api/active-mode/activate` recibiendo solo `geohash` difuso, intención actual y duración (`1h` / `2h`), almacenando presencia en Redis con `EXPIRE` automático sin guardar historial GPS en MySQL.
- [ ] Implementar `POST /api/active-mode/deactivate` (*Modo invisible en 1 toque*) y `GET /api/active-mode/nearby` junto al canal de presencia `presence-zone.{geohash}`.

### ⏳ Fase 4 — Solicitudes con Rompehielos, Doble Consentimiento y Chat
- [ ] Crear migraciones MySQL para `connection_requests` (`pending`, `accepted`, `rejected` + mensaje rompehielos), `blocks`, `reports` y `messages`.
- [ ] Endpoints REST para enviar solicitud con rompehielos, aceptar/rechazar, bloquear/reportar usuario y compartir voluntariamente `social_links` dentro de un *match*.
- [ ] Eventos en tiempo real por canales privados de **Laravel Reverb** para solicitudes, *matches* y mensajes, más despacho en `Queues` para notificaciones Push (FCM).

---

## 7. Puesta en Marcha y Pruebas

```bash
# 1. Instalar dependencias de PHP
composer install

# 2. Ejecutar migraciones en MySQL (configurado en .env) y enlazar storage público
php artisan migrate
php artisan storage:link

# 3. Levantar servidor local escuchando para emulador Android / red local
php artisan serve --host=0.0.0.0 --port=8000

# 4. Ejecutar la suite de pruebas funcionales (Pest)
php artisan test
```
