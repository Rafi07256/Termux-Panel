<?php
// Server Stats Calculation
$php_version = phpversion();
$server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'Apache Server';
$os = php_uname('s') . ' ' . php_uname('r');
$document_root = $_SERVER['DOCUMENT_ROOT'];

// Disk Space (Root Directory)
$total_space = @disk_total_space("/");
$free_space = @disk_free_space("/");
if ($total_space && $free_space) {
    $used_space = $total_space - $free_space;
    $disk_percentage = round(($used_space / $total_space) * 100);
    function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        for ($i = 0; $bytes > 1024; $i++) $bytes /= 1024;
        return round($bytes, 2) . ' ' . $units[$i];
    }
    $disk_info = formatBytes($used_space) . ' / ' . formatBytes($total_space);
} else {
    $disk_percentage = 0;
    $disk_info = "Unknown";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ultimate cPanel - Termux</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-dark: #0f172a;
            --card-bg: #1e293b;
            --primary: #3b82f6;
            --secondary: #8b5cf6;
            --accent: #10b981;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: var(--bg-dark); color: var(--text-main); display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 260px; background-color: var(--card-bg); border-right: 1px solid var(--border); padding: 20px 0; display: flex; flex-direction: column; }
        .sidebar-brand { font-size: 1.5rem; font-weight: 700; text-align: center; color: var(--text-main); margin-bottom: 30px; letter-spacing: 1px; }
        .sidebar-brand span { color: var(--primary); }
        .nav-item { padding: 15px 25px; color: var(--text-muted); text-decoration: none; display: flex; align-items: center; gap: 15px; transition: 0.3s; border-left: 3px solid transparent; }
        .nav-item:hover, .nav-item.active { background: rgba(59, 130, 246, 0.1); color: var(--primary); border-left-color: var(--primary); }
        .nav-item i { font-size: 1.2rem; width: 20px; text-align: center; }
        
        /* Main Content */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; background: var(--card-bg); padding: 20px 30px; border-radius: 15px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .top-header h1 { font-size: 1.8rem; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 10px; background: rgba(59, 130, 246, 0.2); padding: 8px 15px; border-radius: 30px; color: var(--primary); font-weight: 500; }
        
        /* Grid Cards */
        .tools-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .tool-card { background: var(--card-bg); border: 1px solid var(--border); padding: 30px; border-radius: 15px; text-decoration: none; color: var(--text-main); transition: all 0.3s ease; display: flex; flex-direction: column; position: relative; overflow: hidden; }
        .tool-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, var(--primary), var(--secondary)); opacity: 0; transition: 0.3s; }
        .tool-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3); border-color: #475569; }
        .tool-card:hover::before { opacity: 1; }
        .icon-box { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin-bottom: 20px; }
        .bg-blue { background: rgba(59, 130, 246, 0.1); color: var(--primary); }
        .bg-purple { background: rgba(139, 92, 246, 0.1); color: var(--secondary); }
        .bg-green { background: rgba(16, 185, 129, 0.1); color: var(--accent); }
        .tool-card h3 { font-size: 1.3rem; margin-bottom: 10px; }
        .tool-card p { color: var(--text-muted); font-size: 0.9rem; line-height: 1.6; flex-grow: 1; }
        .btn-open { margin-top: 20px; padding: 10px; text-align: center; background: #2dd4bf; color: #0f172a; font-weight: 600; border-radius: 8px; font-size: 0.9rem; transition: 0.2s; }
        .btn-open:hover { background: #14b8a6; }

        /* Server Info Section */
        .info-section { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .panel { background: var(--card-bg); padding: 25px; border-radius: 15px; border: 1px solid var(--border); }
        .panel-title { font-size: 1.2rem; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table th, .info-table td { padding: 12px 0; border-bottom: 1px solid rgba(51, 65, 85, 0.5); text-align: left; }
        .info-table th { color: var(--text-muted); font-weight: 500; width: 40%; }
        .info-table tr:last-child th, .info-table tr:last-child td { border: none; }
        
        /* Progress Bar */
        .progress-box { margin-bottom: 20px; }
        .progress-label { display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-muted); }
        .progress-bg { background: #334155; height: 10px; border-radius: 10px; overflow: hidden; }
        .progress-bar { background: linear-gradient(90deg, var(--primary), var(--secondary)); height: 100%; border-radius: 10px; }
        .status-badge { background: rgba(16, 185, 129, 0.2); color: var(--accent); padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid var(--border); padding: 15px; flex-direction: row; justify-content: space-between; align-items: center; }
            .sidebar-brand { margin: 0; }
            .nav-item span { display: none; }
            .nav-item { padding: 10px; border: none; }
            .info-section { grid-template-columns: 1fr; }
            .main-content { padding: 15px; }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fa-solid fa-server"></i> My<span>Server</span>
        </div>
        <a href="#" class="nav-item active"><i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span></a>
        <a href="filemanager.php" class="nav-item" target="_blank"><i class="fa-regular fa-folder-open"></i> <span>File Manager</span></a>
        <a href="phpmyadmin/" class="nav-item" target="_blank"><i class="fa-solid fa-database"></i> <span>Databases</span></a>
        <a href="/" class="nav-item" target="_blank"><i class="fa-solid fa-globe"></i> <span>Live Website</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header">
            <div>
                <h1>Control Panel</h1>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Manage your Termux Web Server</p>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-user-shield"></i> Root Admin
            </div>
        </div>

        <!-- Tools Grid -->
        <div class="tools-grid">
            <a href="filemanager.php" class="tool-card" target="_blank">
                <div class="icon-box bg-blue"><i class="fa-solid fa-folder-tree"></i></div>
                <h3>File Manager</h3>
                <p>Advanced web-based file manager. Upload, extract, edit, and manage your website files.</p>
                <div class="btn-open">Manage Files <i class="fa-solid fa-arrow-right"></i></div>
            </a>
            
            <a href="phpmyadmin/" class="tool-card" target="_blank">
                <div class="icon-box bg-purple"><i class="fa-solid fa-server"></i></div>
                <h3>MySQL Databases</h3>
                <p>Full phpMyAdmin access. Create databases, manage tables, and execute SQL queries.</p>
                <div class="btn-open">Open Database <i class="fa-solid fa-arrow-right"></i></div>
            </a>
            
            <a href="index.php" class="tool-card" target="_blank">
                <div class="icon-box bg-green"><i class="fa-solid fa-laptop-code"></i></div>
                <h3>Live Preview</h3>
                <p>View the current status of your homepage. Check how your project looks live.</p>
                <div class="btn-open">Visit Website <i class="fa-solid fa-arrow-right"></i></div>
            </a>
        </div>

        <!-- Server Information -->
        <div class="info-section">
            <div class="panel">
                <div class="panel-title"><i class="fa-solid fa-circle-info text-primary"></i> System Information</div>
                <table class="info-table">
                    <tr><th>Operating System</th><td><i class="fa-brands fa-android" style="color: #a4c639;"></i> <?php echo $os; ?></td></tr>
                    <tr><th>Web Server</th><td><i class="fa-solid fa-network-wired" style="color: #94a3b8;"></i> <?php echo $server_software; ?></td></tr>
                    <tr><th>PHP Version</th><td><i class="fa-brands fa-php" style="color: #777bb4; font-size: 1.2rem;"></i> v<?php echo $php_version; ?></td></tr>
                    <tr><th>Document Root</th><td style="word-break: break-all; font-family: monospace; color: #38bdf8;"><?php echo $document_root; ?></td></tr>
                    <tr><th>Server Time</th><td><i class="fa-regular fa-clock"></i> <?php echo date('d M Y, h:i A'); ?></td></tr>
                </table>
            </div>

            <div class="panel">
                <div class="panel-title"><i class="fa-solid fa-chart-pie"></i> Resource Usage</div>
                
                <div class="progress-box">
                    <div class="progress-label">
                        <span><i class="fa-solid fa-hard-drive"></i> Storage (Internal)</span>
                        <span><?php echo $disk_percentage; ?>%</span>
                    </div>
                    <div class="progress-bg">
                        <div class="progress-bar" style="width: <?php echo $disk_percentage; ?>%;"></div>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 8px; text-align: right;">
                        <?php echo $disk_info; ?> Used
                    </div>
                </div>

                <div style="margin-top: 30px; display: flex; justify-content: space-between; align-items: center; padding-top: 20px; border-top: 1px solid var(--border);">
                    <span style="color: var(--text-muted);">Database Service</span>
                    <span class="status-badge"><i class="fa-solid fa-check-circle"></i> Online</span>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
