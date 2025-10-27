<?php
/**
 * Log Parser - Analizador de Logs Apache/Nginx
 * 
 * Funcionalidades:
 * - Parsea logs de Apache y Nginx
 * - Genera estadísticas de tráfico
 * - Análisis de errores
 * - Generación de reportes en HTML
 * 
 * Autor: Hugo Moreno
 * Web: https://hugomoreno.pro
 * GitHub: @huugoomooreenoo
 * Fecha: 2024
 */

// ========================================
// CONFIGURACIÓN
// ========================================

$config = [
    // Archivo de log a analizar
    'log_file' => 'access.log',
    
    // Formato de log
    'log_format' => 'apache', // 'apache' o 'nginx'
    
    // Patrones de regex para parsear
    'patterns' => [
        'apache' => '/^(\S+) (\S+) (\S+) \[([\w:\/]+\s[+\-]\d{4})\] "(\S+) (\S+) (.+)" (\d{3}) ([\d\-]+) "([^"]*)" "([^"]*)"/',
        'nginx' => '/^(\S+) - (\S+) \[([\w:\/]+\s[+\-]\d{4})\] "(\S+) (\S+) (.+)" (\d{3}) ([\d\-]+) "([^"]*)" "([^"]*)" "([^"]*)"/',
    ],
    
    // Output
    'output_format' => 'html', // 'html', 'json', 'text'
    'output_file' => 'log-report.html',
    
    // Filtros
    'start_date' => null,
    'end_date' => null,
    'ip_filter' => null,
    'status_filter' => null,
];

// ========================================
// CLASES
// ========================================

class LogParser {
    private $config;
    private $stats;
    
    public function __construct($config) {
        $this->config = $config;
        $this->stats = [
            'total_requests' => 0,
            'unique_ips' => [],
            'top_ips' => [],
            'status_codes' => [],
            'methods' => [],
            'top_pages' => [],
            'user_agents' => [],
            'referers' => [],
            'errors' => [],
            'bandwidth' => 0,
            'time_range' => ['start' => null, 'end' => null],
        ];
    }
    
    /**
     * Parsear archivo de log
     */
    public function parse() {
        if (!file_exists($this->config['log_file'])) {
            throw new Exception("Archivo de log no encontrado: {$this->config['log_file']}");
        }
        
        $pattern = $this->config['patterns'][$this->config['log_format']];
        $handle = fopen($this->config['log_file'], 'r');
        
        if (!$handle) {
            throw new Exception("No se pudo abrir el archivo de log");
        }
        
        $line_number = 0;
        
        while (($line = fgets($handle)) !== false) {
            $line_number++;
            $entry = $this->parseLine($line, $pattern, $line_number);
            
            if ($entry) {
                $this->processEntry($entry);
            }
        }
        
        fclose($handle);
        $this->finalizeStats();
        
        return $this->stats;
    }
    
    /**
     * Parsear una línea de log
     */
    private function parseLine($line, $pattern, $line_number) {
        if (preg_match($pattern, $line, $matches)) {
            $entry = [
                'ip' => isset($matches[1]) ? $matches[1] : '',
                'method' => isset($matches[5]) ? $matches[5] : '',
                'path' => isset($matches[6]) ? $matches[6] : '',
                'protocol' => isset($matches[7]) ? $matches[7] : '',
                'status' => isset($matches[8]) ? $matches[8] : '',
                'size' => isset($matches[9]) ? (int)$matches[9] : 0,
                'referer' => isset($matches[10]) ? $matches[10] : '',
                'user_agent' => isset($matches[11]) ? $matches[11] : '',
                'timestamp' => isset($matches[4]) ? strtotime($matches[4]) : null,
                'line' => $line_number,
            ];
            
            return $entry;
        }
        
        return null;
    }
    
