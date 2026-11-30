# Auditoría técnica de la copia autónoma del módulo de grupos de matrícula

**Módulo evaluado** · CuGrupoMatricula - Copy  
**Proyecto** · Mejora del registro y la programación de grupos de matrícula mediante creación por lotes  
**Fecha de revisión** · 29 de noviembre de 2026  
**Referencia** · [Auditoría del módulo integrado en SIGA](AUDITORIA_TECNICA_MODULO_SIGA.md)

Se comparó la copia autónoma con el módulo integrado de la carpeta hermana CuGrupoMatricula. Se revisaron el código, los tres libros de muestra y el flujo HTTP de la copia con una base SQLite desechable. La descripción del proceso anterior de alta uno por uno procede del responsable del proyecto y de la auditoría original. Esa versión operativa anterior y el archivo con cronometrajes individuales quedan pendientes de contraste. Las referencias de código indican rutas relativas y líneas de la versión revisada.

**Estados de evidencia** · **CONFIRMADO** indica evidencia directa por código o ejecución. **DECLARADO** identifica información del responsable o de un documento previo. **INFERIDO** indica una conclusión que depende de un supuesto. **POR VERIFICAR** señala evidencia pendiente para el alcance que se indica.

## INFORME 1 — Inventario técnico

| Componente | Responsabilidad en la copia | Evidencia |
|---|---|---|
| [eveGM.php](eveGM.php) | Enrutamiento por evento y método, apertura de sesión local y manejo de fallos. | Líneas 8–51 |
| [Controllers/eveBiz.php](Controllers/eveBiz.php) | Selección de facultad, consultas, validaciones, escritura y respuestas HTML o JSON. | Líneas 11–213 |
| [DataAccessObject/GrupoDao.php](DataAccessObject/GrupoDao.php) | Catálogos de facultades y tipos, inicialización de SQLite, lectura y escritura de grupos, conteos sintéticos. | Líneas 7–205 |
| [Views/eveView.php](Views/eveView.php) y [Views/styles.css](Views/styles.css) | Vista PHP, filtros apilados, tabla de ocho columnas, acciones, diálogos y estilo local basado en la captura del módulo. | Vista, líneas 20–182. CSS, líneas 1–190 |
| [Scripts/ce.js](Scripts/ce.js) | Selección de facultad, búsqueda en la lista, vista previa de nombres y apertura de diálogos con JavaScript nativo. | Líneas 4–118 |
| [DataAccessObject/ExcelRpt.php](DataAccessObject/ExcelRpt.php) y los tres scripts de [Excel](Excel/) | Selección de grupos, generación de alumnos ficticios, creación del libro Open XML y descarga. | ExcelRpt, líneas 19–252 |
| [Muestras](Muestras/) | Tres archivos XLSX de FIIS para revisión académica. | 300 alumnos de un grupo, 900 del reporte general y 180 del reporte de pendientes |

### Magnitud del cambio

La comparación por hash arrojó **10 archivos distintos de los 24 archivos técnicos** del módulo original. Cambiaron el enrutador, el controlador, dos DAO, la vista, su CSS, un JavaScript y tres entradas de Excel. El recuento textual de esos archivos dio **1.127 líneas añadidas y 2.155 retiradas**, con una reducción neta de 1.028 líneas. Antes de incorporar esta auditoría, la copia contenía 28 archivos, incluidos el informe de referencia y tres Excel añadidos. La comparación mide el tamaño del cambio en archivos de esta carpeta.

Los otros 14 archivos técnicos incluyen modelos, interfaces, DAO de catálogos y permisos, middleware, configuración de formato y scripts DataTables de la versión integrada. Las rutas activas de la demostración usan PHP, PDO SQLite, ZipArchive, HTML, CSS y JavaScript del navegador. Los recursos activos de la página se cargan desde la propia carpeta. Se probó PHP 8.2.12 CLI y Node v24.16.0 para la comprobación de sintaxis.

## INFORME 2 — Arquitectura y flujo

