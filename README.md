# proyecto_seguridad

# Tienda Web Vulnerable - Laboratorio SED

**Descripción del Proyecto**
Aplicación web de una tienda de productos ficticios desarrollada para la materia de Seguridad en Entornos de Desarrollo. El sistema incluye un catálogo, registro, autenticación de usuarios y vistas diferenciadas según los siguientes roles:
* **Público:** Acceso al index principal, inicio de sesión y registro de nuevas cuentas.
* **Comprador:** Selección de productos, carrito de compras y generación de facturas.
* **Vendedor:** Carga y gestión de sus propios productos (nombre, descripción, precio, stock e imagen).
* **Administrador:** CRUD completo de productos y de usuarios registrados.

**Arquitectura del Sistema**
* **Infraestructura:** Máquina Virtual local con Debian 13 (instalación mínima sin entorno gráfico), con acceso al laboratorio mediante un adaptador Host-only. Preparar las descargas antes de la entrega y mantener el despliegue dentro de la red aislada indicada por el docente.
* **Servidor Web:** Nginx.
* **Backend:** PHP nativo ejecutado vía PHP-FPM 8.4 mediante socket Unix local. Se prescinde del uso de frameworks backend.
* **Base de Datos:** MariaDB 11.8 en un contenedor Docker dentro de la VM, con acceso mediante el driver nativo `mysqli` (sin ORM). PHP conecta a `127.0.0.1:3307`; el contenedor usa el puerto interno 3306.
* **Persistencia y despliegue de la base:** Docker Compose (`compose.yaml`) y volumen `tienda-lab_mariadb_data`. Las claves se definen en `.env`, excluido de Git; PHP mantiene su configuración en `config/local.php`.
* **Frontend:** HTML, CSS y JavaScript nativos, servidos estáticamente.

```mermaid
flowchart LR
    navegador[Navegador del laboratorio] --> nginx
    subgraph vm[VM Debian 13]
        nginx[Nginx :80] --> php[PHP-FPM 8.4]
        php -->|mysqli a 127.0.0.1:3307| db[Docker: MariaDB 11.8 :3306]
        db --> datos[Volumen mariadb_data]
    end
```

**Estructura de Carpetas**
* `public/`: Única raíz accesible vía web. Contiene index.php, login, assets y los directorios de vistas por rol.
* `src/`: Lógica centralizada de la aplicación, comprobación de sesión y conexión a la base de datos.
* `database/`: Esquema SQL y datos iniciales ficticios (seed).
* `config/`: Archivos de configuración locales con credenciales (excluidos del repositorio mediante .gitignore).
* `deploy/`: Configuraciones del servidor (bloques de Nginx) y scripts de instalación.
* `docs/`: Documentación técnica y evidencias de vulnerabilidades para el playbook.
* `compose.yaml`: Servicio MariaDB, puerto local, volumen y comprobación de disponibilidad.
* `.env.example`: Plantilla de las claves de la base en Docker.

**Guía de Instalación y Despliegue**
1. **Creación de la VM:** Configurar Oracle VirtualBox con Linux/Debian 64-bit, asignando 4048 MB de RAM, 3 vCPU y 30 GB de disco de almacenamiento VDI.
2. **Instalación Base:** Instalar Debian netinst omitiendo el entorno de escritorio, seleccionando únicamente *SSH server* y *standard system utilities*.
3. **Red:** Configurar el adaptador de red de VirtualBox en modo "Solo anfitrión" (Host-only) con el servidor DHCP habilitado en el segmento `192.168.56.x`.
4. **Dependencias:** Ejecutar `sudo apt update && sudo apt install nginx mariadb-client php-fpm php-mysql php-mbstring php-cli git curl unzip ca-certificates openssh-server`. La extensión `mbstring` se usa en la validación de productos y usuarios. En una instalación nueva, el servidor MariaDB lo proporciona Docker. Preparar previamente las dependencias y la imagen para trabajar en la red aislada del laboratorio.
5. **Servicios:** Habilitar los servicios de Debian con `sudo systemctl enable --now nginx php8.4-fpm ssh`.
6. **Despliegue del Repositorio:** Copiar el código de la rama que contiene Docker a `/var/www/tienda-lab`. Durante este desarrollo se utiliza `feature/docker-conf`; `main` debe recibir la entrega mediante el flujo de integración del equipo. Asignar permisos básicos con `sudo chown -R debian:www-data /var/www/tienda-lab`.
7. **Base en Docker:** Seguir la [guía de instalación, migración, verificación y recuperación](docs/docker-mariadb.md). Para el servidor existente usar la ruta de migración, que respalda `tienda_lab`, compara las cuatro tablas y cambia la conexión de PHP. Para una VM nueva usar la sección de instalación nueva, con `database/schema.sql` y `database/seed_productos.sql`. La guía incluye los comandos exactos de instalación de Docker Engine y Compose en Debian 13.
8. **Configuración Web:** Copiar `deploy/tienda-lab.conf` a `/etc/nginx/sites-available/tienda-lab.conf`, enlazarlo en `/etc/nginx/sites-enabled/`, deshabilitar el sitio `default` que también declare `default_server`, ejecutar `sudo nginx -t` y recargar con `sudo systemctl reload nginx`.
9. **Comprobación:** Verificar login, catálogo y generación de facturas; reiniciar el contenedor y confirmar que los datos persisten. No usar `docker compose down -v`, porque elimina el volumen de la base.

