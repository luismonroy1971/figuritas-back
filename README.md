# FiguTrack Backend

API REST desarrollada con `Laravel 13` para gestionar autenticación, catálogo de álbumes, control de figuritas, importación por CSV, coincidencias entre usuarios, panel administrativo y enlaces públicos compartibles.

## Objetivo Del Backend

Este backend resuelve toda la lógica de negocio de la app:

- registro e inicio de sesión por email o celular
- administración de perfil y contraseña
- alta de álbumes en la colección del usuario
- seguimiento del estado de cada figurita
- cálculo de progreso por álbum
- importación masiva desde CSV
- detección de matches entre coleccionistas
- exposición controlada de datos de contacto
- generación de enlaces públicos de lectura rápida
- mantenimiento administrativo de álbumes y figuritas

## Stack Técnico

- `PHP 8.3+`
- `Laravel 13`
- `Laravel Sanctum` para autenticación por token
- `MySQL` como base de datos principal
- `Eloquent ORM`
- `Laravel Artisan` para tareas operativas

## Estructura Principal

```text
backend/
├─ app/
│  ├─ Http/Controllers/Api/
│  ├─ Models/
│  ├─ Support/
│  └─ Http/Middleware/
├─ config/
├─ database/
│  ├─ migrations/
│  └─ seeders/
├─ public/
├─ routes/
└─ tests/
```

## Módulos Funcionales

### Autenticación

- `AuthController`
- registro con validación de datos mínimos
- login por email o celular
- obtención del usuario autenticado
- actualización de perfil
- cambio de contraseña
- cierre de sesión

### Catálogo Y Colección

- `CatalogController`
- `MyAlbumController`
- listado de álbumes activos
- alta de álbumes en la colección del usuario
- lectura del tablero de figuritas por álbum
- progreso completo: `owned`, `missing`, `repeated`, `percentage`

### Control De Figuritas

- `StickerStateController`
- cambio individual de estado
- soporte para `tiene` y `repetidas`
- lógica de normalización para evitar estados inconsistentes

### Importación CSV

- importación de figuritas desde archivo CSV
- soporte para formatos:
  - `codigo`
  - `codigo,repetidas`
  - `codigo,tiene,repetidas`
- detección automática de delimitador `,` o `;`
- limpieza opcional del estado previo del usuario antes de importar
- control de filas vacías, códigos no encontrados y resumen de importación

### Match Entre Usuarios

- `MatchController`
- `MatchFinder`
- cruce entre repetidas del usuario y faltantes de otros usuarios
- score de relevancia
- resumen legible del intercambio potencial

### Contacto Seguro

- `ContactController`
- exposición de email/celular solo cuando existe una coincidencia válida
- evita mostrar contacto de usuarios sin match relevante

### Compartir Lista Pública

- `ShareController`
- generación de URL pública firmada
- vista pública sin autenticación
- lectura rápida de faltantes y repetidas
- soporte para compartir por enlace, WhatsApp, CSV y exportación visual desde frontend

### Panel Administrativo

- `Admin\AlbumController`
- `Admin\StickerController`
- creación, edición y eliminación de álbumes
- CRUD de figuritas
- generación masiva de figuritas
- estadísticas globales

## Soporte Y Helpers De Dominio

### `AlbumBoard`

Centraliza la construcción del tablero del álbum:

- progreso del usuario
- filtros
- tabs por categoría
- estados de cada figurita

### `AlbumProgress`

Calcula:

- total de figuritas
- cuántas tiene el usuario
- cuántas faltan
- cuántas repetidas posee
- porcentaje de avance

### `MatchFinder`

Agrupa y ordena los resultados de intercambio entre usuarios.

### `User::shareKey()`

Genera claves compartibles firmadas con `HMAC` para los enlaces públicos.

## Base De Datos

Las tablas principales son:

- `users`
- `albums`
- `stickers`
- `user_albums`
- `user_stickers`
- `personal_access_tokens`

La relación más importante para el día a día de la app es:

- `user_stickers`

Ahí se guarda el estado real de cada figurita por usuario:

- si la tiene
- cuántas repetidas posee
- fecha de actualización

## Seeder Incluido

El seeder principal crea:

- álbum principal `Panini Mundial 2026`
- checklist basado en `database/seeders/data/panini-2026-checklist.txt`
- usuarios demo para pruebas de autenticación y matches
- estados de figuritas suficientes para probar progreso e intercambios

## Requisitos

- `PHP 8.3+`
- `Composer 2+`
- `MySQL 8+` o compatible
- `Node.js 20+` solo si vas a compilar assets de Laravel, no es necesario para la API diaria

## Configuración Local

### 1. Instalar dependencias

```bash
composer install
```

### 2. Preparar entorno

```bash
copy .env.example .env
php artisan key:generate
```

### 3. Configurar `.env`

Valores base recomendados en local:

