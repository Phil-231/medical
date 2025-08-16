<?php
session_start();
require_once 'config.php';

// Configuration des identifiants (à stocker de manière sécurisée)
// Dans un cas réel, ces informations devraient être dans une base de données
define('USER_EMAIL', 'p.lesne@r-evolutions.be');
// Mot de passe hashé pour "de Philippe" - HASH CORRECT
define('USER_PASSWORD_HASH', '$2y$10$oFqFyuXQNpYzjGWUqsRkEuYzjUwEurY.5pCHl4sU1Y4P7gEbiOr6K');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Vérifier si l'utilisateur est déjà connecté
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: journal.php');
    exit;
}

// Gestion des tentatives de connexion
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = 0;
}

// Vérifier le verrouillage temporaire
if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
    $time_passed = time() - $_SESSION['last_attempt_time'];
    if ($time_passed < LOCKOUT_TIME) {
        $remaining = LOCKOUT_TIME - $time_passed;
        $error = "Trop de tentatives. Réessayez dans " . ceil($remaining / 60) . " minutes.";
    } else {
        // Réinitialiser après le délai
        $_SESSION['login_attempts'] = 0;
    }
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['login_attempts'] < MAX_LOGIN_ATTEMPTS) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Pour le débogage temporaire (à supprimer après)
    // echo "Email entré: " . $email . "<br>";
    // echo "Email attendu: " . USER_EMAIL . "<br>";
    // echo "Mot de passe valide: " . (password_verify($password, USER_PASSWORD_HASH) ? "OUI" : "NON") . "<br>";
    
    if ($email === USER_EMAIL && password_verify($password, USER_PASSWORD_HASH)) {
        // Connexion réussie
        $_SESSION['authenticated'] = true;
        $_SESSION['user_email'] = $email;
        $_SESSION['login_time'] = time();
        $_SESSION['login_attempts'] = 0;
        
        // Régénérer l'ID de session pour la sécurité
        session_regenerate_id(true);
        
        header('Location: journal.php');
        exit;
    } else {
        // Échec de connexion
        $_SESSION['login_attempts']++;
        $_SESSION['last_attempt_time'] = time();
        $error = "Email ou mot de passe incorrect.";
        
        if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $error = "Trop de tentatives. Compte verrouillé pour 15 minutes.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Journal de Santé</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 50%, #03045e 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }
        
        .login-header {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-header h1 {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .login-header p {
            opacity: 0.9;
        }
        
        .login-form {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #00b4d8;
        }
        
        .btn {
            width: 100%;
            padding: 12px 30px;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 12px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 0.9em;
        }
        
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        
        .back-link a {
            color: #0077b6;
            text-decoration: none;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔐 Connexion</h1>
            <p>Journal de Santé - Suivi Lomboradiculalgie</p>
        </div>
        
        <div class="login-form">
            <?php if (isset($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autofocus 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn" <?php echo $_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS ? 'disabled' : ''; ?>>
                    Se connecter
                </button>
            </form>
            
            <div class="info">
                🔒 Connexion sécurisée<br>
                Vos données sont protégées et accessibles uniquement avec vos identifiants.
            </div>
            
            <div class="back-link">
                <a href="index.html">← Retour à l'accueil</a>
            </div>
        </div>
    </div>
</body>
</html>