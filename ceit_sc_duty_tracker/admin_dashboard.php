<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

// Handle form submissions
$message = '';
$message_type = '';

// Handle export request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filter_committee = $_GET['filter_committee'] ?? '';
    $filter_date = $_GET['filter_date'] ?? '';
    $filter_month = $_GET['filter_month'] ?? '';
    export_duty_logs_csv($filter_committee, $filter_date, $filter_month);
}

// Get filter parameters
$filter_committee = $_GET['filter_committee'] ?? '';
$filter_date = $_GET['filter_date'] ?? '';
$filter_month = $_GET['filter_month'] ?? '';

// Get data
$duty_logs = get_all_duty_logs($filter_committee, $filter_date, $filter_month);
$officer_stats = get_officer_stats();
$committee_stats = get_committee_stats();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CEIT-SC Office Duty Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ceit-primary: #BF6013;
            --ceit-secondary: #F4A441;
            --ceit-accent: #F4A441;
            --ceit-dark: #1C1C1C;
            --ceit-light: #FFFFFF;
            --gradient-primary: linear-gradient(135deg, #BF6013 0%, #F4A441 100%);
            --gradient-secondary: linear-gradient(135deg, #1C1C1C 0%, #2E2E2E 100%);
            --gradient-success: linear-gradient(135deg, #BF6013 0%, #F4A441 100%);
            --gradient-warning: linear-gradient(135deg, #F4A441 0%, #BF6013 100%);
            --gradient-danger: linear-gradient(135deg, #1C1C1C 0%, #2E2E2E 100%);
            --gradient-info: linear-gradient(135deg, #1C1C1C 0%, #2E2E2E 100%);
            --shadow-soft: 0 4px 15px rgba(0,0,0,0.1);
            --shadow-medium: 0 6px 20px rgba(0,0,0,0.15);
            --shadow-strong: 0 8px 25px rgba(0,0,0,0.2);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1C1C1C 0%, #2E2E2E 50%, #BF6013 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .navbar {
            background: rgba(28, 28, 28, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: white !important;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .logo {
            width: 50px;
            height: 50px;
            margin-right: 15px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
        }
        
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: none;
            border-radius: 25px;
            box-shadow: var(--shadow-soft);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            position: relative;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-strong);
        }
        
        .card:hover::before {
            opacity: 1;
        }
        
        .card-header {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 1.5rem;
            border-radius: 25px 25px 0 0 !important;
            position: relative;
            overflow: hidden;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.6s ease;
            opacity: 0;
        }
        
        .card:hover .card-header::before {
            animation: shimmer 1.5s ease-in-out;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); opacity: 0; }
        }
        
        .stats-card {
            background: var(--gradient-secondary);
            color: white;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
            animation: countUp 1s ease-out;
        }
        
        @keyframes countUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-control, .form-select {
            border: 2px solid rgba(191, 96, 19, 0.1);
            border-radius: 15px;
            padding: 12px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--ceit-primary);
            box-shadow: 0 0 0 0.25rem rgba(191, 96, 19, 0.15);
            background: white;
            transform: translateY(-2px);
        }
        
        .btn {
            border: none;
            border-radius: 15px;
            padding: 12px 30px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 8px 25px rgba(191, 96, 19, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(191, 96, 19, 0.4);
            background: var(--gradient-primary);
        }
        
        .btn-success {
            background: var(--gradient-success);
            color: white;
            box-shadow: 0 8px 25px rgba(17, 153, 142, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(17, 153, 142, 0.4);
            background: var(--gradient-success);
        }
        
        .btn-warning {
            background: var(--gradient-warning);
            color: white;
            box-shadow: 0 8px 25px rgba(240, 147, 251, 0.3);
        }
        
        .btn-warning:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(240, 147, 251, 0.4);
            background: var(--gradient-warning);
        }
        
        .btn-danger {
            background: var(--gradient-danger);
            color: white;
            box-shadow: 0 8px 25px rgba(252, 70, 107, 0.3);
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(252, 70, 107, 0.4);
            background: var(--gradient-danger);
        }
        
        .btn-info {
            background: var(--gradient-info);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .btn-info:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
            background: var(--gradient-info);
        }
        
        .btn-light {
            background: rgba(255, 255, 255, 0.9);
            color: var(--ceit-dark);
            backdrop-filter: blur(10px);
        }
        
        .btn-light:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.85em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .status-badge:hover {
            transform: scale(1.05);
        }
        
        .status-ongoing {
            background: var(--gradient-success);
            color: white;
        }
        
        .status-onbreak {
            background: var(--gradient-warning);
            color: white;
        }
        
        .status-completed {
            background: var(--gradient-secondary);
            color: white;
        }
        
        .table {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            background: white;
        }
        
        .table thead th {
            background: var(--gradient-secondary);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1.2rem 1rem;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(90deg, rgba(191, 96, 19, 0.05), rgba(244, 164, 65, 0.05));
            transform: scale(1.01);
        }
        
        .table tbody td {
            padding: 1rem;
            border-color: rgba(0,0,0,0.05);
            vertical-align: middle;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 10px;
        }
        
        .nav-link:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .slide-in-left {
            animation: slideInLeft 0.6s ease-out;
        }
        
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .slide-in-right {
            animation: slideInRight 0.6s ease-out;
        }
        
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .filter-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .committee-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            background: var(--gradient-info);
            color: white;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .committee-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem;
            }
            
            .stats-number {
                font-size: 2rem;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid mt-4 mx-5">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="CEIT-SCLogo(White).png" alt="CEIT-SC Logo" class="logo">
                <span>CEIT-SC Admin Dashboard</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Main Dashboard
                </a>
                <a class="nav-link" href="admin_logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-5">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card stats-card fade-in">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-4x mb-3"></i>
                        <div class="stats-number"><?php echo $officer_stats['total_officers']; ?></div>
                        <h5 class="mb-0">Total Officers</h5>
                        <small class="opacity-75">Registered in System</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stats-card fade-in" style="animation-delay: 0.2s;">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-4x mb-3"></i>
                        <div class="stats-number"><?php echo $officer_stats['active_duties']; ?></div>
                        <h5 class="mb-0">Active Duties</h5>
                        <small class="opacity-75">Currently On Duty</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stats-card fade-in" style="animation-delay: 0.4s;">
                    <div class="card-body text-center">
                        <i class="fas fa-history fa-4x mb-3"></i>
                        <div class="stats-number"><?php echo count($duty_logs); ?></div>
                        <h5 class="mb-0">Total Records</h5>
                        <small class="opacity-75">Filtered Results</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Officers by Committee -->
        <div class="card mb-4 slide-in-left">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Officers by Committee
                </h5>
            </div>
            <div class="card-body">
                <?php foreach ($committee_stats as $committee): ?>
                    <span class="committee-badge">
                        <?php echo htmlspecialchars($committee['committee']); ?>: 
                        <strong><?php echo $committee['count']; ?></strong>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card slide-in-right">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label text-white fw-semibold">
                        <i class="fas fa-users me-1"></i> Committee
                    </label>
                    <select class="form-select" name="filter_committee">
                        <option value="">All Committees</option>
                        <option value="Internal Affairs" <?php echo $filter_committee === 'Internal Affairs' ? 'selected' : ''; ?>>Internal Affairs</option>
                        <option value="External Affairs" <?php echo $filter_committee === 'External Affairs' ? 'selected' : ''; ?>>External Affairs</option>
                        <option value="Records and Documentation" <?php echo $filter_committee === 'Records and Documentation' ? 'selected' : ''; ?>>Records and Documentation</option>
                        <option value="Finance and Budget Management" <?php echo $filter_committee === 'Finance and Budget Management' ? 'selected' : ''; ?>>Finance and Budget Management</option>
                        <option value="Audit Planning and Risk Assessment" <?php echo $filter_committee === 'Audit Planning and Risk Assessment' ? 'selected' : ''; ?>>Audit Planning and Risk Assessment</option>
                        <option value="Operations and Implementation" <?php echo $filter_committee === 'Operations and Implementation' ? 'selected' : ''; ?>>Operations and Implementation</option>
                        <option value="Public Relations" <?php echo $filter_committee === 'Public Relations' ? 'selected' : ''; ?>>Public Relations</option>
                        <option value="Business Affairs and Procurement" <?php echo $filter_committee === 'Business Affairs and Procurement' ? 'selected' : ''; ?>>Business Affairs and Procurement</option>
                        <option value="Social and Environmental Awareness" <?php echo $filter_committee === 'Social and Environmental Awareness' ? 'selected' : ''; ?>>Social and Environmental Awareness</option>
                        <option value="Sports, Culture, and the Arts" <?php echo $filter_committee === 'Sports, Culture, and the Arts' ? 'selected' : ''; ?>>Sports, Culture, and the Arts</option>
                        <option value="Student Rights and Welfare" <?php echo $filter_committee === 'Student Rights and Welfare' ? 'selected' : ''; ?>>Student Rights and Welfare</option>
                        <option value="Council Officer" <?php echo $filter_committee === 'Council Officer' ? 'selected' : ''; ?>>Council Officer</option>
                        <option value="Others" <?php echo $filter_committee === 'Others' ? 'selected' : ''; ?>>Others</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-white fw-semibold">
                        <i class="fas fa-calendar me-1"></i> Specific Date
                    </label>
                    <input type="date" class="form-control" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label text-white fw-semibold">
                        <i class="fas fa-calendar-alt me-1"></i> Month
                    </label>
                    <input type="month" class="form-control" name="filter_month" value="<?php echo htmlspecialchars($filter_month); ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="btn-group w-100" role="group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                        <a href="?" class="btn btn-light">
                            <i class="fas fa-times me-1"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Duty History -->
        <div class="card slide-in-left" style="margin-top: -5px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>
                    Duty History
                </h5>
                <div class="btn-group">
                    <a href="?export=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-success btn-sm">
                        <i class="fas fa-download me-1"></i> Export CSV
                    </a>
                    <button class="btn btn-light btn-sm" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($duty_logs)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">No Records Found</h5>
                        <p class="text-muted mb-0">Try adjusting your filters or check back later.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user me-1"></i> Name</th>
                                    <th><i class="fas fa-users me-1"></i> Committee</th>
                                    <th><i class="fas fa-crown me-1"></i> Position</th>
                                    <th><i class="fas fa-id-card me-1"></i> Student #</th>
                                    <th><i class="fas fa-calendar me-1"></i> Date</th>
                                    <th><i class="fas fa-clock me-1"></i> Time In</th>
                                    <th><i class="fas fa-clock me-1"></i> Time Out</th>
                                    <th><i class="fas fa-hourglass-half me-1"></i> Total Hours</th>
                                    <th><i class="fas fa-info-circle me-1"></i> Status</th>
                                    <th><i class="fas fa-cogs me-1"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($duty_logs as $log): ?>
                                    <tr class="fade-in">
                                        <td>
                                            <a href="profile.php?student_number=<?php echo urlencode($log['student_number']); ?>" 
                                               class="text-decoration-none fw-bold text-primary">
                                                <?php echo htmlspecialchars($log['full_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars($log['committee']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['position']); ?></td>
                                        <td><code><?php echo htmlspecialchars($log['student_number']); ?></code></td>
                                        <td><?php echo date('M d, Y', strtotime($log['duty_date'])); ?></td>
                                        <td>
                                            <strong><?php echo date('g:i A', strtotime($log['time_in'])); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($log['time_out']): ?>
                                                <strong><?php echo date('g:i A', strtotime($log['time_out'])); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">Ongoing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-primary">
                                                <?php 
                                                    $total_seconds = $log['total_hours'] * 3600; // convert hours to seconds
                                                    $hours = floor($total_seconds / 3600);
                                                    $minutes = floor(($total_seconds % 3600) / 60);
                                                    $seconds = floor($total_seconds % 60);
                                                    echo sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $log['status'])); ?>">
                                                <?php echo $log['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($log['status'] === 'Completed'): ?>
                                                <a href="duty_receipt.php?log_id=<?php echo $log['log_id']; ?>" 
                                                   class="btn btn-info btn-sm" target="_blank">
                                                    <i class="fas fa-receipt me-1"></i> Receipt
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">
                                                    <i class="fas fa-clock me-1"></i> In Progress
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh the page every 60 seconds
        setInterval(function() {
            if (!document.querySelector('.modal.show')) {
                location.reload();
            }
        }, 60000);

        // Add intersection observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards
        document.querySelectorAll('.card').forEach(card => {
            observer.observe(card);
        });
    </script>
</body>
</html>

