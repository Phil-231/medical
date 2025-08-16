<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

// Récupérer l'action demandée
$action = $_GET['action'] ?? '';

switch($action) {
    
    case 'save':
        // Sauvegarder une nouvelle entrée
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Méthode non autorisée']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Utiliser la date fournie ou aujourd'hui par défaut
        $entry_date = $data['entryDate'] ?? date('Y-m-d');
        
        try {
            // Vérifier si une entrée existe déjà pour cette date
            $check_sql = "SELECT id FROM health_entries WHERE entry_date = :entry_date LIMIT 1";
            $stmt = $pdo->prepare($check_sql);
            $stmt->execute([':entry_date' => $entry_date]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Mettre à jour l'entrée existante
                $sql = "UPDATE health_entries SET 
                    pain_level = :pain_level,
                    leg_pain = :leg_pain,
                    numbness = :numbness,
                    symptoms = :symptoms,
                    sleep_quality = :sleep_quality,
                    night_wakeups = :night_wakeups,
                    night_cramps = :night_cramps,
                    dafalgan = :dafalgan,
                    aspegic = :aspegic,
                    ibuprofen = :ibuprofen,
                    other_medications = :other_medications,
                    activity_level = :activity_level,
                    walking_km = :walking_km,
                    swimming_laps = :swimming_laps,
                    biking_minutes = :biking_minutes,
                    stretching_minutes = :stretching_minutes,
                    other_activities = :other_activities,
                    notes = :notes,
                    mood = :mood
                WHERE id = :id";
                
                $stmt = $pdo->prepare($sql);
                $params = [
                    ':id' => $existing['id'],
                    ':pain_level' => $data['painLevel'],
                    ':leg_pain' => $data['legPain'],
                    ':numbness' => $data['numbness'],
                    ':symptoms' => json_encode($data['symptoms'] ?? []),
                    ':sleep_quality' => $data['sleep'],
                    ':night_wakeups' => $data['nightWakeups'],
                    ':night_cramps' => $data['nightCramps'],
                    ':dafalgan' => $data['medications']['dafalgan'] ?? 0,
                    ':aspegic' => $data['medications']['aspegic'] ?? 0,
                    ':ibuprofen' => $data['medications']['ibuprofen'] ?? 0,
                    ':other_medications' => $data['medications']['other'] ?? '',
                    ':activity_level' => $data['activity'],
                    ':walking_km' => $data['activityDetails']['walkingKm'] ?? 0,
                    ':swimming_laps' => $data['activityDetails']['swimmingLaps'] ?? 0,
                    ':biking_minutes' => $data['activityDetails']['bikingMinutes'] ?? 0,
                    ':stretching_minutes' => $data['activityDetails']['stretchingMinutes'] ?? 0,
                    ':other_activities' => $data['activityDetails']['other'] ?? '',
                    ':notes' => $data['notes'] ?? '',
                    ':mood' => $data['mood']
                ];
                
                $stmt->execute($params);
                echo json_encode(['success' => true, 'message' => 'Entrée mise à jour pour le ' . date('d/m/Y', strtotime($entry_date)), 'id' => $existing['id']]);
            } else {
                // Créer une nouvelle entrée
                $sql = "INSERT INTO health_entries (
                    entry_date, pain_level, leg_pain, numbness, symptoms,
                    sleep_quality, night_wakeups, night_cramps,
                    dafalgan, aspegic, ibuprofen, other_medications,
                    activity_level, walking_km, swimming_laps, 
                    biking_minutes, stretching_minutes, other_activities,
                    notes, mood
                ) VALUES (
                    :entry_date, :pain_level, :leg_pain, :numbness, :symptoms,
                    :sleep_quality, :night_wakeups, :night_cramps,
                    :dafalgan, :aspegic, :ibuprofen, :other_medications,
                    :activity_level, :walking_km, :swimming_laps,
                    :biking_minutes, :stretching_minutes, :other_activities,
                    :notes, :mood
                )";
                
                $stmt = $pdo->prepare($sql);
                
                $stmt->execute([
                    ':entry_date' => $entry_date,
                    ':pain_level' => $data['painLevel'],
                    ':leg_pain' => $data['legPain'],
                    ':numbness' => $data['numbness'],
                    ':symptoms' => json_encode($data['symptoms'] ?? []),
                    ':sleep_quality' => $data['sleep'],
                    ':night_wakeups' => $data['nightWakeups'],
                    ':night_cramps' => $data['nightCramps'],
                    ':dafalgan' => $data['medications']['dafalgan'] ?? 0,
                    ':aspegic' => $data['medications']['aspegic'] ?? 0,
                    ':ibuprofen' => $data['medications']['ibuprofen'] ?? 0,
                    ':other_medications' => $data['medications']['other'] ?? '',
                    ':activity_level' => $data['activity'],
                    ':walking_km' => $data['activityDetails']['walkingKm'] ?? 0,
                    ':swimming_laps' => $data['activityDetails']['swimmingLaps'] ?? 0,
                    ':biking_minutes' => $data['activityDetails']['bikingMinutes'] ?? 0,
                    ':stretching_minutes' => $data['activityDetails']['stretchingMinutes'] ?? 0,
                    ':other_activities' => $data['activityDetails']['other'] ?? '',
                    ':notes' => $data['notes'] ?? '',
                    ':mood' => $data['mood']
                ]);
                
                echo json_encode(['success' => true, 'message' => 'Nouvelle entrée créée pour le ' . date('d/m/Y', strtotime($entry_date)), 'id' => $pdo->lastInsertId()]);
            }
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la sauvegarde']);
        }
        break;
        
    case 'load':
        // Charger toutes les entrées
        $period = $_GET['period'] ?? 'all';
        
        $where = '';
        if ($period === 'week') {
            $where = 'WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)';
        } elseif ($period === 'month') {
            $where = 'WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)';
        } elseif ($period === '3months') {
            $where = 'WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)';
        }
        
        try {
            $sql = "SELECT * FROM health_entries $where ORDER BY entry_date DESC, id DESC";
            $stmt = $pdo->query($sql);
            $entries = [];
            
            while ($row = $stmt->fetch()) {
                $entryDate = $row['entry_date'];
                $entryTime = $row['entry_time'] ?? '00:00:00';
                
                $entries[] = [
                    'id' => $row['id'],
                    'date' => $entryDate,
                    'datetime' => $entryDate . ' ' . $entryTime,
                    'painLevel' => $row['pain_level'],
                    'legPain' => $row['leg_pain'],
                    'numbness' => $row['numbness'],
                    'symptoms' => json_decode($row['symptoms'] ?? '[]'),
                    'sleep' => $row['sleep_quality'],
                    'nightWakeups' => $row['night_wakeups'],
                    'nightCramps' => $row['night_cramps'],
                    'medications' => [
                        'dafalgan' => $row['dafalgan'],
                        'aspegic' => $row['aspegic'],
                        'ibuprofen' => $row['ibuprofen'],
                        'other' => $row['other_medications']
                    ],
                    'activity' => $row['activity_level'],
                    'activityDetails' => [
                        'walkingKm' => $row['walking_km'],
                        'swimmingLaps' => $row['swimming_laps'],
                        'bikingMinutes' => $row['biking_minutes'],
                        'stretchingMinutes' => $row['stretching_minutes'],
                        'other' => $row['other_activities']
                    ],
                    'notes' => $row['notes'],
                    'mood' => $row['mood']
                ];
            }
            
            echo json_encode($entries);
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du chargement']);
        }
        break;
        
    case 'checkDate':
        // Vérifier si une entrée existe pour une date spécifique
        $date = $_GET['date'] ?? date('Y-m-d');
        
        try {
            $sql = "SELECT id, pain_level, leg_pain, numbness, symptoms, sleep_quality, night_wakeups, 
                    night_cramps, dafalgan, aspegic, ibuprofen, other_medications, activity_level,
                    walking_km, swimming_laps, biking_minutes, stretching_minutes, other_activities,
                    notes, mood 
                    FROM health_entries WHERE entry_date = :date LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':date' => $date]);
            $entry = $stmt->fetch();
            
            if ($entry) {
                echo json_encode([
                    'exists' => true, 
                    'data' => [
                        'painLevel' => $entry['pain_level'],
                        'legPain' => $entry['leg_pain'],
                        'numbness' => $entry['numbness'],
                        'symptoms' => json_decode($entry['symptoms'] ?? '[]'),
                        'sleep' => $entry['sleep_quality'],
                        'nightWakeups' => $entry['night_wakeups'],
                        'nightCramps' => $entry['night_cramps'],
                        'medications' => [
                            'dafalgan' => $entry['dafalgan'],
                            'aspegic' => $entry['aspegic'],
                            'ibuprofen' => $entry['ibuprofen'],
                            'other' => $entry['other_medications']
                        ],
                        'activity' => $entry['activity_level'],
                        'activityDetails' => [
                            'walkingKm' => $entry['walking_km'],
                            'swimmingLaps' => $entry['swimming_laps'],
                            'bikingMinutes' => $entry['biking_minutes'],
                            'stretchingMinutes' => $entry['stretching_minutes'],
                            'other' => $entry['other_activities']
                        ],
                        'notes' => $entry['notes'],
                        'mood' => $entry['mood']
                    ]
                ]);
            } else {
                echo json_encode(['exists' => false]);
            }
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur']);
        }
        break;
        
    case 'delete':
        // Supprimer une entrée
        $id = $_GET['id'] ?? 0;
        
        try {
            $sql = "DELETE FROM health_entries WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            echo json_encode(['success' => true]);
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors de la suppression']);
        }
        break;
        
    case 'today':
        // Vérifier s'il y a déjà une entrée aujourd'hui
        try {
            $sql = "SELECT id, pain_level, leg_pain, numbness, sleep_quality, mood 
                    FROM health_entries WHERE entry_date = CURDATE() LIMIT 1";
            $stmt = $pdo->query($sql);
            $exists = $stmt->fetch();
            
            if ($exists) {
                echo json_encode(['exists' => true, 'data' => $exists]);
            } else {
                echo json_encode(['exists' => false]);
            }
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur']);
        }
        break;
        
    case 'advanced-stats':
        // NOUVELLES STATISTIQUES AVANCÉES
        try {
            $period = $_GET['period'] ?? '30'; // Par défaut 30 jours
            
            // 1. ÉVOLUTION DE LA DOULEUR
            $sql_evolution = "SELECT entry_date, pain_level 
                            FROM health_entries 
                            WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)
                            ORDER BY entry_date ASC";
            $stmt = $pdo->prepare($sql_evolution);
            $stmt->execute([':period' => $period]);
            $evolution = $stmt->fetchAll();
            
            // 2. JOURS SANS DOULEUR OU DOULEUR FAIBLE
            $sql_good_days = "SELECT COUNT(*) as count 
                            FROM health_entries 
                            WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)
                            AND pain_level <= 3";
            $stmt = $pdo->prepare($sql_good_days);
            $stmt->execute([':period' => $period]);
            $good_days = $stmt->fetch()['count'];
            
            // 3. CONSOMMATION DE MÉDICAMENTS
            $sql_meds = "SELECT 
                        SUM(dafalgan) as total_dafalgan,
                        SUM(aspegic) as total_aspegic,
                        SUM(ibuprofen) as total_ibuprofen,
                        AVG(dafalgan) as avg_dafalgan,
                        AVG(aspegic) as avg_aspegic,
                        AVG(ibuprofen) as avg_ibuprofen,
                        COUNT(CASE WHEN dafalgan = 0 AND aspegic = 0 AND ibuprofen = 0 THEN 1 END) as days_without_meds
                        FROM health_entries 
                        WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)";
            $stmt = $pdo->prepare($sql_meds);
            $stmt->execute([':period' => $period]);
            $meds_stats = $stmt->fetch();
            
            // 4. CORRÉLATION ACTIVITÉ/DOULEUR
            $sql_activity = "SELECT 
                            AVG(CASE WHEN activity_level IN ('moderate', 'normal') THEN pain_level END) as pain_when_active,
                            AVG(CASE WHEN activity_level IN ('rest', 'minimal') THEN pain_level END) as pain_when_rest,
                            SUM(walking_km) as total_walking,
                            SUM(swimming_laps) as total_swimming,
                            SUM(biking_minutes) as total_biking,
                            SUM(stretching_minutes) as total_stretching
                            FROM health_entries 
                            WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)";
            $stmt = $pdo->prepare($sql_activity);
            $stmt->execute([':period' => $period]);
            $activity_stats = $stmt->fetch();
            
            // 5. QUALITÉ DE VIE
            $sql_qol = "SELECT 
                        AVG(CASE 
                            WHEN sleep_quality = 'excellent' THEN 5
                            WHEN sleep_quality = 'good' THEN 4
                            WHEN sleep_quality = 'fair' THEN 3
                            WHEN sleep_quality = 'poor' THEN 2
                            WHEN sleep_quality = 'terrible' THEN 1
                        END) as avg_sleep_score,
                        AVG(night_wakeups) as avg_night_wakeups,
                        SUM(night_cramps) as total_night_cramps,
                        AVG(CASE 
                            WHEN mood = 'excellent' THEN 5
                            WHEN mood = 'good' THEN 4
                            WHEN mood = 'neutral' THEN 3
                            WHEN mood = 'low' THEN 2
                            WHEN mood = 'depressed' THEN 1
                        END) as avg_mood_score
                        FROM health_entries 
                        WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)";
            $stmt = $pdo->prepare($sql_qol);
            $stmt->execute([':period' => $period]);
            $qol_stats = $stmt->fetch();
            
            // 6. PATTERNS ET TENDANCES
            $sql_patterns = "SELECT 
                            DAYNAME(entry_date) as day_name,
                            AVG(pain_level) as avg_pain,
                            COUNT(*) as count
                            FROM health_entries 
                            WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL :period DAY)
                            GROUP BY DAYOFWEEK(entry_date), DAYNAME(entry_date)
                            ORDER BY DAYOFWEEK(entry_date)";
            $stmt = $pdo->prepare($sql_patterns);
            $stmt->execute([':period' => $period]);
            $patterns = $stmt->fetchAll();
            
            // 7. COMPARAISON SEMAINES
            $sql_week_comparison = "SELECT 
                                    AVG(CASE WHEN entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN pain_level END) as current_week,
                                    AVG(CASE WHEN entry_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                                        AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) THEN pain_level END) as last_week
                                    FROM health_entries 
                                    WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)";
            $week_comp = $pdo->query($sql_week_comparison)->fetch();
            
            // 8. ALERTES MÉDICAMENTS
            $sql_recent_meds = "SELECT 
                                dafalgan, aspegic, ibuprofen, entry_date
                                FROM health_entries 
                                WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                                ORDER BY entry_date DESC";
            $stmt = $pdo->query($sql_recent_meds);
            $recent_meds = $stmt->fetchAll();
            
            $medication_alerts = checkMedicationAlerts($recent_meds);
            
            // Calculer le score de bien-être global
            $wellbeing_score = calculateWellbeingScore($evolution, $qol_stats, $meds_stats);
            
            echo json_encode([
                'evolution' => $evolution,
                'goodDays' => $good_days,
                'medicationStats' => $meds_stats,
                'activityStats' => $activity_stats,
                'qualityOfLife' => $qol_stats,
                'patterns' => $patterns,
                'weekComparison' => $week_comp,
                'medicationAlerts' => $medication_alerts,
                'wellbeingScore' => $wellbeing_score
            ]);
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du calcul des statistiques avancées']);
        }
        break;
        
    case 'stats':
        // Statistiques basiques (conservées pour compatibilité)
        try {
            $sql7days = "SELECT AVG(pain_level) as avg_pain, SUM(night_cramps) as total_cramps 
                         FROM health_entries 
                         WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $stmt = $pdo->query($sql7days);
            $stats7 = $stmt->fetch();
            
            $sqlTotal = "SELECT COUNT(*) as total FROM health_entries";
            $stmt = $pdo->query($sqlTotal);
            $total = $stmt->fetch();
            
            $sqlRecent = "SELECT AVG(pain_level) as avg 
                          FROM health_entries 
                          WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $stmt = $pdo->query($sqlRecent);
            $recent = $stmt->fetch();
            
            $sqlOlder = "SELECT AVG(pain_level) as avg 
                         FROM health_entries 
                         WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) 
                         AND entry_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $stmt = $pdo->query($sqlOlder);
            $older = $stmt->fetch();
            
            $trend = 'stable';
            if ($recent['avg'] && $older['avg']) {
                if ($recent['avg'] < $older['avg'] - 0.5) {
                    $trend = 'improving';
                } elseif ($recent['avg'] > $older['avg'] + 0.5) {
                    $trend = 'worsening';
                }
            }
            
            echo json_encode([
                'avgPain7' => round($stats7['avg_pain'] ?? 0, 1),
                'totalCramps7' => $stats7['total_cramps'] ?? 0,
                'totalEntries' => $total['total'] ?? 0,
                'trend' => $trend
            ]);
            
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erreur lors du calcul des statistiques']);
        }
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Action non reconnue']);
}

