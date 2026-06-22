<?php
// setup.php

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // 1. Connect to MySQL without specifying a DB to create the database if it doesn't exist
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Kisan Setu - Installation Wizard</h2>";
    
    // Create DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS kisan_setu CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
    echo "<p style='color: green;'>✔ Database 'kisan_setu' created or already exists.</p>";
    
    // Connect to the newly created DB
    $pdo->exec("USE kisan_setu;");
    
    // 2. Read schema.sql and execute
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found at " . $schemaFile);
    }
    
    $sql = file_get_contents($schemaFile);
    
    // Execute schema commands
    $pdo->exec($sql);
    echo "<p style='color: green;'>✔ Table structures imported successfully.</p>";
    
    // 3. Seed Users if they don't already exist
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
    $stmt->execute();
    $userCount = $stmt->fetchColumn();
    
    if ($userCount == 0) {
        $users = [
            [
                'fullname' => 'Admin Kisan Setu',
                'email' => 'admin@kisansetu.com',
                'phone' => '9876543210',
                'password' => password_hash('Admin@123', PASSWORD_DEFAULT),
                'address' => 'Kisan Setu HQ, Krishi Bhawan, New Delhi',
                'role' => 'admin'
            ],
            [
                'fullname' => 'Rajesh Kumar (Owner)',
                'email' => 'owner@kisansetu.com',
                'phone' => '9876543211',
                'password' => password_hash('Owner@123', PASSWORD_DEFAULT),
                'address' => 'Model Town, Karnal, Haryana',
                'role' => 'owner'
            ],
            [
                'fullname' => 'Ramesh Singh (Farmer)',
                'email' => 'farmer@kisansetu.com',
                'phone' => '9876543212',
                'password' => password_hash('Farmer@123', PASSWORD_DEFAULT),
                'address' => 'Village Pippli, Kurukshetra, Haryana',
                'role' => 'farmer'
            ]
        ];
        
        $insertUser = $pdo->prepare("INSERT INTO users (fullname, email, phone, password, address, role) VALUES (:fullname, :email, :phone, :password, :address, :role)");
        foreach ($users as $u) {
            $insertUser->execute($u);
        }
        echo "<p style='color: green;'>✔ Default users seeded successfully.</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Users already seeded, skipping user seeding.</p>";
    }
    
    // 4. Seed Machines if they don't already exist
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM machines");
    $stmt->execute();
    $machineCount = $stmt->fetchColumn();
    
    if ($machineCount == 0) {
        // Fetch Rajesh Kumar (Owner) ID
        $stmtOwner = $pdo->prepare("SELECT id FROM users WHERE email = 'owner@kisansetu.com'");
        $stmtOwner->execute();
        $ownerId = $stmtOwner->fetchColumn();
        
        if ($ownerId) {
            $machines = [
                [
                    'name' => 'Mahindra Arjun 555 DI Tractor',
                    'category' => 'tractors',
                    'description' => 'A powerful 50 HP tractor suitable for heavy agricultural operations like plowing, tilling, and haulage. Equipped with advanced hydraulics and dual-clutch transmission.',
                    'price_per_day' => 1500.00,
                    'location' => 'Karnal, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/tractor.jpg'
                ],
                [
                    'name' => 'John Deere W70 Multi-crop Harvester',
                    'category' => 'harvesters',
                    'description' => 'Highly efficient combine harvester designed to harvest wheat, paddy, and other grain crops with minimal grain loss. Equipped with a comfortable operator cabin.',
                    'price_per_day' => 5000.00,
                    'location' => 'Kurukshetra, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/harvester.jpg'
                ],
                [
                    'name' => 'Soil Master Automatic Seed Drill',
                    'category' => 'seed drills',
                    'description' => '9-row automatic seed drill for uniform sowing of seeds. Reduces labor requirements and guarantees optimal crop spacing and sowing depth.',
                    'price_per_day' => 800.00,
                    'location' => 'Panipat, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/seed_drill.jpg'
                ],
                [
                    'name' => 'Kheti Gaadi Heavy Duty Cultivator',
                    'category' => 'cultivators',
                    'description' => 'Sturdy 9-tyne cultivator designed for soil loosening, aeration, and weed removal. Ideal for preparing seedbeds quickly and efficiently.',
                    'price_per_day' => 600.00,
                    'location' => 'Ambala, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/cultivator.jpg'
                ],
                [
                    'name' => 'Maschio Gaspardo Rotavator',
                    'category' => 'rotavators',
                    'description' => 'Premium multi-speed rotavator that pulverizes soil structure perfectly. Saves fuel and preparation time for subsequent sowing cycles.',
                    'price_per_day' => 1200.00,
                    'location' => 'Karnal, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/rotavator.jpg'
                ],
                [
                    'name' => 'Punia Multi-crop Grain Thresher',
                    'category' => 'threshers',
                    'description' => 'High throughput grain separation thresher suitable for separating wheat, mustard, and soybean grains from chaff. Operates using standard PTO connection.',
                    'price_per_day' => 1000.00,
                    'location' => 'Rohtak, Haryana',
                    'availability_status' => 1,
                    'owner_id' => $ownerId,
                    'image_path' => 'assets/images/thresher.jpg'
                ]
            ];
            
            $insertMachine = $pdo->prepare("INSERT INTO machines (name, category, description, price_per_day, location, availability_status, owner_id, image_path) VALUES (:name, :category, :description, :price_per_day, :location, :availability_status, :owner_id, :image_path)");
            foreach ($machines as $m) {
                $insertMachine->execute($m);
            }
            echo "<p style='color: green;'>✔ Sample machine listings seeded successfully.</p>";
            
            // Seed a sample review/feedback
            // Fetch Ramesh Singh (Farmer) ID
            $stmtFarmer = $pdo->prepare("SELECT id FROM users WHERE email = 'farmer@kisansetu.com'");
            $stmtFarmer->execute();
            $farmerId = $stmtFarmer->fetchColumn();
            
            if ($farmerId) {
                // Fetch first machine ID (tractor)
                $stmtMachine = $pdo->prepare("SELECT id FROM machines LIMIT 1");
                $stmtMachine->execute();
                $machineId = $stmtMachine->fetchColumn();
                
                if ($machineId) {
                    $insertFeedback = $pdo->prepare("INSERT INTO feedback (machine_id, farmer_id, rating, comment) VALUES (:machine_id, :farmer_id, :rating, :comment)");
                    $insertFeedback->execute([
                        'machine_id' => $machineId,
                        'farmer_id' => $farmerId,
                        'rating' => 5,
                        'comment' => 'The Mahindra tractor worked flawlessly. Fuel consumption was reasonable and the owner was helpful!'
                    ]);
                    echo "<p style='color: green;'>✔ Sample user review seeded successfully.</p>";
                }
            }
            
        }
    } else {
        echo "<p style='color: orange;'>⚠ Machines already seeded, skipping machine seeding.</p>";
    }
    
    echo "<h3>System Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin@kisansetu.com / Admin@123</li>";
    echo "<li><strong>Machine Owner:</strong> owner@kisansetu.com / Owner@123</li>";
    echo "<li><strong>Farmer:</strong> farmer@kisansetu.com / Farmer@123</li>";
    echo "</ul>";
    echo "<p style='color: blue; font-weight: bold;'>You are ready to go! <a href='index.php'>Go to Home Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>✕ Database Installation Failed: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>✕ Installation Failed: " . $e->getMessage() . "</p>";
}
?>
