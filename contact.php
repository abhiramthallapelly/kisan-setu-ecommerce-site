<?php
// contact.php
$page_title = "Contact Us";
require_once 'includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Please fill in all the fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Display positive submission response
        $success = "Thank you for contacting Kisan Setu! Our support team will get back to you within 24 hours.";
    }
}
?>

<div style="background-color: var(--surface); border-bottom: 1px solid var(--border); padding: 50px 0; text-align: center;">
    <div class="container">
        <h1 style="color: var(--primary-dark); font-size: 2.5rem; font-weight: 800; margin-bottom: 10px;">Contact Support</h1>
        <p style="color: var(--text-muted); font-size: 1.10rem; max-width: 600px; margin: 0 auto;">Have questions about renting, payments, or listing? We are here to help.</p>
    </div>
</div>

<div class="container" style="padding: 60px 20px;">
    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 40px;">
        <!-- Left: Details -->
        <div>
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); display: flex; flex-direction: column; gap: 25px;">
                <h3 style="font-weight: 700; color: var(--primary-dark); border-bottom: 2px solid var(--primary-light); padding-bottom: 8px; margin-bottom: 10px;">Office Info</h3>
                
                <div style="display: flex; gap: 15px; align-items: center;">
                    <span style="width: 45px; height: 45px; border-radius: 50%; background-color: var(--primary-light); color: var(--primary-dark); display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-phone-alt"></i></span>
                    <div>
                        <h4 style="margin-bottom: 2px;">Phone Number</h4>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">+91 98765 43210</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: center;">
                    <span style="width: 45px; height: 45px; border-radius: 50%; background-color: var(--primary-light); color: var(--primary-dark); display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-envelope"></i></span>
                    <div>
                        <h4 style="margin-bottom: 2px;">Email Address</h4>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">support@kisansetu.com</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: center;">
                    <span style="width: 45px; height: 45px; border-radius: 50%; background-color: var(--primary-light); color: var(--primary-dark); display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-map-marker-alt"></i></span>
                    <div>
                        <h4 style="margin-bottom: 2px;">Location</h4>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">Krishi Bhawan, Rajpath, New Delhi, India</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Form -->
        <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 40px; box-shadow: var(--shadow);">
            <h3 style="font-weight: 700; color: var(--primary-dark); margin-bottom: 20px;">Send Us a Message</h3>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form action="contact.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Your Name</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Ramesh Singh" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="e.g. ramesh@gmail.com" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. Rental Duration Query" required>
                </div>

                <div class="form-group">
                    <label for="message">Message Details</label>
                    <textarea id="message" name="message" class="form-control" rows="5" placeholder="Write your queries or issues..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 10px;">Submit Query</button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
