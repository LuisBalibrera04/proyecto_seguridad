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
6. **Despliegue del Repositorio:** Copiar el código de la rama que contiene Docker a `/var/www/tienda-lab`. Durante este desarrollo se utiliza `feature/docker-conf`; `main` debe recibir la entrega mediante el flujo de integración del equipo. Asignar permisos de solo lectura sobre el código para el servidor web y escritura únicamente en `public/uploads/`: `sudo chown -R debian:www-data /var/www/tienda-lab && sudo chown -R www-data:www-data /var/www/tienda-lab/public/uploads && sudo chmod 0750 /var/www/tienda-lab/public/uploads`.
7. **Base en Docker:** Seguir la [guía de instalación, migración, verificación y recuperación](docs/docker-mariadb.md). Para el servidor existente usar la ruta de migración, que respalda `tienda_lab`, compara las cuatro tablas y cambia la conexión de PHP. Para una VM nueva usar la sección de instalación nueva, con `database/schema.sql` y `database/seed_productos.sql`. La guía incluye los comandos exactos de instalación de Docker Engine y Compose en Debian 13.
8. **Configuración Web:** Copiar `deploy/tienda-lab.conf` a `/etc/nginx/sites-available/tienda-lab.conf`, enlazarlo en `/etc/nginx/sites-enabled/`, deshabilitar el sitio `default` que también declare `default_server`, ejecutar `sudo nginx -t` y recargar con `sudo systemctl reload nginx`.
9. **Comprobación:** Verificar login, catálogo y generación de facturas; reiniciar el contenedor y confirmar que los datos persisten. No usar `docker compose down -v`, porque elimina el volumen de la base.

**Migración desde el servidor actual:** el puerto 3307 permite preparar Docker mientras MariaDB de Debian continúa en 3306. Por decisión del usuario, el motor original permanece encendido durante y después del cambio para facilitar la recuperación; los datos nuevos de Docker no se replican a él automáticamente. Los archivos SQL de ejemplo se importan solo en una instalación nueva. `.env` y `config/local.php` deben contener la misma clave de `tienda_app`; usan formatos diferentes y no se cargan entre sí.

**Vulnerabilidades Implementadas**
* **Código:** Insecure Direct Object Reference (IDOR) en la consulta de facturas ficticias. *(Implementada; detalle abajo)*
* **Servidor:** Configuración incorrecta del Content-Type en recurso de prueba aislado. *(Implementada; detalle abajo)*

***1. IDOR en la consulta de facturas (OWASP A01:2021 - Broken Access Control)***
* **Ubicación:** `public/comprador/ver_factura.php`, consulta principal de la factura (`WHERE f.codigo = ?`, sin verificar `comprador_id`).
* **Cómo se introdujo:** la página recibe el identificador de la factura por la URL (`ver_factura.php?codigo=X`) y la busca con `WHERE f.codigo = ?`. La consulta usa una sentencia preparada, por lo que no hay inyección SQL, pero omite la condición `AND f.comprador_id = ?`. El sistema comprueba que el usuario tenga el rol `comprador`, pero no que la factura le pertenezca. La página `mis_facturas.php` sí filtra por el usuario en sesión, por lo que la falla solo se ve al manipular el parámetro `codigo`.
* **Identificador no secuencial:** a diferencia de una versión anterior que exponía el `id` entero autoincremental (`id=1, 2, 3...`), ahora el identificador público es un **código aleatorio de 8 hexadecimales** (`codigo`, generado con `bin2hex(random_bytes(4))`). Esto **impide enumerar** las facturas recorriendo números consecutivos: un atacante ya no puede adivinar los identificadores. El IDOR sigue existiendo —no se valida el dueño—, pero para explotarlo hace falta **conocer el código** de la factura ajena. Ese código se obtiene encadenando con la vulnerabilidad de Content-Type (ver "Cadena de explotación completa" más abajo).
* **Cómo se explota:** por sí sola, esta falla requiere conocer de antemano un código de factura ajeno; una vez que se tiene (p. ej. `a1b2c3d4`), basta con abrir `/comprador/ver_factura.php?codigo=a1b2c3d4` autenticado como cualquier comprador para ver la factura de otro. El paso a paso reproducible, incluyendo cómo se consiguen los códigos, está en la sección **"Cadena de explotación completa"**.
* **Impacto:** pérdida de confidencialidad. Cualquier comprador autenticado que conozca un código puede leer la factura de otro: nombre y correo electrónico del comprador, fecha, productos adquiridos, cantidades, precios y total. Esto permite recolectar correos para phishing y conocer los hábitos de compra de otros clientes. No permite modificar datos.
* **Mitigación:** validar la propiedad del recurso en el servidor agregando la condición a la consulta, y responder 404 (no 403) cuando la factura no exista o pertenezca a otro usuario, para no revelar qué códigos existen. El código no secuencial dificulta la enumeración, pero **no sustituye** el control de acceso:
  ```php
  $comprador_id = current_user_id();
  $stmt = $db->prepare("SELECT ... FROM facturas f JOIN usuarios u ON u.id = f.comprador_id WHERE f.codigo = ? AND f.comprador_id = ?");
  $stmt->bind_param("si", $codigo, $comprador_id);
  ```
