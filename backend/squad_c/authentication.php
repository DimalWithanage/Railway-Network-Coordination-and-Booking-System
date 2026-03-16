<?php

require_once '../../config/database.php';

session_start();
header('Content-Type: application/json');

function loginPassenger($data) {
    $conn = getDBConnection();
    
    $email = $data['email'] ?? $data['Email'] ?? null;
    $password = $data['password'] ?? $data['Password'] ?? null;

    if (!$email || !$password) {
        return ['success' => false, 'error' => 'Email and password required'];
    }

    try {
        
        $stmt = $conn->prepare("SELECT PassengerID, FirstName, LastName, Email, Password, UserType, Phone, NIC, DateOfBirth, Gender, Address, City, PostalCode, RegistrationDate FROM PASSENGER WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'error' => 'User not found'];
        }

        $user = $result->fetch_assoc();
        
        if ($password !== $user['Password']) {
            return ['success' => false, 'error' => 'Invalid password'];
        }

        $_SESSION['user_id'] = $user['PassengerID'];
        $_SESSION['user_type'] = $user['UserType'];
        $_SESSION['email'] = $user['Email'];
        $_SESSION['name'] = $user['FirstName'] . ' ' . $user['LastName'];

        unset($user['Password']);

        return [
            'success' => true,
            'message' => 'Login successful',
            'user' => $user
        ];

    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    } finally {
        closeDBConnection($conn);
    }
}

function registerPassenger($data) {
    $conn = getDBConnection();

    try {
        
        $mapped = [
            'first_name' => $data['FirstName'] ?? null,
            'last_name'  => $data['LastName'] ?? null,
            'email'      => $data['Email'] ?? null,
            'phone'      => $data['Phone'] ?? null,
            'password'   => $data['Password'] ?? null,
            'nic'        => $data['IdentificationNumber'] ?? null,
            'dob'        => $data['DateOfBirth'] ?? null,
            'gender'     => $data['Gender'] ?? null,
            'address'    => $data['Address'] ?? null,
            'city'       => $data['City'] ?? null,
            'postal_code'=> $data['PostalCode'] ?? null
        ];

        foreach (['first_name','last_name','email','phone','password'] as $field) {
            if (empty($mapped[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        if (!filter_var($mapped['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        if (strlen($mapped['password']) < 6) {
            throw new Exception("Password must be at least 6 characters");
        }

        $stmt = $conn->prepare("SELECT PassengerID FROM PASSENGER WHERE Email = ?");
        $stmt->bind_param("s", $mapped['email']);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            throw new Exception("Email already registered");
        }
        $stmt->close();

        $plainPassword = $mapped['password'];

        $conn->begin_transaction();

        $stmt = $conn->prepare("
            INSERT INTO PASSENGER 
            (FirstName, LastName, NIC, DateOfBirth, Gender, Email, Phone, 
             Address, City, PostalCode, Password, UserType)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Passenger')
        ");

        $stmt->bind_param(
            "sssssssssss",
            $mapped['first_name'],
            $mapped['last_name'],
            $mapped['nic'],
            $mapped['dob'],
            $mapped['gender'],
            $mapped['email'],
            $mapped['phone'],
            $mapped['address'],
            $mapped['city'],
            $mapped['postal_code'],
            $plainPassword
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to create passenger: " . $stmt->error);
        }

        $stmt->close();
        $conn->commit();

        return [
            'success' => true,
            'message' => 'Registration successful'
        ];

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    } finally {
        closeDBConnection($conn);
    }

}

function updatePassenger($data) {
    $conn = getDBConnection();
    session_start();
    
    $passengerID = $_SESSION['user_id'] ?? null;
    
    if (!$passengerID) {
        return ['success' => false, 'error' => 'User not authenticated'];
    }

    try {
        
        $firstName = $data['first_name'] ?? null;
        $lastName = $data['last_name'] ?? null;
        $phone = $data['phone'] ?? null;
        $dob = $data['dob'] ?? null;
        $gender = $data['gender'] ?? null;
        $nic = $data['nic'] ?? null;
        
        $query = "UPDATE PASSENGER SET 
                  FirstName = ?, 
                  LastName = ?, 
                  Phone = ?, 
                  DateOfBirth = ?, 
                  Gender = ?, 
                  NIC = ? 
                  WHERE PassengerID = ?";
                  
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssssi", $firstName, $lastName, $phone, $dob, $gender, $nic, $passengerID);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update profile: " . $stmt->error);
        }
        
        $stmt->close();
        
        $stmt = $conn->prepare("SELECT PassengerID, FirstName, LastName, Email, UserType, Phone, NIC, DateOfBirth, Gender, Address, City, PostalCode, RegistrationDate FROM PASSENGER WHERE PassengerID = ?");
        $stmt->bind_param("i", $passengerID);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        $_SESSION['name'] = $user['FirstName'] . ' ' . $user['LastName'];
        
        return [
            'success' => true, 
            'message' => 'Profile updated successfully',
            'user' => $user
        ];

    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    } finally {
        closeDBConnection($conn);
    }
}

function getPassengerProfile() {
    $conn = getDBConnection();
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $passengerID = $_SESSION['user_id'] ?? null;
    
    if (!$passengerID) {
        return ['success' => false, 'error' => 'Not logged in'];
    }

    try {
        $stmt = $conn->prepare("SELECT PassengerID, FirstName, LastName, Email, UserType, Phone, NIC, DateOfBirth, Gender, Address, City, PostalCode, RegistrationDate FROM PASSENGER WHERE PassengerID = ?");
        $stmt->bind_param("i", $passengerID);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'error' => 'User not found'];
        }
        
        $user = $result->fetch_assoc();
        return ['success' => true, 'user' => $user];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    } finally {
        closeDBConnection($conn);
    }
}

function checkSession() {
    if (isset($_SESSION['user_id'])) {
        return ['success' => true, 'user' => $_SESSION];
    }
    return ['success' => false, 'error' => 'Not logged in'];
}

function logout() {
    session_destroy();
    return ['success' => true, 'message' => 'Logged out successfully'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $json = json_decode(file_get_contents("php://input"), true);
        if ($json) $_POST = $json;
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'register':
            echo json_encode(registerPassenger($_POST));
            break;
            
        case 'login':
            echo json_encode(loginPassenger($_POST));
            break;

        case 'update_profile':
            echo json_encode(updatePassenger($_POST));
            break;

        case 'get_profile':
            echo json_encode(getPassengerProfile());
            break;
            
        case 'logout':
            echo json_encode(logout());
            break;
            
        case 'check_session':
            echo json_encode(checkSession());
            break;

        default:
            echo json_encode([
                'success' => false,
                'error' => 'Invalid action: ' . $action
            ]);
    }
    exit;
}

echo json_encode([
    'success' => false,
    'error' => 'Invalid request method'
]);
