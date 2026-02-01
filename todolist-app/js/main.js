// DOM Elements
const addTaskForm = document.getElementById('addTaskForm');
const taskList = document.getElementById('taskList');
const deleteCompletedBtn = document.getElementById('deleteCompletedBtn');
const editModal = document.getElementById('editModal');
const editTaskForm = document.getElementById('editTaskForm');
const expandableFormRow = document.querySelector('.form-row.expandable');

// Format date to YYYY-MM-DD
function formatDate(date) {
    const d = new Date(date);
    let month = '' + (d.getMonth() + 1);
    let day = '' + d.getDate();
    const year = d.getFullYear();
    
    if (month.length < 2) month = '0' + month;
    if (day.length < 2) day = '0' + day;
    
    return [year, month, day].join('-');
}

// Format time to HH:MM
function formatTime(date) {
    const d = new Date(date);
    let hours = '' + d.getHours();
    let minutes = '' + d.getMinutes();
    
    if (hours.length < 2) hours = '0' + hours;
    if (minutes.length < 2) minutes = '0' + minutes;
    
    return [hours, minutes].join(':');
}

// AJAX helper
async function ajaxRequest(url, data) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        });
        
        return await response.json();
    } catch (error) {
        console.error('AJAX Error:', error);
        return { success: false, message: 'Network error' };
    }
}

// Add new task
addTaskForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const title = document.getElementById('taskTitle').value.trim();
    const description = document.getElementById('taskDescription').value.trim();
    const due_date = document.getElementById('taskDate').value || null;
    const due_time = document.getElementById('taskTime').value || null;
    const priority = document.getElementById('taskPriority').value;
    
    const result = await ajaxRequest('dashboard.php', {
        action: 'add_task',
        title,
        description,
        due_date,
        due_time,
        priority
    });
    
    if (result.success) {
        // Reload page to show new task
        location.reload();
    } else {
        alert(result.message || 'Erreur lors de l\'ajout de la tâche');
    }
});

// Toggle task completion
taskList.addEventListener('change', async (e) => {
    if (e.target.type === 'checkbox') {
        const taskId = e.target.dataset.id;
        const completed = e.target.checked;
        
        await ajaxRequest('dashboard.php', {
            action: 'toggle_task',
            task_id: taskId,
            completed: completed
        });
        
        // Update UI immediately
        const taskItem = e.target.closest('.task-item');
        if (completed) {
            taskItem.classList.add('completed');
        } else {
            taskItem.classList.remove('completed');
        }
        
        // Update stats
        updateStats();
    }
});

// Delete single task
taskList.addEventListener('click', async (e) => {
    if (e.target.closest('.btn-delete')) {
        const btn = e.target.closest('.btn-delete');
        const taskId = btn.dataset.id;
        
        if (confirm('Voulez-vous vraiment supprimer cette tâche ?')) {
            const result = await ajaxRequest('dashboard.php', {
                action: 'delete_task',
                task_id: taskId
            });
            
            if (result.success) {
                btn.closest('.task-item').remove();
                updateStats();
                
                // Show empty state if no tasks
                if (taskList.children.length === 1 && taskList.querySelector('.empty-state')) {
                    location.reload();
                }
            }
        }
    }
});

// Edit task modal
taskList.addEventListener('click', (e) => {
    if (e.target.closest('.btn-edit')) {
        const btn = e.target.closest('.btn-edit');
        const taskId = btn.dataset.id;
        const taskItem = btn.closest('.task-item');
        
        // Populate form with task data
        document.getElementById('editTaskId').value = taskId;
        document.getElementById('editTitle').value = taskItem.querySelector('.task-title').textContent;
        
        const description = taskItem.querySelector('.task-description');
        document.getElementById('editDescription').value = description ? description.textContent : '';
        
        // Parse date and time from task meta
        const dueElement = taskItem.querySelector('.task-due');
        if (dueElement) {
            const dueText = dueElement.textContent;
            // Extract date from text (this is simplified - you might need better parsing)
            const dateMatch = dueText.match(/(\d{2})\/(\d{2})\/(\d{4})/);
            if (dateMatch) {
                const [_, day, month, year] = dateMatch;
                document.getElementById('editDate').value = `${year}-${month}-${day}`;
            }
            
            const timeMatch = dueText.match(/(\d{2}:\d{2})/);
            if (timeMatch) {
                document.getElementById('editTime').value = timeMatch[1];
            }
        }
        
        const priority = taskItem.classList[1].replace('priority-', '');
        document.getElementById('editPriority').value = priority;
        
        // Show modal
        editModal.classList.add('show');
    }
});

// Update task
editTaskForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const taskId = document.getElementById('editTaskId').value;
    const title = document.getElementById('editTitle').value.trim();
    const description = document.getElementById('editDescription').value.trim();
    const due_date = document.getElementById('editDate').value || null;
    const due_time = document.getElementById('editTime').value || null;
    const priority = document.getElementById('editPriority').value;
    
    const result = await ajaxRequest('dashboard.php', {
        action: 'update_task',
        task_id: taskId,
        title,
        description,
        due_date,
        due_time,
        priority
    });
    
    if (result.success) {
        location.reload();
    } else {
        alert('Erreur lors de la mise à jour de la tâche');
    }
});

// Delete all completed tasks
if (deleteCompletedBtn) {
    deleteCompletedBtn.addEventListener('click', () => {
        if (confirm('Voulez-vous vraiment supprimer toutes les tâches terminées ?')) {
            window.location.href = `dashboard.php?action=delete_completed&filter=<?php echo $filter; ?>`;
        }
    });
}

// Modal close handlers
const modalCloseBtns = document.querySelectorAll('.modal-close');
modalCloseBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        editModal.classList.remove('show');
    });
});

// Close modal on outside click
editModal.addEventListener('click', (e) => {
    if (e.target === editModal) {
        editModal.classList.remove('show');
    }
});

// Auto-expand task form when title is focused
document.getElementById('taskTitle').addEventListener('focus', () => {
    expandableFormRow.style.display = 'flex';
});

// Set default date to today and time to next hour
window.addEventListener('load', () => {
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    // Set default date to tomorrow
    document.getElementById('taskDate').value = formatDate(tomorrow);
    
    // Set default time to next hour
    const nextHour = new Date(today);
    nextHour.setHours(nextHour.getHours() + 1);
    nextHour.setMinutes(0);
    document.getElementById('taskTime').value = formatTime(nextHour);
    
    // Update stats periodically
    setInterval(updateStats, 30000); // Update every 30 seconds
});

// Function to update task stats (simplified - would need AJAX)
function updateStats() {
    // This would typically make an AJAX call to get updated stats
    // For now, we'll just update the counts on the page
    const totalTasks = document.querySelectorAll('.task-item').length;
    const completedTasks = document.querySelectorAll('.task-item.completed').length;
    
    // Update task count in header
    const tasksCount = document.querySelector('.tasks-count');
    if (tasksCount) {
        tasksCount.textContent = `(${totalTasks})`;
    }
}