La pantalla se genera en PHP con la facultad seleccionada y el único periodo de muestra 2026-2. Al cambiar de facultad, el navegador solicita la pantalla con el indicador correspondiente. La búsqueda filtra las filas ya cargadas. El botón Restablecer filtros vuelve a la selección inicial. Existen además lecturas JSON por evento para periodos y grupos. La vista publica las altas, cambios y bajas mediante POST. En los formularios, el flujo normal guarda un aviso y redirige a la lista. Las solicitudes sin ese modo de retorno reciben JSON. [Controlador](Controllers/eveBiz.php) · [JavaScript de la vista](Scripts/ce.js)

~~~mermaid
flowchart TD
    U["Operador de la demostración"] --> E["eveGM.php"]
    E --> B["EveBiz"]
    B --> D["GrupoDao · SQLite local"]
    B --> V["Vista PHP · filtros y gestión de grupos"]
    V -->|"POST alta, edición o baja"| E
    V -->|"GET de reportes"| X["Tres entradas Excel"]
    X --> R["ExcelRpt"]
    R --> D
    R --> F["Alumnos ficticios · cálculo determinista"]
    F --> Z["ZipArchive · descarga XLSX"]
~~~

En la versión original el catálogo, los grupos y los permisos se obtenían desde componentes SIGA y Oracle. En la copia, el DAO genera los grupos iniciales y calcula sus conteos de muestra. Los Excel recuperan los grupos locales y reconstruyen las filas de alumnos a partir de su identificador de muestra. El aspecto de paneles rojos, filtros y tabla fue reproducido con CSS local a partir de la captura del usuario.

## INFORME 3 — Funcionalidades comprobadas

| Funcionalidad | Resultado en la copia | Evidencia |
|---|---|---|
| Facultades y periodo | Once facultades seleccionables y un periodo de muestra. Cada facultad parte de tres grupos en una base nueva. | GrupoDao, líneas 7–23 y 90–111. Prueba HTTP |
| Lista, búsqueda y restablecimiento | La pantalla muestra los grupos de la facultad. La búsqueda permite descripción, tipo o código interno. El contador visible sigue las filas filtradas. | Vista, líneas 24–110. JavaScript, líneas 17–32. Prueba previa en Chrome |
| Alta individual y por lote | Se comprobó una alta individual y lotes de 1, 5, 10, 15 y 20 grupos. Cada grupo incorpora apertura, cierre, tipo y estado. | Controlador, líneas 65–80. GrupoDao, líneas 144–176. Prueba HTTP |
| Vista previa | Muestra hasta tres nombres y el último si el lote es mayor. Se calcula antes de confirmar la creación. | JavaScript, líneas 34–49 |
| Edición y estado | Edita descripción, tipo, apertura, cierre y estado. El servidor comprueba que el cierre sea posterior a la apertura. | Controlador, líneas 83–96. GrupoDao, líneas 179–197. Prueba HTTP |
| Baja de grupo | La baja de un grupo vacío se ejecuta. Un grupo de muestra con alumnos asignados se conserva y la ruta JSON devuelve 409. | Controlador, líneas 99–112. GrupoDao, líneas 200–205. Prueba HTTP |
| Excel | Descargas por grupo, general por facultad y no matriculados por facultad. | ExcelRpt, líneas 19–98. Lectura de 55 libros |
| Asignación de estudiantes | La aplicación gestiona grupos, horarios y reportes. Los alumnos de muestra están ligados a los grupos iniciales y las altas nuevas empiezan vacías. | GrupoDao, líneas 135–141 y 157–170. ExcelRpt, líneas 100–132 |

## INFORME 4 — Generación de grupos

### Recorrido individual y por lote

1. El operador selecciona facultad y periodo y abre Agregar nuevo grupo. Introduce la descripción, el tipo, la apertura y la duración. Puede marcar el grupo como activo.
2. En modo individual se registra un grupo con la descripción indicada. El servidor calcula el cierre a partir de la apertura y la duración.
3. En modo múltiple el operador suministra además la cantidad, el número inicial y los minutos entre aperturas. El navegador muestra una vista previa de los nombres y envía un solo formulario.
4. En la posición cero se usa la apertura base. En cada posición siguiente se añade un intervalo. El cierre suma la duración a la apertura de ese grupo y el sufijo es el índice inicial más la posición.
5. SQLite guarda el lote completo de forma transaccional. El servidor confirma el alta después de cerrar la transacción. En edición individual se proporcionan apertura y cierre explícitos. [Controlador](Controllers/eveBiz.php) · [DAO de grupos](DataAccessObject/GrupoDao.php)

