
# Pruebas funcionales - TecnoStock

## Objetivo

Comprobar el funcionamiento del sistema y el
cumplimiento de las reglas de negocio.

## Entorno de pruebas

- Sistema operativo: Windows.
- Servidor local: XAMPP.
- Base de datos: MySQL/MariaDB.
- Navegador: Google Chrome.

## Casos de prueba

| ID | Prueba | Resultado esperado | Estado |
|---|---|---|---|
| P01 | Inicio de sesión correcto | Acceso al panel | Aprobado |
| P02 | Contraseña incorrecta | Acceso rechazado | Aprobado |
| P03 | Cerrar sesión | Regreso al inicio | Aprobado |
| P04 | Registrar producto | Producto almacenado | Aprobado |
| P05 | Código duplicado | Registro rechazado | Aprobado |
| P06 | Precio negativo | Registro rechazado | Aprobado |
| P07 | Buscar por nombre | Resultados correctos | Aprobado |
| P08 | Buscar por código | Resultados correctos | Aprobado |
| P09 | Buscar por categoría | Resultados correctos | Aprobado |
| P10 | Editar producto | Datos actualizados | Aprobado |
| P11 | Desactivar producto | Desaparece del listado activo | Aprobado |
| P12 | Consultar producto desactivado en BD | Registro conservado | Aprobado |
| P13 | Entrada de 10 mouse | Stock aumenta de 25 a 35 | Aprobado |
| P14 | Salida de 5 mouse | Stock disminuye de 35 a 30 | Aprobado |
| P15 | Salida superior al stock | Operación rechazada | Aprobado |
| P16 | Stock inferior al mínimo | Alerta visible | Aprobado |
| P17 | Reposición de teclados | Stock aumenta de 3 a 13 | Aprobado |
| P18 | Consultar historial | Movimientos visibles | Aprobado |
| P19 | Filtrar entradas y salidas | Filtros correctos | Aprobado |
| P20 | Historial de producto desactivado | Movimiento conservado | Aprobado |

## Resultados

Las pruebas funcionales permiten comprobar el
comportamiento del inventario, las validaciones,
la persistencia de los datos y la actualización
automática de las existencias.

## Tipo de pruebas

Las pruebas fueron realizadas manualmente mediante
la interfaz web y consultas en phpMyAdmin.
