<?php
require_once 'config.php';

// Fonction d'inscription
function register_user($username, $email, $password) {
    global $pdo;
    
    // Vérifier si l'utilisateur existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Nom d\'utilisateur ou email déjà utilisé'];
    }
    
    // Hasher le mot de passe
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer le nouvel utilisateur
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$username, $email, $password_hash])) {
        return ['success' => true, 'message' => 'Inscription réussie'];
    } else {
        return ['success' => false, 'message' => 'Erreur lors de l\'inscription'];
    }
}

// Fonction de connexion
function login_user($username, $password) {
    global $pdo;
    
    // Récupérer l'utilisateur
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        // Créer la session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        return ['success' => true];
    } else {
        return ['success' => false, 'message' => 'Identifiants incorrects'];
    }
}

// Fonction de déconnexion
function logout_user() {
    session_destroy();
    redirect('index.php');
}
?>