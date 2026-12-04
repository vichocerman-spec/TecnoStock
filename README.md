
# TecnoStock - Sistema de gestión de inventario

## Descripción del proyecto

TecnoStock es una aplicación web desarrollada para
administrar el inventario de una tienda de accesorios
tecnológicos.

El sistema busca solucionar problemas como la duplicación
de códigos, los errores en las cantidades disponibles y
la falta de control sobre las existencias.

## Objetivo general

Desarrollar un sistema web que permita administrar
productos y controlar sus movimientos de inventario
mediante una base de datos relacional.

## Usuario del sistema

Encargado de inventario: responsable de administrar
los productos y registrar las entradas y salidas
de mercadería.

## Funcionalidades

- Inicio y cierre de sesión.
- Registro de productos.
- Listado de productos activos.
- Búsqueda por nombre, código y categoría.
- Edición de productos.
- Desactivación lógica de productos.
- Registro de entradas y salidas.
- Actualización automática del stock.
- Alertas de stock bajo.
- Historial de movimientos.
- Filtros por tipo de movimiento.
- Panel con estadísticas del inventario.

## Tecnologías utilizadas

- HTML5: estructura de las páginas.
- CSS3: diseño personalizado en modo oscuro.
- Bootstrap: interfaz responsiva.
- JavaScript: validaciones y cálculo visual del stock.
- PHP: lógica del sistema.
- PDO: conexión segura y consultas preparadas.
- MySQL/MariaDB: almacenamiento de información.
- XAMPP: servidor local.
- Visual Studio Code: editor de código.
- GitHub: almacenamiento y versionamiento del proyecto.

## Base de datos

El sistema utiliza cuatro tablas relacionadas:

- usuarios
- categorias
- productos
- movimientos

Una categoría puede contener varios productos.
Un producto puede tener varios movimientos.
Un usuario puede registrar varios movimientos.

Se utilizan claves primarias, claves foráneas
y restricciones para mantener la integridad de los datos.

## Reglas de negocio

1. Los códigos de productos no pueden repetirse.
2. No se permiten precios ni cantidades negativas.
3. Los movimientos deben tener cantidades positivas.
4. No se permiten salidas superiores al stock disponible.
5. Los movimientos registran fecha, cantidad, tipo,
   producto y usuario responsable.
6. Los productos se desactivan sin eliminar sus datos.
7. El stock se actualiza automáticamente después
   de cada movimiento válido.
8. Se genera una alerta cuando el stock actual
   es inferior al stock mínimo.

El stock actual se modifica mediante movimientos
para conservar la trazabilidad del inventario.

## Seguridad

- Contraseñas almacenadas mediante hash.
- Autenticación mediante sesiones PHP.
- Consultas preparadas con PDO.
- Validaciones en JavaScript y PHP.
- Protección CSRF en formularios de inventario.
- Transacciones para actualizar el stock y registrar
  los movimientos de manera conjunta.

## Instalación

1. Instalar XAMPP.
2. Copiar la carpeta tecnostock dentro de
   C:\xampp\htdocs\
3. Iniciar Apache y MySQL desde XAMPP.
4. Ingresar a http://localhost/phpmyadmin/
5. Crear una base de datos llamada tecnostock.
6. Seleccionar la base de datos e importar
   el archivo tecnostock.sql.
7. Ingresar a http://localhost/tecnostock/

La conexión utiliza la configuración local
predeterminada de XAMPP. Si es diferente,
modificar el archivo conexion.php.

## Credenciales de demostración

Correo: admin@tecnostock.cl

Contraseña: Admin123

Estas credenciales son exclusivamente para pruebas
en un entorno local.

## Estructura del proyecto

- index.php: inicio de sesión.
- conexion.php: conexión con la base de datos.
- panel.php: panel principal de inventario.
- registrar_producto.php: registro de productos.
- editar_producto.php: modificación de productos.
- desactivar_producto.php: desactivación lógica.
- movimiento.php: entradas y salidas de existencias.
- historial.php: historial de movimientos.
- cerrar_sesion.php: cierre de sesión.
- estilos.css: diseño visual del sistema.
- tecnostock.sql: respaldo de la base de datos.
- PRUEBAS.md: documentación de pruebas funcionales.

## Contexto académico

Asignatura: Taller de Sistemas de Información.

Caso 1: Sistema de Inventario TecnoStock.

Modalidad: Desarrollo individual.

Año: 2026.
