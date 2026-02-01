<?php
require_once 'config.php';

// Récupérer toutes les tâches d'un utilisateur
function get_user_tasks($user_id, $filter = 'all') {
    global $pdo;
    
    $query = "SELECT * FROM tasks WHERE user_id = ?";
    $params = [$user_id];
    
    switch ($filter) {
        case 'active':
            $query .= " AND completed = FALSE";
            break;
        case 'completed':
            $query .= " AND completed = TRUE";
            break;
        case 'today':
            $query .= " AND DATE(due_date) = CURDATE()";
            break;
        case 'upcoming':
            $query .= " AND due_date > CURDATE() AND completed = FALSE";
            break;
    }
    
    $query .= " ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1
            WHEN 'medium' THEN 2
            WHEN 'low' THEN 3
        END,
        due_date ASC,
        due_time ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Ajouter une nouvelle tâche
function add_task($user_id, $title, $description = '', $due_date = null, $due_time = null, $priority = 'medium') {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO tasks (user_id, title, description, due_date, due_time, priority) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([$user_id, $title, $description, $due_date, $due_time, $priority]);
}

// Mettre à jour une tâche
function update_task($task_id, $user_id, $data) {
    global $pdo;
    
    // Vérifier que la tâche appartient à l'utilisateur
    $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$task_id, $user_id]);
    
    if (!$stmt->fetch()) {
        return false;
    }
    
    $fields = [];
    $params = [];
    
    foreach ($data as $key => $value) {
        $fields[] = "$key = ?";
        $params[] = $value;
    }
    
    $params[] = $task_id;
    $params[] = $user_id;
    
    $query = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($query);
    return $stmt->execute($params);
}

// Supprimer une tâche
function delete_task($task_id, $user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    return $stmt->execute([$task_id, $user_id]);
}

// Supprimer toutes les tâches d'un utilisateur
function delete_all_tasks($user_id, $completed_only = false) {
    global $pdo;
    
    if ($completed_only) {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE user_id = ? AND completed = TRUE");
    } else {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE user_id = ?");
    }
    
    return $stmt->execute([$user_id]);
}

// Obtenir les statistiques des tâches
function get_task_stats($user_id) {
    global $pdo;
    
    $stats = [
        'total' => 0,
        'completed' => 0,
        'active' => 0,
        'today' => 0,
        'overdue' => 0
    ];
    
    // Total et complétées
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN completed = TRUE THEN 1 ELSE 0 END) as completed
        FROM tasks 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $stats['total'] = $result['total'] ?? 0;
    $stats['completed'] = $result['completed'] ?? 0;
    $stats['active'] = $stats['total'] - $stats['completed'];
    
    // Tâches du jour
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as today 
        FROM tasks 
        WHERE user_id = ? 
        AND DATE(due_date) = CURDATE() 
        AND completed = FALSE
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $stats['today'] = $result['today'] ?? 0;
    
    // Tâches en retard
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as overdue 
        FROM tasks 
        WHERE user_id = ? 
        AND due_date < CURDATE() 
        AND completed = FALSE
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $stats['overdue'] = $result['overdue'] ?? 0;
    
    return $stats;
}
?>