    /**
     * Procesar entrada de log
     */
    private function processEntry($entry) {
        // Filtros
        if ($this->shouldSkipEntry($entry)) {
            return;
        }
        
        // Estadísticas generales
        $this->stats['total_requests']++;
        
        // IPs únicos
        if (!in_array($entry['ip'], $this->stats['unique_ips'])) {
            $this->stats['unique_ips'][] = $entry['ip'];
        }
        
        // Top IPs
        if (!isset($this->stats['top_ips'][$entry['ip']])) {
            $this->stats['top_ips'][$entry['ip']] = 0;
        }
        $this->stats['top_ips'][$entry['ip']]++;
        
        // Status codes
        if (!isset($this->stats['status_codes'][$entry['status']])) {
            $this->stats['status_codes'][$entry['status']] = 0;
        }
        $this->stats['status_codes'][$entry['status']]++;
        
        // Métodos HTTP
        if (!isset($this->stats['methods'][$entry['method']])) {
            $this->stats['methods'][$entry['method']] = 0;
        }
        $this->stats['methods'][$entry['method']]++;
        
        // Top páginas
        if (!isset($this->stats['top_pages'][$entry['path']])) {
            $this->stats['top_pages'][$entry['path']] = 0;
        }
        $this->stats['top_pages'][$entry['path']]++;
        
        // User agents
        if (!isset($this->stats['user_agents'][$entry['user_agent']])) {
            $this->stats['user_agents'][$entry['user_agent']] = 0;
        }
        $this->stats['user_agents'][$entry['user_agent']]++;
        
        // Referers
        if ($entry['referer'] && $entry['referer'] !== '-') {
            if (!isset($this->stats['referers'][$entry['referer']])) {
                $this->stats['referers'][$entry['referer']] = 0;
            }
            $this->stats['referers'][$entry['referer']]++;
        }
        
        // Errores (4xx, 5xx)
        if ($entry['status'] >= 400) {
            $this->stats['errors'][] = $entry;
        }
        
        // Bandwidth
        $this->stats['bandwidth'] += $entry['size'];
        
        // Time range
        if ($entry['timestamp']) {
            if (!$this->stats['time_range']['start'] || $entry['timestamp'] < $this->stats['time_range']['start']) {
                $this->stats['time_range']['start'] = $entry['timestamp'];
            }
            if (!$this->stats['time_range']['end'] || $entry['timestamp'] > $this->stats['time_range']['end']) {
                $this->stats['time_range']['end'] = $entry['timestamp'];
            }
        }
    }
    
    /**
     * Verificar si se debe omitir la entrada
     */
    private function shouldSkipEntry($entry) {
        // Filtro de IP
        if ($this->config['ip_filter'] && $entry['ip'] !== $this->config['ip_filter']) {
            return true;
        }
        
        // Filtro de status
        if ($this->config['status_filter'] && $entry['status'] !== $this->config['status_filter']) {
            return true;
        }
        
        // Filtro de fecha
        if ($entry['timestamp']) {
            if ($this->config['start_date'] && $entry['timestamp'] < strtotime($this->config['start_date'])) {
                return true;
            }
            if ($this->config['end_date'] && $entry['timestamp'] > strtotime($this->config['end_date'])) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Finalizar estadísticas
     */
    private function finalizeStats() {
        // Ordenar arrays
        arsort($this->stats['top_ips']);
        arsort($this->stats['status_codes']);
        arsort($this->stats['methods']);
        arsort($this->stats['top_pages']);
        arsort($this->stats['user_agents']);
        arsort($this->stats['referers']);
        
        // Limitar tops a 10
        $this->stats['top_ips'] = array_slice($this->stats['top_ips'], 0, 10, true);
        $this->stats['top_pages'] = array_slice($this->stats['top_pages'], 0, 10, true);
        $this->stats['user_agents'] = array_slice($this->stats['user_agents'], 0, 10, true);
        $this->stats['referers'] = array_slice($this->stats['referers'], 0, 10, true);
    }
    
    /**
     * Generar reporte
     */
    public function generateReport($stats) {
        switch ($this->config['output_format']) {
            case 'html':
                return $this->generateHTMLReport($stats);
            case 'json':
                return json_encode($stats, JSON_PRETTY_PRINT);
            case 'text':
                return $this->generateTextReport($stats);
            default:
                return $this->generateHTMLReport($stats);
        }
    }
    
    /**
     * Generar reporte HTML
     */
    private function generateHTMLReport($stats) {
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Análisis de Logs - Hugo Moreno Pro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { margin-bottom: 10px; }
        .header p { opacity: 0.9; }
        .content { padding: 30px; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-card h3 { font-size: 14px; opacity: 0.9; margin-bottom: 10px; }
        .stat-card .value { font-size: 32px; font-weight: bold; }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #667eea;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #667eea;
            color: white;
        }
        tr:hover { background: #f5f5f5; }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: black; }
        .badge-danger { background: #dc3545; color: white; }
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Análisis de Logs</h1>
            <p>Hugo Moreno Pro - Log Parser</p>
        </div>
        
        <div class="content">
            <!-- Estadísticas Generales -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total de Requests</h3>
                    <div class="value"><?= number_format($stats['total_requests']) ?></div>
                </div>
                <div class="stat-card">
                    <h3>IPs Únicas</h3>
                    <div class="value"><?= number_format(count($stats['unique_ips'])) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Errores</h3>
                    <div class="value"><?= number_format(count($stats['errors'])) ?></div>
                </div>
                <div class="stat-card">
                    <h3>Bandwidth</h3>
                    <div class="value"><?= formatBytes($stats['bandwidth']) ?></div>
                </div>
            </div>
            
            <!-- Top IPs -->
            <div class="section">
                <h2>🔝 Top 10 IPs</h2>
                <table>
                    <thead>
                        <tr>
                            <th>IP</th>
                            <th>Requests</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['top_ips'] as $ip => $count): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ip) ?></code></td>
                            <td><?= number_format($count) ?></td>
                            <td><?= number_format(($count / $stats['total_requests']) * 100, 2) ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Status Codes -->
            <div class="section">
                <h2>📈 Status Codes</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Cantidad</th>
                            <th>%</th>
                            <th>Tipo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['status_codes'] as $status => $count): ?>
                        <tr>
                            <td><code><?= $status ?></code></td>
                            <td><?= number_format($count) ?></td>
                            <td><?= number_format(($count / $stats['total_requests']) * 100, 2) ?>%</td>
                            <td>
                                <?php if ($status < 300): ?>
                                    <span class="badge badge-success">OK</span>
                                <?php elseif ($status < 400): ?>
                                    <span class="badge badge-warning">Redirect</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Error</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Top Páginas -->
            <div class="section">
                <h2>🔗 Top 10 Páginas</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Página</th>
                            <th>Visitas</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['top_pages'] as $page => $count): ?>
                        <tr>
                            <td><code><?= htmlspecialchars(substr($page, 0, 80)) ?></code></td>
                            <td><?= number_format($count) ?></td>
                            <td><?= number_format(($count / $stats['total_requests']) * 100, 2) ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Métodos HTTP -->
            <div class="section">
                <h2>⚙️ Métodos HTTP</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Método</th>
                            <th>Cantidad</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['methods'] as $method => $count): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($method) ?></code></td>
                            <td><?= number_format($count) ?></td>
                            <td><?= number_format(($count / $stats['total_requests']) * 100, 2) ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- User Agents -->
            <?php if (!empty($stats['user_agents'])): ?>
            <div class="section">
                <h2>🌐 Top 10 User Agents</h2>
                <table>
                    <thead>
                        <tr>
                            <th>User Agent</th>
                            <th>Requests</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['user_agents'] as $ua => $count): ?>
                        <tr>
                            <td><code><?= htmlspecialchars(substr($ua, 0, 100)) ?></code></td>
                            <td><?= number_format($count) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p>Generado por Hugo Moreno Pro | <a href="https://hugomoreno.pro">hugomoreno.pro</a> | GitHub: <a href="https://github.com/huugoomooreenoo">@huugoomooreenoo</a></p>
        </div>
    </div>