// FONCTIONS HELPER POUR LES ALERTES ET CALCULS

function checkMedicationAlerts($recent_meds) {
    $alerts = [];
    $dafalgan_7days = 0;
    $aspegic_7days = 0;
    $ibuprofen_7days = 0;
    $consecutive_days = 0;
    
    foreach ($recent_meds as $day) {
        $dafalgan_7days += $day['dafalgan'];
        $aspegic_7days += $day['aspegic'];
        $ibuprofen_7days += $day['ibuprofen'] * 0.4; // Conversion en grammes
        
        if ($day['dafalgan'] > 0 || $day['aspegic'] > 0 || $day['ibuprofen'] > 0) {
            $consecutive_days++;
        }
    }
    
    // ALERTES DAFALGAN (Paracétamol)
    if ($dafalgan_7days >= 21) { // 3g/jour pendant 7 jours
        $alerts[] = [
            'type' => 'danger',
            'medication' => 'Dafalgan',
            'message' => 'Consommation élevée de paracétamol sur 7 jours. Risque hépatique. Consultez votre médecin.',
            'level' => 3
        ];
    } elseif ($dafalgan_7days >= 14) {
        $alerts[] = [
            'type' => 'warning',
            'medication' => 'Dafalgan',
            'message' => 'Consommation importante de paracétamol. Attention au foie.',
            'level' => 2
        ];
    }
    
    // ALERTES ASPÉGIC (Aspirine)
    if ($aspegic_7days >= 21) { // 3g/jour pendant 7 jours
        $alerts[] = [
            'type' => 'danger',
            'medication' => 'Aspégic',
            'message' => 'Consommation élevée d\'aspirine. Risque hémorragique et gastrique. Consultez votre médecin.',
            'level' => 3
        ];
    } elseif ($aspegic_7days >= 14) {
        $alerts[] = [
            'type' => 'warning',
            'medication' => 'Aspégic',
            'message' => 'Consommation importante d\'aspirine. Surveillez les saignements.',
            'level' => 2
        ];
    }
    
    // ALERTES IBUPROFÈNE
    if ($ibuprofen_7days >= 8.4) { // 1.2g/jour pendant 7 jours
        $alerts[] = [
            'type' => 'danger',
            'medication' => 'Ibuprofène',
            'message' => 'Consommation élevée d\'ibuprofène. Risque rénal et gastrique. Consultez votre médecin.',
            'level' => 3
        ];
    } elseif ($ibuprofen_7days >= 5.6) {
        $alerts[] = [
            'type' => 'warning',
            'medication' => 'Ibuprofène',
            'message' => 'Consommation importante d\'ibuprofène. Attention aux reins.',
            'level' => 2
        ];
    }
    
    // ALERTE DURÉE
    if ($consecutive_days >= 5) {
        $alerts[] = [
            'type' => 'warning',
            'medication' => 'Général',
            'message' => 'Prise de médicaments pendant ' . $consecutive_days . ' jours consécutifs. Une consultation médicale est recommandée.',
            'level' => 2
        ];
    }
    
    return $alerts;
}

