<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/tasks.php';

require_login();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Gestion des actions AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $response = ['success' => false];
    
    switch ($action) {
        case 'add_task':
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $due_date = $_POST['due_date'] ?: null;
            $due_time = $_POST['due_time'] ?: null;
            $priority = $_POST['priority'] ?? 'medium';
            
            if (empty($title)) {
                $response['message'] = 'Le titre est requis';
            } elseif (add_task($user_id, $title, $description, $due_date, $due_time, $priority)) {
                $response['success'] = true;
                $response['message'] = 'Tâche ajoutée avec succès';
            } else {
                $response['message'] = 'Erreur lors de l\'ajout de la tâche';
            }
            break;
            
        case 'toggle_task':
            $task_id = $_POST['task_id'] ?? 0;
            $completed = $_POST['completed'] == 'true';
            
            if (update_task($task_id, $user_id, ['completed' => $completed])) {
                $response['success'] = true;
            }
            break;
            
        case 'delete_task':
            $task_id = $_POST['task_id'] ?? 0;
            
            if (delete_task($task_id, $user_id)) {
                $response['success'] = true;
            }
            break;
            
        case 'update_task':
            $task_id = $_POST['task_id'] ?? 0;
            $data = [];
            
            if (isset($_POST['title'])) $data['title'] = $_POST['title'];
            if (isset($_POST['description'])) $data['description'] = $_POST['description'];
            if (isset($_POST['due_date'])) $data['due_date'] = $_POST['due_date'] ?: null;
            if (isset($_POST['due_time'])) $data['due_time'] = $_POST['due_time'] ?: null;
            if (isset($_POST['priority'])) $data['priority'] = $_POST['priority'];
            
            if (update_task($task_id, $user_id, $data)) {
                $response['success'] = true;
            }
            break;
    }
    
    echo json_encode($response);
    exit;
}