```env
APP_NAME="FiguTrack API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=figutrack
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URLS=http://localhost:3000,http://127.0.0.1:3000
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

### 4. Ejecutar migraciones y seed

```bash
php artisan migrate:fresh --seed
```

### 5. Levantar la API

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

La API quedará disponible en:

- `http://127.0.0.1:8000/api`

## Scripts Útiles

### Setup inicial

```bash
composer run setup
```

### Modo desarrollo completo definido por Composer

```bash
composer run dev
```

### Pruebas

```bash
composer test
```

### Revisar rutas

```bash
php artisan route:list
```

## Endpoints Principales

### Públicos

- `POST /api/register`
- `POST /api/login`
- `GET /api/compartir/{shareKey}/albumes/{album}`

### Autenticados

- `GET /api/me`
- `PUT /api/perfil`
- `PUT /api/perfil/password`
- `POST /api/logout`
- `GET /api/albumes`
- `GET /api/mis-albumes`
- `POST /api/mis-albumes/{album}`
- `GET /api/mis-albumes/{album}/figuritas`
- `POST /api/mis-albumes/{album}/importar-csv`
- `GET /api/mis-albumes/{album}/compartir`
- `PATCH /api/figuritas/{sticker}/estado`
- `GET /api/albumes/{album}/matches`
- `GET /api/usuarios/{user}/contacto`

### Administración

- `GET /api/admin/stats`
- `GET /api/admin/albumes`
- `POST /api/admin/albumes`
- `PUT /api/admin/albumes/{album}`
- `DELETE /api/admin/albumes/{album}`
- `GET /api/admin/albumes/{album}/figuritas`
- `POST /api/admin/albumes/{album}/figuritas`
- `POST /api/admin/albumes/{album}/figuritas/generar`
- `PUT /api/admin/albumes/{album}/figuritas/{sticker}`
- `DELETE /api/admin/albumes/{album}/figuritas/{sticker}`

## Formato CSV Soportado

La importación acepta cabecera y también variantes mínimas.

### Formato recomendado

```csv
codigo,tiene,repetidas
MEX1,si,0
MEX2,no,0
MEX3,si,2
FWC1,si,0
```

### Reglas importantes

- si `repetidas > 0`, la figurita queda marcada como `tiene = true`
- si `tiene = no`, `repetidas` se normaliza a `0`
- filas vacías se ignoran
- si activas la opción de limpiar antes de importar, se borra el estado previo del usuario en ese álbum

## Orden De Códigos

El backend usa orden natural para evitar problemas como:

- `CZE10` antes de `CZE2`

La lógica está centralizada en `Sticker::naturalCodeKey()` y se aplica en:

- tablero del álbum
- admin
- matches

## Seguridad

- autenticación por token con Sanctum
- middleware `auth:sanctum`
- middleware `admin` para rutas de administración
- claves compartidas firmadas para la vista pública
- acceso a contacto condicionado por coincidencia real

## Despliegue En Hosting Compartido

Este backend está preparado para vivir dentro de:

```text
public_html/backend/
```

Y ser consumido desde la raíz del dominio mediante reglas de reescritura.

### Pasos de despliegue

1. Subir la carpeta completa `backend/` a `public_html/backend/`
2. Configurar `backend/.env`
3. Asegurar permisos de escritura en:
   - `storage/`
   - `bootstrap/cache/`
4. Ejecutar:

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
```

## Variables De Entorno De Producción Recomendadas

```env
APP_NAME="FiguTrack API"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://figuritas.store

FRONTEND_URLS=https://figuritas.store,https://www.figuritas.store

SESSION_DRIVER=database
SESSION_DOMAIN=.figuritas.store
SESSION_PATH=/
SESSION_SECURE_COOKIE=true

SANCTUM_STATEFUL_DOMAINS=figuritas.store,www.figuritas.store

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=TU_BASE
DB_USERNAME=TU_USUARIO
DB_PASSWORD=TU_PASSWORD
```

## Credenciales Demo

El seed incluye usuarios de prueba como:

- `admin@figutrack.local` / `Admin12345`
- `diego@figutrack.local` / `Demo12345`
- usuarios adicionales para pruebas de match

## Verificación Recomendada

Antes de entregar o desplegar, conviene validar:

```bash
php artisan route:list
php artisan migrate:fresh --seed
composer test
```

## Relación Con El Frontend

Este backend está diseñado para ser consumido por la SPA ubicada en `../frontend`.

Puntos de integración principales:

- autenticación por bearer token
- consumo de `/api/...`
- manejo de listas compartidas
- importación CSV desde el panel del álbum
- navegación pública a través de `/compartir/...`

## Estado Actual Del Proyecto

Este README describe el backend tal como está implementado actualmente en el repositorio, incluyendo:

- frontend migrado a `React + Vite`
- backend bajo Laravel
- publicación en hosting compartido con `public_html`
- enlaces públicos para compartir listas
- lectura rápida de faltantes y repetidas
