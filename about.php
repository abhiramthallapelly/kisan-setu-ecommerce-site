<?php
// about.php
$page_title = "About Us";
require_once 'includes/header.php';
?>

<div style="background-color: var(--surface); border-bottom: 1px solid var(--border); padding: 50px 0; text-align: center;">
    <div class="container">
        <h1 style="color: var(--primary-dark); font-size: 2.5rem; font-weight: 800; margin-bottom: 10px;">About Kisan Setu</h1>
        <p style="color: var(--text-muted); font-size: 1.10rem; max-width: 600px; margin: 0 auto;">Bridging the gap between agricultural mechanization and farmers across India.</p>
    </div>
</div>

<div class="container" style="padding: 60px 20px;">
    <!-- Mission & Vision Section -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center; margin-bottom: 60px;">
        <div>
            <h2 style="color: var(--primary-dark); font-weight: 700; margin-bottom: 20px;">Our Mission</h2>
            <p style="margin-bottom: 15px;">Farming mechanization significantly boosts crop yields and reduces cultivation time. However, high capital costs make owning modern machinery unfeasible for small-holder farmers. </p>
            <p><strong>Kisan Setu</strong> was founded to democratize access to farming machinery. By creating a sharing economy model, we allow owners to generate additional income from idle machines while helping farmers rent premium machinery at cost-effective rates.</p>
        </div>
        <div>
            <img src="https://images.unsplash.com/photo-1592982537447-6f2a6a0c7c18?q=80&w=600&auto=format&fit=crop" alt="Farmers working in the field" style="border-radius: var(--radius); box-shadow: var(--shadow-hover); width: 100%;">
        </div>
    </div>

    <!-- How it works -->
    <div style="margin-bottom: 60px;">
        <div class="section-title">
            <h2>How It Works</h2>
            <p>Simple 3-step processes for both renting and listing equipment.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
            <!-- Renter Path -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <h3 style="color: var(--primary); margin-bottom: 20px; font-weight: 700;"><i class="fas fa-tractor"></i> For Farmers (Renters)</h3>
                <ul style="display: flex; flex-direction: column; gap: 15px;">
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: var(--primary-light); color: var(--primary-dark); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">1</span>
                        <div><strong>Search:</strong> Find suitable tractors, threshers, or cultivators near your region.</div>
                    </li>
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: var(--primary-light); color: var(--primary-dark); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">2</span>
                        <div><strong>Book & Pay:</strong> Choose rental dates, pay securely online or choose COD.</div>
                    </li>
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: var(--primary-light); color: var(--primary-dark); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">3</span>
                        <div><strong>Utilize:</strong> Retrieve the machine from the owner and execute your farm operations.</div>
                    </li>
                </ul>
            </div>

            <!-- Owner Path -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <h3 style="color: var(--warning); margin-bottom: 20px; font-weight: 700;"><i class="fas fa-handshake"></i> For Machine Owners</h3>
                <ul style="display: flex; flex-direction: column; gap: 15px;">
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: #ffe0b2; color: var(--warning); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">1</span>
                        <div><strong>List Equipment:</strong> Enter machinery details, price per day, and upload images.</div>
                    </li>
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: #ffe0b2; color: var(--warning); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">2</span>
                        <div><strong>Accept Requests:</strong> Manage booking timelines and confirm rentals.</div>
                    </li>
                    <li style="display: flex; gap: 15px; align-items: flex-start;">
                        <span style="background-color: #ffe0b2; color: var(--warning); font-weight: bold; padding: 5px 12px; border-radius: 50%; font-size: 0.9rem;">3</span>
                        <div><strong>Earn Revenue:</strong> Receive payouts directly to your linked bank account.</div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
