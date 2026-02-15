<?php
// Database configuration
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'xheymusic');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Global PDO connection
$_pdo_connection = null;

function pdo_connect() {
    global $_pdo_connection;

    if ($_pdo_connection !== null) {
        return $_pdo_connection;
    }

    $host = DB_HOST;
    $name = DB_NAME;
    $user = DB_USER;
    $pass = DB_PASS;

    try {
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $_pdo_connection = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Ensure users table exists
        $_pdo_connection->exec(
            "CREATE TABLE IF NOT EXISTS xheymusic_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                username VARCHAR(255) NOT NULL,
                password VARCHAR(255) NOT NULL,
                remember_token VARCHAR(255),
                remember_expiry INT,
                playlist JSON DEFAULT '[]',
                likes JSON DEFAULT '[]',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )"
        );

        // Ensure verification table exists (stores temporary codes for signup/signin)
        $_pdo_connection->exec(
            "CREATE TABLE IF NOT EXISTS xheymusic_verifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                code VARCHAR(32) NOT NULL,
                expires_at INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX(email)
            )"
        );

        return $_pdo_connection;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " pdo_connect error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_email_db($email) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM xheymusic_users WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) return null;

        return [
            'id' => $row['id'],
            'email' => $row['email'],
            'username' => $row['username'],
            'password' => $row['password'],
            'remember_token' => $row['remember_token'],
            'remember_expiry' => $row['remember_expiry'],
            'playlist' => json_decode($row['playlist'], true) ?: [],
            'likes' => json_decode($row['likes'], true) ?: [],
            'created_at' => $row['created_at']
        ];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_user_by_email_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_username_db($username) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM xheymusic_users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if (!$row) return null;

        return [
            'id' => $row['id'],
            'email' => $row['email'],
            'username' => $row['username'],
            'password' => $row['password'],
            'remember_token' => $row['remember_token'],
            'remember_expiry' => $row['remember_expiry'],
            'playlist' => json_decode($row['playlist'], true) ?: [],
            'likes' => json_decode($row['likes'], true) ?: [],
            'created_at' => $row['created_at']
        ];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_user_by_username_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_identifier_db($identifier) {
    $identifier = trim((string)$identifier);
    if (strpos($identifier, '@') !== false) {
        return get_user_by_email_db($identifier);
    }
    return get_user_by_username_db($identifier);
}