**Migración desde el servidor actual:** el puerto 3307 permite preparar Docker mientras MariaDB de Debian continúa en 3306. Por decisión del usuario, el motor original permanece encendido durante y después del cambio para facilitar la recuperación; los datos nuevos de Docker no se replican a él automáticamente. Los archivos SQL de ejemplo se importan solo en una instalación nueva. `.env` y `config/local.php` deben contener la misma clave de `tienda_app`; usan formatos diferentes y no se cargan entre sí.

**Usuarios y Credenciales de Prueba**
*(Pendiente de definición en la etapa de desarrollo de la base de datos y esquema SQL)*

**Vulnerabilidades Implementadas**
* **Código:** Insecure Direct Object Reference (IDOR) en la consulta de facturas ficticias. *(Implementada; detalle abajo)*
* **Servidor:** Configuración incorrecta del Content-Type en recurso de prueba aislado. *(Implementada; detalle abajo)*

***1. IDOR en la consulta de facturas (OWASP A01:2021 - Broken Access Control)***
* **Ubicación:** `public/comprador/ver_factura.php`, consulta principal de la factura (marcada con el comentario `VULNERABILIDAD INTENCIONAL (IDOR)`).
* **Cómo se introdujo:** la página recibe el número de factura por la URL (`ver_factura.php?id=X`) y la busca con `WHERE f.id = ?`. La consulta usa una sentencia preparada, por lo que no hay inyección SQL, pero omite la condición `AND f.comprador_id = ?`. El sistema comprueba que el usuario tenga el rol `comprador`, pero no que la factura le pertenezca. La página `mis_facturas.php` sí filtra por el usuario en sesión, por lo que la falla solo se ve al manipular el parámetro `id`.
* **Cómo se explota:**
  1. Iniciar sesión como `compradora@tienda.test`, agregar un producto al carrito y confirmar la compra. El sistema redirige al ticket de la nueva factura (por ejemplo, `id=1` en una base recién creada).
  2. Cerrar sesión e iniciar sesión como `compradorb@tienda.test`.
  3. Abrir `/comprador/ver_factura.php?id=1`. Se muestra la factura de Comprador A, aunque no aparece en "Mis compras" de Comprador B.
  4. Como los ids son enteros consecutivos, basta con recorrer `id=1, 2, 3...` para enumerar todas las facturas del sistema.
* **Impacto:** pérdida de confidencialidad. Cualquier comprador autenticado puede leer las facturas de los demás: nombre y correo electrónico del comprador, fecha, productos adquiridos, cantidades, precios y total. Esto permite recolectar correos para phishing y conocer los hábitos de compra de otros clientes. No permite modificar datos.
* **Mitigación:** validar la propiedad del recurso en el servidor agregando la condición a la consulta, y responder 404 (no 403) cuando la factura no exista o pertenezca a otro usuario, para no revelar qué ids existen:
  ```php
  $comprador_id = current_user_id();
  $stmt = $db->prepare("SELECT ... FROM facturas f JOIN usuarios u ON u.id = f.comprador_id WHERE f.id = ? AND f.comprador_id = ?");
  $stmt->bind_param("ii", $id, $comprador_id);
  ```
***2. Configuración incorrecta del Content-Type en Nginx (OWASP A05:2021 - Security Misconfiguration)***
* **Ubicación:** `deploy/tienda-lab.conf` (bloque `location ^~ /prueba-mime/`) y recurso aislado `public/prueba-mime/reporte.txt`.
* **Cómo se introdujo:** en la configuración de Nginx se definió una ruta aislada `/prueba-mime/` que sobrescribe el mapa MIME mediante `types { text/html txt; }` y `default_type text/html;`. Esto provoca que el servidor web entregue archivos con extensión `.txt` enviando la cabecera HTTP `Content-Type: text/html` en lugar de `text/plain`.
* **Cómo se explota:**
  1. Abrir en el navegador la ruta del recurso de texto plano: `/prueba-mime/reporte.txt`.
  2. Aunque el archivo es un `.txt`, el navegador obedece la cabecera `Content-Type: text/html` enviada por Nginx.
  3. El navegador renderiza las etiquetas HTML e interpreta el bloque `<script>`, ejecutando JavaScript arbitrario en el contexto del dominio de la tienda.
* **Impacto:** ejecución de código en el cliente (Cross-Site Scripting vía mala configuración de MIME) si un atacante logra inyectar contenido en registros, reportes o archivos de texto servidos bajo esa ruta.
* **Mitigación:** eliminar la directiva `types` que fuerza `text/html` en recursos de texto para que Nginx utilice `/etc/nginx/mime.types` (`text/plain`), y añadir la cabecera defensiva `X-Content-Type-Options: nosniff`:
  ```nginx
  location ^~ /prueba-mime/ {
      default_type text/plain;
      add_header X-Content-Type-Options "nosniff" always;
  }


**Flujo de Trabajo (GitFlow)**
El desarrollo se rige bajo un flujo de trabajo de GitFlow con las siguientes reglas:
* Ramas permanentes: `main` (producción/entrega) y `develop` (integración continua).
* Todo desarrollo se realiza en ramas de apoyo temporales `feature/*`.
* La integración a la rama de desarrollo se realiza exclusivamente mediante Pull Requests revisados por un integrante distinto al autor del código.
