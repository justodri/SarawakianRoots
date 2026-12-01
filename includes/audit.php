<?php

// Record administrator changes in the audit log
function logAudit(
    PDO $pdo,
    ?int $adminId,
    string $entityType,
    int $entityId,
    string $fieldName,
    ?string $oldValue,
    ?string $newValue
): bool {
    $sql = "INSERT INTO audit_logs
            (admin_id, entity_type, entity_id,
             field_name, old_value, new_value)
            VALUES
            (:admin_id, :entity_type, :entity_id,
             :field_name, :old_value, :new_value)";

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':admin_id' => $adminId,
        ':entity_type' => $entityType,
        ':entity_id' => $entityId,
        ':field_name' => $fieldName,
        ':old_value' => $oldValue,
        ':new_value' => $newValue
    ]);
}