// Récupérer les tâches selon le filtre
$filter = $_GET['filter'] ?? 'all';
$tasks = get_user_tasks($user_id, $filter);
$stats = get_task_stats($user_id);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - To-Do List App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h1>📝 <span id="usernameDisplay"><?php echo htmlspecialchars($username); ?></span>'s To-Do List</h1>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php?filter=all" class="nav-link <?php echo $filter == 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i> Toutes
                </a>
                <a href="dashboard.php?filter=active" class="nav-link <?php echo $filter == 'active' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Actives
                </a>
                <a href="dashboard.php?filter=today" class="nav-link <?php echo $filter == 'today' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-day"></i> Aujourd'hui
                </a>
                <a href="dashboard.php?filter=upcoming" class="nav-link <?php echo $filter == 'upcoming' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> À venir
                </a>
                <a href="dashboard.php?filter=completed" class="nav-link <?php echo $filter == 'completed' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Terminées
                </a>
                <a href="logout.php" class="nav-link logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <!-- Statistiques -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon total">
                <i class="fas fa-list-check"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Tâches totales</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon active">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['active']; ?></h3>
                <p>Tâches actives</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon today">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['today']; ?></h3>
                <p>Pour aujourd'hui</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon completed">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['completed']; ?></h3>
                <p>Terminées</p>
            </div>
        </div>
    </div>

    <!-- Formulaire d'ajout de tâche -->
    <div class="add-task-container">
        <form id="addTaskForm" class="task-form">
            <div class="form-row">
                <input type="text" id="taskTitle" placeholder="Nouvelle tâche..." required>
                <select id="taskPriority">
                    <option value="low">Basse priorité</option>
                    <option value="medium" selected>Priorité moyenne</option>
                    <option value="high">Haute priorité</option>
                </select>
                <button type="submit" class="btn-add">
                    <i class="fas fa-plus"></i> Ajouter
                </button>
            </div>
            
            <div class="form-row expandable">
                <div class="form-group">
                    <label for="taskDescription"><i class="fas fa-align-left"></i> Description</label>
                    <textarea id="taskDescription" placeholder="Description optionnelle..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="taskDate"><i class="fas fa-calendar"></i> Date limite</label>
                    <input type="date" id="taskDate">
                </div>
                
                <div class="form-group">
                    <label for="taskTime"><i class="fas fa-clock"></i> Heure</label>
                    <input type="time" id="taskTime">
                </div>
            </div>
        </form>
    </div>

    <!-- Liste des tâches -->
    <div class="tasks-container">
        <div class="tasks-header">
            <h2>
                <?php
                $titles = [
                    'all' => 'Toutes les tâches',
                    'active' => 'Tâches actives',
                    'today' => 'Tâches du jour',
                    'upcoming' => 'Tâches à venir',
                    'completed' => 'Tâches terminées'
                ];
                echo $titles[$filter] ?? 'Toutes les tâches';
                ?>
                <span class="tasks-count">(<?php echo count($tasks); ?>)</span>
            </h2>
            
            <?php if (count($tasks) > 0 && in_array($filter, ['all', 'completed'])): ?>
                <button id="deleteCompletedBtn" class="btn-delete-all">
                    <i class="fas fa-trash"></i> Supprimer les terminées
                </button>
            <?php endif; ?>
        </div>
        
        <div id="taskList" class="task-list">
            <?php if (empty($tasks)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>Aucune tâche trouvée</h3>
                    <p><?php echo $filter == 'all' ? 'Commencez par ajouter votre première tâche !' : 'Aucune tâche dans cette catégorie.'; ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-item <?php echo $task['completed'] ? 'completed' : ''; ?> priority-<?php echo $task['priority']; ?>"
                         data-id="<?php echo $task['id']; ?>">
                        <div class="task-checkbox">
                            <input type="checkbox" <?php echo $task['completed'] ? 'checked' : ''; ?> 
                                   data-id="<?php echo $task['id']; ?>">
                        </div>
                        
                        <div class="task-content">
                            <div class="task-header">
                                <h3 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h3>
                                <div class="task-actions">
                                    <button class="btn-edit" data-id="<?php echo $task['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-delete" data-id="<?php echo $task['id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <?php if (!empty($task['description'])): ?>
                                <p class="task-description"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                            <?php endif; ?>
                            
                            <div class="task-meta">
                                <?php if ($task['due_date']): ?>
                                    <span class="task-due">
                                        <i class="fas fa-calendar"></i>
                                        <?php 
                                        $due_date = new DateTime($task['due_date']);
                                        $today = new DateTime();
                                        $interval = $today->diff($due_date);
                                        
                                        if ($due_date->format('Y-m-d') == $today->format('Y-m-d')) {
                                            echo '<span class="due-today">Aujourd\'hui</span>';
                                        } elseif ($interval->days == 1 && $interval->invert == 0) {
                                            echo '<span class="due-tomorrow">Demain</span>';
                                        } elseif ($interval->invert == 1) {
                                            echo '<span class="due-overdue">En retard - ' . $due_date->format('d/m/Y') . '</span>';
                                        } else {
                                            echo $due_date->format('d/m/Y');
                                        }
                                        
                                        if ($task['due_time']) {
                                            $time = new DateTime($task['due_time']);
                                            echo ' à ' . $time->format('H:i');
                                        }
                                        ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="task-priority priority-<?php echo $task['priority']; ?>">
                                    <i class="fas fa-flag"></i>
                                    <?php
                                    $priority_labels = [
                                        'low' => 'Basse',
                                        'medium' => 'Moyenne',
                                        'high' => 'Haute'
                                    ];
                                    echo $priority_labels[$task['priority']];
                                    ?>
                                </span>
                                
                                <span class="task-created">
                                    <i class="fas fa-clock"></i>
                                    <?php
                                    $created = new DateTime($task['created_at']);
                                    echo $created->format('d/m/Y');
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal d'édition -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Modifier la tâche</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form id="editTaskForm" class="task-form">
                <input type="hidden" id="editTaskId">
                
                <div class="form-group">
                    <label for="editTitle">Titre</label>
                    <input type="text" id="editTitle" required>
                </div>
                
                <div class="form-group">
                    <label for="editDescription">Description</label>
                    <textarea id="editDescription" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editDate">Date limite</label>
                        <input type="date" id="editDate">
                    </div>
                    
                    <div class="form-group">
                        <label for="editTime">Heure</label>
                        <input type="time" id="editTime">
                    </div>
                    
                    <div class="form-group">
                        <label for="editPriority">Priorité</label>
                        <select id="editPriority">
                            <option value="low">Basse</option>
                            <option value="medium">Moyenne</option>
                            <option value="high">Haute</option>
                        </select>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancel modal-close">Annuler</button>
                    <button type="submit" class="btn-save">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/main.js"></script>
</body>
</html>