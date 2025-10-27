# 📊 Log Parser - Analizador de Logs Apache/Nginx

Utilidad en PHP para parsear logs de servidores web y generar estadísticas detalladas de tráfico y errores.

## 🚀 Características

- ✅ Soporte para logs de Apache y Nginx
- 📈 Estadísticas de tráfico detalladas
- 🔍 Análisis de errores (4xx, 5xx)
- 🎨 Reportes visuales en HTML
- 📊 Top 10 de IPs, páginas, user agents
- 💾 Exportación en HTML, JSON o texto plano
- 🔎 Filtros por IP, status code y fechas
- 📱 Diseño responsive y moderno

## 📋 Requisitos

- PHP 7.0 o superior
- Extensión `preg_match` de PHP (incluida por defecto)
- Archivos de log en formato estándar de Apache/Nginx

## 📦 Instalación

1. Descarga el archivo `log-parser.php`
2. Configura el archivo de log a analizar:

```php
$config = [
    'log_file' => 'access.log',     // Ruta al archivo de log
    'log_format' => 'apache',        // 'apache' o 'nginx'
    'output_format' => 'html',       // 'html', 'json' o 'text'
    'output_file' => 'log-report.html',
];
```

## 🎯 Uso

### Ejecución Básica

```bash
php log-parser.php
```

### Configuración de Logs

**Apache (Common Log Format):**
```
192.168.1.1 - - [25/Dec/2023:10:00:01 +0000] "GET /page.html HTTP/1.1" 200 1024
```

**Nginx (Default Format):**
```
192.168.1.1 - - [25/Dec/2023:10:00:01 +0000] "GET /page.html HTTP/1.1" 200 1024 "-" "Mozilla/5.0"
```

### Filtros

```php
$config = [
    // Filtrar por rango de fechas
    'start_date' => '2024-01-01',
    'end_date' => '2024-01-31',
    
    // Filtrar por IP específica
    'ip_filter' => '192.168.1.1',
    
    // Filtrar por status code
    'status_filter' => '404',
];
```

## 📊 Estadísticas Generadas

### Datos Generales
- Total de requests
- IPs únicas
- Errores totales
- Ancho de banda consumido

### Top Rankings
- Top 10 IPs más activas
- Top 10 páginas más visitadas
- Top 10 User Agents
- Métodos HTTP utilizados

### Análisis de Errores
- Status codes con clasificación
- Detalles de requests con errores
- Distribución de errores por tipo

### Información Adicional
- Referers más comunes
- Rango de fechas del log
- Distribución por protocolo

## 🎨 Formatos de Salida

### HTML
Reporte visual con diseño moderno, tablas interactivas y estadísticas destacadas.

```bash
php log-parser.php
# Genera: log-report.html
```

### JSON
Datos estructurados para integración con otras herramientas.

```php
'output_format' => 'json',
'output_file' => 'log-report.json',
```

### Texto Plano
Reporte simple para terminal o archivos de texto.

```php
'output_format' => 'text',
'output_file' => 'log-report.txt',
```

## 🔧 Ejemplos de Uso

### Análisis de Todo el Log

```bash
php log-parser.php
```

### Análisis por Período

```php
$config = [
    'log_file' => 'access.log',
    'log_format' => 'apache',
    'start_date' => '2024-01-01',
    'end_date' => '2024-01-31',
    'output_format' => 'html',
];
```

### Análisis Solo Errores

```php
$config = [
    'log_file' => 'access.log',
    'status_filter' => '404',  // Solo errores 404
    'output_format' => 'text',
];
```

### Análisis de IP Específica

```php
$config = [
    'log_file' => 'access.log',
    'ip_filter' => '192.168.1.100',
    'output_format' => 'html',
];
```

## 📈 Ejemplo de Reporte

El reporte HTML incluye:

```
┌─────────────────────────────────────┐
│   📊 Análisis de Logs              │
│   Hugo Moreno Pro - Log Parser     │
├─────────────────────────────────────┤
│                                     │
│  ┌──────────┬──────────┬──────────┐│
│  │Requests  │IPs       │Errores   ││
│  │  1,234   │   45     │   12     ││
│  └──────────┴──────────┴──────────┘│
│                                     │
│  🔝 Top 10 IPs                     │
│  ┌──────────────────────────────┐  │
│  │ 192.168.1.1    │    456 23%  │  │
│  │ 192.168.1.2    │    234 11%  │  │
│  └──────────────────────────────┘  │
│                                     │
│  📈 Status Codes                   │
│  ┌──────────────────────────────┐  │
│  │ 200   │  1,100  │ 89.1%   OK │  │
│  │ 404   │     10  │  0.8% Error│  │
│  └──────────────────────────────┘  │
└─────────────────────────────────────┘
```

## 🛡️ Seguridad

- ✅ Escapado de datos HTML (`htmlspecialchars`)
- ✅ Validación de patrones de regex
- ✅ Manejo seguro de archivos grandes
- ✅ Filtrado de entrada

## 🐛 Solución de Problemas

### Error: "Archivo de log no encontrado"

Verifica la ruta del archivo:

```bash
ls -lh access.log
```

### Error: "No coincide el patrón"

Verifica el formato de log. Puede ser necesario ajustar los patrones regex.

### Log muy grande (memoria)

Para logs muy grandes, procesa por partes o aumenta la memoria:

```bash
php -d memory_limit=512M log-parser.php
```

## 🔄 Automatización

### Análisis Diario con Cron

```bash
# Análisis diario a las 3 AM
0 3 * * * /usr/bin/php /ruta/log-parser.php
```

### Análisis de Múltiples Archivos

```bash
#!/bin/bash
for log in logs/*.log; do
    php log-parser.php --file="$log" --output="report-$(basename $log).html"
done
```

## 📚 Formatos de Log Soportados

### Apache Common Log Format

```
IP - - [timestamp] "method path protocol" status size "referer" "user-agent"
```

### Apache Combined Log Format

```
IP - - [timestamp] "method path protocol" status size "referer" "user-agent"
```

### Nginx Default Format

```
IP - - [timestamp] "method path protocol" status size "referer" "user-agent" "forwarded"
```

## 🎯 Casos de Uso

- 📊 Análisis de tráfico web
- 🐛 Detección de errores 404/500
- 🔍 Investigación de bots y crawlers
- 📈 Identificación de páginas más populares
- 🚨 Monitoreo de intentos de acceso sospechosos
- 📉 Optimización de ancho de banda

## 🤝 Contribuciones

¡Las contribuciones son bienvenidas!

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver el archivo `LICENSE` para más detalles.

## 👤 Autor

**Hugo Moreno**

- 🌐 Web: [hugomoreno.pro](https://hugomoreno.pro)
- 💻 GitHub: [@huugoomooreenoo](https://github.com/huugoomooreenoo)

## ⭐ Agradecimientos

- Gracias a todos los que contribuyen y reportan issues
- Inspirado en las mejores prácticas de análisis de logs

## 📞 Soporte

Si tienes preguntas o necesitas ayuda:
- Abre un issue en GitHub
- Contacta al autor

---

⭐ Si este proyecto te resultó útil, ¡dale una estrella en GitHub!
