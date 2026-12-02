# Aviso a usuarios: incidente grave

**Cuándo usarla:** lo que ha fallado no es el código del plugin, sino algo que afecta a su seguridad. El reglamento llama incidente grave a lo que afecta o puede afectar a la capacidad del producto de proteger datos o funciones, o lo que ha llevado o puede llevar a ejecutar código malicioso en el producto o en los sistemas de los usuarios (artículo 14, apartado 5).

En WordPress, los casos típicos son estos:

- Alguien entra en tu cuenta de WordPress.org o en tu repositorio y publica una versión con código malicioso.
- Tu servidor de actualizaciones o de licencias reparte un zip manipulado.
- Te roban la base de datos de licencias con claves de API o datos de tus clientes.
- Tu proceso de compilación mete una dependencia comprometida en una versión publicada.

Los plazos de notificación son los mismos que para una vulnerabilidad (24 y 72 horas), pero el informe final vence un mes después de la notificación de las 72 horas. Aviso a los usuarios: el mismo artículo 14, apartado 8.

## Antes de enviarlo

- Di qué sabes y qué no sabes todavía. «Estamos investigando si…» es mejor que una afirmación que luego tengas que corregir.
- Da fechas y versiones exactas: «las descargas entre el 3 de diciembre a las 10:00 y el 4 a las 18:30 (hora peninsular)».
- Si hay datos personales de por medio, se aplica además el RGPD: notificación a la AEPD en 72 horas (artículo 33) y aviso a los afectados si hay un riesgo alto para ellos (artículo 34). Son obligaciones aparte de las del Reglamento de Ciberresiliencia.

## Correo a clientes y página de aviso

**Asunto:** Incidente de seguridad en [PRODUCTO / SERVICIO]: qué ha pasado y qué tienes que hacer

Hola:

Te escribimos por un incidente de seguridad que puede afectar a tu web.

**Qué ha pasado.** [Hechos, sin adornos. Ejemplo: El 3 de diciembre a las 10:00 alguien publicó con nuestra cuenta la versión 3.2.0 de [PRODUCTO], que incluía código malicioso. La retiramos a las 18:30 del día siguiente y publicamos la 3.2.1, limpia.]

**A quién afecta.** [Quién tiene que actuar: las webs que actualizaron a la 3.2.0 / las que descargaron el plugin entre tal y tal hora / los clientes con licencia activa en tal fecha.] [Cómo saber si es tu caso: mira la versión instalada en Plugins…]

**Qué tienes que hacer.**

1. [Instalar la versión limpia: actualiza a la 3.2.1 o borra el plugin y vuelve a instalarlo desde …]
2. [Revisar lo que pudo dejar el código malicioso: usuarios, archivos, tareas programadas…]
3. [Cambiar lo que haya podido quedar expuesto: contraseñas, claves de API, la clave de licencia.]

**Qué sabemos y qué no.** [Lo confirmado.] Todavía estamos investigando [lo pendiente]. [Si hay datos personales afectados, dilo con claridad y qué datos son.]

**Qué hemos hecho.** [Medidas tomadas: retirar la versión, cerrar el acceso, cambiar credenciales, activar 2FA, revisar el proceso de publicación.] [Opcional: Hemos comunicado el incidente a las autoridades competentes.]

Actualizaremos este aviso en [URL] a medida que sepamos más. Para cualquier duda: [CORREO DE SEGURIDAD].

[FIRMA]
[Fecha y hora de esta versión del aviso, con zona horaria]

## Aviso corto

> Incidente de seguridad: [qué versión o qué descargas] de [PRODUCTO] [incluían código malicioso / pueden estar afectadas]. Actualiza a [VERSIÓN LIMPIA] y sigue los pasos de [URL]
