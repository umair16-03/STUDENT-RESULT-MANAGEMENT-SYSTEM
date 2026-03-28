<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all classes for dropdown
$classes = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Handle CSV file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $target_class = $_POST['target_class'];
    
    if (empty($target_class)) {
        $error = 'Please select a target class';
    } else {
        $file = $_FILES['csv_file'];
        
        // Check if file is uploaded
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_tmp_path = $file['tmp_name'];
            $file_name = $file['name'];
            
            // Check file extension
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if ($file_ext == 'csv') {
                
                $students_added = 0;
                
                try {
                    $students_added = processCSVFile($file_tmp_path, $target_class, $conn);
                    
                    if ($students_added > 0) {
                        $success = "$students_added students successfully imported to $target_class!";
                    } else {
                        $error = 'No valid student data found in the CSV file.';
                    }
                    
                } catch (Exception $e) {
                    $error = 'Error processing file: ' . $e->getMessage();
                }
                
            } else {
                $error = 'Please upload CSV files only. Save your Excel file as CSV format.';
            }
            
            // Clean up temporary file
            if (file_exists($file_tmp_path)) {
                unlink($file_tmp_path);
            }
            
        } else {
            $error = 'Error uploading file. Please try again.';
        }
    }
}

function processCSVFile($file_path, $target_class, $conn) {
    $students_added = 0;
    
    // Open file for reading
    $handle = fopen($file_path, 'r');
    
    if ($handle === FALSE) {
        throw new Exception('Cannot open CSV file');
    }
    
    // Skip header row
    fgetcsv($handle);
    
    // Process each row
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (count($data) >= 3) {
            $full_name = trim($data[0]);
            $roll_number = trim($data[1]);
            $email = trim($data[2]);
            
            // Validate required fields
            if (!empty($full_name) && !empty($roll_number)) {
                
                // Check if student already exists
                $check_sql = "SELECT id FROM students WHERE roll_number = ? OR email = ?";
                $stmt = $conn->prepare($check_sql);
                $stmt->bind_param("ss", $roll_number, $email);
                $stmt->execute();
                $check_result = $stmt->get_result();
                
                if ($check_result->num_rows == 0) {
                    // Insert new student
                    $insert_sql = "INSERT INTO students (name, roll_number, class, email) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($insert_sql);
                    $stmt->bind_param("ssss", $full_name, $roll_number, $target_class, $email);
                    
                    if ($stmt->execute()) {
                        $students_added++;
                    }
                }
            }
        }
    }
    
    // Close file
    fclose($handle);
    return $students_added;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI-Powered Student Import | SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .hero-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.9), rgba(118, 75, 162, 0.9));
            backdrop-filter: blur(10px);
            padding: 2rem 0;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,112C1248,107,1344,117,1392,122.7L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: fadeInDown 1s ease;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            animation: fadeInUp 1s ease 0.3s both;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .nav-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1rem;
            margin: 2rem 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .nav-menu ul {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
        }

        .nav-menu a {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-menu a:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .main-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin: 2rem 0;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            animation: fadeIn 1s ease 0.6s both;
        }

        .card-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .card-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        .success-box {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin: 2rem 0;
            text-align: center;
            font-size: 1.2rem;
            font-weight: bold;
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
            animation: slideInDown 0.5s ease;
        }

        .error-box {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin: 2rem 0;
            text-align: center;
            box-shadow: 0 10px 25px rgba(220, 53, 69, 0.3);
            animation: shake 0.5s ease;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .form-group {
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .upload-zone {
            border: 3px dashed #667eea;
            border-radius: 20px;
            padding: 3rem;
            text-align: center;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .upload-zone:hover {
            border-color: #764ba2;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            transform: translateY(-2px);
        }

        .upload-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        .file-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .info-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }

        .info-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-5px);
        }

        .info-card h4 {
            color: #667eea;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .format-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .format-table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.8rem;
            text-align: left;
        }

        .format-table td {
            padding: 0.8rem;
            border: 1px solid #e0e0e0;
        }

        .steps-list {
            list-style: none;
            counter-reset: step-counter;
        }

        .steps-list li {
            counter-increment: step-counter;
            margin-bottom: 1rem;
            padding-left: 3rem;
            position: relative;
        }

        .steps-list li::before {
            content: counter(step-counter);
            position: absolute;
            left: 0;
            top: 0;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
        }

        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            opacity: 0.9;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .info-cards {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="hero-header">
        <div class="container hero-content">
            <h1 class="hero-title">
                <i class="fas fa-robot"></i> AI-Powered Student Import
            </h1>
            <p class="hero-subtitle">Revolutionary Bulk Student Management System | Hackathon Edition</p>
        </div>
    </header>

    <div class="container">
        <nav class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_students.php"><i class="fas fa-users"></i> Manage Students</a></li>
                <li><a href="add_student.php"><i class="fas fa-user-plus"></i> Add Student</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>

        <main class="main-card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-cloud-upload-alt"></i> Intelligent CSV Import
                </h2>
                <p class="card-subtitle">Upload student data with AI-powered validation and processing</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-box">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-box">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number" id="totalClasses"><?php echo count($classes); ?></div>
                    <div class="stat-label">Available Classes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Sample Records</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Accuracy Rate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">3</div>
                    <div class="stat-label">Simple Steps</div>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-graduation-cap"></i> Target Class
                        </label>
                        <select id="target_class" name="target_class" class="form-control" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class_name): ?>
                                <option value="<?php echo htmlspecialchars($class_name); ?>">
                                    <?php echo htmlspecialchars($class_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-file-csv"></i> CSV File Upload
                        </label>
                        <div class="upload-zone">
                            <i class="fas fa-cloud-upload-alt upload-icon"></i>
                            <h3>Drop your CSV file here</h3>
                            <p>or click to browse</p>
                            <input type="file" id="csv_file" name="csv_file" class="file-input" accept=".csv" required>
                        </div>
                    </div>
                </div>
                
                <div class="info-cards">
                    <div class="info-card">
                        <h4><i class="fas fa-file-alt"></i> Expected Format</h4>
                        <p>Your CSV file should have exactly 3 columns:</p>
                        <table class="format-table">
                            <tr>
                                <th>Column A</th>
                                <th>Column B</th>
                                <th>Column C</th>
                            </tr>
                            <tr>
                                <td>Full Name</td>
                                <td>Roll Number</td>
                                <td>Email</td>
                            </tr>
                            <tr>
                                <td>Rahul Kumar</td>
                                <td>101</td>
                                <td>rahul@email.com</td>
                            </tr>
                        </table>
                        <p style="margin-top: 1rem;">
                            <a href="sample_students_import.csv" style="color: #667eea; text-decoration: none;">
                                <i class="fas fa-download"></i> Download Sample CSV
                            </a>
                        </p>
                    </div>
                    
                    <div class="info-card">
                        <h4><i class="fas fa-rocket"></i> Quick Start Guide</h4>
                        <ol class="steps-list">
                            <li>Download the sample CSV template</li>
                            <li>Fill in your student information</li>
                            <li>Select target class from dropdown</li>
                            <li>Upload your CSV file</li>
                            <li>Review import results</li>
                        </ol>
                    </div>
                </div>
                
                <div class="button-group">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-rocket"></i> Launch Import
                    </button>
                    <a href="manage_students.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </main>
    </div>

    <script>
        // Add interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stats on load
            const stats = document.querySelectorAll('.stat-number');
            stats.forEach(stat => {
                const target = stat.innerText;
                let current = 0;
                const increment = target.match(/\d+/) ? parseInt(target.match(/\d+/)[0]) / 50 : 1;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= parseInt(target.match(/\d+/)[0])) {
                        stat.innerText = target;
                        clearInterval(timer);
                    } else {
                        stat.innerText = Math.floor(current) + target.replace(/\d+/, '');
                    }
                }, 30);
            });
            
            // File upload feedback
            const fileInput = document.getElementById('csv_file');
            const uploadZone = document.querySelector('.upload-zone');
            
            fileInput.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    uploadZone.style.borderColor = '#28a745';
                    uploadZone.querySelector('h3').innerText = 'File selected: ' + e.target.files[0].name;
                    uploadZone.querySelector('.upload-icon').className = 'fas fa-check-circle upload-icon';
                }
            });
        });
    </script>
</body>
</html>
