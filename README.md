# 🔐 DVWA – File Upload Seguro (Nivel Imposible Personalizado)

## 📋 Descripción

Este módulo implementa una solución **segura y reforzada** para la vulnerabilidad de subida de archivos (_File Upload_) presente en **DVWA (Damn Vulnerable Web Application)**. El código aplica múltiples capas de validación y saneamiento para mitigar ataques de carga de archivos maliciosos, como la subida de webshells PHP disfrazadas de imágenes.

---

## 🚀 Características de Seguridad Implementadas

### 1. ✅ Verificación de Token Anti-CSRF
```php
checkToken( $_REQUEST[ 'user_token' ], $_SESSION[ 'session_token' ], 'index.php' );
```
Se valida el token de sesión proporcionado por DVWA antes de procesar cualquier archivo. Esto previene ataques de **Cross-Site Request Forgery (CSRF)**, donde un atacante podría intentar forzar una subida no autorizada desde otro origen.

---

### 2. 🎲 Nombre de Archivo Aleatorio con MD5
```php
$temp_file = md5( uniqid() . $uploaded_name ) . '.' . $uploaded_ext;
```
El archivo subido recibe un nombre generado aleatoriamente mediante `md5(uniqid() + nombre_original)`. Esto evita:
- La ejecución directa del archivo conociendo su ruta.
- La sobreescritura de archivos existentes.
- La predicción del nombre de archivo por parte del atacante.

---

### 3. 🔍 Validación Estricta de Extensión, Tamaño y Contenido
```php
( strtolower( $uploaded_ext ) == "jpg" || ... == "jpeg" || ... == "png" ) &&
( $uploaded_size < 100000 ) &&
getimagesize( $uploaded_tmp )
```
Se aplica una triple validación:

| Validación         | Método                     | Qué previene                                      |
|--------------------|----------------------------|---------------------------------------------------|
| Extensión          | `strtolower()` + comparación | Archivos `.php`, `.phtml`, `.phar`, etc.         |
| Tamaño             | `$_FILES['size'] < 100000` | Archivos excesivamente grandes / DoS              |
| Contenido real     | `getimagesize()`           | Archivos con cabeceras falsas (magic bytes)       |

> ⚠️ `getimagesize()` verifica que el archivo **realmente contenga datos de imagen válidos**, no solo que tenga una extensión de imagen.

---

### 4. 🧹 Re-procesado de la Imagen con GD Library
```php
$img = imagecreatefromjpeg( $uploaded_tmp );
imagejpeg( $img, $uploaded_tmp, 100 );
imagedestroy( $img );
```
Esta es la defensa más robusta. La imagen se **redibuja completamente** usando la librería GD de PHP:
- Se decodifica el contenido visual de la imagen.
- Se vuelve a codificar como una imagen limpia.
- Cualquier **código PHP o payload malicioso** embebido en los metadatos EXIF, comentarios o chunks del archivo es **eliminado automáticamente**.

Esto neutraliza técnicas avanzadas como:
- Inyección de código en metadatos EXIF.
- Webshells ocultas en chunks IDAT de PNG.
- Políglotos imagen/PHP.

---

### 5. 📁 Movimiento Seguro del Archivo Final
```php
move_uploaded_file( $uploaded_tmp, $target_file )
```
Solo si **todas las validaciones anteriores pasan**, el archivo saneado se mueve al directorio de destino `hackable/uploads/`. En caso de error, se informa al usuario sin exponer rutas internas ni mensajes de depuración sensibles.

---

## 🛡️ Resumen de Defensas en Capas

```
Solicitud HTTP POST
        │
        ▼
┌───────────────────┐
│  Token Anti-CSRF  │ ──── ❌ Rechaza peticiones forjadas
└────────┬──────────┘
         │
         ▼
┌─────────────────────────┐
│  Validación de extensión │ ──── ❌ Bloquea .php, .phtml, .exe...
│  Validación de tamaño    │ ──── ❌ Bloquea archivos > 100 KB
│  getimagesize()          │ ──── ❌ Bloquea no-imágenes disfrazadas
└────────┬────────────────┘
         │
         ▼
┌──────────────────────────────┐
│  Re-procesado con GD Library │ ──── 🧹 Elimina payloads embebidos
└────────┬─────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  Guardado con nombre aleatorio  │ ──── 🔒 Previene acceso directo
└─────────────────────────────────┘
         │
         ▼
      ✅ Imagen limpia almacenada
```

---

## ⚙️ Requisitos

- PHP >= 7.0
- Extensión **GD** habilitada en PHP (`php-gd`)
- DVWA configurado y en ejecución
- Permisos de escritura en `hackable/uploads/`

---

## 📂 Estructura Relevante

```
dvwa/
├── hackable/
│   └── uploads/          ← Directorio donde se almacenan las imágenes
├── vulnerabilities/
│   └── upload/
│       └── source/
│           └── impossible.php   ← Este archivo
```

---

## 🧪 Vectores de Ataque Mitigados

| Técnica de Ataque                        | ¿Mitigada? | Mecanismo de Defensa                    |
|------------------------------------------|:----------:|-----------------------------------------|
| Subida directa de `.php` webshell        | ✅          | Validación de extensión                 |
| Doble extensión (`shell.php.jpg`)        | ✅          | `strrpos()` + validación estricta       |
| Magic bytes falsos (`GIF89a;<?php...`)   | ✅          | `getimagesize()` + re-procesado GD      |
| Payload en metadatos EXIF                | ✅          | Re-procesado con GD elimina metadatos   |
| CSRF para forzar subida                  | ✅          | Token Anti-CSRF de sesión               |
| Predicción de ruta del archivo           | ✅          | Nombre aleatorio con `md5(uniqid())`    |
| Archivos grandes (DoS)                   | ✅          | Límite de 100 KB                        |

---

## 📝 Notas Adicionales

- Este código está diseñado con **fines educativos** dentro del entorno de DVWA.
- Para entornos de **producción real**, se recomienda además:
  - Servir los archivos subidos desde un dominio/subdominio separado.
  - Deshabilitar la ejecución de scripts en el directorio `uploads/` mediante `.htaccess` o configuración del servidor web.
  - Implementar un antivirus de archivos (ej. ClamAV) en el servidor.
  - Almacenar los archivos fuera del `document root`.

---

## 👤 Autor

Desarrollado como práctica de seguridad web sobre la plataforma **DVWA**.  
Enfoque: _Secure Coding_ y mitigación de vulnerabilidades OWASP – **A04: Insecure Design** / **A08: Software and Data Integrity Failures**.
