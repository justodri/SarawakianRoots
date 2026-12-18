<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/db.php';

require_role('admin');

header('Cache-Control: no-store');

$pdo = db();

function auditEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? '-'),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

try {
    $stmt = $pdo->query(
        "SELECT audit_id, admin_id, entity_type,
                entity_id, field_name, old_value,
                new_value, created_at
         FROM audit_logs
         ORDER BY audit_id DESC
         LIMIT 200"
    );

    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load audit logs.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Audit Logs - Sarawakian Roots</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f9fafb;
            color: #1f2937;
        }

        .modern-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 10px rgba(0,0,0,.05);
        }

        .table th {
            background: #f3f4f6;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body>

<div class="container-fluid px-4 py-4">

    <div class="d-flex justify-content-between
                align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Audit Logs</h2>
            <p class="text-muted">
                Monitor administrator activities and changes.
            </p>
        </div>

        <a href="index.php"
           class="btn btn-outline-dark">
            Back to Dashboard
        </a>
    </div>

    <div class="modern-card">

        <h5 class="fw-bold mb-3">
            Recent Audit Records
        </h5>

        <p class="text-muted">
            Showing <?= count($logs) ?> records
            (latest 200 maximum).
        </p>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Audit ID</th>
                        <th>Admin ID</th>
                        <th>Entity Type</th>
                        <th>Entity ID</th>
                        <th>Field</th>
                        <th>Old Value</th>
                        <th>New Value</th>
                        <th>Date and Time</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($logs)): ?>

                    <tr>
                        <td colspan="8"
                            class="text-center text-muted">
                            No audit records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($logs as $log): ?>

                        <tr>
                            <td><?= auditEscape($log['audit_id']) ?></td>
                            <td><?= auditEscape($log['admin_id']) ?></td>
                            <td><?= auditEscape($log['entity_type']) ?></td>
                            <td><?= auditEscape($log['entity_id']) ?></td>
                            <td><?= auditEscape($log['field_name']) ?></td>

                            <td>
                                <span class="badge bg-secondary text-wrap">
                                    <?= auditEscape($log['old_value']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge bg-primary text-wrap">
                                    <?= auditEscape($log['new_value']) ?>
                                </span>
                            </td>

                            <td><?= auditEscape($log['created_at']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