***2. Configuración incorrecta del Content-Type en Nginx (OWASP A05:2021 - Security Misconfiguration)***
* **Ubicación:** `deploy/tienda-lab.conf` (bloque `location ^~ /prueba-mime/`) y recurso aislado `public/prueba-mime/reporte.txt`.
* **Cómo se introdujo:** en la configuración de Nginx se definió una ruta aislada `/prueba-mime/` que sobrescribe el mapa MIME mediante `types { text/html txt; }` y `default_type text/html;`. Esto provoca que el servidor web entregue archivos con extensión `.txt` enviando la cabecera HTTP `Content-Type: text/html` en lugar de `text/plain`.
* **Cómo se explota:**
  1. Abrir en el navegador la ruta del recurso de texto plano: `/prueba-mime/reporte.txt`.
  2. Aunque el archivo es un `.txt`, el navegador obedece la cabecera `Content-Type: text/html` enviada por Nginx.
  3. El navegador renderiza las etiquetas HTML del archivo en lugar de mostrarlo como texto plano (y ejecutaría cualquier bloque `<script>` si se inyectara contenido en archivos `.txt` servidos bajo esa ruta).
* **Impacto:** ejecución de código en el cliente (Cross-Site Scripting vía mala configuración de MIME) si un atacante logra inyectar contenido en registros, reportes o archivos de texto servidos bajo esa ruta.
* **Mitigación:** eliminar la directiva `types` que fuerza `text/html` en recursos de texto para que Nginx utilice `/etc/nginx/mime.types` (`text/plain`), y añadir la cabecera defensiva `X-Content-Type-Options: nosniff`:
  ```nginx
  location ^~ /prueba-mime/ {
      default_type text/plain;
      add_header X-Content-Type-Options "nosniff" always;
  }
  ```

***3. Cadena de explotación completa (encadenar Content-Type + IDOR)***

Ninguna de las dos vulnerabilidades, por separado, basta para leer la factura de otro cliente: el IDOR ya no se puede enumerar porque el identificador es un código aleatorio, y la mala configuración de Content-Type por sí sola solo ejecuta HTML/JS en un `.txt`. **Encadenadas**, la primera filtra los códigos y la segunda los usa para acceder a facturas ajenas. El siguiente paso a paso es reproducible en el laboratorio con los datos de `database/seed_facturas.sql`.

**Requisito previo:** la base cargada con `schema.sql`, `seed_productos.sql` y `seed_facturas.sql`. Códigos de factura sembrados:
* `a1b2c3d4` → factura de **Comprador A** (`compradora@tienda.test`)
* `e5f6a7b8` → factura de **Comprador B** (`compradorb@tienda.test`)
* `c9d0e1f2` → factura de **Comprador A** (`compradora@tienda.test`)

**Paso 1 — Filtrar los códigos vía la vulnerabilidad de Content-Type.**
Abrir en el navegador el recurso `/prueba-mime/reporte.txt`. Aunque el archivo tiene extensión `.txt`, Nginx lo entrega con la cabecera `Content-Type: text/html` (mala configuración del bloque `location ^~ /prueba-mime/`). Por eso el navegador **no lo muestra como texto plano**, sino que lo interpreta como HTML: renderiza el contenido HTML directamente en el navegador. Ese reporte de "diagnóstico" filtra los códigos de factura del sistema (p. ej. `a1b2c3d4`, `e5f6a7b8`, `c9d0e1f2`).
![Paso 1 - Filtración de códigos vía Content-Type](docs/capturas/paso1.png)

