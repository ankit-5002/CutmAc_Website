<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// SDG titles
$sdg_titles = [
    1 => "No Poverty", 2 => "Zero Hunger", 3 => "Good Health and Well-Being", 4 => "Quality Education",
    5 => "Gender Equality", 6 => "Clean Water and Sanitation", 7 => "Affordable and Clean Energy",
    8 => "Decent Work and Economic Growth", 9 => "Industry, Innovation & Infrastructure",
    10 => "Reduced Inequalities", 11 => "Sustainable Cities and Communities", 12 => "Responsible Consumption & Production",
    13 => "Climate Action", 14 => "Life Below Water", 15 => "Life on Land", 16 => "Peace, Justice and Strong Institutions", 17 => "Partnerships for the Goals"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - SDG Editor</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
* { 
    margin: 0; 
    padding: 0; 
    box-sizing: border-box; 
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
}

body { 
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

/* Top Navigation Bar */
.navbar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    color: #2d3748;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.2rem 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.navbar h1 { 
    font-size: 1.8rem; 
    font-weight: 700;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.navbar h1::before {
    content: "\f0e4";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
    color: #667eea;
    -webkit-text-fill-color: #667eea;
}

.navbar .nav-links { 
    display: flex; 
    gap: 0.5rem; 
    align-items: center; 
}

.navbar .nav-links a { 
    color: #4a5568; 
    text-decoration: none; 
    padding: 10px 20px; 
    border-radius: 50px; 
    transition: all 0.3s ease; 
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
}

.navbar .nav-links a:hover { 
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.navbar .nav-links a[style*="background"] {
    background: linear-gradient(135deg, #ff6b6b, #ee5a52) !important;
    color: white !important;
    box-shadow: 0 4px 15px rgba(238, 90, 82, 0.3);
}

.navbar .nav-links a[style*="background"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(238, 90, 82, 0.4);
}

.navbar .nav-links a::before {
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
}

.navbar .nav-links a[href="#sdg-pages"]::before {
    content: "\f15c";
}

.navbar .nav-links a[href="#sdg-projects"]::before {
    content: "\f542";
}

.navbar .nav-links a[href="logout.php"]::before {
    content: "\f2f5";
}

/* Page Title */
.page-title { 
    text-align: center; 
    margin: 3rem 0 2rem 0; 
    color: white; 
    font-size: 2.5rem; 
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    position: relative;
}

.page-title::after {
    content: "";
    display: block;
    width: 100px;
    height: 4px;
    background: linear-gradient(90deg, #4facfe, #00f2fe);
    margin: 1rem auto;
    border-radius: 2px;
}

/* Sections */
.section-title { 
    text-align: center; 
    margin: 3rem 0 2rem 0; 
    font-weight: 700; 
    color: white; 
    font-size: 1.8rem;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.section-title::before {
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
    font-size: 1.5rem;
}

.section-title[id="sdg-pages"]::before {
    content: "\f15c";
}

.section-title[id="sdg-projects"]::before {
    content: "\f542";
}

.sdgs-wrapper { 
    max-width: 1400px; 
    margin: 0 auto 3rem auto; 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
    gap: 2rem;
    padding: 0 2rem;
}

/* SDG Cards */
.sdg-card { 
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 20px; 
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1); 
    text-align: center; 
    padding: 2.5rem 1.5rem; 
    cursor: pointer; 
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
    position: relative; 
    overflow: hidden;
}

.sdg-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #4facfe, #00f2fe);
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.sdg-card:hover::before {
    transform: scaleX(1);
}

.sdg-card:hover { 
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
}

.sdg-num { 
    font-size: 2.2rem; 
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.sdg-title { 
    margin-top: 1rem; 
    font-size: 1.1rem; 
    color: #2d3748; 
    font-weight: 600;
    line-height: 1.4;
    margin-bottom: 1rem;
}

.sdg-card .icon { 
    font-size: 2.5rem; 
    margin-top: 1rem;
    display: inline-block;
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 1rem auto 0;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    transition: all 0.3s ease;
}

.sdg-card:hover .icon {
    transform: scale(1.1);
    box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .sdgs-wrapper { 
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        padding: 0 1.5rem;
    }
}

@media (max-width: 768px) { 
    .navbar {
        padding: 1rem;
        flex-direction: column;
        gap: 1rem;
    }
    
    .navbar h1 {
        font-size: 1.5rem;
    }
    
    .navbar .nav-links {
        gap: 0.3rem;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .navbar .nav-links a {
        padding: 8px 16px;
        font-size: 0.8rem;
    }
    
    .page-title {
        font-size: 2rem;
        margin: 2rem 0 1.5rem 0;
        padding: 0 1rem;
    }
    
    .section-title {
        font-size: 1.5rem;
        margin: 2rem 0 1.5rem 0;
        padding: 0 1rem;
    }
    
    .sdgs-wrapper { 
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        padding: 0 1rem;
    }
    
    .sdg-card {
        padding: 2rem 1rem;
    }
    
    .sdg-num {
        font-size: 1.8rem;
    }
    
    .sdg-title {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .navbar .nav-links a {
        padding: 6px 12px;
        font-size: 0.75rem;
    }
    
    .page-title {
        font-size: 1.8rem;
    }
    
    .section-title {
        font-size: 1.3rem;
        flex-direction: column;
        gap: 0.3rem;
    }
    
    .sdgs-wrapper {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
    }
    
    .sdg-card {
        padding: 1.5rem 0.8rem;
    }
}

/* Loading Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.sdg-card {
    animation: fadeInUp 0.6s ease-out;
}

.sdg-card:nth-child(2) { animation-delay: 0.05s; }
.sdg-card:nth-child(3) { animation-delay: 0.1s; }
.sdg-card:nth-child(4) { animation-delay: 0.15s; }
.sdg-card:nth-child(5) { animation-delay: 0.2s; }
.sdg-card:nth-child(6) { animation-delay: 0.25s; }
.sdg-card:nth-child(7) { animation-delay: 0.3s; }
.sdg-card:nth-child(8) { animation-delay: 0.35s; }
.sdg-card:nth-child(9) { animation-delay: 0.4s; }
.sdg-card:nth-child(10) { animation-delay: 0.45s; }
.sdg-card:nth-child(11) { animation-delay: 0.5s; }
.sdg-card:nth-child(12) { animation-delay: 0.55s; }
.sdg-card:nth-child(13) { animation-delay: 0.6s; }
.sdg-card:nth-child(14) { animation-delay: 0.65s; }
.sdg-card:nth-child(15) { animation-delay: 0.7s; }
.sdg-card:nth-child(16) { animation-delay: 0.75s; }
.sdg-card:nth-child(17) { animation-delay: 0.8s; }

/* Smooth scrolling for anchor links */
html {
    scroll-behavior: smooth;
}

/* Focus states for accessibility */
.sdg-card:focus,
.navbar .nav-links a:focus {
    outline: 2px solid #4299e1;
    outline-offset: 2px;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #5a6fd8, #6b4190);
}
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <h1>Admin Dashboard</h1>
    <div class="nav-links">
        <a href="#sdg-pages">SDG Pages</a>
        <a href="#sdg-projects">SDG Projects</a>
        <a href="logout.php" style="background:#e74c3c;">Logout</a>
    </div>
</div>

<!-- Page Header -->
<div class="page-title">Manage Sustainable Development Goals (SDGs)</div>

<!-- SDG Pages Section -->
<div class="section-title" id="sdg-pages">Edit SDG Pages</div>
<div class="sdgs-wrapper">
    <?php for ($i = 1; $i <= 17; $i++): ?>
        <div class="sdg-card" onclick="window.location.href='sdg_edit.php?no=<?php echo $i ?>'">
            <div class="sdg-num">SDG-<?php echo $i ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($sdg_titles[$i]); ?></div>
            <div class="icon">✏️</div>
        </div>
    <?php endfor; ?>
</div>

<!-- SDG Projects Section -->
<div class="section-title" id="sdg-projects">Edit SDG Projects</div>
<div class="sdgs-wrapper">
    <?php for ($i = 1; $i <= 17; $i++): ?>
        <div class="sdg-card" onclick="window.location.href='sdg_edit_projects.php?no=<?php echo $i ?>'">
            <div class="sdg-num">SDG-<?php echo $i ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($sdg_titles[$i]); ?></div>
            <div class="icon">✏️</div>
        </div>
    <?php endfor; ?>
</div>

</body>
</html>