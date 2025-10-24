<?php
require_once 'config.php';
session_start();

// التحقق من تسجيل دخول المعلم
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'teacher') {
    header("Location: loggin-e.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// جلب بيانات المعلم
$stmt = $conn->prepare("
    SELECT t.*, u.username, u.email 
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE t.user_id = ?
");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

// جلب المواد والمستويات التي يدرسها المعلم
$stmt = $conn->prepare("
    SELECT tsl.*, s.name as subject_name, s.code as subject_code, l.name as level_name
    FROM teacher_subject_levels tsl
    JOIN subjects s ON tsl.subject_id = s.id
    JOIN levels l ON tsl.level_id = l.id
    WHERE tsl.teacher_id = ?
    ORDER BY s.name, l.name
");
$stmt->bind_param("i", $teacher['id']);
$stmt->execute();
$teacher_subjects_levels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// تجميع المواد والمستويات الفريدة
$subjects = [];
$levels = [];
foreach ($teacher_subjects_levels as $item) {
    if (!isset($subjects[$item['subject_id']])) {
        $subjects[$item['subject_id']] = [
            'id' => $item['subject_id'],
            'name' => $item['subject_name'],
            'code' => $item['subject_code']
        ];
    }
    
    if (!isset($levels[$item['level_id']])) {
        $levels[$item['level_id']] = [
            'id' => $item['level_id'],
            'name' => $item['level_name']
        ];
    }
}

// معالجة الفلاتر
$filter_subject = $_GET['filter_subject'] ?? '';
$filter_level = $_GET['filter_level'] ?? '';
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';

// جلب جميع الغيابات
$sql = "
    SELECT a.*, s.first_name, s.last_name, sub.name as subject_name, sub.code as subject_code, 
           l.name as level_name, u.id as student_user_id
    FROM absences a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    JOIN levels l ON s.level_id = l.id
    JOIN users u ON s.user_id = u.id
    WHERE a.subject_id IN (
        SELECT subject_id FROM teacher_subject_levels WHERE teacher_id = ?
    )
";

$params = [$teacher['id']];
$types = "i";

if ($filter_subject) {
    $sql .= " AND a.subject_id = ?";
    $params[] = $filter_subject;
    $types .= "i";
}

if ($filter_level) {
    $sql .= " AND s.level_id = ?";
    $params[] = $filter_level;
    $types .= "i";
}

if ($status_filter) {
    $sql .= " AND a.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($search) {
    $sql .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR sub.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$sql .= " ORDER BY a.date_debut DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$absences = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Absences - Justifly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== متغيرات الألوان الكاملة ===== */
        :root {
            /* Dark Mode (الافتراضي) */
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: rgba(255, 255, 255, 0.05);
            --bg-card-hover: rgba(255, 255, 255, 0.1);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border-color: rgba(255, 255, 255, 0.1);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --nav-bg: rgba(15, 23, 42, 0.8);
            --nav-border: rgba(31, 41, 55, 0.8);
            --select-bg: #1f2937;
            --select-border: #374151;
            --accent-color: #667eea;
            --accent-hover: #7c3aed;
            --success-color: #10b981;
            --error-color: #ef4444;
            --warning-color: #fbbf24;
            --shape-bg: rgba(102, 126, 234, 0.2);
            --shape-bg-2: rgba(118, 75, 162, 0.2);
            --shape-bg-3: rgba(240, 147, 251, 0.2);
            --shape-bg-4: rgba(16, 185, 129, 0.2);
        }

        /* Light Mode */
        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-card: rgba(255, 255, 255, 0.8);
            --bg-card-hover: rgba(241, 245, 249, 0.9);
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-color: rgba(226, 232, 240, 0.8);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --nav-bg: rgba(255, 255, 255, 0.9);
            --nav-border: rgba(241, 245, 249, 0.9);
            --select-bg: #f1f5f9;
            --select-border: #e2e8f0;
            --accent-color: #667eea;
            --accent-hover: #7c3aed;
            --success-color: #10b981;
            --error-color: #ef4444;
            --warning-color: #fbbf24;
            --shape-bg: rgba(102, 126, 234, 0.1);
            --shape-bg-2: rgba(118, 75, 162, 0.1);
            --shape-bg-3: rgba(240, 147, 251, 0.1);
            --shape-bg-4: rgba(16, 185, 129, 0.1);
        }

        /* ===== أنماط عامة ===== */
        body { 
            font-family: 'Inter', sans-serif; 
            overflow-x: hidden;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
            min-height: 100vh;
        }
        
        .gradient-bg { 
            background: var(--gradient-primary); 
        }
        
        .gradient-text {
            background: var(--gradient-secondary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .sidebar {
            background: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
            min-height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 100;
            transition: transform 0.3s ease;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            width: calc(100% - 250px);
            transition: all 0.3s ease;
        }
        
        .filters-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .table-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .sidebar-item {
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-secondary);
        }
        
        .sidebar-item:hover {
            background: var(--shape-bg);
            color: var(--accent-color);
        }
        
        .sidebar-item.active {
            background: var(--gradient-primary);
            color: white;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: rgba(251, 191, 36, 0.2);
            color: var(--warning-color);
            border: 1px solid rgba(251, 191, 36, 0.3);
        }
        
        .status-approved {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success-color);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .status-rejected {
            background: rgba(239, 68, 68, 0.2);
            color: var(--error-color);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--select-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--accent-color);
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 3px var(--shape-bg);
        }
        
        .table-row:hover {
            background: var(--bg-card-hover);
        }
        
        /* ===== Theme Switch Styles ===== */
        .theme-switch-nav {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 3px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .theme-label {
            margin: 0 5px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 40px;
            height: 20px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--border-color);
            transition: 0.4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--accent-color);
        }

        input:checked + .slider:before {
            transform: translateX(20px);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .main-content {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }
            
            .filters-container {
                padding: 1rem;
            }
            
            .grid-cols-5 {
                grid-template-columns: repeat(2, 1fr) !important;
            }
            
            .theme-switch-nav {
                padding: 2px;
            }
            
            .theme-label {
                font-size: 12px;
                margin: 0 3px;
                display: none;
            }
            
            .switch {
                width: 30px;
                height: 15px;
            }
            
            .slider:before {
                height: 11px;
                width: 11px;
                left: 2px;
                bottom: 2px;
            }
            
            input:checked + .slider:before {
                transform: translateX(15px);
            }
        }
        
        @media (max-width: 480px) {
            .grid-cols-5 {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="p-4">
            <div class="flex items-center gap-3 mb-8">
                <div class="w-12 h-12 gradient-bg rounded-xl flex items-center justify-center text-white font-bold text-xl">
                    J
                </div>
                <div>
                    <h2 class="font-bold text-lg gradient-text">Justifly</h2>
                    <p class="text-sm" style="color: var(--text-secondary);">Enseignant</p>
                </div>
            </div>
            
            <nav>
                <div class="sidebar-item" onclick="window.location.href='teacher_dashboard.php'">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </div>
                <div class="sidebar-item active">
                    <i class="fas fa-calendar-times"></i>
                    <span>Absences</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='teacher_schedule.php'">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Emploi du temps</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='teacher_students.php'">
                    <i class="fas fa-user-graduate"></i>
                    <span>Étudiants</span>
                </div>
                <div class="sidebar-item mt-8" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </div>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold mb-2">Gestion des Absences</h1>
                <p style="color: var(--text-secondary);">Consultez toutes les absences de vos étudiants</p>
            </div>
            <div class="flex items-center space-x-4">
                <!-- Theme Switch -->
                <div class="theme-switch-nav">
                    <span class="theme-label"><i class="fas fa-moon"></i></span>
                    <label class="switch">
                        <input type="checkbox" id="theme-toggle">
                        <span class="slider"></span>
                    </label>
                    <span class="theme-label"><i class="fas fa-sun"></i></span>
                </div>
                <button class="md:hidden" onclick="toggleSidebar()">
                    <i class="fas fa-bars text-2xl" style="color: var(--text-secondary);"></i>
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <h3 class="text-lg font-semibold mb-4" style="color: var(--text-primary);">Filtres</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Matière</label>
                    <select class="form-select" id="subjectFilter" onchange="applyFilters()">
                        <option value="">Toutes les matières</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" <?php echo $filter_subject == $subject['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Niveau</label>
                    <select class="form-select" id="levelFilter" onchange="applyFilters()">
                        <option value="">Tous les niveaux</option>
                        <?php foreach ($levels as $level): ?>
                            <option value="<?php echo $level['id']; ?>" <?php echo $filter_level == $level['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($level['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Statut</label>
                    <select class="form-select" id="statusFilter" onchange="applyFilters()">
                        <option value="">Tous les statuts</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>En attente</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approuvées</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejetées</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Rechercher</label>
                    <input type="text" class="form-input" id="searchInput" placeholder="Nom étudiant, matière..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="flex items-end">
                    <button class="btn-primary w-full" onclick="applyFilters()">
                        <i class="fas fa-search mr-2"></i>Filtrer
                    </button>
                </div>
            </div>
        </div>

        <!-- Absences Table -->
        <div class="table-container">
            <div class="p-4" style="border-bottom: 1px solid var(--border-color);">
                <h2 class="text-xl font-bold" style="color: var(--text-primary);">Liste des absences (<?php echo count($absences); ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead style="border-bottom: 1px solid var(--border-color);">
                        <tr>
                            <th class="text-left p-4" style="color: var(--text-secondary);">Étudiant</th>
                            <th class="text-left p-4" style="color: var(--text-secondary);">Matière</th>
                            <th class="text-left p-4" style="color: var(--text-secondary);">Niveau</th>
                            <th class="text-left p-4" style="color: var(--text-secondary);">Période</th>
                            <th class="text-left p-4" style="color: var(--text-secondary);">Motif</th>
                            <th class="text-center p-4" style="color: var(--text-secondary);">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($absences)): ?>
                            <tr>
                                <td colspan="6" class="text-center p-8" style="color: var(--text-muted);">
                                    <i class="fas fa-inbox text-4xl mb-2 block"></i>
                                    Aucune absence trouvée
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($absences as $absence): ?>
                                <tr class="table-row border-b" style="border-color: var(--border-color);">
                                    <td class="p-4">
                                        <div class="font-semibold" style="color: var(--text-primary);">
                                            <?php echo htmlspecialchars($absence['first_name'] . ' ' . $absence['last_name']); ?>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div>
                                            <div class="font-semibold" style="color: var(--text-primary);">
                                                <?php echo htmlspecialchars($absence['subject_name']); ?>
                                            </div>
                                            <div class="text-sm" style="color: var(--text-muted);">
                                                <?php echo htmlspecialchars($absence['subject_code']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4" style="color: var(--text-primary);">
                                        <?php echo htmlspecialchars($absence['level_name']); ?>
                                    </td>
                                    <td class="p-4" style="color: var(--text-primary);">
                                        <?php echo date('d/m/Y', strtotime($absence['date_debut'])); ?>
                                        <?php if ($absence['date_debut'] !== $absence['date_fin']): ?>
                                            <br><span style="color: var(--text-muted); font-size: 0.875rem;">
                                                → <?php echo date('d/m/Y', strtotime($absence['date_fin'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4" style="color: var(--text-primary);">
                                        <?php echo htmlspecialchars($absence['reason'] ?: 'Non spécifié'); ?>
                                        <?php if ($absence['justification_document']): ?>
                                            <br>
                                            <a href="uploads/<?php echo htmlspecialchars($absence['justification_document']); ?>" 
                                               class="text-blue-400 hover:text-blue-300 text-sm inline-flex items-center gap-1" 
                                               download style="color: var(--accent-color);">
                                                <i class="fas fa-paperclip"></i>
                                                Document
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="status-badge status-<?php echo $absence['status']; ?>">
                                            <?php 
                                            switch($absence['status']) {
                                                case 'approved': echo 'Approuvée'; break;
                                                case 'pending': echo 'En attente'; break;
                                                case 'rejected': echo 'Rejetée'; break;
                                            }
                                            ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // ===== Theme Toggle Functionality =====
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('theme-toggle');
            const html = document.documentElement;

            // Load saved theme or default to dark
            const currentTheme = localStorage.getItem('theme') || 'dark';
            html.setAttribute('data-theme', currentTheme);
            if (themeToggle) {
                themeToggle.checked = currentTheme === 'light';
            }

            // Theme switch handler
            if (themeToggle) {
                themeToggle.addEventListener('change', () => {
                    const theme = themeToggle.checked ? 'light' : 'dark';
                    html.setAttribute('data-theme', theme);
                    localStorage.setItem('theme', theme);
                });
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        function applyFilters() {
            const subject = document.getElementById('subjectFilter').value;
            const level = document.getElementById('levelFilter').value;
            const status = document.getElementById('statusFilter').value;
            const search = document.getElementById('searchInput').value;
            
            const params = new URLSearchParams();
            if (subject) params.append('filter_subject', subject);
            if (level) params.append('filter_level', level);
            if (status) params.append('status_filter', status);
            if (search) params.append('search', search);
            
            window.location.href = 'teacher_absences.php?' + params.toString();
        }

        // Real-time search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });
    </script>
</body>
</html>