<?php
require_once 'config.php';
session_start();

// التحقق من تسجيل دخول المعلم
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'teacher') {
    header("Location: loggin-e.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب بيانات المعلم الصحيحة
$stmt = $conn->prepare("
    SELECT t.*, u.username, u.email 
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE t.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$teacher_id = $teacher['id']; // معرف المعلم الحقيقي

// جلب الجدول الزمني الحقيقي من قاعدة البيانات
$stmt = $conn->prepare("
    SELECT s.*, sub.name as subject_name, sub.code as subject_code, l.name as level_name
    FROM schedule s
    JOIN subjects sub ON s.subject_id = sub.id
    JOIN levels l ON s.level_id = l.id
    WHERE s.teacher_id = ?
    ORDER BY 
        CASE s.day_of_week
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
        END,
        s.start_time
");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$schedule = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// تجميع حسب اليوم
$week_schedule = [];
$days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];

foreach ($days as $day) {
    $week_schedule[$day] = [];
}

foreach ($schedule as $item) {
    $time_slot = date('H:i', strtotime($item['start_time'])) . ' - ' . date('H:i', strtotime($item['end_time']));
    
    $week_schedule[$item['day_of_week']][] = [
        'time' => $time_slot,
        'subject' => $item['subject_name'],
        'level' => $item['level_name'],
        'code' => $item['subject_code'],
        'classroom' => $item['classroom'] ?: 'Salle à définir',
        'schedule_id' => $item['id']
    ];
}

// معالجة إضافة حصة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_schedule'])) {
    $subject_id = $_POST['subject_id'];
    $level_id = $_POST['level_id'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $classroom = $_POST['classroom'];
    
    // التحقق من عدم وجود تعارض في الجدول
    $stmt = $conn->prepare("
        SELECT COUNT(*) as conflicts 
        FROM schedule 
        WHERE teacher_id = ? 
        AND day_of_week = ? 
        AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
    ");
    $stmt->bind_param("isssss", $teacher_id, $day_of_week, $start_time, $start_time, $end_time, $end_time);
    $stmt->execute();
    $conflicts = $stmt->get_result()->fetch_assoc()['conflicts'];
    
    if ($conflicts > 0) {
        $_SESSION['error'] = "Il y a un conflit d'horaire avec un autre cours.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO schedule (teacher_id, subject_id, level_id, day_of_week, start_time, end_time, classroom) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisssss", $teacher_id, $subject_id, $level_id, $day_of_week, $start_time, $end_time, $classroom);
        $stmt->execute();
        
        $_SESSION['success'] = "Cours ajouté avec succès!";
        header("Location: teacher_schedule.php");
        exit();
    }
}

// معالجة تعديل حصة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_schedule'])) {
    $schedule_id = $_POST['schedule_id'];
    $subject_id = $_POST['subject_id'];
    $level_id = $_POST['level_id'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $classroom = $_POST['classroom'];
    
    // التحقق من عدم وجود تعارض في الجدول (باستثناء الحصة الحالية)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as conflicts 
        FROM schedule 
        WHERE teacher_id = ? 
        AND id != ?
        AND day_of_week = ? 
        AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
    ");
    $stmt->bind_param("iisssss", $teacher_id, $schedule_id, $day_of_week, $start_time, $start_time, $end_time, $end_time);
    $stmt->execute();
    $conflicts = $stmt->get_result()->fetch_assoc()['conflicts'];
    
    if ($conflicts > 0) {
        $_SESSION['error'] = "Il y a un conflit d'horaire avec un autre cours.";
    } else {
        $stmt = $conn->prepare("
            UPDATE schedule 
            SET subject_id = ?, level_id = ?, day_of_week = ?, start_time = ?, end_time = ?, classroom = ? 
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->bind_param("iissssi", $subject_id, $level_id, $day_of_week, $start_time, $end_time, $classroom, $schedule_id, $teacher_id);
        $stmt->execute();
        
        $_SESSION['success'] = "Cours modifié avec succès!";
        header("Location: teacher_schedule.php");
        exit();
    }
}

// معالجة حذف حصة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_schedule'])) {
    $schedule_id = $_POST['schedule_id'];
    
    $stmt = $conn->prepare("DELETE FROM schedule WHERE id = ? AND teacher_id = ?");
    $stmt->bind_param("ii", $schedule_id, $teacher_id);
    $stmt->execute();
    
    $_SESSION['success'] = "Cours supprimé avec succès!";
    header("Location: teacher_schedule.php");
    exit();
}

// جلب المواد والمستويات التي يدرسها المعلم - التصحيح الرئيسي هنا
$stmt = $conn->prepare("
    SELECT DISTINCT tsl.subject_id, tsl.level_id, s.name as subject_name, s.code as subject_code, l.name as level_name
    FROM teacher_subject_levels tsl
    JOIN subjects s ON tsl.subject_id = s.id
    JOIN levels l ON tsl.level_id = l.id
    WHERE tsl.teacher_id = ?
    ORDER BY s.name, l.name
");
$stmt->bind_param("i", $teacher_id); // استخدام معرف المعلم الصحيح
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

// حساب الإحصائيات
$total_hours = 0;
$total_classes = count($schedule);
$unique_subjects = count(array_unique(array_column($schedule, 'subject_id')));
$unique_levels = count(array_unique(array_column($schedule, 'level_id')));

foreach ($schedule as $class) {
    $start = new DateTime($class['start_time']);
    $end = new DateTime($class['end_time']);
    $interval = $start->diff($end);
    $total_hours += $interval->h + ($interval->i / 60);
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emploi du temps - Justifly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== متغيرات الألوان ===== */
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
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --shape-bg: rgba(102, 126, 234, 0.2);
            --shape-bg-2: rgba(118, 75, 162, 0.2);
            --shape-bg-3: rgba(240, 147, 251, 0.2);
            --shape-bg-4: rgba(16, 185, 129, 0.2);
            --shadow-color: rgba(0, 0, 0, 0.2);
            --table-hover: rgba(255, 255, 255, 0.05);
            --input-bg: rgba(255, 255, 255, 0.05);
        }

        /* Light Mode - محسّن */
        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-card: rgba(255, 255, 255, 0.9);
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
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --shape-bg: rgba(102, 126, 234, 0.1);
            --shape-bg-2: rgba(118, 75, 162, 0.1);
            --shape-bg-3: rgba(240, 147, 251, 0.1);
            --shape-bg-4: rgba(16, 185, 129, 0.1);
            --shadow-color: rgba(0, 0, 0, 0.1);
            --table-hover: rgba(102, 126, 234, 0.05);
            --input-bg: rgba(241, 245, 249, 0.8);
        }

        /* ===== أنماط عامة ===== */
        body { 
            font-family: 'Inter', sans-serif; 
            overflow-x: hidden;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        
        .gradient-bg { 
            background: var(--gradient-primary); 
        }
        
        .sidebar {
            background: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
            min-height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 100;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px var(--shadow-color);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            width: calc(100% - 250px);
            transition: all 0.3s ease;
        }
        
        .schedule-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px var(--shadow-color);
        }
        
        .schedule-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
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
        }
        
        .sidebar-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: var(--accent-color);
        }
        
        .sidebar-item.active {
            background: var(--gradient-primary);
            color: white;
        }
        
        .time-slot {
            background: var(--accent-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .classroom-badge {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success-color);
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: rgba(59, 130, 246, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.3);
            color: var(--info-color);
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-secondary:hover {
            background: rgba(59, 130, 246, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--danger-color);
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-danger:hover {
            background: rgba(239, 68, 68, 0.3);
            transform: translateY(-2px);
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background-color: var(--bg-secondary);
            margin: 5% auto;
            padding: 2rem;
            border-radius: 16px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-color);
        }
        
        .close {
            color: var(--text-secondary);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .close:hover {
            color: var(--text-primary);
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--input-bg);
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
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success-color);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-danger {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--danger-color);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        /* ===== السويتش (Toggle Switch) ===== */
        .theme-switch-header {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 3px;
            box-shadow: 0 4px 15px var(--shadow-color);
            margin-left: 1rem;
        }

        .theme-label {
            margin: 0 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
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
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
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
            transform: translateX(26px);
        }
        
        /* تحسين الجداول */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
        }
        
        th {
            font-weight: 600;
            color: var(--text-primary);
            border-bottom: 2px solid var(--border-color);
        }
        
        tr:hover {
            background-color: var(--table-hover);
        }
        
        /* Responsive pour les écrans moyens */
        @media (max-width: 1024px) {
            .main-content {
                padding: 1.5rem;
            }
            
            .sidebar {
                width: 220px;
            }
            
            .main-content {
                margin-left: 220px;
                width: calc(100% - 220px);
            }
        }
        
        /* Responsive pour les tablettes */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }
            
            .grid-cols-1 {
                grid-template-columns: 1fr;
            }
            
            .grid-cols-2 {
                grid-template-columns: 1fr;
            }
            
            .grid-cols-4 {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .modal-content {
                width: 95%;
                padding: 1.5rem;
                margin: 10% auto;
            }
            
            .theme-switch-header {
                margin: 0.5rem 0;
            }
        }
        
        /* Responsive pour les mobiles */
        @media (max-width: 480px) {
            .main-content {
                padding: 0.75rem;
            }
            
            .grid-cols-4 {
                grid-template-columns: 1fr;
            }
            
            .schedule-card {
                padding: 1rem;
            }
            
            .btn-primary, .btn-secondary, .btn-danger {
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }
            
            .modal-content {
                width: 98%;
                padding: 1rem;
                margin: 15% auto;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
            
            .form-input, .form-select {
                padding: 0.625rem 0.875rem;
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }
            
            .theme-label {
                font-size: 12px;
                margin: 0 5px;
            }
            
            .switch {
                width: 40px;
                height: 20px;
            }
            
            .slider:before {
                height: 14px;
                width: 14px;
                left: 3px;
                bottom: 3px;
            }
            
            input:checked + .slider:before {
                transform: translateX(20px);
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
                    <h2 class="font-bold text-lg">Justifly</h2>
                    <p class="text-sm" style="color: var(--text-secondary);">Enseignant</p>
                </div>
            </div>
            
            <nav>
                <div class="sidebar-item" onclick="window.location.href='teacher_dashboard.php'">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='teacher_absences.php'">
                    <i class="fas fa-calendar-times"></i>
                    <span>Absences</span>
                </div>
                <div class="sidebar-item active">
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
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold mb-2">Emploi du temps</h1>
                <p style="color: var(--text-secondary);">Votre emploi du temps hebdomadaire</p>
            </div>
            <div class="flex items-center gap-3">
                <!-- Theme Switch -->
                <div class="theme-switch-header">
                    <span class="theme-label"><i class="fas fa-moon"></i></span>
                    <label class="switch">
                        <input type="checkbox" id="theme-toggle">
                        <span class="slider"></span>
                    </label>
                    <span class="theme-label"><i class="fas fa-sun"></i></span>
                </div>
                <button class="md:hidden btn-primary" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    <span>Ajouter un cours</span>
                </button>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['success']); ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['error']); ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Schedule Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ($week_schedule as $day => $slots): ?>
                <div class="schedule-card">
                    <h3 class="text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-calendar-day" style="color: var(--accent-color);"></i>
                        <?php echo htmlspecialchars($day); ?>
                    </h3>
                    
                    <?php if (empty($slots)): ?>
                        <div class="text-center py-8" style="color: var(--text-muted);">
                            <i class="fas fa-coffee text-3xl mb-2"></i>
                            <p>Aucun cours prévu</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($slots as $slot): ?>
                                <div class="flex items-center justify-between p-3" style="background: var(--bg-card-hover); border-radius: 12px;">
                                    <div class="flex items-center gap-3">
                                        <span class="time-slot"><?php echo htmlspecialchars($slot['time']); ?></span>
                                        <div>
                                            <div class="font-semibold"><?php echo htmlspecialchars($slot['subject']); ?></div>
                                            <div class="text-sm" style="color: var(--text-muted);">
                                                <?php echo htmlspecialchars($slot['level']); ?> • <?php echo htmlspecialchars($slot['code']); ?>
                                            </div>
                                            <div class="text-xs" style="color: var(--text-muted); margin-top: 0.25rem;">
                                                <i class="fas fa-door-open mr-1"></i><?php echo htmlspecialchars($slot['classroom']); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-chalkboard-teacher" style="color: var(--accent-color);"></i>
                                        <button class="btn-secondary" onclick="editSchedule(<?php echo $slot['schedule_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-danger" onclick="deleteSchedule(<?php echo $slot['schedule_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
            <div class="schedule-card text-center">
                <i class="fas fa-book text-3xl mb-3" style="color: var(--info-color);"></i>
                <h3 class="text-2xl font-bold"><?php echo $unique_subjects; ?></h3>
                <p style="color: var(--text-secondary);">Matières enseignées</p>
            </div>
            <div class="schedule-card text-center">
                <i class="fas fa-clock text-3xl mb-3" style="color: var(--success-color);"></i>
                <h3 class="text-2xl font-bold"><?php echo round($total_hours, 1); ?></h3>
                <p style="color: var(--text-secondary);">Heures par semaine</p>
            </div>
            <div class="schedule-card text-center">
                <i class="fas fa-layer-group text-3xl mb-3" style="color: var(--accent-color);"></i>
                <h3 class="text-2xl font-bold"><?php echo $unique_levels; ?></h3>
                <p style="color: var(--text-secondary);">Niveaux différents</p>
            </div>
            <div class="schedule-card text-center">
                <i class="fas fa-calendar-check text-3xl mb-3" style="color: var(--warning-color);"></i>
                <h3 class="text-2xl font-bold"><?php echo $total_classes; ?></h3>
                <p style="color: var(--text-secondary);">Cours par semaine</p>
            </div>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div id="addScheduleModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addScheduleModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Ajouter un cours</h2>
            <form method="POST">
                <div class="grid grid-cols-1 gap-4">
                    <div class="form-group">
                        <label class="form-label">Matière <span class="text-red-500">*</span></label>
                        <select class="form-select" name="subject_id" required>
                            <option value="">Sélectionnez une matière</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?> (<?php echo htmlspecialchars($subject['code']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Niveau <span class="text-red-500">*</span></label>
                        <select class="form-select" name="level_id" required>
                            <option value="">Sélectionnez un niveau</option>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Jour <span class="text-red-500">*</span></label>
                        <select class="form-select" name="day_of_week" required>
                            <option value="">Sélectionnez un jour</option>
                            <option value="Lundi">Lundi</option>
                            <option value="Mardi">Mardi</option>
                            <option value="Mercredi">Mercredi</option>
                            <option value="Jeudi">Jeudi</option>
                            <option value="Vendredi">Vendredi</option>
                            <option value="Samedi">Samedi</option>
                        </select>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">Heure de début <span class="text-red-500">*</span></label>
                            <input type="time" class="form-input" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Heure de fin <span class="text-red-500">*</span></label>
                            <input type="time" class="form-input" name="end_time" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Salle de classe</label>
                        <input type="text" class="form-input" name="classroom" placeholder="Ex: A101, B205...">
                    </div>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="add_schedule" class="btn-primary flex-1">
                        <i class="fas fa-plus"></i>
                        <span>Ajouter</span>
                    </button>
                    <button type="button" onclick="closeModal('addScheduleModal')" class="btn-danger flex-1">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div id="editScheduleModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editScheduleModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Modifier un cours</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="schedule_id" id="edit_schedule_id">
                <div class="grid grid-cols-1 gap-4">
                    <div class="form-group">
                        <label class="form-label">Matière <span class="text-red-500">*</span></label>
                        <select class="form-select" name="subject_id" id="edit_subject_id" required>
                            <option value="">Sélectionnez une matière</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?> (<?php echo htmlspecialchars($subject['code']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Niveau <span class="text-red-500">*</span></label>
                        <select class="form-select" name="level_id" id="edit_level_id" required>
                            <option value="">Sélectionnez un niveau</option>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Jour <span class="text-red-500">*</span></label>
                        <select class="form-select" name="day_of_week" id="edit_day_of_week" required>
                            <option value="">Sélectionnez un jour</option>
                            <option value="Lundi">Lundi</option>
                            <option value="Mardi">Mardi</option>
                            <option value="Mercredi">Mercredi</option>
                            <option value="Jeudi">Jeudi</option>
                            <option value="Vendredi">Vendredi</option>
                            <option value="Samedi">Samedi</option>
                        </select>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">Heure de début <span class="text-red-500">*</span></label>
                            <input type="time" class="form-input" name="start_time" id="edit_start_time" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Heure de fin <span class="text-red-500">*</span></label>
                            <input type="time" class="form-input" name="end_time" id="edit_end_time" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Salle de classe</label>
                        <input type="text" class="form-input" name="classroom" id="edit_classroom" placeholder="Ex: A101, B205...">
                    </div>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="edit_schedule" class="btn-primary flex-1">
                        <i class="fas fa-save"></i>
                        <span>Enregistrer</span>
                    </button>
                    <button type="button" onclick="closeModal('editScheduleModal')" class="btn-danger flex-1">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ===== التحكم في الوضع =====
        const themeToggle = document.getElementById('theme-toggle');
        const html = document.documentElement;

        // تحقق من الوضع المحفوظ في المتصفح
        const currentTheme = localStorage.getItem('theme') || 'dark';
        html.setAttribute('data-theme', currentTheme);
        themeToggle.checked = currentTheme === 'light';

        // عند التبديل
        themeToggle.addEventListener('change', () => {
            const theme = themeToggle.checked ? 'light' : 'dark';
            html.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
        });
        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        function openAddModal() {
            document.getElementById('addScheduleModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function editSchedule(scheduleId) {
            // Fetch schedule data
            fetch(`get_schedule.php?id=${scheduleId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_schedule_id').value = data.id;
                    document.getElementById('edit_subject_id').value = data.subject_id;
                    document.getElementById('edit_level_id').value = data.level_id;
                    document.getElementById('edit_day_of_week').value = data.day_of_week;
                    document.getElementById('edit_start_time').value = data.start_time;
                    document.getElementById('edit_end_time').value = data.end_time;
                    document.getElementById('edit_classroom').value = data.classroom || '';
                    
                    document.getElementById('editScheduleModal').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erreur lors du chargement des données du cours.');
                });
        }

        function deleteSchedule(scheduleId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce cours?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="delete_schedule" value="${scheduleId}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addScheduleModal');
            const editModal = document.getElementById('editScheduleModal');
            
            if (event.target === addModal) {
                closeModal('addScheduleModal');
            }
            
            if (event.target === editModal) {
                closeModal('editScheduleModal');
            }
        }
        
        // تحسين تجربة المستخدم على الأجهزة المحمولة
        document.addEventListener('DOMContentLoaded', function() {
            // إغلاق القائمة الجانبية عند النقر على رابط
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            const sidebar = document.getElementById('sidebar');
            
            sidebarItems.forEach(item => {
                item.addEventListener('click', () => {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.remove('open');
                    }
                });
            });
        });
    </script>
</body>
</html>