</body>
</html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generar reporte de texto
     */
    private function generateTextReport($stats) {
        $output = "=== ANÁLISIS DE LOGS ===\n\n";
        $output .= "Total de Requests: " . number_format($stats['total_requests']) . "\n";
        $output .= "IPs Únicas: " . count($stats['unique_ips']) . "\n";
        $output .= "Errores: " . count($stats['errors']) . "\n";
        $output .= "Bandwidth: " . formatBytes($stats['bandwidth']) . "\n\n";
        
        $output .= "=== TOP 10 IPs ===\n";
        foreach ($stats['top_ips'] as $ip => $count) {
            $output .= "$ip: " . number_format($count) . " requests\n";
        }
        
        $output .= "\n=== STATUS CODES ===\n";
        foreach ($stats['status_codes'] as $status => $count) {
            $output .= "$status: " . number_format($count) . "\n";
        }
        
        return $output;
    }
}

// ========================================
// FUNCIONES AUXILIARES
// ========================================

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    return round($bytes, $precision) . ' ' . $units[$i];
}

// ========================================
// EJECUCIÓN
// ========================================

try {
    $parser = new LogParser($config);
    $stats = $parser->parse();
    $report = $parser->generateReport($stats);
    
    // Guardar reporte
    file_put_contents($config['output_file'], $report);
    
    echo "✓ Análisis completado\n";
    echo "✓ Reporte guardado en: {$config['output_file']}\n";
    echo "\nEstadísticas:\n";
    echo "- Total requests: " . number_format($stats['total_requests']) . "\n";
    echo "- IPs únicas: " . count($stats['unique_ips']) . "\n";
    echo "- Errores: " . count($stats['errors']) . "\n";
    echo "- Bandwidth: " . formatBytes($stats['bandwidth']) . "\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
