<?php
http_response_code(403);
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden - Sarawakian Roots</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f9fafb;
            color: #1f2937;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .card {
            background: white;
            padding: 40px;
            margin: 20px;
            border-radius: 16px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        h1 {
            font-size: 80px;
            color: #1e3a2f;
            margin: 0;
        }
        p {
            color: #6b7280;
            line-height: 1.6;
        }
        .brand {
            color: #1e3a2f;
            font-weight: bold;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">Sarawakian Roots</div>
        <h1>403</h1>
        <h2>Access Forbidden</h2>
        <p>You do not have permission to view this page.
        Please contact the administrator if you believe
        this is an error.</p>
    </main>
</body>
</html>