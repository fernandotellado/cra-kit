# Aviso a usuarios: vulnerabilidad que se está aprovechando y todavía sin corrección

**Cuándo usarla:** tienes pruebas de que alguien está aprovechando un fallo de tu plugin o tema y todavía no hay versión corregida.

El artículo 14, apartado 8, del Reglamento de Ciberresiliencia obliga a informar a los usuarios afectados (y, si procede, a todos) y a decirles qué pueden hacer para reducir el impacto. No dice que haya que esperar al parche, y es justo ahora cuando más les sirve saberlo.

## Antes de enviarlo

- Rellena todo lo que va entre corchetes. Si no sabes algo, quita la frase en lugar de adivinarlo.
- No expliques cómo se explota el fallo (ruta, parámetro, código de prueba). Basta con el tipo de fallo y quién puede aprovecharlo.
- No prometas lo que no sabes. Nada de «tus datos están a salvo» o «no hay riesgo» mientras sigues investigando.
- Pon fecha y hora a cada versión del aviso, porque lo vas a actualizar.
- Si tu marca trata de usted, cambia el tratamiento.

## Correo a clientes y página de aviso

**Asunto:** Aviso de seguridad urgente sobre [PRODUCTO]: qué hacer ahora

Hola:

Te escribimos porque usas [PRODUCTO], y las versiones de la [VERSIÓN INICIAL] a la [ÚLTIMA VERSIÓN AFECTADA] tienen un fallo de seguridad que ya se está aprovechando en webs reales.

**Qué pasa.** [Una o dos frases sin detalles de explotación. Ejemplo: un usuario con cuenta de colaborador puede guardar código que se ejecuta cuando un administrador abre el editor de formularios.]

**A quién afecta.** A las webs con [PRODUCTO] en esas versiones [y la condición que haga falta, por ejemplo: con el registro de usuarios abierto]. [Si alguna configuración no está afectada, dilo aquí.]

**Qué te recomendamos hacer ahora**, mientras terminamos la versión corregida:

1. [Medida principal: desactivar el plugin, desactivar la función X en Ajustes > …, o bloquear la ruta … en el cortafuegos.]
2. [Medida complementaria: quitar el rol X a las cuentas que no conozcas, cerrar el registro de usuarios…]
3. Revisa [lo que deja el ataque: administradores que no has creado tú, archivos nuevos en …, cambios en …].

**Qué estamos haciendo.** Estamos preparando la corrección y contamos con publicarla [fecha, o «en las próximas horas», o, si no lo sabes, «lo antes posible»]. Te avisaremos en cuanto esté disponible. [Opcional: Hemos comunicado el problema a las autoridades competentes a través de la plataforma de notificación de la Unión Europea.]

**Cómo saber si te ha afectado.** [Indicadores concretos: nombres de archivo, usuarios, entradas del registro, direcciones IP.] Si encuentras algo, [qué hacer: escríbenos a …, restaura una copia anterior a …].

Iremos actualizando este aviso en [URL DE LA PÁGINA DE AVISOS]. Para cualquier duda, responde a este correo o escribe a [CORREO DE SEGURIDAD].

[FIRMA]
[Fecha y hora de esta versión del aviso, con zona horaria]

## Aviso corto

Para el foro de soporte, las redes sociales o un aviso en tu web. Que no pase de 300 caracteres:

> Aviso de seguridad: las versiones [X] a [Y] de [PRODUCTO] tienen un fallo que se está aprovechando. Mientras publicamos la corrección, [medida principal]. Detalles y novedades: [URL]

## Canales

- **Clientes de pago:** el correo, a todas las licencias, también las caducadas. Quien ya no paga puede seguir teniendo el plugin instalado.
- **Foro de soporte de WordPress.org:** abre un tema con el aviso corto y el enlace. Si eres autor o tienes rol de soporte del plugin, fíjalo arriba.
- **Equipo de plugins de WordPress.org:** si el plugin está en el directorio, escríbeles a plugins@wordpress.org. Ten en cuenta que pueden cerrarlo de forma temporal hasta que publiques la corrección.
- **Tu web:** una página de avisos de seguridad con fecha, que sea la que enlazan todos los demás canales.

Sin una versión nueva no puedes mostrar nada en el escritorio de quien ya tiene el plugin instalado. Para eso está la plantilla 02.
