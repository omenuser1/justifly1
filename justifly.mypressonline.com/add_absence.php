<?php
require_once 'config.php';
session_start();

// التحقق من تسجيل دخول الطالب
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'student') {
    header("Location: index2.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب بيانات الطالب
$stmt = $conn->prepare("
    SELECT s.*, l.id as level_id, l.name as level_name, 
           d.id as department_id, d.name as department_name,
           sd.id as sub_department_id, sd.name as sub_department_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN levels l ON s.level_id = l.id
    JOIN departments d ON u.department_id = d.id
    LEFT JOIN sub_departments sd ON u.sub_department_id = sd.id
    WHERE s.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// جلب المواد المتاحة للطالب بناءً على مستواه الدراسي
$stmt = $conn->prepare("
    SELECT DISTINCT sub.id, sub.name, sub.code
    FROM subjects sub
    JOIN subject_levels sl ON sub.id = sl.subject_id
    WHERE sl.level_id = ?
    ORDER BY sub.name
");
$stmt->bind_param("i", $student['level_id']);
$stmt->execute();
$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = $_POST['subject_id'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $reason = $_POST['reason'];
    $status = 'pending'; // حالة افتراضية
    
    // التحقق من صحة البيانات
    if (empty($subject_id) || empty($date_debut) || empty($date_fin)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif (strtotime($date_fin) < strtotime($date_debut)) {
        $error = "La date de fin doit être supérieure ou égale à la date de début.";
    } else {
        // معالجة رفع الملف
        $justification_document = null;
        if (isset($_FILES['justification_document']) && $_FILES['justification_document']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . $_FILES['justification_document']['name'];
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['justification_document']['tmp_name'], $file_path)) {
                $justification_document = $file_name;
            }
        }
        
        // إدخال الغياب في قاعدة البيانات
        $stmt = $conn->prepare("
            INSERT INTO absences (student_id, subject_id, date_debut, date_fin, status, reason, justification_document)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisssss", $student['id'], $subject_id, $date_debut, $date_fin, $status, $reason, $justification_document);
        
        if ($stmt->execute()) {
            // إرسال إشعار إلى الأدمن المناسب
            $admin_notification = "Nouvelle absence à justifier: " . $student['first_name'] . ' ' . $student['last_name'];
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, message)
                SELECT u.id, ?
                FROM users u
                WHERE u.role = 'admin' AND u.department_id = ?
            ");
            $stmt->bind_param("si", $admin_notification, $student['department_id']);
            $stmt->execute();
            
            $_SESSION['success'] = "Absence déclarée avec succès!";
            header("Location: student_dashboard.php");
            exit();
        } else {
            $error = "Erreur lors de l'enregistrement de l'absence.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déclarer une absence - Justifly</title>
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
        
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.2);
            border-color: rgba(102, 126, 234, 0.3);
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
        
        .form-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2rem;
            max-width: 800px;
            margin: 0 auto;
            transition: all 0.3s ease;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--select-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 3px var(--shape-bg);
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload input[type=file] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 2rem;
            border: 2px dashed var(--border-color);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }
        
        .file-upload-label:hover {
            border-color: var(--accent-color);
            background: var(--shape-bg);
            color: var(--accent-color);
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            border: 1px solid var(--border-color);
            padding: 0.75rem 2rem;
            border-radius: 12px;
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 1rem;
        }
        
        .btn-secondary:hover {
            background: var(--bg-card-hover);
            border-color: var(--accent-color);
            color: var(--accent-color);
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
        
        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border: 1px solid;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.3);
            color: var(--error-color);
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.3);
            color: var(--success-color);
        }
        
        .date-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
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

        /* Student Info Card */
        .student-info-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        /* Responsive */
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
            
            .form-container {
                padding: 1.5rem;
            }
            
            .date-grid {
                grid-template-columns: 1fr;
            }
            
            .theme-switch-nav {
                padding: 2px;
            }
            
            .theme-label {
                font-size: 12px;
                margin: 0 3px;
                display: none; /* إخفاء النصوص على الموبايل */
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
            .text-3xl { font-size: 1.5rem !important; }
            .form-container { padding: 1rem !important; }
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
                    <p class="text-sm" style="color: var(--text-secondary);">Étudiant</p>
                </div>
            </div>
            
            <nav>
                <div class="sidebar-item" onclick="window.location.href='student_dashboard.php'">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </div>
                <div class="sidebar-item active">
                    <i class="fas fa-plus-circle"></i>
                    <span>Déclarer absence</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='profile.php'">
                    <i class="fas fa-user"></i>
                    <span>Mon profil</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='notifications.php'">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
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
                <h1 class="text-3xl font-bold mb-2">Déclarer une absence</h1>
                <p style="color: var(--text-secondary);">Remplissez le formulaire ci-dessous pour déclarer votre absence</p>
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

        <!-- Student Info Card -->
        <div class="student-info-card mb-6">
            <h3 class="font-semibold mb-4" style="color: var(--text-primary);">Informations de l'étudiant</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <span style="color: var(--text-secondary);">Nom:</span>
                    <span style="color: var(--text-primary);"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></span>
                </div>
                <div>
                    <span style="color: var(--text-secondary);">Niveau:</span>
                    <span style="color: var(--text-primary);"><?php echo htmlspecialchars($student['level_name']); ?></span>
                </div>
                <div>
                    <span style="color: var(--text-secondary);">Département:</span>
                    <span style="color: var(--text-primary);"><?php echo htmlspecialchars($student['department_name']); ?></span>
                </div>
                <div>
                    <span style="color: var(--text-secondary);">Spécialité:</span>
                    <span style="color: var(--text-primary);"><?php echo htmlspecialchars($student['sub_department_name']); ?></span>
                </div>
            </div>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="absence-form">
                <!-- Subject Selection -->
                <div class="form-group">
                    <label class="form-label" for="subject_id">
                        <i class="fas fa-book mr-2"></i>Matière <span style="color: var(--error-color);">*</span>
                    </label>
                    <select class="form-select" id="subject_id" name="subject_id" required>
                        <option value="">Sélectionnez une matière</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>">
                                <?php echo htmlspecialchars($subject['name'] . ' (' . $subject['code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Selection -->
                <div class="date-grid">
                    <div class="form-group">
                        <label class="form-label" for="date_debut">
                            <i class="fas fa-calendar-day mr-2"></i>Date début <span style="color: var(--error-color);">*</span>
                        </label>
                        <input type="date" class="form-input" id="date_debut" name="date_debut" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="date_fin">
                            <i class="fas fa-calendar-check mr-2"></i>Date fin <span style="color: var(--error-color);">*</span>
                        </label>
                        <input type="date" class="form-input" id="date_fin" name="date_fin" required>
                    </div>
                </div>

                <!-- Reason -->
                <div class="form-group">
                    <label class="form-label" for="reason">
                        <i class="fas fa-comment-alt mr-2"></i>Motif de l'absence
                    </label>
                    <textarea class="form-textarea" id="reason" name="reason" 
                              placeholder="Décrivez brièvement le motif de votre absence..."></textarea>
                </div>

                <!-- File Upload -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-paperclip mr-2"></i>Document de justification (optionnel)
                    </label>
                    <div class="file-upload">
                        <input type="file" id="justification_document" name="justification_document" 
                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <label for="justification_document" class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt text-2xl"></i>
                            <div>
                                <p class="font-semibold">Cliquez pour télécharger</p>
                                <p class="text-sm" style="color: var(--text-muted);">PDF, JPG, PNG, DOC (Max: 5MB)</p>
                            </div>
                        </label>
                    </div>
                    <div id="file-name" class="mt-2 text-sm" style="color: var(--text-secondary);"></div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 mt-6">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Envoyer la déclaration
                    </button>
                    <button type="button" class="btn-secondary" onclick="window.location.href='student_dashboard.php'">
                        <i class="fas fa-times mr-2"></i>
                        Annuler
                    </button>
                </div>
            </form>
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
            themeToggle.checked = currentTheme === 'light';

            // Theme switch handler
            themeToggle.addEventListener('change', () => {
                const theme = themeToggle.checked ? 'light' : 'dark';
                html.setAttribute('data-theme', theme);
                localStorage.setItem('theme', theme);
            });
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        // File upload preview
        document.getElementById('justification_document').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || '';
            const fileNameDiv = document.getElementById('file-name');
            fileNameDiv.textContent = fileName ? 
                `Fichier sélectionné: ${fileName}` : '';
            fileNameDiv.style.color = fileName ? 'var(--success-color)' : 'var(--text-secondary)';
        });

        // Form validation
        document.getElementById('absence-form').addEventListener('submit', function(e) {
            const dateDebutInput = document.getElementById('date_debut');
            const dateFinInput = document.getElementById('date_fin');
            const dateDebut = new Date(dateDebutInput.value);
            const dateFin = new Date(dateFinInput.value);
            
            if (dateFin < dateDebut) {
                e.preventDefault();
                alert('La date de fin doit être supérieure ou égale à la date de début.');
                return false;
            }
        });

        // Auto-update end date
        document.getElementById('date_debut').addEventListener('change', function() {
            const dateFinInput = document.getElementById('date_fin');
            if (!dateFinInput.value || new Date(dateFinInput.value) < new Date(this.value)) {
                dateFinInput.value = this.value;
            }
            dateFinInput.min = this.value;
        });
    </script>
</body>
</html>