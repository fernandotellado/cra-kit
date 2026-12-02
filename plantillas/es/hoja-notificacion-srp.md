# Hoja para preparar la notificación en la plataforma de ENISA

Rellena esto antes de entrar en la plataforma única de notificación (SRP). Con 24 horas de margen no es el momento de descubrir que un campo admite 255 caracteres o que la fecha va en UTC.

Los campos, sus límites y cuándo son obligatorios salen del [glosario de la SRP de ENISA](https://www.enisa.europa.eu/topics/product-security/single-reporting-platform-srp/cra-srp-glossary2) (versión 1.3, 10 de septiembre de 2026). ENISA actualiza la plataforma (la 1.2.1 es del 20 de octubre de 2026), así que compruébalo en el formulario real.

El formulario está en inglés. Escribe los textos en inglés si puedes: la notificación llega a ENISA y puede reenviarse a los CSIRT de otros países.

## Acceso (hazlo antes de necesitarlo)

- Portal: https://portal.cra-srp.enisa.europa.eu/
- Te das de alta como representante autorizado (AR) de tu empresa, con una cuenta de EU Login y verificación en dos pasos. Las opciones de EU Login que funcionan sin complicarse: una llave de acceso del sistema (passkey), una llave de seguridad o la aplicación EU Login en el móvil.
- Eliges el CSIRT designado como coordinador del país donde tiene su establecimiento principal tu empresa y aceptas las condiciones.
- El CSIRT valida tu alta en paralelo. No hace falta esperar a la validación para notificar.
- Si quieres que otra persona pueda notificar (alguien de guardia), el representante principal tiene que estar verificado para invitarla. La invitación caduca a los 7 días.
- Soporte de la plataforma: cra-srp-helpdesk@enisa.europa.eu

Anota aquí lo tuyo:

| Dato | Valor |
|---|---|
| Representante principal (AR) | |
| Representantes secundarios | |
| CSIRT coordinador elegido | |
| Estado de la validación | |
| Dónde se guarda el acceso de emergencia | |

## Calcula los plazos

En Herramientas > CRA Kit, con el plugin del kit, o a mano, en UTC:

| Hito | Fecha y hora UTC |
|---|---|
| Conocimiento de la explotación (o del incidente) | |
| Alerta temprana (conocimiento + 24 h) | |
| Notificación (conocimiento + 72 h) | |
| Corrección o mitigación disponible (solo vulnerabilidades) | |
| Informe final (vulnerabilidad: corrección + 14 días; incidente: notificación de 72 h + 1 mes) | |

## Campos comunes

| N.º | Campo | Límite | 24 h | 72 h | Final | Qué poner en un plugin o tema |
|---|---|---|---|---|---|---|
| 1 | Notification type | Vulnerability / Incident | Obligatorio | - | - | Vulnerability si es un fallo del código que se está aprovechando. Incident si te han comprometido la cuenta de publicación, el servidor de actualizaciones, etc. |
| 2 | Title | 255 | Obligatorio | - | - | `Actively exploited stored XSS in Example Forms form builder` |
| 3 | Summary | 4000 | Obligatorio | - | - | Qué pasa, desde cuándo lo sabes y qué pruebas de explotación tienes. Sin código de explotación. |
| 4 | Manufacturer name | automático | - | - | - | Lo rellena la plataforma. |
| 5 | Member States where product available | lista | Obligatorio | - | - | Los países donde sabes que se usa. Un plugin del directorio de WordPress.org se descarga en toda la UE: marca todos si no puedes acotar. |
| 6 | Product Name | 255 | Obligatorio | - | - | El nombre comercial del plugin o tema. |
| 7 | Product Version | 255 | Obligatorio | - | - | Rango afectado: `2.0.0 - 2.4.0` |
| 7a | Additional Information | 255 | Opcional | - | - | Slug de WordPress.org o URL del producto. |
| 8 | Product Type | Default / Important / Critical | Opcional | - | - | Casi todos los plugins y temas son Default. Mira el anexo III si tu producto es un gestor de contraseñas, un cortafuegos o un antimalware. |
| 9 | Product class | lista | Opcional | - | - | Solo para Important o Critical. |
| 10 | Product category | lista | Opcional | - | - | Solo para Important o Critical. |
| 11 | End of support indicator | Sí / No | Opcional | - | - | Si la versión afectada está fuera de soporte. |
| 12 | Component name | 255 | Opcional | - | - | Si el fallo está en una biblioteca de terceros: `dompurify 3.2.6` |
| 13 | Mitigating measure expected shortly | Sí / No | Opcional | - | - | |
| 14 | User action able to reduce impact | 4000 | Opcional | - | - | Lo mismo que dices a los usuarios en el aviso: desactivar, bloquear, revisar. |
| 15 | Considered sensitivity of information | 255 | Opcional | Opcional | - | Si pides que no se difunda todavía, explica por qué en una frase. |
| 16 | Corrective or mitigating measures taken | 2000 | Opcional | Opcional | **Obligatorio** | Versión publicada, fecha, otras medidas. |
| 17 | Corrective measures users can take | 4000 | Opcional | Opcional | **Obligatorio** | `Update to 2.4.1. Check for unknown administrator accounts…` |
| 18 | Attack vector | 255 | - | Opcional | - | `Network, authenticated (contributor role)` |

## Si es una vulnerabilidad (AEV)

| N.º | Campo | Límite | 24 h | 72 h | Final | Qué poner |
|---|---|---|---|---|---|---|
| v19 | CVE ID | 255 | Opcional | - | - | Si ya lo tiene. Wordfence, Patchstack y WPScan son CNA y pueden asignarlo. |
| v20 | EUVD ID | 255 | Opcional | - | - | Identificador de la base de datos europea de vulnerabilidades, si existe. |
| v21 | General information | 4000 | Opcional | **Obligatorio** | - | Naturaleza general del fallo y de la explotación. |
| v22 | Date corrective measure available | fecha y hora | Opcional | Opcional | **Obligatorio** | Fecha de publicación de la versión corregida, en UTC. |
| v23 | Details of security update or corrective measure | 2000 | Opcional | Opcional | **Obligatorio** | Qué cambia la versión corregida. |
| v24 | Severity description | 4000 | Opcional | Opcional | **Obligatorio** | Vector y puntuación CVSS y una frase que lo explique. |
| v25 | Impact description | 4000 | Opcional | Opcional | **Obligatorio** | Qué consigue el atacante y cuántas webs pueden estar afectadas. |
| v26 | Date and time aware of AEV | fecha y hora | **Obligatorio** | - | - | Cuándo tuviste pruebas fiables de explotación, en UTC. Es lo que pone en marcha los plazos. |
| v26a | Date and time AEV occurred (UTC) | fecha y hora | Opcional | automático | - | La primera explotación conocida, si es anterior. |
| v27 | Malicious actor | 100 | Opcional | Opcional | Obligatorio si lo sabes | |
| v28 a v30 | Circunstancias excepcionales (PEC) | lista y 800 | - | Opcional | - | Solo si pides retrasar la difusión por motivos de seguridad. |

## Si es un incidente grave (SI)

| N.º | Campo | Límite | 24 h | 72 h | Final | Qué poner |
|---|---|---|---|---|---|---|
| i31 | Suspected unlawful or malicious act | 255 | **Obligatorio** | automático | - | Si sospechas que hay un acto ilícito o malintencionado detrás. |
| i32 | General information on incident nature | 4000 | Opcional | **Obligatorio** | - | |
| i33 | Applied and ongoing mitigation measures | 4000 | Opcional | Opcional | **Obligatorio** | |
| i34 | Severity description | 4000 | Opcional | Opcional | **Obligatorio** | |
| i35 | Impact description | 4000 | Opcional | Opcional | **Obligatorio** | |
| i36 | Threat type or root cause | 255 | Opcional | Opcional | **Obligatorio** | |
| i37 | Date and time aware of incident (UTC) | fecha y hora | **Obligatorio** | - | - | |
| i38 | Date and time incident occurred (UTC) | fecha y hora | Opcional | Opcional | - | |
| i39 | Initial assessment | 4000 | Opcional | **Obligatorio** | - | |

## Borrador de la alerta temprana

Con esto basta a las 24 horas. No esperes a tener la corrección.

```
Notification type: Vulnerability
Title:
Summary:
Member States:
Product name:
Product version:
Date and time aware (UTC):
Component name (if third-party):
User action able to reduce impact:
Mitigating measure expected shortly: Yes / No
```
