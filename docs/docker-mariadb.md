# MariaDB en Docker: despliegue y migración

Esta guía conserva Nginx y PHP-FPM en Debian y mueve únicamente MariaDB a Docker. Está adaptada al servidor comprobado: Debian 13, MariaDB 11.8.6, base `tienda_lab` y carpeta `/var/www/tienda-lab`. La imagen usa la misma serie 11.8.

La conexión queda así: PHP en Debian -> `127.0.0.1:3307` -> puerto `3306` del contenedor. Los datos se guardan en el volumen `tienda-lab_mariadb_data`. El puerto 3307 se publica únicamente en la dirección local del servidor.

La MariaDB original de Debian permanece encendida en el puerto 3306 durante y después de este procedimiento, para conservarla como punto de recuperación. La copia en Docker es independiente: las compras posteriores al cambio no se replican automáticamente al motor original.

## 1. Mantener los cambios en feature/docker-conf

Los archivos se preparan y se guardan con commits en la rama local `feature/docker-conf`. La rama incorpora la versión de `develop` disponible al preparar el cambio.

La carpeta desplegada del servidor no tiene `.git`; el mensaje `not a git repository` se debe a eso. Los comandos Git se ejecutan en el proyecto de Windows. No hace falta convertir la carpeta del servidor en otro repositorio para usar Docker.

Para revisar el trabajo desde PowerShell local:

```powershell
Set-Location C:\Users\andre\Desktop\proyecto_seguridad
git branch --show-current
git status -sb
git log -1 --oneline
```

Cuando se decida publicar la rama, ejecutar desde Windows:

```powershell
git push -u origin feature/docker-conf
```

Después, crear un Pull Request con origen `feature/docker-conf` y destino `develop`, para revisión de otro integrante. La entrega en `main` se integra posteriormente siguiendo GitFlow. Los cambios se guardan localmente; el usuario ejecuta el push de forma manual cuando decide publicar la rama.

## 2. Copiar los archivos al servidor

Ejecutar en una **PowerShell local de Windows**, fuera de la sesión SSH:

```powershell
Set-Location C:\Users\andre\Desktop\proyecto_seguridad
scp .\compose.yaml .\.env.example debian@100.111.191.10:/home/debian/
```

El ejemplo usa la dirección Tailscale observada en esta VM. Para otro servidor, usar la misma dirección o alias con que se abrió la conexión SSH. Desde la red Host-only de esta VM también está disponible la dirección `192.168.56.105`. Esta dirección de acceso remoto solo se usa para SSH y la copia de archivos: PHP mantiene la conexión a la base en `127.0.0.1:3307`.

Volver a la **sesión SSH**, donde el prompt empieza con `debian@proyecto`, y ejecutar:

```bash
sudo install -m 0644 /home/debian/compose.yaml /var/www/tienda-lab/compose.yaml
sudo install -m 0644 /home/debian/.env.example /var/www/tienda-lab/.env.example
cd /var/www/tienda-lab
```

Todos los bloques `bash` siguientes se ejecutan dentro de Debian. Seguirlos en orden y detenerse si un comando informa un error. Durante la migración conviene conservar la misma sesión SSH, porque se reutiliza la variable `backup_dir`.

## 3. Revisar recursos e instalar Docker Engine y Compose

Antes de añadir otro motor de base de datos a la VM, revisar la memoria y el espacio disponible, y confirmar que la base original esté activa:

```bash
free -h
sudo df -h /var/lib/mysql
systemctl is-active mariadb
```

Si hay presión de memoria, poco espacio disponible o el servicio no aparece como `active`, resolverlo antes de iniciar el contenedor. Mantener MariaDB encendida evita una parada deliberada, pero no garantiza disponibilidad ante fallas de recursos o del servidor.

La VM comprobada tiene salida a Internet. Estos comandos requieren acceso a los repositorios de Debian, Docker y a la imagen de MariaDB. Usan el repositorio oficial de Docker para Debian 13:

```bash
sudo apt update
sudo apt install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/debian/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
sudo tee /etc/apt/sources.list.d/docker.sources > /dev/null <<EOF
Types: deb
URIs: https://download.docker.com/linux/debian
Suites: $(. /etc/os-release && echo "$VERSION_CODENAME")
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
EOF
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
sudo docker --version
sudo docker compose version
```

Usar `sudo docker` en esta guía; no hace falta cambiar los grupos del usuario. Si la instalación detecta paquetes de contenedores en conflicto, revisar los paquetes que identifica antes de continuar.

## 4. Configurar y arrancar el contenedor

Crear `.env` si todavía no existe y editarlo:

```bash
cd /var/www/tienda-lab
if [ ! -e .env ]; then sudo install -m 0600 .env.example .env; fi
sudo chmod 0600 .env
sudo nano .env
```

Completar los dos valores. Por ejemplo, con claves elegidas para este laboratorio:

```dotenv
DB_PASSWORD='REEMPLAZAR_POR_LA_CLAVE_DE_LA_APLICACION'
DB_ROOT_PASSWORD='REEMPLAZAR_POR_OTRA_CLAVE_LARGA_Y_DISTINTA'
```