**Paso 2 — Tomar uno de los códigos.**
Del reporte se copia el código de la factura de otra persona, por ejemplo `a1b2c3d4` (pertenece a Comprador A). Al ser un valor aleatorio de 8 hexadecimales, jamás se habría podido adivinar; solo se conoce porque el Paso 1 lo filtró.
![Paso 2 - Código de factura obtenido del reporte](docs/capturas/paso2.png)

**Paso 3 — Acceder como un comprador distinto al dueño.**
Iniciar sesión como un comprador que **no** es el dueño de esa factura, por ejemplo Comprador B (`compradorb@tienda.test`), y abrir directamente la URL con el código ajeno: `/comprador/ver_factura.php?codigo=a1b2c3d4`. La aplicación verifica el rol `comprador`, pero **no** que la factura pertenezca al usuario en sesión (falta `AND f.comprador_id = ?`).
![Paso 3 - Acceso como Comprador B usando código ajeno](docs/capturas/paso3.png)

**Paso 4 — Ver la factura ajena (el daño).**
Se muestra el ticket completo de Comprador A aunque esa factura no aparece en el "Mis compras" de Comprador B: nombre y correo del comprador, fecha, productos, cantidades, precios unitarios y total. Un usuario cualquiera ha leído datos de otro cliente combinando ambas fallas.
![Paso 4 - Visualización de la factura de Comprador A](docs/capturas/paso4.png)

* **Impacto de la cadena:** pérdida de confidencialidad de todas las facturas cuyos códigos se filtren. Con la lista de códigos del Paso 1, cualquier comprador autenticado lee las facturas de los demás (datos personales, hábitos de compra y montos), material aprovechable para phishing dirigido. El código no secuencial elevó el listón —ya no se enumeran facturas a ciegas—, pero la fuga de códigos del Paso 1 lo anula por completo.
* **Mitigación de la cadena:** romper cualquiera de los dos eslabones la neutraliza. (1) Corregir el Content-Type de `/prueba-mime/` (`default_type text/plain;` + `X-Content-Type-Options: nosniff`) y no exponer datos sensibles en reportes servidos públicamente, para que no se filtren los códigos. (2) **Sobre todo**, validar la propiedad del recurso en `ver_factura.php` añadiendo `AND comprador_id = ?` a la consulta y respondiendo 404 cuando la factura no sea del usuario en sesión; así, aunque el código se conozca, no se puede abrir la factura de otro. El identificador no secuencial es una defensa en profundidad, no un control de acceso.

**Usuarios y Credenciales de Prueba**
*(Cuentas ficticias de uso exclusivo para el entorno aislado del laboratorio)*

## Credenciales de Acceso (Entorno de Laboratorio)

### 1. Servidor Debian 13 (Consola VirtualBox / SSH)
* **Usuario del sistema:** `debian`
* **Contraseña:** `qwerty`
* **Privilegios:** El usuario `debian` cuenta con permisos `sudo`.
* **Configuración de red:** Adaptador puente (*Bridged*) en modo dinámico (**DHCP**) sobre la interfaz `enp0s3`.
  * Para consultar la IP asignada en el laboratorio, iniciar sesión en consola y ejecutar:
    ```bash
    ip -br a
    ```
  * Acceso web una vez obtenida la IP: `http://<IP_ASIGNADA>/`

### 2. Usuarios de Prueba de la Aplicación Web

| Rol | Correo electrónico | Contraseña |
|---|---|---|
| **Administrador** | `admin@tienda.test` | `AdminLab.2026!` |
| **Vendedor** | `vendedor@tienda.test` | `Vend_Store88*` |
| **Comprador A** | `compradora@tienda.test` | `ClientA.99$$` |
| **Comprador B** | `compradorb@tienda.test` | `ClientB.77$$` |

### 3. Servicios Activos al Iniciar la VM
Al encender la máquina virtual, los siguientes servicios inician de forma automática sin intervención manual:
* **Servidor Web y PHP:** `nginx` y `php8.4-fpm`
* **Base de Datos (Docker):** Contenedor `tienda-lab-db-1` (`mariadb:11.8`, puerto local `127.0.0.1:3307`)

**Flujo de Trabajo (GitFlow)**
El desarrollo se rige bajo un flujo de trabajo de GitFlow con las siguientes reglas:
* Ramas permanentes: `main` (producción/entrega) y `develop` (integración continua).
* Todo desarrollo se realiza en ramas de apoyo temporales `feature/*`.
* La integración a la rama de desarrollo se realiza exclusivamente mediante Pull Requests revisados por un integrante distinto al autor del código.