| Parámetro | Regla de la copia |
|---|---|
| Cantidad por lote | Entero entre 1 y 100 |
| Número inicial | Entero entre 0 y 9.999 |
| Duración e intervalo en modo múltiple | Enteros de 1 a 43.200 minutos |
| Fechas de entrada | Formato local de fecha y hora con precisión de minutos, entre 2000 y 2099. El último cierre calculado debe ser anterior a 2100 |
| Solapamiento | Si el intervalo es menor que la duración, los horarios se superponen. El código permite esa configuración |
| Vista previa | Resume nombres. Los horarios se calculan en el servidor al guardar |

### Ejemplo reproducido

Con base «Grupo», número inicial 4, apertura 1 de diciembre de 2026 a las 09:00, duración de 45 minutos e intervalo de 30 minutos, la secuencia de las tres primeras filas es la siguiente.

| Nombre | Apertura | Cierre |
|---|---|---|
| Grupo 4 | 09:00 | 09:45 |
| Grupo 5 | 09:30 | 10:15 |
| Grupo 6 | 10:00 | 10:45 |

Con esos parámetros se comprobó por HTTP que las fechas, los sufijos, el tipo y el estado coincidieron entre el modo individual de esta copia y el modo por lote para 1, 5, 10, 15 y 20 grupos. La prueba compara la salida de dos formas de captura de la misma aplicación. Constituye una verificación de equivalencia funcional bajo un patrón regular de horarios.

| Grupos | Envíos de alta individual | Envíos de alta por lote | Reducción de envíos |
|---:|---:|---:|---:|
| 1 | 1 | 1 | 0 % |
| 5 | 5 | 1 | 80 % |
| 10 | 10 | 1 | 90 % |
| 15 | 15 | 1 | 93,33 % |
| 20 | 20 | 1 | 95 % |

Cada fila de la tabla cuenta solicitudes de alta y corresponde al mismo número de grupos persistidos. El porcentaje se calcula como `(envíos individuales − envíos por lote) / envíos individuales × 100`. Los tiempos del operador se deben levantar con un instrumento de medición independiente.

## INFORME 5 — Persistencia y transacciones

La copia crea una sola tabla SQLite de grupos. Usa un identificador autoincremental, un índice por facultad y periodo y restricciones para vigencia de fechas, estado 0/1 e identificador único de muestra. La ubicación por defecto en Windows está bajo LOCALAPPDATA, con un archivo independiente según la ruta del módulo. La variable de entorno `MATRICULA_DEMO_DB` permite dirigir las pruebas a una base específica. Los alumnos se generan al vuelo y las filas de SQLite guardan los grupos y su referencia de muestra. [DAO de grupos](DataAccessObject/GrupoDao.php)

| Operación | Resultado observado o verificado |
|---|---|
| Inicialización | Inserta los 33 grupos de muestra y fija la versión del esquema en una misma transacción. Al reiniciar el servidor, las altas previas permanecen en la misma base de prueba. |
| Escritura por lote | Prepara un INSERT y lo ejecuta N veces dentro de una transacción. Emite éxito después del commit. |
| Edición | UPDATE acotado por facultad, periodo e identificador. Se comprueba la fila afectada. |
| Baja | DELETE acotado a un grupo vacío, con comprobación de fila afectada. Los datos sintéticos permanecen asociados a los grupos iniciales. |

### Caso de sustentación · falla el grupo 8 de un lote de 15

