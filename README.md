# Storage Controller - Gestor de Archivos Seguro

Aplicación web para gestión segura de archivos con validación de cuotas, restricción de tipos y análisis de contenido ZIP.

## 🏗️ Decisiones de Diseño

### Arquitectura
- **Patrón MVC**: Separación clara entre lógica de negocio, datos y presentación
- **PDO con Prepared Statements**: Prevención de SQL Injection
- **Sistema de prioridad de cuotas**: Usuario > Grupo > Global
- **Autoload PSR-4**: Carga automática de clases sin Composer
- **Vanilla JavaScript ES6+**: Fetch API para peticiones asíncronas sin recargas
- **Código refactorizado**: Métodos pequeños siguiendo principios SOLID

### Base de Datos
- **MySQL**: Tablas relacionadas con foreign keys
- **Índices**: Optimización de consultas frecuentes (user_id en files)
- **Soft constraints**: group_id nullable permite flexibilidad
- **Cascada en eliminación**: Los archivos se eliminan al eliminar usuarios

### Seguridad
- Contraseñas hasheadas con `password_hash()` (bcrypt)
- Validación de extensiones en backend
- Inspección profunda de archivos ZIP
- Nombres de archivo únicos para prevenir sobrescritura
- Sesiones con regeneración de ID
- Middleware para protección de rutas

### Validaciones Implementadas
1. **Cuota de almacenamiento**: Sistema de prioridad (Usuario > Grupo > Global)
2. **Extensiones bloqueadas**: Lista configurable desde el panel admin
3. **Análisis de ZIP**: Inspección recursiva del contenido
4. **Tamaño máximo**: Configurable por archivo

## 📋 Requisitos

- PHP 8.0 o superior
- MySQL 5.7 o superior
- Extensiones PHP: `pdo_mysql`, `zip`, `fileinfo`

## 🚀 Instalación

### 1. Clonar el repositorio
```bash
git clone <tu-repositorio>
cd storage-controller
```

### 2. Configurar el entorno
```bash
cp .env.example .env
```

Edita `.env` con tus credenciales de MySQL:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=storage_controller
DB_USER=root
DB_PASS=tu_contraseña

APP_URL=http://localhost:8000
UPLOAD_DIR=public/uploads

DEFAULT_QUOTA_MB=10
MAX_FILE_SIZE_MB=50
```

### 3. Ejecutar migración de base de datos
```bash
php database/migrate.php
```

Este script creará:
- La base de datos `storage_controller`
- Todas las tablas necesarias (users, groups, files, settings)
- Usuarios de prueba con contraseñas hasheadas
- Configuración por defecto del sistema

### 4. Crear directorio de uploads (opcional)
```bash
mkdir -p public/uploads
chmod 755 public/uploads
```
**Nota:** El sistema crea automáticamente el directorio si no existe.

### 5. Iniciar el servidor
```bash
# IMPORTANTE: Ejecutar desde la raíz del proyecto, NO desde public/
php -S localhost:8000 -t public
```

Accede a: **http://localhost:8000**

## 👥 Credenciales de Prueba

### Administrador
- **Email**: admin@test.com
- **Contraseña**: password123
- **Permisos**: Gestión completa del sistema

### Usuario 1 (Grupo Marketing - 15 MB)
- **Email**: user1@test.com
- **Contraseña**: password123
- **Cuota**: 15 MB (heredada del grupo)

### Usuario 2 (Grupo Desarrolladores - 30 MB)
- **Email**: user2@test.com
- **Contraseña**: password123
- **Cuota**: 30 MB (cuota personalizada)

## 🎯 Funcionalidades

### Para Usuarios
- ✅ Subida de archivos con validación en tiempo real
- ✅ Visualización de archivos subidos (nombre, tamaño, fecha)
- ✅ Eliminación de archivos propios
- ✅ Barra de progreso de cuota con colores (verde/amarillo/rojo)
- ✅ Validación de cuota disponible antes de subir
- ✅ Notificaciones claras de errores (cuota, extensión, ZIP)

### Para Administradores
- ✅ **Gestión de usuarios**: Crear, editar, eliminar usuarios
- ✅ **Gestión de grupos**: Crear grupos con cuotas específicas
- ✅ **Asignación de cuotas**: Por usuario, por grupo o global
- ✅ **Configuración de extensiones**: Lista de extensiones prohibidas
- ✅ **Panel de estadísticas**: Usuarios, grupos, archivos, almacenamiento
- ✅ **Configuración del sistema**: Cuotas y límites

### Validaciones de Seguridad

#### 1. Límite de cuota (Prioridad)
```
1. Usuario.custom_quota    (Máxima prioridad)
2. Group.quota_limit        (Si el usuario pertenece a un grupo)
3. Settings.default_quota   (Global, por defecto)
```

#### 2. Extensiones prohibidas
Lista configurable que por defecto incluye:
```
exe, bat, js, php, sh, cmd, msi, app, dmg, deb, rpm, jar, vbs, ps1
```

#### 3. Análisis de archivos ZIP
- Inspección recursiva del contenido
- Bloqueo si contiene archivos con extensiones prohibidas
- Mensaje específico indicando qué archivo interno no está permitido

## 📁 Estructura del Proyecto

```
controlador-almacenamiento/
├── .env                    # Configuración (no versionado)
├── .env.example           # Plantilla de configuración
├── README.md              # Este archivo
│
├── database/
│   ├── migrate.php        # Script de migración
│   └── migration.sql      # Schema completo de BD
│
├── src/
│   ├── Config/
│   │   └── bootstrap.php  # Configuración y autoload
│   │
│   ├── Database/
│   │   └── Database.php   # Conexión PDO
│   │
│   ├── Models/            # Capa de datos
│   │   ├── User.php
│   │   ├── Group.php
│   │   ├── File.php
│   │   └── Setting.php
│   │
│   ├── Controllers/       # Lógica de negocio
│   │   ├── AuthController.php
│   │   ├── FileController.php
│   │   └── AdminController.php
│   │
│   ├── Services/          # Servicios especializados
│   │   ├── QuotaService.php
│   │   ├── FileValidationService.php
│   │   └── ZipInspectorService.php
│   │
│   └── Middleware/
│       └── AuthMiddleware.php
│
├── public/                # Archivos públicos
│   ├── index.php         # Punto de entrada
│   ├── login.php         # Página de login
│   ├── dashboard.php     # Panel de usuario
│   ├── admin.php         # Panel de administrador
│   ├── logout.php        # Cerrar sesión
│   │
│   ├── api/              # Endpoints REST
│   │   ├── auth-login.php
│   │   ├── upload.php
│   │   ├── files.php
│   │   ├── delete-file.php
│   │   ├── users.php
│   │   ├── groups.php
│   │   └── settings.php
│   │
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       ├── login.js
│   │       ├── dashboard.js
│   │       └── admin.js
│   │
│   └── uploads/          # Archivos subidos (creado automáticamente)
│
└── scripts/              # Utilidades
    ├── generate-hash.php
    └── update-passwords.php