`DB_PASSWORD` será la clave del usuario `tienda_app`. Puede usarse la misma clave que ya tiene la aplicación en `config/local.php`. Las comillas simples permiten conservar caracteres como `$` y `#`. No compartir estas claves ni versionar `.env`.

Comprobar que el puerto 3307 esté libre:

```bash
sudo ss -ltnp 'sport = :3307'
```

No debe aparecer un servicio escuchando. Luego iniciar la base nueva:

```bash
sudo docker compose config --quiet
sudo docker compose pull
sudo docker compose up -d --wait --wait-timeout 120
sudo docker compose ps
```

El servicio `db` debe aparecer como `healthy`. Si falla, consultar `sudo docker compose logs --tail=100 db` antes de continuar.

En este momento el contenedor tiene la base vacía y el usuario de aplicación. La tienda sigue usando la MariaDB original en el puerto 3306. Si el contenedor ya contiene tablas de una ejecución anterior, no continuar con la importación sin revisar esos datos.

## 5. Respaldar la base actual y pausar escrituras

Primero respaldar la configuración fuera de la raíz web:

```bash
umask 077
backup_dir="$HOME/respaldo-tienda-$(date +%Y%m%d-%H%M%S)"
mkdir -m 0700 "$backup_dir"
sudo cp -p config/local.php "$backup_dir/local.php"
sudo chmod 0600 "$backup_dir/local.php"
printf 'Respaldo: %s\n' "$backup_dir"
```

Anotar la ruta que aparece. Cerrar cualquier tarea que escriba en esta base y pausar PHP-FPM para que no entren compras ni registros mientras se toma la copia final. La tienda estará temporalmente fuera de servicio:

```bash
sudo systemctl stop php8.4-fpm
sudo mariadb-dump --single-transaction --routines --events --triggers --databases tienda_lab > "$backup_dir/tienda_lab.sql"
```

El dump debe terminar sin errores. Comprobar que el archivo se creó:

```bash
test -s "$backup_dir/tienda_lab.sql" && ls -lh "$backup_dir/tienda_lab.sql"
```

Si el dump falla, no importar el archivo parcial. Reactivar PHP con `sudo systemctl start php8.4-fpm` y resolver el error antes de repetir la migración. El tamaño del archivo solo confirma que se generó contenido; la importación y las comprobaciones posteriores verifican su uso.

La copia SQL incluye tablas, usuarios de la tienda, productos y facturas. Los usuarios internos del motor MariaDB se crean con la configuración del contenedor. Las imágenes de `public/uploads/` y los archivos de la aplicación permanecen en el servidor; copiarlos aparte si se necesita un respaldo completo de la tienda.

## 6. Importar y comparar los datos

Importar una sola vez, sobre el contenedor nuevo del paso 4:

```bash
sudo docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"' < "$backup_dir/tienda_lab.sql"
```

El comando debe finalizar sin errores. El archivo contiene instrucciones para restaurar las tablas; repetirlo después de usar la tienda puede reemplazar datos recientes del contenedor.

Comparar los conteos de las cuatro tablas, con la tienda todavía pausada:

```bash
cat > "$backup_dir/conteos.sql" <<'SQL'
SELECT 'usuarios', COUNT(*) FROM usuarios
UNION ALL SELECT 'productos', COUNT(*) FROM productos
UNION ALL SELECT 'facturas', COUNT(*) FROM facturas
UNION ALL SELECT 'detalle_factura', COUNT(*) FROM detalle_factura;
SQL
sudo mariadb --batch --skip-column-names tienda_lab < "$backup_dir/conteos.sql" > "$backup_dir/origen.tsv"
sudo docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" --batch --skip-column-names tienda_lab' < "$backup_dir/conteos.sql" > "$backup_dir/docker.tsv"
diff -u "$backup_dir/origen.tsv" "$backup_dir/docker.tsv"
```

`diff` debe terminar sin salida y con estado 0. Si hay diferencias o falló alguna consulta, conservar PHP pausado y revisar la importación. Para cancelar antes de cambiar la conexión, basta con iniciar nuevamente `php8.4-fpm`: la base original sigue funcionando.

## 7. Conectar PHP al contenedor

Editar la configuración local existente, conservando sus demás opciones:

```bash
sudo nano config/local.php
```

En el arreglo `db` deben quedar estos valores:

```php
'host' => '127.0.0.1',
'port' => 3307,
'user' => 'tienda_app',
'pass' => 'LA_MISMA_CLAVE_QUE_DB_PASSWORD',
'name' => 'tienda_lab',
'charset' => 'utf8mb4'
```

Usar `127.0.0.1` para que PHP conecte por TCP al puerto publicado. El nombre de servicio `db` se resuelve entre contenedores; PHP sigue ejecutándose en Debian. `.env` configura Docker, mientras que PHP lee `config/local.php`.

Validar la sintaxis y la conexión con el usuario del servidor web:

