<?php
/**
 * 🔄 BATCH ANALYZE EXISTING REVIEWS - WINDOWS COMPATIBLE
 * Run this ONCE to generate AI recommendations for all existing reviews
 */

// 🔧 Database connection
$conn = new mysqli("127.0.0.1", "root", "", "capstone");

if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

// 🪟 Find Python executable on Windows
function findPythonPath() {
    // Try to find where Python is installed
    $output = [];
    exec('where python 2>&1', $output, $code);
    
    if ($code === 0 && !empty($output)) {
        // Found python in PATH
        return trim($output[0]);
    }
    
    // Try common installation locations
    $possible_paths = [
        'C:\Python314\python.exe',
        'C:\Python313\python.exe',
        'C:\Python312\python.exe',
        'C:\Python311\python.exe',
        'C:\Program Files\Python314\python.exe',
        'C:\Program Files\Python313\python.exe',
    ];
    
    // Add AppData paths
    $appdata = getenv('LOCALAPPDATA');
    if ($appdata) {
        $possible_paths[] = $appdata . '\Programs\Python\Python314\python.exe';
        $possible_paths[] = $appdata . '\Programs\Python\Python313\python.exe';
        $possible_paths[] = $appdata . '\Programs\Python\Python312\python.exe';
        $possible_paths[] = $appdata . '\Programs\Python\Python311\python.exe';
    }
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return null;
}

$python_exe = findPythonPath();

if (!$python_exe) {
    die("❌ ERROR: Python not found!\n\nPlease ensure Python 3.11+ is installed.\nYou can download it from: https://www.python.org/downloads/\n\nMake sure to check 'Add Python to PATH' during installation.\n");
}

echo "✅ Found Python at: $python_exe\n\n";

// Path to Python script
$script_path = __DIR__ . '\ai_recommend_nlp_multilang.py';

if (!file_exists($script_path)) {
    die("❌ ERROR: AI script not found at: $script_path\n");
}

echo "🤖 Starting AI Analysis for Existing Reviews...\n\n";

// Get all reviews without AI recommendations
$sql = "
    SELECT 
        r.id as review_id,
        r.worker_id,
        r.comment,
        r.rating,
        c.full_name as client_name
    FROM ratings r
    JOIN clients c ON r.client_id = c.id
    LEFT JOIN ai_recommendations ai ON r.id = ai.review_id
    WHERE ai.id IS NULL
    ORDER BY r.created_at DESC
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $total = $result->num_rows;
    $processed = 0;
    $successful = 0;
    $failed = 0;
    
    echo "Found $total reviews to analyze.\n";
    echo "This may take a few minutes (AI models need to load on first run)...\n\n";
    
    while ($row = $result->fetch_assoc()) {
        $processed++;
        
        echo "[$processed/$total] Processing Review #{$row['review_id']}...\n";
        echo "   Client: {$row['client_name']}\n";
        echo "   Rating: {$row['rating']}/5\n";
        echo "   Comment: " . substr($row['comment'], 0, 60) . "...\n";
        
        // Prepare input for Python
        $input_data = json_encode([
            'review_id' => $row['review_id'],
            'worker_id' => $row['worker_id'],
            'comment' => $row['comment'],
            'rating' => floatval($row['rating'])
        ]);
        
        // Create temporary file for input (more reliable on Windows)
        $temp_input = tempnam(sys_get_temp_dir(), 'ai_input_');
        file_put_contents($temp_input, $input_data);
        
        // Execute Python AI script
        $command = sprintf(
            '"%s" "%s" < "%s" 2>&1',
            $python_exe,
            $script_path,
            $temp_input
        );
        
        echo "   🤖 Running AI analysis...\n";
        
        $output = [];
        $return_code = 0;
        exec($command, $output, $return_code);
        
        // Clean up temp file
        unlink($temp_input);
        
        $output_text = implode("\n", $output);
        
        // Check if successful
        if ($return_code === 0 && strpos($output_text, '"status": "success"') !== false) {
            echo "   ✅ AI analysis completed successfully!\n";
            $successful++;
            
            // Parse and display results
            $json_start = strpos($output_text, '{');
            if ($json_start !== false) {
                $json_text = substr($output_text, $json_start);
                $result_data = json_decode($json_text, true);
                
                if ($result_data) {
                    echo "   📊 Results:\n";
                    echo "      Sentiment: {$result_data['sentiment']} ({$result_data['severity']})\n";
                    echo "      Priority: {$result_data['priority']}\n";
                    
                    if (!empty($result_data['skill_gaps_detected'])) {
                        echo "      Skill Gaps: ";
                        $gaps = array_slice($result_data['skill_gaps_detected'], 0, 3);
                        foreach ($gaps as $gap) {
                            echo "{$gap['area']} ({$gap['confidence']}%), ";
                        }
                        echo "\n";
                    }
                    
                    if (!empty($result_data['upskilling_programs'])) {
                        echo "      Training Programs:\n";
                        foreach ($result_data['upskilling_programs'] as $idx => $prog) {
                            echo "         " . ($idx + 1) . ". {$prog['training_program']}\n";
                        }
                    }
                }
            }
        } else {
            echo "   ❌ Error: AI analysis failed\n";
            echo "   Return code: $return_code\n";
            echo "   Output: " . substr($output_text, 0, 200) . "...\n";
            $failed++;
        }
        
        echo "   " . str_repeat("-", 70) . "\n\n";
        
        // Wait between requests to avoid overwhelming system
        if ($processed < $total) {
            echo "   Waiting 3 seconds before next review...\n\n";
            sleep(3);
        }
    }
    
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "✅ COMPLETED!\n";
    echo "   Total Processed: $processed\n";
    echo "   Successful: $successful\n";
    echo "   Failed: $failed\n";
    echo "\n🔍 Check the worker profile page to see the AI recommendations!\n";
    
} else {
    echo "✅ No reviews need analysis. All reviews already have AI recommendations!\n";
}

$conn->close();
?>