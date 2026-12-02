# Aviso a usuarios: corrección de seguridad disponible

**Cuándo usarla:** ya has publicado la versión que corrige el fallo. Si el fallo se estaba aprovechando, el aviso tiene que decir también cómo comprobar si la web se vio afectada antes de actualizar: actualizar cierra la puerta, pero no echa a quien ya ha entrado.

## Antes de publicar la versión

- Si puedes, publica la corrección sola, sin novedades de funcionalidad mezcladas. Desde el 11 de diciembre de 2027 el anexo I (parte II, punto 2) pide separarlas cuando sea técnicamente viable, y mientras tanto ayuda a que la gente actualice sin miedo.
- Las actualizaciones de seguridad son gratuitas para los usuarios durante el periodo de soporte (anexo I, parte II, punto 8, también desde diciembre de 2027). Si tu modelo de licencias corta las actualizaciones al caducar, revísalo con tiempo.
- Ten preparado el texto del registro de cambios y del aviso de actualización del readme (más abajo).

## Correo a clientes y página de aviso

**Asunto:** [PRODUCTO] [VERSIÓN CORREGIDA]: actualización de seguridad, instálala cuanto antes

Hola:

Ya está disponible [PRODUCTO] [VERSIÓN CORREGIDA], que corrige el fallo de seguridad del que te avisamos el [FECHA DEL PRIMER AVISO]. [Si no hubo aviso previo: Esta versión corrige un fallo de seguridad que afecta a las versiones de la X a la Y.]

**Qué hay que hacer.** Actualiza desde Escritorio > Actualizaciones o desde la pantalla de plugins. [Si es un producto de pago: Si tu licencia ha caducado, puedes descargar la versión corregida igualmente desde [URL].]

**Qué corrige.** [Tipo de fallo y quién podía aprovecharlo, en una o dos frases.] [Identificador: CVE-XXXX-XXXXX, si ya lo tiene.]

**Si no puedes actualizar ahora mismo**, [medida paliativa].

**Comprueba si te afectó.** El fallo se estuvo aprovechando [desde FECHA / antes de la corrección], así que actualizar no basta si alguien entró antes. Revisa:

- [Usuarios administradores que no has creado tú.]
- [Archivos nuevos o modificados en …]
- [Otros indicadores concretos.]

Si encuentras algo de eso, [qué hacer: cambiar contraseñas, restaurar copia anterior a FECHA, escribirnos a …].

[Opcional: Gracias a [INVESTIGADOR O EMPRESA] por avisarnos.]

Más detalles en [URL DE LA PÁGINA DE AVISOS]. Si tienes dudas, responde a este correo o escribe a [CORREO DE SEGURIDAD].

[FIRMA]
[Fecha y hora]

## Aviso corto

> [PRODUCTO] [VERSIÓN CORREGIDA] corrige un fallo de seguridad que se estaba aprovechando. Actualiza cuanto antes y revisa si hay administradores que no conozcas. Detalles: [URL]

## Registro de cambios

El readme de WordPress.org suele ir en inglés. Pon «Security» al principio para que se vea a la primera:

```
= 2.4.1 =
* Security: fixed a stored XSS in form field labels that was being actively exploited (CVE-XXXX-XXXXX). Props [researcher].
```

## Aviso de actualización del readme

WordPress muestra la sección «Upgrade Notice» junto al aviso de actualización en la pantalla de plugins. Admite unos 300 caracteres por versión:

```
== Upgrade Notice ==

= 2.4.1 =
Security release. Fixes a vulnerability that is being actively exploited. Update now and check Users for administrator accounts you did not create.
```

## Aviso en el escritorio después de actualizar

Quien actualiza no suele leer el registro de cambios. Si el fallo se estaba aprovechando, merece la pena mostrar un aviso a los administradores con el enlace a la página del aviso. En `snippets/aviso-escritorio.php` tienes un ejemplo que se puede descartar, solo lo ven quienes pueden actualizar plugins y aparece únicamente en el escritorio y en la pantalla de plugins.

## Divulgación pública

Desde el 11 de diciembre de 2027, una vez publicada la actualización hay que dar a conocer públicamente las vulnerabilidades corregidas: descripción, productos afectados, impacto, gravedad e información para corregirlas (anexo I, parte II, punto 4). La página de aviso y el registro de cambios ya cubren casi todo. Para la versión legible por máquina tienes la plantilla CSAF en `csaf/`.