```bash
php -l config/local.php
sudo -u www-data php -r 'require "src/db.php"; get_db_connection()->query("SELECT 1"); echo "Conexion a MariaDB OK\n";'
```

Debe aparecer exactamente el mensaje de conexión correcta. Si se informa un error, revisar las claves y los permisos de lectura de `config/local.php` antes de reabrir la tienda.

## 8. Reabrir la tienda y conservar MariaDB anterior

Con los datos comparados y la conexión comprobada, confirmar que el motor anterior sigue activo y reabrir PHP. La aplicación pasa a escribir en Docker; la base anterior conserva su estado al momento del respaldo:

```bash
systemctl is-active mariadb
sudo -u www-data php -r 'require "src/db.php"; get_db_connection()->query("SELECT 1"); echo "Conexion a MariaDB OK\n";'
sudo docker compose ps
sudo systemctl start php8.4-fpm
```

Abrir la tienda y comprobar login, catálogo, productos existentes y facturas anteriores. Hacer una compra de prueba. Nginx y PHP-FPM siguen siendo servicios de Debian.

No ejecutar `systemctl stop mariadb` ni `systemctl disable mariadb` en este procedimiento. Esos comandos detendrían el motor original o impedirían su arranque al reiniciar. Que siga escuchando en 3306 es lo esperado mientras se conserva encendido; Docker se publica por separado en 3307.

## 9. Recuperación si falla el cambio

Antes de reabrir las escrituras, se puede volver a la configuración y base originales. Usar la ruta de respaldo anotada en el paso 5 si se cerró la sesión SSH y se perdió la variable `backup_dir`.

```bash
sudo systemctl stop php8.4-fpm
systemctl is-active mariadb
sudo cp -p "$backup_dir/local.php" config/local.php
sudo systemctl start php8.4-fpm
```

Si ya se registraron compras o usuarios nuevos en Docker, el motor original conserva los datos del momento de la migración. En ese caso respaldar y reconciliar esos cambios antes de regresar a él.

## 10. Instalación nueva, sin datos previos

Para una VM nueva, realizar la instalación del servidor web descrita en el README y los pasos 3 y 4 de esta guía. Con un volumen nuevo, importar el esquema y los productos de ejemplo una sola vez:

```bash
sudo docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" tienda_lab' < database/schema.sql
sudo docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" tienda_lab' < database/seed_productos.sql
sudo install -o debian -g www-data -m 0640 config/config.example.php config/local.php
sudo nano config/local.php
```

La clave de `config/local.php` debe coincidir con `DB_PASSWORD` en `.env`. Comprobar la conexión del paso 7. Esta ruta no se combina con la importación del respaldo: los archivos SQL de ejemplo ya contienen usuarios y productos iniciales.

## 11. Persistencia, operación y entrega

El volumen conserva los datos al recrear el contenedor. `sudo docker compose stop db` lo detiene y `sudo docker compose up -d --wait` lo inicia otra vez. Para ver registros, usar `sudo docker compose logs --tail=100 db`.

Evitar `docker compose down -v` y eliminar volúmenes: esas operaciones borran la base del contenedor. Las variables de creación de usuarios y claves solo se aplican al inicializar un volumen vacío; editar `.env` después no cambia las claves de una base ya creada.

Para comprobar persistencia, reiniciar el servicio y esperar que vuelva a estar saludable; después verificar en la tienda que permanece la compra de prueba:

```bash
sudo docker compose restart db
sudo docker compose up -d --wait --wait-timeout 120
```

Para el laboratorio, preparar los paquetes de Docker y la imagen con anticipación. La imagen puede transportarse sin depender de una descarga durante la entrega:

```bash
sudo docker save -o "$HOME/mariadb-11.8.tar" mariadb:11.8
```

En el servidor de destino, con Docker ya instalado, copiar el archivo y cargarlo antes de iniciar Compose:

```bash
sudo docker load -i "$HOME/mariadb-11.8.tar"
sudo docker compose up -d --wait --pull never --wait-timeout 120
```

Guardar la imagen no respalda los datos: conservar aparte el dump SQL y los archivos de la aplicación. Ensayar y cronometrar el despliegue completo para el límite de 30 minutos. Mantener el acceso de la aplicación dentro de la red de laboratorio definida por el docente; revisar las interfaces adicionales de la VM antes de la entrega.

Docker dentro de la VM cumple la arquitectura local del proyecto; la vulnerabilidad intencional de servidor se mantiene implementada en Nginx (`deploy/tienda-lab.conf`) y documentada en el README.

## Fuentes técnicas

- [Instalación oficial de Docker Engine en Debian](https://docs.docker.com/engine/install/debian/).
- [Puertos publicados y enlace a localhost](https://docs.docker.com/engine/network/port-publishing/).
- [Variables de inicialización de la imagen oficial de MariaDB](https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/mariadb-server-docker-official-image-environment-variables).
- [Healthcheck de MariaDB](https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/using-healthcheck-sh).
- [Respaldo lógico con mariadb-dump](https://mariadb.com/docs/server/clients-and-utilities/backup-restore-and-import-clients/mariadb-dump).