function create_user_db($email, $username, $password) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("INSERT INTO xheymusic_users (email, username, password, playlist, likes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$email, $username, $password, json_encode([]), json_encode([])]);
        return true;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " create_user_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function update_user_remember_token_db($email, $token, $expiry) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("UPDATE xheymusic_users SET remember_token = ?, remember_expiry = ? WHERE email = ?");
        $stmt->execute([$token, $expiry, $email]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Verification helpers
function create_verification_db($email, $code, $purpose, $expires_at) {
    $pdo = pdo_connect();
    if (!$pdo) return false;
    try {
        $stmt = $pdo->prepare("INSERT INTO xheymusic_verifications (email, code, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $code, $expires_at]);
        return true;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " create_verification_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function get_verification_db($email, $purpose) {
    $pdo = pdo_connect();
    if (!$pdo) return null;
    try {
        $stmt = $pdo->prepare("SELECT * FROM xheymusic_verifications WHERE email = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function delete_verification_db($id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;
    try {
        $stmt = $pdo->prepare("DELETE FROM xheymusic_verifications WHERE id = ?");
        $stmt->execute([$id]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function send_verification_email($email, $code, $purpose) {
    // Retrieve verification code from database
    $pdo = pdo_connect();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT code FROM xheymusic_verifications WHERE email = ? AND code = ? LIMIT 1");
        $stmt->execute([$email, $code]);
        $verification = $stmt->fetch();
        
        if (!$verification) {
            file_put_contents(__DIR__ . '/register_debug.log', date('c') . " Verification code not found in database for $email" . PHP_EOL, FILE_APPEND);
            return false;
        }
        
        // Use EmailService to send verification email
        require_once __DIR__ . '/EmailService.php';
        $emailService = new EmailService();
        
        return $emailService->sendVerificationEmail($email, $code, $purpose);
        
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " send_verification_email error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

// =====================================================
// LIVE PERFORMANCE SYSTEM FUNCTIONS
// =====================================================

function create_live_tables() {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        // First, check if xheymusic_users table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'xheymusic_users'");
        $usersTableExists = $stmt->rowCount() > 0;
        
        // If users table doesn't exist, create it first
        if (!$usersTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS xheymusic_users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) UNIQUE NOT NULL,
                    username VARCHAR(255) NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    remember_token VARCHAR(255),
                    remember_expiry INT,
                    playlist JSON DEFAULT '[]',
                    likes JSON DEFAULT '[]',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
        }

        // Check if live_performances table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'live_performances'");
        $performancesTableExists = $stmt->rowCount() > 0;
        
        if (!$performancesTableExists) {
            // Create table without foreign key first, then add foreign key later if needed
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_performances (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    performer_id INT NOT NULL,
                    performer_email VARCHAR(255) NOT NULL,
                    performer_username VARCHAR(255) NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    description TEXT,
                    thumbnail VARCHAR(500),
                    scheduled_time DATETIME,
                    started_at DATETIME,
                    ended_at DATETIME,
                    status ENUM('scheduled', 'live', 'ended', 'cancelled') DEFAULT 'scheduled',
                    agora_channel VARCHAR(100),
                    viewer_count INT DEFAULT 0,
                    like_count INT DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
            
            // Try to add foreign key (will fail gracefully if users table doesn't have the right structure)
            try {
                $pdo->exec("ALTER TABLE live_performances ADD FOREIGN KEY (performer_id) REFERENCES xheymusic_users(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Foreign key might fail, but table still works
                file_put_contents(__DIR__ . '/register_debug.log', date('c') . " add FK to live_performances warning: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
            }
        }

        // Check if live_views table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'live_views'");
        $viewsTableExists = $stmt->rowCount() > 0;
        
        if (!$viewsTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_views (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    performance_id INT NOT NULL,
                    user_id INT NOT NULL,
                    user_email VARCHAR(255) NOT NULL,
                    user_username VARCHAR(255) NOT NULL,
                    payment_amount DECIMAL(10,2) NOT NULL,
                    payment_status ENUM('pending', 'completed', 'refunded') DEFAULT 'pending',
                    payment_method VARCHAR(50),
                    transaction_id VARCHAR(100),
                    website_cut DECIMAL(10,2) DEFAULT 0,
                    performer_earnings DECIMAL(10,2) DEFAULT 0,
                    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            try {
                $pdo->exec("ALTER TABLE live_views ADD FOREIGN KEY (performance_id) REFERENCES live_performances(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore foreign key errors
            }
            
            try {
                $pdo->exec("ALTER TABLE live_views ADD FOREIGN KEY (user_id) REFERENCES xheymusic_users(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore foreign key errors
            }
        }

        // Check if live_likes table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'live_likes'");
        $likesTableExists = $stmt->rowCount() > 0;
        
        if (!$likesTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_likes (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    performance_id INT NOT NULL,
                    user_id INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_like (performance_id, user_id)
                )
            ");
            
            try {
                $pdo->exec("ALTER TABLE live_likes ADD FOREIGN KEY (performance_id) REFERENCES live_performances(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
            
            try {
                $pdo->exec("ALTER TABLE live_likes ADD FOREIGN KEY (user_id) REFERENCES xheymusic_users(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
        }

        // Check if live_comments table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'live_comments'");
        $commentsTableExists = $stmt->rowCount() > 0;
        
        if (!$commentsTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_comments (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    performance_id INT NOT NULL,
                    user_id INT NOT NULL,
                    user_username VARCHAR(255) NOT NULL,
                    comment TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            try {
                $pdo->exec("ALTER TABLE live_comments ADD FOREIGN KEY (performance_id) REFERENCES live_performances(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
            
            try {
                $pdo->exec("ALTER TABLE live_comments ADD FOREIGN KEY (user_id) REFERENCES xheymusic_users(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
        }

        // Check if live_payments table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'live_payments'");
        $paymentsTableExists = $stmt->rowCount() > 0;
        
        if (!$paymentsTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_payments (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    performance_id INT,
                    user_id INT NOT NULL,
                    type ENUM('performer_fee', 'viewer_payment', 'performer_earning', 'website_earning') NOT NULL,
                    amount DECIMAL(10,2) NOT NULL,
                    currency VARCHAR(10) DEFAULT 'USD',
                    payment_method VARCHAR(50),
                    transaction_id VARCHAR(100),
                    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            try {
                $pdo->exec("ALTER TABLE live_payments ADD FOREIGN KEY (performance_id) REFERENCES live_performances(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
            
            try {
                $pdo->exec("ALTER TABLE live_payments ADD FOREIGN KEY (user_id) REFERENCES xheymusic_users(id) ON DELETE CASCADE");
            } catch (Exception $e) {
                // Ignore
            }
        }

        return true;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " create_live_tables error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

// Create live tables on include
create_live_tables();

// Live performance CRUD functions
function create_live_performance($performer_id, $performer_email, $performer_username, $title, $description, $thumbnail, $scheduled_time) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $agora_channel = 'live_' . uniqid();
        $stmt = $pdo->prepare("
            INSERT INTO live_performances 
            (performer_id, performer_email, performer_username, title, description, thumbnail, scheduled_time, agora_channel, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')
        ");
        $stmt->execute([$performer_id, $performer_email, $performer_username, $title, $description, $thumbnail, $scheduled_time, $agora_channel]);
        
        return [
            'id' => $pdo->lastInsertId(),
            'agora_channel' => $agora_channel
        ];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " create_live_performance error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function start_live_performance($performance_id, $performer_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("
            UPDATE live_performances 
            SET status = 'live', started_at = NOW() 
            WHERE id = ? AND performer_id = ? AND status = 'scheduled'
        ");
        $stmt->execute([$performance_id, $performer_id]);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " start_live_performance error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function end_live_performance($performance_id, $performer_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("
            UPDATE live_performances 
            SET status = 'ended', ended_at = NOW() 
            WHERE id = ? AND performer_id = ?
        ");
        $stmt->execute([$performance_id, $performer_id]);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " end_live_performance error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function get_live_performances($status = null) {
    $pdo = pdo_connect();
    if (!$pdo) return [];

    try {
        if ($status) {
            $stmt = $pdo->prepare("SELECT * FROM live_performances WHERE status = ? ORDER BY created_at DESC");
            $stmt->execute([$status]);
        } else {
            $stmt = $pdo->query("SELECT * FROM live_performances WHERE status IN ('scheduled', 'live') ORDER BY created_at DESC");
        }
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_live_performances error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return [];
    }
}

function get_performance_by_id($performance_id) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM live_performances WHERE id = ?");
        $stmt->execute([$performance_id]);
        
        return $stmt->fetch();
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_performance_by_id error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_performances($user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return [];

    try {
        $stmt = $pdo->prepare("SELECT * FROM live_performances WHERE performer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_user_performances error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return [];
    }
}

// Viewer/Join functions
function join_live_performance($performance_id, $user_id, $user_email, $user_username, $payment_amount, $payment_method, $transaction_id) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $website_cut = $payment_amount * 0.20; // 20% to website
        $performer_earnings = $payment_amount * 0.80; // 80% to performer

        $stmt = $pdo->prepare("
            INSERT INTO live_views 
            (performance_id, user_id, user_email, user_username, payment_amount, payment_method, transaction_id, website_cut, performer_earnings, payment_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
        ");
        $stmt->execute([$performance_id, $user_id, $user_email, $user_username, $payment_amount, $payment_method, $transaction_id, $website_cut, $performer_earnings]);

        // Update viewer count
        $pdo->prepare("UPDATE live_performances SET viewer_count = viewer_count + 1 WHERE id = ?")->execute([$performance_id]);

        return ['id' => $pdo->lastInsertId(), 'success' => true];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " join_live_performance error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function has_user_joined($performance_id, $user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("SELECT id FROM live_views WHERE performance_id = ? AND user_id = ? AND payment_status = 'completed'");
        $stmt->execute([$performance_id, $user_id]);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

function get_performance_viewers($performance_id) {
    $pdo = pdo_connect();
    if (!$pdo) return [];

    try {
        $stmt = $pdo->prepare("SELECT * FROM live_views WHERE performance_id = ? AND payment_status = 'completed' ORDER BY joined_at DESC");
        $stmt->execute([$performance_id]);
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Like functions
function like_performance($performance_id, $user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO live_likes (performance_id, user_id) VALUES (?, ?)");
        $stmt->execute([$performance_id, $user_id]);

        if ($stmt->rowCount() > 0) {
            $pdo->prepare("UPDATE live_performances SET like_count = like_count + 1 WHERE id = ?")->execute([$performance_id]);
        }

        return true;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " like_performance error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function unlike_performance($performance_id, $user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("DELETE FROM live_likes WHERE performance_id = ? AND user_id = ?");
        $stmt->execute([$performance_id, $user_id]);

        if ($stmt->rowCount() > 0) {
            $pdo->prepare("UPDATE live_performances SET like_count = like_count - 1 WHERE id = ?")->execute([$performance_id]);
        }

        return true;
    } catch (Exception $e) {
        return false;
    }
}

function has_user_liked($performance_id, $user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("SELECT id FROM live_likes WHERE performance_id = ? AND user_id = ?");
        $stmt->execute([$performance_id, $user_id]);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Comment functions
function add_comment($performance_id, $user_id, $user_username, $comment) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("INSERT INTO live_comments (performance_id, user_id, user_username, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$performance_id, $user_id, $user_username, $comment]);
        
        return ['id' => $pdo->lastInsertId(), 'success' => true];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " add_comment error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_performance_comments($performance_id, $limit = 50) {
    $pdo = pdo_connect();
    if (!$pdo) return [];

    try {
        $stmt = $pdo->prepare("SELECT * FROM live_comments WHERE performance_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$performance_id, $limit]);
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Payment recording functions
function record_performer_payment($user_id, $performance_id, $amount, $payment_method, $transaction_id) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO live_payments 
            (user_id, performance_id, type, amount, payment_method, transaction_id, status) 
            VALUES (?, ?, 'performer_fee', ?, ?, ?, 'completed')
        ");
        $stmt->execute([$user_id, $performance_id, $amount, $payment_method, $transaction_id]);
        
        return ['id' => $pdo->lastInsertId(), 'success' => true];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " record_performer_payment error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function record_viewer_payment($user_id, $performance_id, $amount, $payment_method, $transaction_id) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $website_earning = $amount * 0.20;
        $performer_earning = $amount * 0.80;

        // Record viewer payment
        $stmt = $pdo->prepare("
            INSERT INTO live_payments 
            (user_id, performance_id, type, amount, payment_method, transaction_id, status) 
            VALUES (?, ?, 'viewer_payment', ?, ?, ?, 'completed')
        ");
        $stmt->execute([$user_id, $performance_id, $amount, $payment_method, $transaction_id]);

        // Record website earning
        $pdo->prepare("
            INSERT INTO live_payments 
            (user_id, performance_id, type, amount, payment_method, transaction_id, status) 
            VALUES (NULL, ?, 'website_earning', ?, ?, ?, 'completed')
        ")->execute([$performance_id, $website_earning, $payment_method, $transaction_id]);

        return ['id' => $pdo->lastInsertId(), 'success' => true];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " record_viewer_payment error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_performer_earnings($user_id) {
    $pdo = pdo_connect();
    if (!$pdo) return 0;

    try {
        $stmt = $pdo->prepare("
            SELECT SUM(performer_earnings) as total 
            FROM live_views 
            WHERE performance_id IN (
                SELECT id FROM live_performances WHERE performer_id = ?
            ) AND payment_status = 'completed'
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        
        return $result['total'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

function get_website_earnings() {
    $pdo = pdo_connect();
    if (!$pdo) return 0;

    try {
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM live_payments WHERE type IN ('performer_fee', 'viewer_payment') AND status = 'completed'");
        $result = $stmt->fetch();
        
        return $result['total'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