function calculateWellbeingScore($evolution, $qol_stats, $meds_stats) {
    $score = 50; // Score de base
    
    // Facteur douleur (30 points)
    if (!empty($evolution)) {
        $avg_pain = array_sum(array_column($evolution, 'pain_level')) / count($evolution);
        $score += (10 - $avg_pain) * 3; // Max 30 points si douleur = 0
    }
    
    // Facteur sommeil (20 points)
    if ($qol_stats['avg_sleep_score']) {
        $score += $qol_stats['avg_sleep_score'] * 4; // Max 20 points
    }
    
    // Facteur humeur (20 points)
    if ($qol_stats['avg_mood_score']) {
        $score += $qol_stats['avg_mood_score'] * 4; // Max 20 points
    }
    
    // Facteur médicaments (30 points de pénalité max)
    if ($meds_stats['avg_dafalgan'] > 0) {
        $score -= $meds_stats['avg_dafalgan'] * 3;
    }
    if ($meds_stats['avg_aspegic'] > 0) {
        $score -= $meds_stats['avg_aspegic'] * 3;
    }
    if ($meds_stats['avg_ibuprofen'] > 0) {
        $score -= $meds_stats['avg_ibuprofen'] * 2;
    }
    
    // Bonus jours sans médicaments
    if ($meds_stats['days_without_meds'] > 0) {
        $score += $meds_stats['days_without_meds'] * 2;
    }
    
    return max(0, min(100, round($score)));
}
?>