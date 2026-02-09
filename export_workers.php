<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Define the base URL - Use absolute path from server root
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
$base_url = $protocol . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);

// Handle file download (resume or picture)
if (isset($_GET['download_file'], $_GET['worker_id'], $_GET['file_type'])) {
    $worker_id = intval($_GET['worker_id']);
    $file_type = $_GET['file_type'];

    if (!in_array($file_type, ['resume', 'picture', 'gov_id', 'nbi_clearance', 'voter_id', 'drug_test_clearance', 'birth_certificate'])) {
        $_SESSION['message'] = "Invalid file type requested.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }

    // Adjusted query to include all document fields
    $sql = "SELECT id, resume, picture, gov_id, nbi_clearance, voter_id, drug_test_clearance, birth_certificate FROM workers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $worker = $result->fetch_assoc();

    if (!$worker) {
        $_SESSION['message'] = "Worker not found.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }

    $file_path = '';
    $file_name = '';

    // Map file types to their appropriate fields and directories
    $file_mappings = [
        'resume' => ['field' => 'resume', 'dir' => 'uploads/resumes/'],
        'picture' => ['field' => 'picture', 'dir' => 'uploads/pictures/'],
        'gov_id' => ['field' => 'gov_id', 'dir' => 'uploads/documents/'],
        'nbi_clearance' => ['field' => 'nbi_clearance', 'dir' => 'uploads/documents/'],
        'voter_id' => ['field' => 'voter_id', 'dir' => 'uploads/documents/'],
        'drug_test_clearance' => ['field' => 'drug_test_clearance', 'dir' => 'uploads/documents/'],
        'birth_certificate' => ['field' => 'birth_certificate', 'dir' => 'uploads/documents/']
    ];

    if (isset($file_mappings[$file_type]) && !empty($worker[$file_mappings[$file_type]['field']])) {
        $field = $file_mappings[$file_type]['field'];
        $file_path = $file_mappings[$file_type]['dir'] . $worker[$field];
        $file_name = $file_type . '_' . $worker['id'] . '_' . basename($worker[$field]);
    }

    if ($file_path && file_exists($file_path) && is_file($file_path)) {
        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $mime_types = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];
        $content_type = $mime_types[$ext] ?? 'application/octet-stream';

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $content_type);
        header('Content-Disposition: attachment; filename="' . $file_name . '"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        $_SESSION['message'] = "File not found or access denied.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }
}

// Determine export type
$type = $_GET['type'] ?? $_POST['type'] ?? null;

if (!$type) {
    $_SESSION['message'] = "Export type not specified.";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

// Fetch worker data with the requested fields - CHANGED: Added first_name, middle_initial, last_name
$workers = [];

// Modified SQL to include name components instead of full_name
$select_fields = "id, username, first_name, middle_initial, last_name, service_fee, begy, contact_num, picture, resume, 
                 skills, other_skills, residential_address, gov_id, nbi_clearance, 
                 voter_id, drug_test_clearance, age, work_history, verified, 
                 barangay, birth_certificate, barangay_clearance, status, created_at";

if (isset($_GET['worker_id'])) {
    $worker_id = intval($_GET['worker_id']);
    $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE id = ?");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} elseif (isset($_POST['worker_ids']) && is_array($_POST['worker_ids'])) {
    $ids = array_map('intval', $_POST['worker_ids']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE id IN ($in)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $valid = ['pending', 'approved', 'all'];
    $status = in_array($status, $valid) ? $status : 'all';
    
    if ($status === 'all') {
        $stmt = $conn->prepare("SELECT $select_fields FROM workers ORDER BY id DESC");
    } else {
        $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE status = ? ORDER BY id DESC");
        $stmt->bind_param("s", $status);
    }

    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

if (empty($workers)) {
    $_SESSION['message'] = "No worker data to export.";
    $_SESSION['message_type'] = "warning";
    header("Location: admin_review.php");
    exit();
}

$date = date('Y-m-d');
$filename = count($workers) === 1 ? "worker_data_{$workers[0]['id']}_$date" : "worker_data_$date";

// Helper function to build full name from components
function buildFullName($worker) {
    $name_parts = [];
    if (!empty($worker['first_name'])) {
        $name_parts[] = $worker['first_name'];
    }
    if (!empty($worker['middle_initial'])) {
        $name_parts[] = $worker['middle_initial'] . '.';
    }
    if (!empty($worker['last_name'])) {
        $name_parts[] = $worker['last_name'];
    }
    return !empty($name_parts) ? implode(' ', $name_parts) : 'N/A';
}

// Helper function to check if image file exists and return proper path
function getImagePath($base_url, $directory, $filename) {
    if (empty($filename)) {
        return null;
    }
    
    // First try the specified directory
    $file_path = $directory . $filename;
    if (file_exists($file_path)) {
        return $base_url . $file_path;
    }
    
    // If not found, try directly in uploads folder (fallback)
    $fallback_path = 'uploads/' . $filename;
    if (file_exists($fallback_path)) {
        return $base_url . $fallback_path;
    }
    
    return null;
}

// Export output with updated fields
switch ($type) {
    case 'csv':
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"$filename.csv\"");
        $out = fopen("php://output", "w");
        
        // Updated CSV header with name components
        fputcsv($out, [
            'ID', 'Username', 'First Name', 'Middle Initial', 'Last Name', 'Service Fee', 'BEGY', 'Contact Number',
            'Age', 'Email', 'Skills', 'Other Skills', 'Residential Address', 'Address',
            'Experience', 'Availability', 'Gov ID', 'NBI Clearance', 'Voter ID',
            'Drug Test Clearance', 'Resume', 'Picture', 'Status', 'Registration Date'
        ]);
        
        foreach ($workers as $w) {
            fputcsv($out, [
                $w['id'], 
                $w['username'] ?? '', 
                $w['first_name'] ?? '', 
                $w['middle_initial'] ?? '',
                $w['last_name'] ?? '',
                $w['service_fee'] ?? '',
                $w['begy'] ?? '', 
                $w['contact_num'] ?? '',
                $w['age'] ?? '', 
                $w['email'] ?? '',
                $w['skills'] ?? '', 
                $w['other_skills'] ?? '',
                $w['residential_address'] ?? '', 
                $w['address'] ?? '',
                $w['experience'] ?? '', 
                $w['availability'] ?? '',
                !empty($w['gov_id']) ? 'Yes' : 'No',
                !empty($w['nbi_clearance']) ? 'Yes' : 'No',
                !empty($w['voter_id']) ? 'Yes' : 'No',
                !empty($w['drug_test_clearance']) ? 'Yes' : 'No',
                !empty($w['resume']) ? 'Yes' : 'No',
                !empty($w['picture']) ? 'Yes' : 'No',
                $w['status'],
                $w['created_at'] ?? $date
            ]);
        }
        fclose($out);
        break;

    case 'excel':
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename.xls\"");
        
        // Updated Excel table header with name components
        echo "<table border='1'><tr>
            <th>ID</th>
            <th>Username</th>
            <th>First Name</th>
            <th>Middle Initial</th>
            <th>Last Name</th>
            <th>Service Fee</th>
            <th>BEGY</th>
            <th>Contact Number</th>
            <th>Age</th>
            <th>Email</th>
            <th>Skills</th>
            <th>Other Skills</th>
            <th>Residential Address</th>
            <th>Address</th>
            <th>Gov ID</th>
            <th>NBI Clearance</th>
            <th>Voter ID</th>
            <th>Drug Test Clearance</th>
            <th>Resume</th>
            <th>Picture</th>
            <th>Status</th>
            <th>Registration Date</th>
        </tr>";
        
        foreach ($workers as $w) {
            // Create download links for documents
            $gov_id = !empty($w['gov_id']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=gov_id\">{$w['gov_id']}</a>" : 'No file';
            $nbi = !empty($w['nbi_clearance']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=nbi_clearance\">{$w['nbi_clearance']}</a>" : 'No file';
            $voter = !empty($w['voter_id']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=voter_id\">{$w['voter_id']}</a>" : 'No file';
            $drug = !empty($w['drug_test_clearance']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=drug_test_clearance\">{$w['drug_test_clearance']}</a>" : 'No file';
            $resume = !empty($w['resume']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=resume\">{$w['resume']}</a>" : 'No file';
            $picture = !empty($w['picture']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=picture\">{$w['picture']}</a>" : 'No file';
            
            echo "<tr>
                <td>{$w['id']}</td>
                <td>".htmlspecialchars($w['username'] ?? '')."</td>
                <td>".htmlspecialchars($w['first_name'] ?? '')."</td>
                <td>".htmlspecialchars($w['middle_initial'] ?? '')."</td>
                <td>".htmlspecialchars($w['last_name'] ?? '')."</td>
                <td>".htmlspecialchars($w['service_fee'] ?? '')."</td>
                <td>".htmlspecialchars($w['begy'] ?? '')."</td>
                <td>".htmlspecialchars($w['contact_num'] ?? '')."</td>
                <td>".htmlspecialchars($w['age'] ?? '')."</td>
                <td>".htmlspecialchars($w['email'] ?? '')."</td>
                <td>".htmlspecialchars($w['skills'] ?? '')."</td>
                <td>".htmlspecialchars($w['other_skills'] ?? '')."</td>
                <td>".htmlspecialchars($w['residential_address'] ?? '')."</td>
                <td>".htmlspecialchars($w['address'] ?? '')."</td>
                <td>$gov_id</td>
                <td>$nbi</td>
                <td>$voter</td>
                <td>$drug</td>
                <td>$resume</td>
                <td>$picture</td>
                <td>{$w['status']}</td>
                <td>".($w['created_at'] ?? $date)."</td>
            </tr>";
        }
        echo "</table>";
        break;

    case 'pdf':
        // Printable HTML with absolute paths for images
        header("Content-Type: text/html; charset=utf-8");
        echo "<!DOCTYPE html>
        <html><head>
            <meta charset='UTF-8'>
            <title>Printable Worker Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h2 { color: #333; }
                table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                th { background-color: #f2f2f2; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .document-image {
                    max-width: 300px;
                    max-height: 200px;
                    border: 1px solid #ddd;
                    display: block;
                    margin: 5px 0;
                }
                .print-btn {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 10px 15px;
                    background-color: #A62C2C;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 16px;
                    z-index: 1000;
                }
                .print-btn:hover {
                    background-color: #45a049;
                }
                @media print {
                    .print-btn {
                        display: none;
                    }
                }
            </style>
            <script>
                function printDocument() {
                    window.print();
                }
            </script>
            </head><body>
            
            <button class=\"print-btn\" onclick=\"printDocument()\">Print / Save PDF</button>";
        
        echo "<h2>Worker Detailed Report</h2>";
        
        // For PDF, show comprehensive information in sections
        foreach ($workers as $w) {
            $worker_full_name = buildFullName($w);
            echo "<h3>Worker ID: {$w['id']} - ".htmlspecialchars($worker_full_name)."</h3>";
            
            echo "<h4>Personal Information</h4>";
            echo "<table>
                <tr><th>Username</th><td>".htmlspecialchars($w['username'] ?? 'N/A')."</td></tr>
                <tr><th>First Name</th><td>".htmlspecialchars($w['first_name'] ?? 'N/A')."</td></tr>
                <tr><th>Middle Initial</th><td>".htmlspecialchars($w['middle_initial'] ?? 'N/A')."</td></tr>
                <tr><th>Last Name</th><td>".htmlspecialchars($w['last_name'] ?? 'N/A')."</td></tr>
                <tr><th>Age</th><td>".htmlspecialchars($w['age'] ?? 'N/A')."</td></tr>
                <tr><th>Contact Number</th><td>".htmlspecialchars($w['contact_num'] ?? 'N/A')."</td></tr>
                <tr><th>Residential Address</th><td>".htmlspecialchars($w['residential_address'] ?? 'N/A')."</td></tr>
                <tr><th>BRGY</th><td>".htmlspecialchars($w['begy'] ?? 'N/A')."</td></tr>
                <tr><th>Status</th><td>{$w['status']}</td></tr>
                <tr><th>Registration Date</th><td>".($w['created_at'] ?? $date)."</td></tr>
            </table>";
            
            echo "<h4>Professional Details</h4>";
            echo "<table>
                <tr><th>Service Fee</th><td>".htmlspecialchars($w['service_fee'] ?? 'N/A')."</td></tr>
                <tr><th>Skills</th><td>".htmlspecialchars($w['skills'] ?? 'N/A')."</td></tr>
                <tr><th>Other Skills</th><td>".htmlspecialchars($w['other_skills'] ?? 'N/A')."</td></tr>
            </table>";
            
            echo "<h4>Document Status</h4>";
            echo "<table>";
    
            // Voter ID - Only show if image exists
            if (!empty($w['voter_id'])) {
                $voter_path = getImagePath($base_url, 'uploads/documents/', $w['voter_id']);
                if ($voter_path) {
                    echo "<tr><th>Voter ID</th><td>";
                    echo "<img src='$voter_path' class='document-image' alt='Voter ID'>";
                    echo "</td></tr>";
                }
            }
    
            // Medical Test Clearance - Only show if image exists
            if (!empty($w['drug_test_clearance'])) {
                $drug_path = getImagePath($base_url, 'uploads/documents/', $w['drug_test_clearance']);
                if ($drug_path) {
                    echo "<tr><th>Medical Test Clearance</th><td>";
                    echo "<img src='$drug_path' class='document-image' alt='Medical Test Clearance'>";
                    echo "</td></tr>";
                }
            }
    
            // Resume - Only show if it's an image, hide if document format or not found
            if (!empty($w['resume'])) {
                $ext = strtolower(pathinfo($w['resume'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $resume_path = getImagePath($base_url, 'uploads/resumes/', $w['resume']);
                    if ($resume_path) {
                        echo "<tr><th>Resume</th><td>";
                        echo "<img src='$resume_path' class='document-image' alt='Resume'>";
                        echo "</td></tr>";
                    }
                }
            }
    
            // Profile Picture - Only show if image exists
            if (!empty($w['picture'])) {
                $picture_path = getImagePath($base_url, 'uploads/pictures/', $w['picture']);
                if ($picture_path) {
                    echo "<tr><th>Profile Picture</th><td>";
                    echo "<img src='$picture_path' class='document-image' alt='Profile Picture'>";
                    echo "</td></tr>";
                }
            }
    
            echo "</table>";
            
            echo "<hr style='margin: 30px 0;'>";
        }
        
        echo "</body></html>";
        break;

    case 'html':
        header("Content-Type: text/html; charset=utf-8");
        echo "<html><head><title>Worker Report</title>
            <style>
                body { font-family: Arial, sans-serif; }
                h1 { color: #333; text-align: center; }
                table { border-collapse: collapse; width: 100%; }
                th { background-color: #f2f2f2; font-weight: bold; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .photo { max-width: 100px; max-height: 100px; }
                .doc-link { color: blue; text-decoration: underline; }
            </style>
            </head><body>";
        
        echo "<h1>Worker Report</h1>";
        echo "<table>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>First Name</th>
                <th>M.I.</th>
                <th>Last Name</th>
                <th>Age</th>
                <th>Service Fee</th>
                <th>BEGY</th>
                <th>Contact</th>
                <th>Skills</th>
                <th>Documents</th>
                <th>Picture</th>
            </tr>";
        
        foreach ($workers as $w) {
            // Create document status summary
            $docs = [
                'Gov ID' => !empty($w['gov_id']),
                'NBI' => !empty($w['nbi_clearance']),
                'Voter ID' => !empty($w['voter_id']),
                'Drug Test' => !empty($w['drug_test_clearance']),
                'Resume' => !empty($w['resume'])
            ];
            
            $doc_status = '';
            foreach ($docs as $doc_name => $has_doc) {
                $icon = $has_doc ? '✅' : '❌';
                $doc_status .= "$icon $doc_name<br>";
            }
            
            // Use absolute URL path for the picture
            $picture_path = getImagePath($base_url, 'uploads/pictures/', $w['picture']);
            $pic = $picture_path ? 
                "<img src='$picture_path' class='photo' alt='Profile Picture'>" : 
                "No picture";
            
            echo "<tr>
                <td>{$w['id']}</td>
                <td>".htmlspecialchars($w['username'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['first_name'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['middle_initial'] ?? '')."</td>
                <td>".htmlspecialchars($w['last_name'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['age'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['service_fee'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['begy'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['contact_num'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['skills'] ?? 'N/A')."</td>
                <td>$doc_status</td>
                <td>$pic</td>
            </tr>";
        }
        
        echo "</table>";
        echo "</body></html>";
        break;

    default:
        $_SESSION['message'] = "Invalid export type.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
}
?>