Se simuló un fallo de SQLite en el octavo INSERT, sobre una base de prueba. El servidor respondió HTTP 500 con `ok: false` en JSON y **cero filas de ese lote** quedaron guardadas. El total de grupos permaneció igual al valor anterior al intento. En el módulo integrado, el DAO llama a `execSql` por grupo y omite comprobar su retorno. El resultado persistente allí depende del componente Oracle compartido. La evidencia de reversión de esta auditoría corresponde a la copia SQLite. [DAO de grupos de la copia](DataAccessObject/GrupoDao.php) · [Auditoría original, Informe 5](AUDITORIA_TECNICA_MODULO_SIGA.md)

## INFORME 6 — Reportes Excel

| Reporte | Alcance inicial por facultad | Filas de alumnos |
|---|---|---:|
| Por grupo | Los alumnos asignados al grupo seleccionado, con estado de matrícula. | 300 por grupo |
| General | Los alumnos de los tres grupos de muestra, con estado y créditos autorizados. | 900 por facultad |
| No matriculados | Los alumnos de esos grupos cuyo estado simulado es pendiente. Incluye indicador de trica. | 180 por facultad |

Por grupo inicial hay **240 matriculados y 60 pendientes**. El conjunto de demostración representa **33 grupos y 9.900 alumnos ficticios**, repartidos en 7.920 matriculados y 1.980 pendientes. Los códigos utilizan el prefijo DEMO. La generación de alumnos produce códigos y nombres de ejemplo únicos dentro del conjunto verificado. Los libros rotulan el contenido como ficticio y usan XLSX Open XML generado con ZipArchive. Cada uno presenta cabecera, filtros y paneles congelados. [Catálogo de facultades de la UNI](https://portal.uni.edu.pe/index.php/facultades) · [Generador de reportes](DataAccessObject/ExcelRpt.php)

El reporte de no matriculados identifica el estado de matrícula dentro de los grupos de muestra. Cada alumno de ese reporte pertenece a un grupo. El reporte de un grupo nuevo muestra la cabecera y cero alumnos asignados. Los tres archivos entregados en Muestras corresponden a FIIS. La revisión abrió esos tres archivos y 55 descargas generadas por las rutas activas con un lector XLSX. [Muestras](Muestras/)


## INFORME 7 — Seguridad y validaciones

| Control | Evidencia y alcance |
|---|---|
| Rutas y métodos | El enrutador distingue eventos GET de consulta y POST de escritura. Se comprobó el rechazo del método incorrecto. eveGM.php, líneas 12–34. |
| Sesión y CSRF | Sesión propia de la demo con HttpOnly, SameSite Lax y verificación de token para las mutaciones. Se comprobó el rechazo de una solicitud de alta sin token. La sesión es de navegación local y carece de identidad institucional. eveGM.php, líneas 36–39. Controlador, líneas 22 y 115–146. |
| Parámetros y consultas | El controlador valida facultad, periodo, fechas, tipo y rangos de entrada. Los valores de los DAO activos se pasan a sentencias preparadas. Controlador, líneas 149–202. GrupoDao, líneas 120–132 y 157–204. |
| Salidas y descargas | La vista escapa texto HTML, las celdas de texto se escriben como texto XML y las descargas se acotan por facultad, periodo y grupo. El archivo temporal se elimina al terminar. Vista, líneas 3 y 77–98. ExcelRpt, líneas 29–98 y 200–221. |
| Autorización y trazabilidad | La demostración opera con alumnos ficticios y sus rutas activas prescinden de login SIGA, roles de USIGA e identidad de operador en las filas. La validación CSRF protege el envío del formulario. Una integración con datos reales requiere una revisión propia de acceso, trazabilidad y descargas según los roles institucionales. |

## INFORME 8 — Diferencias y asuntos pendientes

| Aspecto | Módulo integrado de referencia | Copia autónoma |
|---|---|---|
| Creación por lotes | Ya aparece implementada con duración, intervalo y sufijo. | Conserva el algoritmo y agrega validación y persistencia comprobable en la demo. |
| Dependencias | SIGA, fwoData, Oracle, activos compartidos y WriteExcel. | PHP con SQLite y ZIP, vista local y JavaScript nativo. |
| Identificadores y fallos | Código de grupo por máximo más uno. El resultado de algunas escrituras se ignora en el flujo visible. | Identificador autoincremental, lote atómico y comprobación de filas en cambios y bajas. |
| Conteos y Excel | Consultas institucionales y .xls. El rótulo de pendientes cuenta fichas asignadas en la consulta analizada. | Conteos sintéticos diferenciados, XLSX y concordancia comprobada entre tabla y archivos de muestra. |
| Presentación | Tema externo, jQuery y DataTables. | Presentación reconstruida en CSS local con paneles rojos y tabla compacta. |
| Alcance operativo | Catálogo institucional y periodos consultados en Oracle. | Once facultades y un periodo de demostración. Los alumnos se generan a partir de grupos de muestra. |

**Prioridades para una eventual integración institucional.** Validar en el entorno de pruebas de SIGA las transacciones, reglas de solape, calendario y permisos por facultad. Acordar qué debe pasar ante un reenvío del mismo lote, pues el esquema de la demo admite descripciones repetidas. Confirmar la equivalencia de los rótulos de reportes con el diccionario institucional. La prueba local cubre un servidor y datos sintéticos, por lo que la concurrencia con carga de producción sigue por verificar.

## INFORME 9 — Aplicación al proyecto de investigación o mejora

### Qué aporte puede sustentarse

El problema descrito por el responsable es la repetición de altas y el ingreso de fechas de apertura y cierre grupo por grupo. La intervención consiste en introducir una vez alcance, descripción base, tipo, estado, apertura, duración y, cuando corresponde, parámetros del lote. Con esos datos el sistema deriva nombres y horarios y conserva el conjunto como una operación. Esto reduce de N a 1 los envíos para un conjunto homogéneo. La prueba de 15 grupos confirmó **14 envíos de alta menos** y equivalencia en los campos contrastados. La mayor parte del beneficio funcional se espera cuando los grupos comparten tipo, estado, duración y un patrón regular de aperturas.

Para atribuir el aporte hay que fijar el punto de partida. El módulo integrado de la carpeta original ya contiene la función de lotes. La copia hace esa función ejecutable en un entorno autónomo, verifica su comportamiento ante fallos y facilita la demostración con reportes de muestra. Para afirmar que el lote mejoró un procedimiento institucional anterior, la comparación corresponde al flujo de altas individuales documentado o reconstruido, con la procedencia de esa línea base indicada en el informe.

**Pregunta de evaluación sugerida.** ¿En qué medida la creación por lotes y el cálculo automático del cierre reducen el tiempo de registro y los errores de programación de grupos de matrícula respecto del registro individual?

### Protocolo de comparación antes y después

1. **Documentar la línea base.** Si se dispone de la versión anterior o de evidencia de su uso, registrar el recorrido real en el DOP o DAP. Si se reconstruye a partir de instrucciones, videos o testimonio, describir el alcance y la fuente. El modo individual de esta copia ya calcula el cierre con una duración, por lo que sirve para aislar el efecto del lote. Para evaluar también el ahorro de ingresar cierres explícitos, usar el método histórico o una reconstrucción que conserve ese paso.
2. **Definir la unidad y los escenarios.** Un ensayo es la creación y verificación de un conjunto de N grupos. Usar 1, 5, 10, 15 y 20, con facultad, tipo, nombres, horarios previstos y reglas equivalentes. Incluir un escenario de un solo grupo para estimar el costo fijo de cada método. Si el proceso real incluye horarios irregulares, medir ese caso por separado.
3. **Emparejar la medición.** Hacer que el mismo operador ejecute ambos métodos con casos equivalentes y el mismo criterio de inicio y término. Dar práctica inicial equivalente y alternar o aleatorizar el orden cuando sea viable para reducir el efecto del aprendizaje. Si solo se cuenta con un piloto local, acotar la conclusión a sus participantes y condiciones. [NIST/SEMATECH, análisis de observaciones pareadas](https://www.itl.nist.gov/div898/handbook/prc/section3/prc311.htm)
4. **Cronometrar el proceso completo.** Iniciar al comenzar la captura de los parámetros, con la facultad y el periodo seleccionados si esa condición es común a ambos métodos. Terminar cuando los N grupos estén guardados y se comprueben sus nombres, aperturas y cierres. Registrar fallos, reintentos y correcciones durante el recorrido.
5. **Guardar las mediciones individuales.** Anotar identificador anonimizado del operador, orden del ensayo, método, N, versión, ambiente, tiempo, grupos válidos, errores y reintentos. Usar cada ensayo como unidad de análisis. Las filas de estudiantes ficticios y los Excel descargados son casos de prueba funcional.
6. **Presentar resultados por escenario.** Informar número de pares, tiempos por método, diferencia absoluta, dispersión y proporción de ensayos que guardan el lote correctamente. Calcular el porcentaje de ahorro sobre los tiempos medidos con una regla explícita, por ejemplo `(tiempo anterior − tiempo mejorado) / tiempo anterior × 100`. Si se presentan resultados inferenciales, justificar los supuestos, el tamaño de muestra y el tratamiento de repeticiones por operador.

| Indicador | Definición para el proyecto |
|---|---|
| Tiempo de registro | Segundos desde el inicio definido hasta confirmar N grupos válidos. Indicador principal. |
| Errores de programación | Grupos con nombre, apertura o cierre distinto del patrón de referencia al primer intento. Registrar corrección y tiempo asociado. |
| Envíos y reintentos | Altas confirmadas por el operador y envíos adicionales por error o repetición. |
| Integridad del resultado | Número de grupos esperados frente a los persistidos. Registrar lotes incompletos y causas observables. |
| Tiempo de reportes, si se evalúa | Medición separada por tipo, desde la selección hasta disponer del archivo utilizable. Contar la frecuencia real de cada flujo antes de monetizarlo. |

### Interpretación para el informe académico

**Proyecto de mejora.** La copia sirve como evidencia técnica funcional y como entorno de demostración reproducible. Permite mostrar el recorrido antes y después, el cálculo de horarios, una prueba de fallo y archivos de salida. Para demostrar mejora operativa, adjuntar evidencias de la línea base y un piloto con tiempos y errores registrados.

**Proyecto de investigación aplicada.** La copia permite operacionalizar el tratamiento, verificar la salida y ensayar el instrumento. Una conclusión empírica sobre el efecto requiere ejecutar el diseño y analizar sus resultados. Con datos y operadores de laboratorio, la conclusión queda circunscrita a ese entorno. Para afirmar un efecto en SIGA, corresponde respaldarlo con evidencia operativa de SIGA o de un ambiente institucional comparable y explicar las diferencias de infraestructura.

**Capítulos del proyecto SENATI.** En el diagnóstico conviene documentar la repetición de actividades antes de la mejora. En la propuesta, describir parámetros compartidos, algoritmo, esquema SQLite y papel de la copia frente a SIGA. En los resultados, adjuntar ensayos y archivos de muestra. En la evaluación económica, aplicar volumen y costos verificables y evitar contar dos veces el ahorro de digitación y de tiempo total de registro. La auditoría histórica recoge 81 s como referencia de un DAP y reducciones de tiempo de 90,50 % y 94,61 % para 10 y 15 grupos, calculadas a partir de los promedios de Avance3.docx. La evidencia de esta auditoría mide envíos y verifica salidas. Si se citan los tiempos históricos, es preciso identificar su fuente y adjuntar las repeticiones y el protocolo cuando estén disponibles. [Auditoría original, informes 9 y 11](AUDITORIA_TECNICA_MODULO_SIGA.md)

## INFORME 10 — Preparación para la sustentación

| Pregunta | Respuesta sustentable |
|---|---|
| ¿Cuál es la mejora del proceso? | Un formulario puede registrar N grupos con parámetros comunes. El servidor calcula la numeración, la apertura y el cierre de cada uno. |
| ¿La copia introdujo el lote? | El módulo integrado de referencia ya lo trae. La copia lo conserva, se ejecuta de forma local y permite verificar resultados y reversión con datos de muestra. |
| ¿Qué sucede si falla el octavo de quince? | En la prueba controlada de la copia falló la solicitud y quedaron cero filas de ese lote. El resultado se verificó consultando la lista persistida. |
| ¿Cuánto se reduce el trabajo? | Para 15 grupos, la prueba mostró 15 envíos individuales frente a uno por lote. El ahorro en segundos y errores requiere medición con operadores. |
| ¿Los 9.900 alumnos constituyen la muestra del estudio? | Son datos ficticios de prueba. La muestra del estudio se define con los operadores y ensayos del protocolo. |
| ¿Qué significa el Excel de no matriculados? | Registra alumnos pendientes que ya tienen grupo de muestra asignado. |
| ¿Por qué usar SQLite? | Permite demostrar y verificar de manera autónoma la persistencia y la transacción local. La comparación de impacto en Oracle tiene su propia evidencia. |

## INFORME 11 — Alcance de evidencia y reproducibilidad

| Evidencia disponible | Alcance comprobado |
|---|---|
| Comparación de archivos | Diez archivos técnicos cambiaron entre las carpetas. Se compararon hashes y el diff textual. |
| Sintaxis | 19 PHP y tres JavaScript pasaron sus comprobaciones sin errores. El análisis de sintaxis abarca también los archivos heredados. |
| Pruebas HTTP en la copia final | Se usó el servidor integrado de PHP en loopback y una SQLite temporal. Se comprobó selección de facultad, alta individual y múltiple, edición, baja condicionada, continuidad de datos tras reinicio y rechazo de solicitudes inválidas. |
| Equivalencia y fallo transaccional | Escenarios de 1, 5, 10, 15 y 20 grupos contrastados por salida persistida. Se forzó el fallo del octavo INSERT de un lote de 15 y se comprobó la reversión. |
| Descargas | Se abrieron 33 XLSX por grupo, 11 generales y 11 de no matriculados. Se contrastaron códigos, estados, metadatos y cantidades. También se abrieron los tres archivos de Muestras. |
| Navegador | La revisión previa de esta vista probó en Chrome la selección de facultad, la búsqueda, la creación por lote, la edición, la baja y la presentación en pantalla estrecha. |
| Evidencia operativa pendiente | Versión o registro verificable del procedimiento anterior, cronometrajes por ensayo y operador, frecuencia de reportes, reglas institucionales y pruebas en entorno SIGA. |

Para reproducir manualmente la demostración, ejecutar `php -S 127.0.0.1:8080` desde la carpeta de la copia y abrir `http://127.0.0.1:8080/eveGM.php`. Para partir de una muestra limpia, indicar un archivo SQLite nuevo y fuera de la raíz web mediante `MATRICULA_DEMO_DB`. En FIIS, verificar tres grupos iniciales, 900 asignados, 720 matriculados y 180 pendientes. Crear un lote pequeño, revisar fechas y numeración en la tabla y descargar un Excel de uno de los grupos de muestra.

## INFORME 12 — Resumen ejecutivo

1. **Cambio técnico.** La copia modifica diez archivos técnicos. Sustituye la ejecución integrada por una demostración local con SQLite y XLSX, recupera la presentación de la captura y añade tres libros de ejemplo.
2. **Funcionalidad validada.** La copia arranca con 11 facultades, tres grupos por facultad y 300 alumnos ficticios por grupo. Se verificaron los tres tipos de reporte, las operaciones de grupo y la reversión de un fallo intermedio.
3. **Mejora demostrable.** Un lote de 15 produjo los mismos horarios y sufijos que 15 altas individuales de la copia con parámetros equivalentes. La diferencia verificada fue de 14 envíos de alta.
4. **Atribución.** El original disponible ya implementaba la creación múltiple. La copia aporta ejecución autónoma, datos de muestra, comprobación de transacciones y evidencia reproducible. La comparación histórica se sustenta con el proceso individual previo.
5. **Validez académica.** La copia es adecuada como prototipo y evidencia funcional de una propuesta de mejora o investigación aplicada. La cuantificación del impacto operativo exige una línea base documentada y observaciones comparables de tiempo, error y resultado.

