<?php
session_start();

// 1. Get database credentials from Home Assistant Add-on environment variables
$servername = getenv('DB_HOST');
$username   = getenv('DB_USER');
$password   = getenv('DB_PASS');
$dbname     = getenv('DB_NAME');

// 2. Check if DB_NAME is set. If not, fail hard.
if (empty($dbname)) {
    // Send HTTP 500 Server Error (for AJAX .fail() handling)
    http_response_code(500); 
    
    // Stop script and return a clear JSON error
    die(json_encode([
        "status" => "error",
        "message" => "Configuration Error: 'DB_NAME' is not set. " . 
                     "Please configure this in the Add-on configuration tab in Home Assistant."
    ]));
}

if (isset($_GET['yearRequest'])) {
    echo $_SESSION['year'];
}
if (isset($_GET['yearChange'])) {
    $_SESSION['year'] = $_GET['yearChange'];
    echo $_GET['yearChange'];
}
if (isset($_GET['monthRequest'])) {
    echo $_SESSION['month'];
}
if (isset($_GET['monthChange'])) {
    $_SESSION['month'] = $_GET['monthChange'];
    echo $_GET['monthChange'];
}
if (isset($_GET['viewRequest'])) {
    echo $_SESSION['view'];
}
if (isset($_GET['viewChange'])) {
    $_SESSION['view'] = $_GET['viewChange'];
}
if (isset($_GET['firstEntryRequest'])) {
    echo $_SESSION['firstEntry'];
}
if (isset($_GET['adminRequest'])) {
    echo $_SESSION['admin'];
}
// Admin status is now set only by a successful password check in 'queryUser'.
// 'adminLogged' is kept as a no-op so the existing frontend call keeps working.
if (isset($_GET['logout'])) {
    $_SESSION['admin'] = "false";
}

// Write endpoints (insert, edit, delete) require a logged-in admin session.
function requireAdmin() {
    if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== "true") {
        http_response_code(403);
        die("Forbidden: admin login required");
    }
}
if (isset($_GET['insertEvent']) || isset($_GET['editEvent']) || isset($_GET['deleteEvent'])) {
    requireAdmin();
}

// 3. Database Checks
if (isset($_GET['checkBBDD'])) {
    try {
        // Try to connect directly to the DB
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Connection successful = DB exists
        echo "1";
        $conn = null;

    } catch(PDOException $e) {
        if ($e->getCode() == 1049) {
            // Error 1049: Unknown database
            echo "0";
        } else {
            // Other error (credentials, host, etc.)
            echo "Connection failed: " . $e->getMessage();
        }
    }
}

// This 'createBBDD' call now only *verifies* that tables exist (no CREATE, no INSERT)
if (isset($_GET['createBBDD'])) {
    $advices = "";
    try {
        // 1. Connect to the (must-exist) DB
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $advices .= "Connected to database '$dbname'.\n";

        // 2. Verify that 'events' and 'users' tables exist
        try {
            // Simple query. Will throw an exception if table doesn't exist.
            $conn->query("SELECT 1 FROM events LIMIT 1");
            $advices .= "Table 'events' found.\n";
            
            $conn->query("SELECT 1 FROM users LIMIT 1");
            $advices .= "Table 'users' found.\n";

            $advices .= "Table verification complete. System is ready.\n";

        } catch (PDOException $e) {
            // Error 42S02: Table not found
            if ($e->getCode() == '42S02') {
                $advices .= "ERROR: Tables not found.\n";
                $advices .= "One or both tables ('events', 'users') do not exist in '$dbname'.\n";
                $advices .= "Please create them manually before continuing.\n";
            } else {
                $advices .= "Unexpected error while verifying tables: " . $e->getMessage() . "\n";
            }
        }
        
        $conn = null;

    } catch(PDOException $e) {
        // General connection error
        $advices .= "Connection failed to '$dbname': " . $e->getMessage() . "\n";
    }
    echo $advices;
}

// 4. Database API Endpoints (Using Prepared Statements)
if (isset($_GET['queryAll'])) {
    $dates = array();
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = "SELECT * FROM events";
        $events = $conn->query($sql);
        foreach($events as $row) {
            array_push($dates, $row);
        }
        echo json_encode($dates);

    } catch(PDOException $e) {
        echo "Connection failed: " . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['queryDay'])) {
    $data = array();
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $conn->prepare("SELECT * FROM events WHERE date = ?");
        $stmt->execute([$_GET['queryDay']]);
        $day = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($day);

    } catch(PDOException $e) {
        echo "Connection failed: " . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['queryUser'])) {
    $loginObj = json_decode($_GET['queryUser']);
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $conn->prepare("SELECT password FROM users WHERE user = ?");
        $stmt->execute([$loginObj->user]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && password_verify($loginObj->password, $result['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = "true";
            echo "1";
        } else {
            echo "0";
        }

    } catch(PDOException $e) {
        echo "Connection failed: " . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['insertEvent'])) {
    $objInsertion = json_decode($_GET['insertEvent']);
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = "INSERT INTO events (date, event, hours, color) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $objInsertion->date,
            $objInsertion->event,
            $objInsertion->hours,
            $objInsertion->color
        ]);

    } catch(PDOException $e) {
        echo $sql . "\n" . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['deleteEvent'])) {
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = "DELETE FROM events WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$_GET['deleteEvent']]);

    } catch(PDOException $e) {
        echo $sql . "\n" . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['editEvent'])) {
    $objUpdate = json_decode($_GET['editEvent']);
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = "UPDATE events SET event = ?, hours = ?, color = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $objUpdate->event,
            $objUpdate->hours,
            $objUpdate->color,
            $objUpdate->id
        ]);

    } catch(PDOException $e) {
        echo $sql . "\n" . $e->getMessage();
    }
    $conn = null;
}

if (isset($_GET['eventsQuery'])) {
    $objEventsQuery = json_decode($_GET['eventsQuery']);
    $eventsData = array();
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $sql = "SELECT * FROM events WHERE date >= ? AND date <= ? ORDER BY CAST(date AS UNSIGNED) ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $objEventsQuery->from,
            $objEventsQuery->to
        ]);
        
        $eventsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($eventsData);

    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
    $conn = null;
}
?>