# Control de Avances 2026 — Francis Planos

Aplicación web (lista para PWA / escritorio) construida con **Laravel 13**, **Livewire 4**, **Alpine.js**, **Tailwind CSS v4** y **FrankenPHP**, diseñada para control ágil de planos arquitectónicos y de ingeniería con **logs inmutables (append-only)**, **13 especialidades / 142 tareas**, **7 códigos True Color RGB**, subida de fotos comprimidas a **WebP** y despliegue económico en **Railway Free**.

## Características principales

- **Dashboard global (`/`):** KPIs en tiempo real, barra de avance verde esmeralda, tabla editable inline, filtros por estado y feed de actividad reciente.
- **Workspace operativo (`/proyectos/{id}`):**
  - Desplegable para cambiar entre proyectos (`P`).
  - **Datos importantes** dinámicos con campos personalizados.
  - **Fases** con reordenamiento Drag-and-Drop (SortableJS), edición inline, duplicado y papelera.
  - **Checklist ultrarrápido:** `drag-to-check` (envía **una sola petición Livewire** en `pointerup`), badges True Color RGB copiables en 1 clic, `Shift+Clic` en lote y atajos de teclado (`J/K`, `Espacio`, `D`, `C`, `E`, `N`, `[ / ]`, `1–9`, `Ctrl+K`, `Ctrl+Z`, `Shift+?`).
  - **Drawer lateral derecho:** notas en Markdown sanitizado (`html_input => strip`), comentarios con etiquetas, subida de fotos/PDFs (cámara + `Ctrl+V` con compresión WebP en cliente), visor Lightbox y mini logs por tarea.
- **Logs inmutables (`/logs`):** tabla `activity_logs` strictly **append-only** (bloquea `updating`/`deleting`, sin `ON DELETE CASCADE`, usa `batch_uuid` y `reverted_log_id`). Exportación CSV y JSON.
- **Papelera (`/papelera`):** restauración en 1 clic y borrado físico seguro en S3/Bucket.
- **Plantilla Maestra (`/plantilla-maestra`):** CRUD completo + sincronización no destructiva hacia proyectos existentes.
- **Estándares CAD (`/estandares-cad`):** catálogo editable de 7 colores True Color RGB.
- **Finanzas (`/finanzas`):** vista `Coming soon` lista para v2.

## Credenciales demo (solo `local` / `testing`)

- **Email:** `francis@planos.local`
- **Contraseña:** `Francis2026!`

## Despliegue en Railway Free (PostgreSQL + Bucket S3 privado)

1. Sube este repositorio a GitHub y crea un nuevo proyecto en **Railway**.
2. Agrega:
   - Un servicio **Dockerfile** (este repo).
   - Un servicio **PostgreSQL**.
   - Un **Bucket S3 compatible** (copia `ACCESS_KEY_ID`, `SECRET_ACCESS_KEY`, `REGION`, `BUCKET` y `ENDPOINT` desde la pestaña *Credentials* del Bucket en Railway).
3. Configura el **Health Check Path** en `/up`.
4. Agrega estas variables de entorno en el servicio web:
   - `APP_NAME="Francis Planos 2026"`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=base64:...` (generado con `php artisan key:generate --show`)
   - `APP_URL=https://tu-app.up.railway.app`
   - `ALLOW_REGISTRATION=false` (ponlo en `true` solo temporalmente si quieres dar de alta tu usuario por `/register`)
   - `SESSION_DRIVER=database`
   - `SESSION_SECURE_COOKIE=true`
   - `CACHE_STORE=database`
   - `QUEUE_CONNECTION=sync`
   - `LOG_CHANNEL=stderr`
   - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=prefer`
   - `FILESYSTEM_DISK=s3`, `LIVEWIRE_TMP_DISK=s3`
   - `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=false`
   - `RUN_MIGRATIONS=true` *(solo con 1 réplica; en escala multi-réplica usa pre-deploy command `php artisan migrate --force`)*
5. **Seeders base en producción (ejecutar una sola vez):**
   ```bash
   php artisan db:seed --class=CadStandardSeeder --force && php artisan db:seed --class=TemplateChecklistSeeder --force
   ```
6. **Ahorro de créditos Railway Free:** no configures pings keep-alive externos; el contenedor usa `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CACHE_STORE=database` y `GOMEMLIMIT=400MiB`.

## Empaquetado de escritorio futuro (NativePHP + SQLite)

1. Instala `nativephp/electron` en una rama de escritorio dedicada.
2. Mantén `DB_CONNECTION=sqlite`, `FILESYSTEM_DISK=public` y `LIVEWIRE_TMP_DISK=local`.
3. Ejecuta las migraciones y los seeders base (`CadStandardSeeder`, `TemplateChecklistSeeder`) dentro del hook de arranque local de NativePHP.
4. Compila con `php artisan native:build` para generar el instalador `.exe` / `.dmg` completamente offline.