```

## 🔧 Configuración Avanzada

### Cambiar cuota global por defecto
Opción 1 - Desde `.env`:
```env
DEFAULT_QUOTA_MB=20
```

Opción 2 - Desde panel de administrador:
- Ir a **Admin > Configuración**
- Modificar "Default Quota Mb"
- Guardar

### Agregar/Modificar extensiones prohibidas
Panel Admin > Configuración > Extensiones Bloqueadas
```
exe,bat,js,php,sh,cmd,msi,vbs,ps1
```

### Cambiar tamaño máximo de archivo
Panel Admin > Configuración > Max File Size Mb

### Actualizar contraseñas de usuarios de prueba
Si necesitas cambiar las contraseñas:
```bash
php scripts/update-passwords.php
```

## 🧪 Testing Manual

### Test 1: Validación de cuota
1. Login como user1@test.com
2. Intentar subir un archivo > 15 MB
3. Debe mostrar: "Error: Cuota de almacenamiento (15 MB) excedida"

### Test 2: Validación de extensiones
1. Crear un archivo `malware.exe`
2. Intentar subirlo
3. Debe mostrar: "Error: El tipo de archivo '.exe' no está permitido"

### Test 3: Validación de ZIP
1. Crear archivo `script.js`
2. Comprimir en `test.zip`
3. Intentar subir `test.zip`
4. Debe mostrar: "Error: El archivo ZIP contiene archivos no permitidos: 'script.js'"

### Test 4: Prioridad de cuotas
1. Login como admin
2. Crear usuario sin cuota custom en grupo Marketing (15 MB)
   - Debe usar 15 MB (cuota de grupo)
3. Asignar cuota custom de 30 MB al mismo usuario
   - Debe usar 30 MB (cuota personal tiene prioridad)

### Test 5: Panel de administración
1. Login como admin@test.com
2. Crear nuevo grupo "Diseño" con cuota 20 MB
3. Crear nuevo usuario asignado a "Diseño"
4. Verificar que el usuario tiene 20 MB disponibles

## 📝 Notas Técnicas

### Nombres de archivos
Los archivos se almacenan con nombres únicos:
```
{timestamp}_{uniqid}.{extension}
Ejemplo: 1699300000_6548a1b2c3d4e.pdf
```

### Tamaños de archivo
- Almacenados en bytes en la base de datos
- Mostrados en formato legible (KB, MB, GB)
- Precisión de 2 decimales

### Sesiones
- Expiración: Al cerrar el navegador
- Regeneración de ID después del login
- Datos almacenados: id, username, email, role, group_id, cuotas

### Validaciones
- **Frontend**: UX (mensajes inmediatos)
- **Backend**: Seguridad (validaciones reales)
- Nunca confiar en validaciones del cliente

## 🐛 Troubleshooting

### Error: "Método no permitido" al acceder a login.php
**Causa**: Servidor PHP iniciado desde carpeta incorrecta o sin `-t public`

**Solución**:
```bash
# Asegúrate de estar en la raíz del proyecto
cd storage-controller
# Inicia con -t public
php -S localhost:8000 -t public
```

### Error: "Call to undefined method isAdmin()"
**Causa**: Archivo AuthController.php desactualizado o caché de OPcache

**Solución**:
1. Verifica que `AuthController.php` tenga los métodos `isAuthenticated()`, `isAdmin()`, `getCurrentUser()`
2. Reinicia el servidor PHP
3. Limpia el caché del navegador

### Error de conexión a MySQL
**Causa**: Credenciales incorrectas en `.env`

**Solución**:
1. Verifica credenciales en `.env`
2. Confirma que MySQL está corriendo
3. Prueba la conexión:
```bash
mysql -u root -p
```

### Error de permisos en uploads
**Causa**: Directorio sin permisos de escritura

**Solución**:
```bash
chmod 755 public/uploads
# En Windows, verifica permisos en propiedades de carpeta
```

### Archivos no se suben
**Causa**: Límite de PHP muy bajo

**Solución**: Edita `php.ini`:
```ini
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300
```
