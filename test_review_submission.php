<?php
session_start();
// Simple test page to verify rate_worker.php works
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Review Submission</title>
    <style>
        body { font-family: Arial; max-width: 600px; margin: 50px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #3182ce; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #2c5aa0; }
        .result { margin-top: 20px; padding: 15px; border-radius: 4px; }
        .success { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
    <h1>🧪 Test Review & AI Submission</h1>
    
    <form id="reviewForm">
        <div class="form-group">
            <label>Worker ID:</label>
            <input type="number" name="worker_id" value="46" required>
        </div>
        
        <div class="form-group">
            <label>Client ID:</label>
            <input type="number" name="client_id" value="1" required>
        </div>
        
        <div class="form-group">
            <label>Rating (1-5):</label>
            <input type="number" name="rating" min="1" max="5" step="0.5" value="2" required>
        </div>
        
        <div class="form-group">
            <label>Comment:</label>
            <textarea name="comment" rows="4" required>always late and never cleans up after work</textarea>
        </div>
        
        <button type="submit">Submit Review & Test AI</button>
    </form>
    
    <div id="result"></div>
    
    <script>
        document.getElementById('reviewForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '⏳ Submitting review and generating AI recommendation...';
            resultDiv.className = 'result';
            
            const formData = new FormData(e.target);
            
            try {
                const response = await fetch('rate_worker.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.status === 'success') {
                    resultDiv.className = 'result success';
                    resultDiv.innerHTML = `
                        <h3>✅ Success!</h3>
                        <p><strong>Review ID:</strong> ${data.review_id}</p>
                        <p><strong>Requires Upskilling:</strong> ${data.requires_upskilling ? 'Yes' : 'No'}</p>
                        <h4>AI Recommendation:</h4>
                        <pre style="white-space: pre-wrap; background: #f9fafb; padding: 10px; border-radius: 4px;">${data.ai_recommendation}</pre>
                        <p style="margin-top: 15px;">
                            <a href="worker_profile.php?id=${formData.get('worker_id')}" target="_blank">
                                👉 View Worker Profile
                            </a>
                        </p>
                    `;
                } else {
                    resultDiv.className = 'result error';
                    resultDiv.innerHTML = `
                        <h3>⚠️ ${data.status === 'warning' ? 'Partial Success' : 'Error'}</h3>
                        <p>${data.message}</p>
                        ${data.error ? `<p><small>${data.error}</small></p>` : ''}
                    `;
                }
            } catch (error) {
                resultDiv.className = 'result error';
                resultDiv.innerHTML = `
                    <h3>❌ Error</h3>
                    <p>${error.message}</p>
                `;
            }
        });
    </script>
</body>
</html>