<?php
session_start();

// Vérifier l'authentification
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    header('Location: login.php');
    exit;
}

// Déconnexion automatique après 2 heures d'inactivité
$timeout = 7200; // 2 heures
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

// Mettre à jour le temps de dernière activité
$_SESSION['login_time'] = time();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal de Santé - Suivi Lomboradiculalgie</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        header {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .subtitle {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        .sync-status {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 0.9em;
        }
        
        .logout-btn {
            position: absolute;
            top: 10px;
            left: 10px;
            padding: 5px 15px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 0.9em;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .sync-status.syncing {
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        nav {
            display: flex;
            background: #f8f9fa;
            padding: 0;
            border-bottom: 2px solid #dee2e6;
        }
        
        .nav-btn {
            flex: 1;
            padding: 15px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s;
            position: relative;
        }
        
        .nav-btn:hover {
            background: #e9ecef;
        }
        
        .nav-btn.active {
            background: white;
            color: #0077b6;
            font-weight: bold;
        }
        
        .nav-btn.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #0077b6;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            display: none;
        }
        
        .section.active {
            display: block;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0077b6;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .pain-scale {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }
        
        .pain-btn {
            width: 40px;
            height: 40px;
            border: 2px solid #dee2e6;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
        }
        
        .pain-btn:hover {
            transform: scale(1.1);
        }
        
        .pain-btn.selected {
            background: #0077b6;
            color: white;
            border-color: #0077b6;
        }
        
        .pain-btn[data-value="0"],
        .pain-btn[data-value="1"],
        .pain-btn[data-value="2"] {
            border-color: #28a745;
        }
        
        .pain-btn[data-value="3"],
        .pain-btn[data-value="4"],
        .pain-btn[data-value="5"] {
            border-color: #ffc107;
        }
        
        .pain-btn[data-value="6"],
        .pain-btn[data-value="7"] {
            border-color: #ff851b;
        }
        
        .pain-btn[data-value="8"],
        .pain-btn[data-value="9"],
        .pain-btn[data-value="10"] {
            border-color: #dc3545;
        }
        
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .checkbox-item:hover {
            background: #e9ecef;
        }
        
        .checkbox-item input {
            width: auto;
            margin-right: 10px;
        }
        
        .medication-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .medication-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .medication-item label {
            margin: 0;
            font-weight: normal;
        }
        
        .medication-item input {
            width: 80px;
            padding: 5px;
        }
        
        input[name="ibuprofen"] {
            -moz-appearance: textfield;
        }
        
        input[name="ibuprofen"]::-webkit-outer-spin-button,
        input[name="ibuprofen"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        .activity-details {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        .activity-input {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .btn {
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
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .entry-list {
            margin-top: 20px;
        }
        
        .entry-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #0077b6;
            position: relative;
        }
        
        .entry-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .entry-date {
            font-weight: bold;
            color: #0077b6;
        }
        
        .pain-indicator {
            padding: 5px 10px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
        }
        
        .pain-low { background: #28a745; }
        .pain-medium { background: #ffc107; }
        .pain-high { background: #dc3545; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 2.5em;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-label {
            opacity: 0.9;
        }
        
        .alert {
            padding: 15px;
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            color: #0c5460;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        
        .alert-warning {
            background: #fff3cd;
            border-color: #ffeeba;
            color: #856404;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .ibuprofen-helper {
            font-size: 0.85em;
            color: #6c757d;
            margin-top: 5px;
        }
        
        /* Styles pour les nouvelles statistiques */
        .wellbeing-score-container {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 15px;
            margin: 20px 0;
        }
        
        .score-circle {
            display: inline-block;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3em;
            font-weight: bold;
            margin: 20px 0;
            position: relative;
        }
        
        .score-circle small {
            font-size: 0.3em;
            color: #6c757d;
        }
        
        .score-interpretation {
            font-size: 1.2em;
            color: #495057;
            margin-top: 15px;
        }
        
        .medication-alert {
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
            display: flex;
            align-items: center;
            animation: slideIn 0.3s;
        }
        
        .medication-alert.danger {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        
        .medication-alert.warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
        }
        
        .medication-alert.info {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            color: #0c5460;
        }
        
        .medication-alert-icon {
            font-size: 2em;
            margin-right: 15px;
        }
        
        .detailed-analysis {
            margin-top: 30px;
        }
        
        .analysis-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 15px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .analysis-card h4 {
            color: #0077b6;
            margin-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .progress-bar {
            background: #e9ecef;
            height: 20px;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00b4d8 0%, #0077b6 100%);
            transition: width 0.5s;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 10px;
            color: white;
            font-size: 0.9em;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <a href="logout.php" class="logout-btn">🚪 Déconnexion</a>
            <div class="sync-status" id="syncStatus">🟢 Synchronisé</div>
            <h1>📋 Journal de Santé</h1>
            <p class="subtitle">Suivi Lomboradiculalgie L5</p>
        </header>
        
        <nav>
            <button class="nav-btn active" onclick="showSection('daily')">📝 Saisie Quotidienne</button>
            <button class="nav-btn" onclick="showSection('history')">📊 Historique</button>
            <button class="nav-btn" onclick="showSection('stats')">📈 Statistiques</button>
            <button class="nav-btn" onclick="showSection('export')">💾 Export</button>
        </nav>
        
        <div class="content">
            <!-- Section Saisie Quotidienne -->
            <div id="daily" class="section active">
                <h2>Entrée du Journal</h2>
                
                <div class="form-group" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <label for="entryDate">📅 Date de l'entrée :</label>
                    <input type="date" id="entryDate" name="entryDate" style="max-width: 200px;" onchange="checkExistingEntry()">
                    <button type="button" class="btn" onclick="setToday()" style="padding: 8px 15px; font-size: 0.9em; margin-left: 10px;">Aujourd'hui</button>
                </div>

                <div id="existingEntryWarning" class="alert alert-warning" style="display: none;">
                    ⚠️ Une entrée existe déjà pour cette date. Les données seront mises à jour.
                </div>

                <div id="noEntryInfo" class="alert" style="display: none;">
                    ℹ️ Aucune entrée pour cette date. Créez-en une nouvelle.
                </div>
                
                <form id="dailyForm">
                    <div class="form-group">
                        <label>Niveau de douleur lombaire (0-10)</label>
                        <div class="pain-scale">
                            <button type="button" class="pain-btn" data-value="0">0</button>
                            <button type="button" class="pain-btn" data-value="1">1</button>
                            <button type="button" class="pain-btn" data-value="2">2</button>
                            <button type="button" class="pain-btn" data-value="3">3</button>
                            <button type="button" class="pain-btn" data-value="4">4</button>
                            <button type="button" class="pain-btn" data-value="5">5</button>
                            <button type="button" class="pain-btn" data-value="6">6</button>
                            <button type="button" class="pain-btn" data-value="7">7</button>
                            <button type="button" class="pain-btn" data-value="8">8</button>
                            <button type="button" class="pain-btn" data-value="9">9</button>
                            <button type="button" class="pain-btn" data-value="10">10</button>
                        </div>
                        <input type="hidden" id="painLevel" name="painLevel" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Irradiation dans la jambe gauche</label>
                        <select name="legPain" required>
                            <option value="">Sélectionner...</option>
                            <option value="none">Aucune</option>
                            <option value="mild">Légère</option>
                            <option value="moderate">Modérée</option>
                            <option value="severe">Sévère</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Sensations d'endormissement</label>
                        <select name="numbness" required>
                            <option value="">Sélectionner...</option>
                            <option value="none">Aucune</option>
                            <option value="mild">Légère</option>
                            <option value="moderate">Modérée</option>
                            <option value="severe">Importante</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Symptômes associés</label>
                        <div class="checkbox-group">
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="weakness">
                                <span>Faiblesse musculaire</span>
                            </label>
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="tingling">
                                <span>Fourmillements</span>
                            </label>
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="burning">
                                <span>Sensation de brûlure</span>
                            </label>
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="stiffness">
                                <span>Raideur</span>
                            </label>
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="cramps">
                                <span>Crampes (jour)</span>
                            </label>
                            <label class="checkbox-item">
                                <input type="checkbox" name="symptoms" value="electric">
                                <span>Décharges électriques</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Qualité du sommeil</label>
                        <select name="sleep" required>
                            <option value="">Sélectionner...</option>
                            <option value="excellent">Excellent</option>
                            <option value="good">Bon</option>
                            <option value="fair">Moyen</option>
                            <option value="poor">Mauvais</option>
                            <option value="terrible">Très mauvais</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre de réveils nocturnes dus à la douleur</label>
                        <input type="number" name="nightWakeups" min="0" max="20" value="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre de crampes nocturnes</label>
                        <input type="number" name="nightCramps" min="0" max="20" value="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Médicaments pris aujourd'hui</label>
                        <div class="medication-group">
                            <div class="medication-item">
                                <label>💊 Dafalgan 1g</label>
                                <input type="number" name="dafalgan" min="0" max="10" step="1" value="0">
                            </div>
                            <div class="medication-item">
                                <label>💊 Aspégic 1000</label>
                                <input type="number" name="aspegic" min="0" max="10" step="1" value="0">
                            </div>
                            <div class="medication-item">
                                <label>💊 Ibuprofène 400mg</label>
                                <input type="text" 
                                       name="ibuprofen" 
                                       id="ibuprofenInput"
                                       pattern="[0-9]+([,\.][0-9]+)?"
                                       placeholder="0"
                                       value="0"
                                       title="Entrez un nombre (ex: 1 ou 1,5 ou 2,5)">
                                <div class="ibuprofen-helper">Ex: 1,5 pour 1½ comprimé</div>
                            </div>
                        </div>
                        <textarea name="otherMedications" placeholder="Autres médicaments..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Niveau d'activité général du jour</label>
                        <select name="activity" required>
                            <option value="">Sélectionner...</option>
                            <option value="rest">Repos complet</option>
                            <option value="minimal">Activité minimale</option>
                            <option value="light">Activité légère</option>
                            <option value="moderate">Activité modérée</option>
                            <option value="normal">Activité normale</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Activités physiques / Exercices effectués</label>
                        <div class="activity-details">
                            <div class="activity-input">
                                <div>
                                    <label>🚶 Marche (km)</label>
                                    <input type="number" name="walkingKm" min="0" max="50" step="0.1" value="0">
                                </div>
                                <div>
                                    <label>🏊 Natation (longueurs)</label>
                                    <input type="number" name="swimmingLaps" min="0" max="200" value="0">
                                </div>
                                <div>
                                    <label>🚴 Vélo (minutes)</label>
                                    <input type="number" name="bikingMinutes" min="0" max="300" value="0">
                                </div>
                                <div>
                                    <label>🧘 Étirements (minutes)</label>
                                    <input type="number" name="stretchingMinutes" min="0" max="60" value="0">
                                </div>
                            </div>
                            <textarea name="otherActivities" placeholder="Autres activités physiques (yoga, piscine thérapeutique, exercices spécifiques...)" style="margin-top: 10px;"></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Notes et observations</label>
                        <textarea name="notes" placeholder="Décrivez votre journée, événements particuliers, amélioration ou aggravation..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Humeur générale</label>
                        <select name="mood" required>
                            <option value="">Sélectionner...</option>
                            <option value="excellent">😊 Excellente</option>
                            <option value="good">🙂 Bonne</option>
                            <option value="neutral">😐 Neutre</option>
                            <option value="low">😔 Basse</option>
                            <option value="depressed">😢 Déprimée</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn" id="submitBtn">💾 Enregistrer l'entrée</button>
                </form>
            </div>
            
            <!-- Section Historique -->
            <div id="history" class="section">
                <h2>Historique des Entrées</h2>
                
                <div class="form-group">
                    <label>Filtrer par période</label>
                    <select id="periodFilter" onchange="loadHistory()">
                        <option value="all">Toutes les entrées</option>
                        <option value="week">7 derniers jours</option>
                        <option value="month">30 derniers jours</option>
                        <option value="3months">3 derniers mois</option>
                    </select>
                </div>
                
                <div id="entryList" class="entry-list">
                    <div class="loading">Chargement des données...</div>
                </div>
            </div>
            
            <!-- Section Statistiques -->
            <div id="stats" class="section">
                <h2>Tableau de Bord Avancé</h2>
                
                <!-- Sélecteur de période -->
                <div class="form-group">
                    <label>Période d'analyse</label>
                    <select id="statsPeriod" onchange="loadAdvancedStats()">
                        <option value="7">7 derniers jours</option>
                        <option value="30" selected>30 derniers jours</option>
                        <option value="90">3 mois</option>
                    </select>
                </div>
                
                <!-- Alertes médicaments -->
                <div id="medicationAlerts"></div>
                
                <!-- Score de bien-être -->
                <div class="wellbeing-score-container">
                    <h3>Score de Bien-être Global</h3>
                    <div class="score-circle">
                        <span id="wellbeingScore">--</span>
                        <small>/100</small>
                    </div>
                    <div class="score-interpretation" id="scoreInterpretation"></div>
                </div>
                
                <!-- Statistiques principales -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">📊 Évolution Douleur</div>
                        <canvas id="painChart" width="300" height="150"></canvas>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">✅ Jours Sans Douleur</div>
                        <div class="stat-value" id="goodDays">-</div>
                        <small id="goodDaysPercent"></small>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">💊 Consommation Médicaments</div>
                        <div id="medsConsumption"></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">🏃 Impact Activité</div>
                        <div id="activityImpact"></div>
                    </div>
                </div>
                
                <!-- Analyse détaillée -->
                <div class="detailed-analysis">
                    <h3>Analyses et Recommandations</h3>
                    
                    <div class="analysis-card">
                        <h4>🌙 Qualité du Sommeil</h4>
                        <div id="sleepAnalysis"></div>
                    </div>
                    
                    <div class="analysis-card">
                        <h4>📅 Patterns Hebdomadaires</h4>
                        <div id="weeklyPatterns"></div>
                    </div>
                    
                    <div class="analysis-card">
                        <h4>🎯 Activités Bénéfiques</h4>
                        <div id="beneficialActivities"></div>
                    </div>
                    
                    <div class="analysis-card">
                        <h4>💡 Insights Personnalisés</h4>
                        <div id="personalInsights"></div>
                    </div>
                </div>
            </div>
            
            <!-- Section Export -->
            <div id="export" class="section">
                <h2>Export des Données</h2>
                
                <div class="alert">
                    💡 Les données sont automatiquement synchronisées entre tous vos appareils.
                    Vous pouvez les exporter pour les partager avec votre médecin.
                </div>
                
                <div class="form-group">
                    <label>Période à exporter</label>
                    <select id="exportPeriod">
                        <option value="all">Toutes les données</option>
                        <option value="month">Dernier mois</option>
                        <option value="3months">3 derniers mois</option>
                    </select>
                </div>
                
                <button class="btn" onclick="exportData()">📥 Télécharger CSV (Excel)</button>
                <button class="btn btn-secondary" onclick="window.print()">🖨️ Imprimer</button>
            </div>
        </div>
    </div>
    
    <script>
        // Configuration de l'API
        const API_URL = 'api.php';
        
        let currentPainLevel = null;
        let currentEditDate = null;
        let entries = [];
        
        // Gestion spéciale pour l'input ibuprofène
        document.getElementById('ibuprofenInput').addEventListener('input', function(e) {
            // Remplacer les virgules par des points pour la validation
            let value = e.target.value.replace(',', '.');
            
            // Vérifier que c'est un nombre valide
            if (value && !isNaN(value)) {
                // Vérifier que c'est un multiple de 0.5
                let numValue = parseFloat(value);
                if (numValue % 0.5 !== 0) {
                    e.target.setCustomValidity('Veuillez entrer un nombre entier ou demi (ex: 1 ou 1,5 ou 2)');
                } else {
                    e.target.setCustomValidity('');
                }
            } else if (value && isNaN(value)) {
                e.target.setCustomValidity('Veuillez entrer un nombre valide');
            } else {
                e.target.setCustomValidity('');
            }
        });
        
        // Navigation
        function showSection(sectionId) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
            event.target.classList.add('active');
            
            if (sectionId === 'history') loadHistory();
            if (sectionId === 'stats') loadAdvancedStats();
        }
        
        // Mettre à jour le statut de synchronisation
        function updateSyncStatus(status) {
            const syncStatus = document.getElementById('syncStatus');
            if (status === 'syncing') {
                syncStatus.textContent = '🔄 Synchronisation...';
                syncStatus.classList.add('syncing');
            } else if (status === 'error') {
                syncStatus.textContent = '🔴 Erreur de connexion';
                syncStatus.classList.remove('syncing');
            } else {
                syncStatus.textContent = '🟢 Synchronisé';
                syncStatus.classList.remove('syncing');
            }
        }
        
        // Fonction pour définir la date à aujourd'hui
        function setToday() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('entryDate').value = today;
            document.getElementById('entryDate').max = today;
            currentEditDate = today;
            checkExistingEntry();
        }
        
        // Vérifier si une entrée existe pour la date sélectionnée
        async function checkExistingEntry() {
            const selectedDate = document.getElementById('entryDate').value;
            if (!selectedDate) return;
            
            currentEditDate = selectedDate;
            
            // Réinitialiser le formulaire
            document.getElementById('dailyForm').reset();
            document.querySelectorAll('.pain-btn').forEach(b => b.classList.remove('selected'));
            currentPainLevel = null;
            
            // Masquer les alertes
            document.getElementById('existingEntryWarning').style.display = 'none';
            document.getElementById('noEntryInfo').style.display = 'none';
            
            try {
                const response = await fetch(API_URL + '?action=checkDate&date=' + selectedDate);
                const result = await response.json();
                
                if (result.exists && result.data) {
                    // Une entrée existe, charger les données
                    document.getElementById('existingEntryWarning').style.display = 'block';
                    
                    // Remplir le formulaire avec les données existantes
                    loadFormData(result.data);
                } else {
                    // Aucune entrée pour cette date
                    document.getElementById('noEntryInfo').style.display = 'block';
                    
                    // Remettre les valeurs par défaut
                    document.getElementById('entryDate').value = selectedDate;
                }
            } catch (error) {
                console.error('Erreur lors de la vérification:', error);
            }
        }
        
        // Charger les données dans le formulaire
        function loadFormData(data) {
            // Niveau de douleur
            if (data.painLevel !== undefined) {
                document.querySelectorAll('.pain-btn').forEach(btn => {
                    if (btn.dataset.value == data.painLevel) {
                        btn.click();
                    }
                });
            }
            
            // Champs select
            if (data.legPain) document.querySelector('[name="legPain"]').value = data.legPain;
            if (data.numbness) document.querySelector('[name="numbness"]').value = data.numbness;
            if (data.sleep) document.querySelector('[name="sleep"]').value = data.sleep;
            if (data.activity) document.querySelector('[name="activity"]').value = data.activity;
            if (data.mood) document.querySelector('[name="mood"]').value = data.mood;
            
            // Champs numériques
            document.querySelector('[name="nightWakeups"]').value = data.nightWakeups || 0;
            document.querySelector('[name="nightCramps"]').value = data.nightCramps || 0;
            
            // Médicaments
            if (data.medications) {
                document.querySelector('[name="dafalgan"]').value = data.medications.dafalgan || 0;
                document.querySelector('[name="aspegic"]').value = data.medications.aspegic || 0;
                // Pour l'ibuprofène, convertir le point en virgule pour l'affichage
                let ibuprofenValue = data.medications.ibuprofen || 0;
                document.getElementById('ibuprofenInput').value = String(ibuprofenValue).replace('.', ',');
                document.querySelector('[name="otherMedications"]').value = data.medications.other || '';
            }
            
            // Activités
            if (data.activityDetails) {
                document.querySelector('[name="walkingKm"]').value = data.activityDetails.walkingKm || 0;
                document.querySelector('[name="swimmingLaps"]').value = data.activityDetails.swimmingLaps || 0;
                document.querySelector('[name="bikingMinutes"]').value = data.activityDetails.bikingMinutes || 0;
                document.querySelector('[name="stretchingMinutes"]').value = data.activityDetails.stretchingMinutes || 0;
                document.querySelector('[name="otherActivities"]').value = data.activityDetails.other || '';
            }
            
            // Symptômes (checkboxes)
            if (data.symptoms && Array.isArray(data.symptoms)) {
                document.querySelectorAll('[name="symptoms"]').forEach(cb => {
                    cb.checked = data.symptoms.includes(cb.value);
                });
            }
            
            // Notes
            if (data.notes) document.querySelector('[name="notes"]').value = data.notes;
        }
        
        // Échelle de douleur
        document.querySelectorAll('.pain-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.pain-btn').forEach(b => b.classList.remove('selected'));
                this.classList.add('selected');
                currentPainLevel = this.dataset.value;
                document.getElementById('painLevel').value = currentPainLevel;
            });
        });
        
        // Soumission du formulaire
        document.getElementById('dailyForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (!currentPainLevel) {
                alert('Veuillez sélectionner un niveau de douleur');
                return;
            }
            
            const selectedDate = document.getElementById('entryDate').value;
            if (!selectedDate) {
                alert('Veuillez sélectionner une date');
                return;
            }
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.textContent = '⏳ Enregistrement...';
            
            updateSyncStatus('syncing');
            
            const formData = new FormData(this);
            
            // Traiter spécialement l'ibuprofène : remplacer la virgule par un point
            let ibuprofenValue = document.getElementById('ibuprofenInput').value;
            ibuprofenValue = ibuprofenValue.replace(',', '.');
            if (!ibuprofenValue || isNaN(ibuprofenValue)) {
                ibuprofenValue = 0;
            }
            
            const entry = {
                entryDate: selectedDate,
                painLevel: currentPainLevel,
                legPain: formData.get('legPain'),
                numbness: formData.get('numbness'),
                symptoms: Array.from(formData.getAll('symptoms')),
                sleep: formData.get('sleep'),
                nightWakeups: formData.get('nightWakeups'),
                nightCramps: formData.get('nightCramps'),
                medications: {
                    dafalgan: formData.get('dafalgan') || 0,
                    aspegic: formData.get('aspegic') || 0,
                    ibuprofen: parseFloat(ibuprofenValue) || 0,
                    other: formData.get('otherMedications')
                },
                activity: formData.get('activity'),
                activityDetails: {
                    walkingKm: formData.get('walkingKm') || 0,
                    swimmingLaps: formData.get('swimmingLaps') || 0,
                    bikingMinutes: formData.get('bikingMinutes') || 0,
                    stretchingMinutes: formData.get('stretchingMinutes') || 0,
                    other: formData.get('otherActivities')
                },
                notes: formData.get('notes'),
                mood: formData.get('mood')
            };
            
            try {
                const response = await fetch(API_URL + '?action=save', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(entry)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('✅ ' + (result.message || 'Entrée enregistrée avec succès!'));
                    updateSyncStatus('ok');
                    
                    // Mettre à jour l'affichage pour montrer que l'entrée existe maintenant
                    document.getElementById('noEntryInfo').style.display = 'none';
                    document.getElementById('existingEntryWarning').style.display = 'block';
                } else {
                    alert('❌ Erreur lors de l\'enregistrement');
                    updateSyncStatus('error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('❌ Erreur de connexion au serveur');
                updateSyncStatus('error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = '💾 Enregistrer l\'entrée';
            }
        });
        
        // Traduction des valeurs
        function translateValue(value) {
            const translations = {
                'none': 'Aucune',
                'mild': 'Légère',
                'moderate': 'Modérée',
                'severe': 'Sévère',
                'excellent': '😊 Excellent',
                'good': '🙂 Bon',
                'fair': '😐 Moyen',
                'poor': '😔 Mauvais',
                'terrible': '😢 Très mauvais',
                'rest': 'Repos complet',
                'minimal': 'Activité minimale',
                'light': 'Activité légère',
                'normal': 'Activité normale',
                'neutral': '😐 Neutre',
                'low': '😔 Basse',
                'depressed': '😢 Déprimée',
                // TRADUCTIONS DES SYMPTÔMES
                'weakness': 'Faiblesse musculaire',
                'tingling': 'Fourmillements',
                'burning': 'Sensation de brûlure',
                'stiffness': 'Raideur',
                'cramps': 'Crampes (jour)',
                'electric': 'Décharges électriques'
            };
            return translations[value] || value;
        }
        
        // Fonction pour traduire un tableau de symptômes
        function translateSymptoms(symptoms) {
            if (!symptoms || !Array.isArray(symptoms)) return [];
            return symptoms.map(symptom => translateValue(symptom));
        }
        
        // Charger l'historique
        async function loadHistory() {
            const list = document.getElementById('entryList');
            list.innerHTML = '<div class="loading">Chargement des données...</div>';
            
            updateSyncStatus('syncing');
            
            const period = document.getElementById('periodFilter').value;
            
            try {
                const response = await fetch(API_URL + '?action=load&period=' + period);
                entries = await response.json();
                
                if (entries.length === 0) {
                    list.innerHTML = '<p>Aucune entrée pour cette période.</p>';
                    updateSyncStatus('ok');
                    return;
                }
                
                list.innerHTML = entries.map(entry => {
                    const date = new Date(entry.date);
                    const painClass = entry.painLevel <= 3 ? 'pain-low' : 
                                     entry.painLevel <= 6 ? 'pain-medium' : 'pain-high';
                    
                    let medicationsText = [];
                    if (entry.medications.dafalgan > 0) medicationsText.push(`Dafalgan: ${entry.medications.dafalgan}`);
                    if (entry.medications.aspegic > 0) medicationsText.push(`Aspégic: ${entry.medications.aspegic}`);
                    if (entry.medications.ibuprofen > 0) {
                        // Formater l'ibuprofène avec une virgule pour l'affichage
                        let ibuValue = String(entry.medications.ibuprofen).replace('.', ',');
                        medicationsText.push(`Ibuprofène: ${ibuValue}`);
                    }
                    if (entry.medications.other) medicationsText.push(entry.medications.other);
                    
                    let activitiesText = [];
                    if (entry.activityDetails.walkingKm > 0) activitiesText.push(`Marche: ${entry.activityDetails.walkingKm}km`);
                    if (entry.activityDetails.swimmingLaps > 0) activitiesText.push(`Natation: ${entry.activityDetails.swimmingLaps} longueurs`);
                    if (entry.activityDetails.bikingMinutes > 0) activitiesText.push(`Vélo: ${entry.activityDetails.bikingMinutes}min`);
                    if (entry.activityDetails.stretchingMinutes > 0) activitiesText.push(`Étirements: ${entry.activityDetails.stretchingMinutes}min`);
                    
                    // TRADUCTION DES SYMPTÔMES
                    const translatedSymptoms = translateSymptoms(entry.symptoms);
                    
                    return `
                        <div class="entry-card">
                            <div class="entry-header">
                                <span class="entry-date">${date.toLocaleDateString('fr-FR')}</span>
                                <span class="pain-indicator ${painClass}">Douleur: ${entry.painLevel}/10</span>
                            </div>
                            <p><strong>Jambe:</strong> ${translateValue(entry.legPain)}</p>
                            <p><strong>Endormissement:</strong> ${translateValue(entry.numbness)}</p>
                            <p><strong>Sommeil:</strong> ${translateValue(entry.sleep)} (${entry.nightWakeups} réveils, ${entry.nightCramps || 0} crampes)</p>
                            <p><strong>Activité:</strong> ${translateValue(entry.activity)}</p>
                            ${activitiesText.length ? `<p><strong>Exercices:</strong> ${activitiesText.join(', ')}</p>` : ''}
                            ${translatedSymptoms.length ? `<p><strong>Symptômes:</strong> ${translatedSymptoms.join(', ')}</p>` : ''}
                            ${medicationsText.length ? `<p><strong>Médicaments:</strong> ${medicationsText.join(', ')}</p>` : ''}
                            ${entry.notes ? `<p><strong>Notes:</strong> ${entry.notes}</p>` : ''}
                            <p><strong>Humeur:</strong> ${translateValue(entry.mood)}</p>
                        </div>
                    `;
                }).join('');
                
                updateSyncStatus('ok');
                
            } catch (error) {
                console.error('Erreur:', error);
                list.innerHTML = '<p>❌ Erreur lors du chargement des données</p>';
                updateSyncStatus('error');
            }
        }
        
        // Charger les statistiques avancées
        async function loadAdvancedStats() {
            const period = document.getElementById('statsPeriod').value;
            
            try {
                const response = await fetch(API_URL + '?action=advanced-stats&period=' + period);
                const stats = await response.json();
                
                // Afficher les alertes médicaments
                displayMedicationAlerts(stats.medicationAlerts);
                
                // Afficher le score de bien-être
                displayWellbeingScore(stats.wellbeingScore);
                
                // Graphique d'évolution de la douleur
                displayPainChart(stats.evolution);
                
                // Jours sans douleur
                displayGoodDays(stats.goodDays, period);
                
                // Consommation de médicaments
                displayMedicationConsumption(stats.medicationStats);
                
                // Impact de l'activité
                displayActivityImpact(stats.activityStats);
                
                // Qualité du sommeil
                displaySleepAnalysis(stats.qualityOfLife);
                
                // Patterns hebdomadaires
                displayWeeklyPatterns(stats.patterns);
                
                // Activités bénéfiques
                displayBeneficialActivities(stats.activityStats);
                
                // Insights personnalisés
                displayPersonalInsights(stats);
                
            } catch (error) {
                console.error('Erreur:', error);
            }
        }
        
        // Afficher les alertes médicaments
        function displayMedicationAlerts(alerts) {
            const container = document.getElementById('medicationAlerts');
            
            if (!alerts || alerts.length === 0) {
                container.innerHTML = '<div class="medication-alert info"><span class="medication-alert-icon">✅</span><div><strong>Bon usage des médicaments</strong><br>Votre consommation de médicaments est dans les limites recommandées.</div></div>';
                return;
            }
            
            container.innerHTML = alerts.map(alert => `
                <div class="medication-alert ${alert.type}">
                    <span class="medication-alert-icon">${alert.level === 3 ? '⚠️' : '⚡'}</span>
                    <div>
                        <strong>${alert.medication}</strong><br>
                        ${alert.message}
                    </div>
                </div>
            `).join('');
        }
        
        // Afficher le score de bien-être
        function displayWellbeingScore(score) {
            document.getElementById('wellbeingScore').textContent = score;
            
            let interpretation = '';
            let color = '';
            
            if (score >= 80) {
                interpretation = 'Excellent ! Continuez ainsi 🌟';
                color = '#28a745';
            } else if (score >= 60) {
                interpretation = 'Bon état général 👍';
                color = '#00b4d8';
            } else if (score >= 40) {
                interpretation = 'État moyen, des améliorations sont possibles 💪';
                color = '#ffc107';
            } else {
                interpretation = 'Période difficile, consultez votre médecin 🏥';
                color = '#dc3545';
            }
            
            document.getElementById('scoreInterpretation').innerHTML = interpretation;
            document.querySelector('.score-circle').style.border = `5px solid ${color}`;
        }
        
        // Graphique d'évolution de la douleur (simplifié)
        function displayPainChart(evolution) {
            const canvas = document.getElementById('painChart');
            const ctx = canvas.getContext('2d');
            
            if (!evolution || evolution.length === 0) return;
            
            // Graphique simple en barres
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const barWidth = canvas.width / evolution.length;
            
            evolution.forEach((entry, index) => {
                const height = (entry.pain_level / 10) * canvas.height;
                const x = index * barWidth;
                const y = canvas.height - height;
                
                // Couleur selon le niveau de douleur
                if (entry.pain_level <= 3) ctx.fillStyle = '#28a745';
                else if (entry.pain_level <= 6) ctx.fillStyle = '#ffc107';
                else ctx.fillStyle = '#dc3545';
                
                ctx.fillRect(x, y, barWidth - 2, height);
            });
        }
        
        // Jours sans douleur
        function displayGoodDays(goodDays, period) {
            document.getElementById('goodDays').textContent = goodDays;
            const percent = Math.round((goodDays / period) * 100);
            document.getElementById('goodDaysPercent').textContent = `(${percent}% de la période)`;
        }
        
        // Consommation de médicaments
        function displayMedicationConsumption(stats) {
            const html = `
                <div style="font-size: 0.9em;">
                    <div>Dafalgan : ${Math.round(stats.avg_dafalgan * 10) / 10}g/jour</div>
                    <div>Aspégic : ${Math.round(stats.avg_aspegic * 10) / 10}g/jour</div>
                    <div>Ibuprofène : ${Math.round(stats.avg_ibuprofen * 4) / 10}g/jour</div>
                    <div style="margin-top: 10px; color: #28a745;">
                        <strong>${stats.days_without_meds}</strong> jours sans médicaments
                    </div>
                </div>
            `;
            document.getElementById('medsConsumption').innerHTML = html;
        }
        
        // Impact de l'activité
        function displayActivityImpact(stats) {
            const painActive = Math.round(stats.pain_when_active * 10) / 10 || 'N/A';
            const painRest = Math.round(stats.pain_when_rest * 10) / 10 || 'N/A';
            
            let recommendation = '';
            if (painActive < painRest) {
                recommendation = '✅ L\'activité semble réduire votre douleur';
            } else if (painActive > painRest) {
                recommendation = '⚠️ Adaptez votre niveau d\'activité';
            } else {
                recommendation = '➡️ Pas de différence notable';
            }
            
            const html = `
                <div style="font-size: 0.9em;">
                    <div>Douleur au repos : ${painRest}/10</div>
                    <div>Douleur en activité : ${painActive}/10</div>
                    <div style="margin-top: 10px; font-weight: bold;">
                        ${recommendation}
                    </div>
                </div>
            `;
            document.getElementById('activityImpact').innerHTML = html;
        }
        
        // Analyse du sommeil
        function displaySleepAnalysis(stats) {
            const sleepScore = Math.round(stats.avg_sleep_score * 20) || 0;
            const avgWakeups = Math.round(stats.avg_night_wakeups * 10) / 10;
            
            const html = `
                <div class="progress-bar">
                    <div class="progress-fill" style="width: ${sleepScore}%">${sleepScore}%</div>
                </div>
                <p>Réveils nocturnes moyens : ${avgWakeups}</p>
                <p>Crampes nocturnes totales : ${stats.total_night_cramps}</p>
            `;
            document.getElementById('sleepAnalysis').innerHTML = html;
        }
        
        // Patterns hebdomadaires
        function displayWeeklyPatterns(patterns) {
            if (!patterns || patterns.length === 0) {
                document.getElementById('weeklyPatterns').innerHTML = '<p>Pas assez de données</p>';
                return;
            }
            
            const dayTranslations = {
                'Monday': 'Lundi',
                'Tuesday': 'Mardi',
                'Wednesday': 'Mercredi',
                'Thursday': 'Jeudi',
                'Friday': 'Vendredi',
                'Saturday': 'Samedi',
                'Sunday': 'Dimanche'
            };
            
            const html = patterns.map(day => {
                const avgPain = Math.round(day.avg_pain * 10) / 10;
                const dayName = dayTranslations[day.day_name] || day.day_name;
                return `<div>${dayName} : ${avgPain}/10</div>`;
            }).join('');
            
            document.getElementById('weeklyPatterns').innerHTML = html;
        }
        
        // Activités bénéfiques
        function displayBeneficialActivities(stats) {
            const activities = [];
            if (stats.total_walking > 0) activities.push(`Marche : ${Math.round(stats.total_walking)}km`);
            if (stats.total_swimming > 0) activities.push(`Natation : ${stats.total_swimming} longueurs`);
            if (stats.total_biking > 0) activities.push(`Vélo : ${stats.total_biking} minutes`);
            if (stats.total_stretching > 0) activities.push(`Étirements : ${stats.total_stretching} minutes`);
            
            const html = activities.length > 0 
                ? '<ul>' + activities.map(a => `<li>${a}</li>`).join('') + '</ul>'
                : '<p>Augmentez votre activité physique progressivement</p>';
            
            document.getElementById('beneficialActivities').innerHTML = html;
        }
        
        // Insights personnalisés
        function displayPersonalInsights(stats) {
            const insights = [];
            
            // Analyse de la tendance
            if (stats.weekComparison) {
                if (stats.weekComparison.current_week < stats.weekComparison.last_week) {
                    insights.push('📈 Amélioration notable cette semaine !');
                } else if (stats.weekComparison.current_week > stats.weekComparison.last_week) {
                    insights.push('📉 Augmentation de la douleur cette semaine');
                }
            }
            
            // Recommandations basées sur les médicaments
            if (stats.medicationStats.days_without_meds > 3) {
                insights.push('💪 Excellente gestion sans médicaments');
            }
            
            // Recommandations activité
            if (stats.activityStats.total_walking < 7) {
                insights.push('🚶 Essayez d\'augmenter la marche quotidienne');
            }
            
            // Recommandations sommeil
            if (stats.qualityOfLife.avg_sleep_score < 3) {
                insights.push('😴 Le sommeil nécessite une attention particulière');
            }
            
            const html = insights.length > 0
                ? '<ul>' + insights.map(i => `<li>${i}</li>`).join('') + '</ul>'
                : '<p>Continuez votre suivi régulier</p>';
            
            document.getElementById('personalInsights').innerHTML = html;
        }
        
        // Export des données
        async function exportData() {
            updateSyncStatus('syncing');
            
            const period = document.getElementById('exportPeriod').value;
            
            try {
                const response = await fetch(API_URL + '?action=load&period=' + period);
                const data = await response.json();
                
                if (data.length === 0) {
                    alert('Aucune donnée à exporter pour cette période');
                    return;
                }
                
                // Créer le CSV avec conversion des virgules et traduction des symptômes
                const headers = ['Date', 'Douleur', 'Jambe', 'Endormissement', 'Sommeil', 'Réveils', 'Crampes', 'Activité', 'Marche(km)', 'Natation', 'Dafalgan', 'Aspégic', 'Ibuprofène', 'Symptômes', 'Notes'];
                const rows = data.map(e => {
                    // Traduire les symptômes pour l'export
                    const symptomsList = translateSymptoms(e.symptoms || []);
                    
                    return [
                        new Date(e.date).toLocaleDateString('fr-FR'),
                        e.painLevel,
                        translateValue(e.legPain),
                        translateValue(e.numbness),
                        translateValue(e.sleep),
                        e.nightWakeups,
                        e.nightCramps || 0,
                        translateValue(e.activity),
                        e.activityDetails?.walkingKm || 0,
                        e.activityDetails?.swimmingLaps || 0,
                        e.medications?.dafalgan || 0,
                        e.medications?.aspegic || 0,
                        String(e.medications?.ibuprofen || 0).replace('.', ','), // Convertir le point en virgule pour Excel
                        symptomsList.join('; '), // Symptômes traduits
                        (e.notes || '').replace(/,/g, ';')
                    ];
                });
                
                const csv = [headers, ...rows].map(row => row.join(',')).join('\n');
                
                // Télécharger le fichier
                const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `journal-sante-${new Date().toISOString().split('T')[0]}.csv`;
                a.click();
                URL.revokeObjectURL(url);
                
                updateSyncStatus('ok');
                
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'export');
                updateSyncStatus('error');
            }
        }
        
        // Au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            setToday();
        });
    </script>
</body>
</html>