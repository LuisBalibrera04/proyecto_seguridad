# proyecto_seguridad

# Tienda Web Vulnerable - Laboratorio SED

**Descripción del Proyecto**
Aplicación web de una tienda de productos ficticios desarrollada para la materia de Seguridad en Entornos de Desarrollo. El sistema incluye un catálogo, registro, autenticación de usuarios y vistas diferenciadas según los siguientes roles:
* **Público:** Acceso al index principal, inicio de sesión y registro de nuevas cuentas.
* **Comprador:** Selección de productos, carrito de compras y generación de facturas.
* **Vendedor:** Carga y gestión de sus propios productos (nombre, descripción, precio, stock e imagen).
* **Administrador:** CRUD completo de productos y de usuarios registrados.

**Arquitectura del Sistema**
* **Infraestructura:** Máquina Virtual local con Debian 13 (instalación mínima sin entorno gráfico), operando bajo un adaptador de red Host-only aislado de internet.
* **Servidor Web:** Nginx.
* **Backend:** PHP nativo ejecutado vía PHP-FPM 8.4 mediante socket Unix local. Se prescinde del uso de frameworks backend.
* **Base de Datos:** MariaDB ejecutada de forma local en el mismo servidor, con acceso mediante el driver nativo `mysqli` (sin ORM).
* **Frontend:** HTML, CSS y JavaScript nativos, servidos estáticamente.

**Estructura de Carpetas**
* `public/`: Única raíz accesible vía web. Contiene index.php, login, assets y los directorios de vistas por rol.
* `src/`: Lógica centralizada de la aplicación, comprobación de sesión y conexión a la base de datos.
* `database/`: Esquema SQL y datos iniciales ficticios (seed).
* `config/`: Archivos de configuración locales con credenciales (excluidos del repositorio mediante .gitignore).
* `deploy/`: Configuraciones del servidor (bloques de Nginx) y scripts de instalación.
* `docs/`: Documentación técnica y evidencias de vulnerabilidades para el playbook.

**Guía de Instalación y Despliegue**
1. **Creación de la VM:** Configurar Oracle VirtualBox con Linux/Debian 64-bit, asignando 4048 MB de RAM, 3 vCPU y 30 GB de disco de almacenamiento VDI.
2. **Instalación Base:** Instalar Debian netinst omitiendo el entorno de escritorio, seleccionando únicamente *SSH server* y *standard system utilities*.
3. **Red:** Configurar el adaptador de red de VirtualBox en modo "Solo anfitrión" (Host-only) con el servidor DHCP habilitado en el segmento `192.168.56.x`.
4. **Dependencias:** Ejecutar la instalación de servicios con `sudo apt update && sudo apt install nginx mariadb-server mariadb-client php-fpm php-mysql php-cli git curl unzip ca-certificates openssh-server`.
5. **Servicios:** Habilitar los demonios en systemd con `sudo systemctl enable --now nginx php8.4-fpm mariadb ssh`.
6. **Despliegue del Repositorio:** Descargar el código fuente del proyecto y ubicarlo en `/var/www/tienda-lab`. Asignar permisos básicos mediante `sudo chown -R debian:www-data /var/www/tienda-lab`.
7. **Configuración Web:** Enlazar el archivo `deploy/tienda-lab.conf` hacia `/etc/nginx/sites-available/` y `/etc/nginx/sites-enabled/`, y recargar la configuración con `sudo systemctl reload nginx`.

**Usuarios y Credenciales de Prueba**
*(Pendiente de definición en la etapa de desarrollo de la base de datos y esquema SQL)*

**Vulnerabilidades Implementadas**
* **Código:** Insecure Direct Object Reference (IDOR) en la consulta de facturas ficticias. *(Implementada; detalle abajo)*
* **Servidor:** Configuración incorrecta del Content-Type en recurso de prueba aislado. *(Pendiente)*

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

**Flujo de Trabajo (GitFlow)**
El desarrollo se rige bajo un flujo de trabajo de GitFlow con las siguientes reglas:
* Ramas permanentes: `main` (producción/entrega) y `develop` (integración continua).
* Todo desarrollo se realiza en ramas de apoyo temporales `feature/*`.
* La integración a la rama de desarrollo se realiza exclusivamente mediante Pull Requests revisados por un integrante distinto al autor del código.
