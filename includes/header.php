<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centurion University</title>

    <!-- Main CSS -->
    <!-- <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/m.css"> -->
    <!-- <link rel="stylesheet" href="/cutmodisha/public/css/style.css"> -->
    <link rel="stylesheet" href="/cutmodisha/public/css/main.css">
    <link rel="stylesheet" href="/cutmodisha/public/css/m.css">

    <!-- n8n Chat CSS -->
    <link href="https://cdn.jsdelivr.net/npm/@n8n/chat/dist/style.css" rel="stylesheet" />

    <!-- Fonts & Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Custom Chat Styling -->
    <link rel="stylesheet" href="css/chat.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
        }

        /* Top Bar - Dark Purple */
        .top-bar {
            background: #4202cbff;
            padding: 5px 0;
            font-size: 12px;

        }

        .top-bar .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            text-align: right;
        }

        .top-bar a {
            color: white;
            text-decoration: none;
            margin: 0 2px;
        }

        .top-bar a:hover {
            text-decoration: underline;
        }

        /* Contact Bar - Orange Gradient */
        .contact-bar {
            background: linear-gradient(to right, #fbbf77, #faae42);
            padding: 10px 0;
        }

        .contact-bar .container {
            max-width: 1400px;
            height: 22px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .contact-info {
            font-weight: bold;
            color: black;
            font-size: 14px;
        }

        .contact-info span:first-child {
            margin-right: 30px;
        }

        .enquire-btn {
            background: #7b3ca5;
            color: white;
            margin-top: -8px;
            padding: 3px 15px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
        }

        /* Main Header Section with Navigation */
        .header {
            background: white;
            padding: 20px 0;
        }

        .header .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: auto 1fr auto;
            grid-template-rows: auto auto;
            align-items: center;
            gap: 20px;
        }

        .logo-section {
            grid-row: 1 / 3;
            display: flex;
            align-items: center;
        }

        .logo-section img {
            width: 78px;
            height: auto;
        }

        .top-buttons {
            grid-column: 3;
            grid-row: 1;
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .conference-title {
            background: #fff5d6;
            padding: 10px 20px;
            font-weight: bold;
            font-size: 18px;
            color: #006d87;
            border-radius: 3px;
            white-space: nowrap;
        }

        .admissions-btn {
            background: #7b3ca5;
            color: white;
            margin-left: -4px;
            margin-right: 2px;
            padding: 12px 20px;
            font-weight: bold;
            text-decoration: none;
            font-size: 14px;
            white-space: nowrap;
        }

        /* Navigation positioned in the right area */
        .navigation {
            grid-column: 2 / 4;
            grid-row: 2;
            justify-self: end;
            margin-top: 10px;
        }

        .nav-menu {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            list-style: none;
            margin: 0;
            padding: 0;
            font-size: 14px;
            font-weight: 600;
            flex-wrap: wrap;
            gap: 5px;
        }

        .nav-menu li {
            position: relative;
        }

        .nav-menu>li>a {
            display: block;
            padding: 9px 8px;
            font-size: 16px;
            font-weight: bold;
            color: #333;
            text-decoration: none;
            white-space: nowrap;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .nav-menu>li>a:hover {
            color: #7b3ca5;
            background: #f8f8f8;
        }

        /* Dropdown Styles */
        .has-dropdown .dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            min-width: 220px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            display: none;
            z-index: 1000;
            list-style: none;
            overflow: hidden;
        }

        .has-dropdown:hover .dropdown {
            display: block;
        }

        .dropdown li {
            border-bottom: 1px solid #f0f0f0;
        }

        .dropdown li:last-child {
            border-bottom: none;
        }

        .dropdown a {
            display: block;
            padding: 12px 18px;
            color: #666;
            text-decoration: none;
            font-weight: normal;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .dropdown a:hover {
            background: #f8f8f8;
            color: #7b3ca5;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .header .container {
                grid-template-columns: auto 1fr;
                grid-template-rows: auto auto auto;
            }

            .logo-section {
                grid-row: 1;
                grid-column: 1;
            }

            .top-buttons {
                grid-column: 2;
                grid-row: 1;
                justify-self: end;
            }

            .navigation {
                grid-column: 1 / 3;
                grid-row: 2;
                justify-self: center;
                margin-top: 20px;
            }

            .nav-menu {
                justify-content: center;
            }

            .conference-title {
                font-size: 16px;
                padding: 8px 15px;
            }

            .admissions-btn {
                padding: 10px 15px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            .contact-bar .container {
                flex-direction: column;
                gap: 10px;
                text-align: center;
                height: auto;
            }

            .header .container {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto auto;
                text-align: center;
                gap: 15px;
            }

            .logo-section {
                grid-column: 1;
                grid-row: 1;
                justify-self: center;
            }

            .top-buttons {
                grid-column: 1;
                grid-row: 2;
                justify-self: center;
                flex-direction: column;
                gap: 10px;
            }

            .navigation {
                grid-column: 1;
                grid-row: 3;
                justify-self: center;
            }

            .nav-menu {
                flex-direction: column;
                align-items: center;
                gap: 0;
            }

            .nav-menu>li {
                width: 100%;
                border-bottom: 1px solid #e0e0e0;
            }

            .nav-menu>li:last-child {
                border-bottom: none;
            }

            .nav-menu>li>a {
                text-align: center;
                padding: 15px;
                border-radius: 0;
            }

            .has-dropdown .dropdown {
                position: static;
                box-shadow: none;
                background: #f8f8f8;
                border: none;
                border-radius: 0;
                display: none;
                width: 100%;
            }
        }

        /* Main Header Section with Navigation */
        .header {
            background: white;
            padding: 20px 0;

            position: fixed;
            /* make header fixed */
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            /* optional */
        }

        /* Push page content below fixed header */
        body {
            padding-top: 200px;
            /* adjust to match total header height */
        }

        .top-bar,
        .contact-bar,
        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        /* Adjust their stacking order */
        .top-bar {
            top: 0;
        }

        .contact-bar {
            top: 25px;
        }

        /* height of .top-bar */
        .header {
            top: 60px;
        }

        /* top-bar + contact-bar height */

        /* Prevent content from hiding behind fixed header */
        body {
            padding-top: 200px;
            /* adjust to match total combined header height */
        }
    </style>
</head>

<body>
    <!-- Chat widget container -->
    <div id="n8n-chat"></div>

    <!-- Top Bar -->
     <div class="top-bar">
        <div class="container">
            <a href="#">Online</a> |
            <a href="#">Tender</a> |
            <a href="#">Blog</a> |
            <a href="#">Careers</a> |
            <a href="Latest Announcement.html">News</a> |
            <a href="#">Scholarships</a> |
            <a href="#">Alumni</a> |
            <a href="#">ERP</a> |
            <a href="#">Contact</a>|
            <a href="/cutmodisha/admin/login.php">Admin</a> 
        </div>
    </div>

    <!-- Contact Bar -->
    <div class="contact-bar">
        <div class="container">
            <div class="contact-info">
                <span>📞 Call Toll Fee - 8260077222</span>
                <span>📱 7735699670</span>
            </div>
            <a href="#" class="enquire-btn">Enquire Now!</a>
        </div>
    </div>

    <!-- Header with integrated Navigation -->
    <header class="header">
        <div class="container">
            <div class="logo-section">
                <img src="https://faculty.cutm.ac.in/index_files/cutm-logo.png" alt="Centurion University Logo" />
            </div>

            <div class="top-buttons">
                <div class="conference-title">
                    13th Indian Social Work Conference 2025
                </div>
                <a href="admission.html" class="admissions-btn">2025 Admissions Open</a>
            </div>

            <!-- Navigation integrated into header -->
            <nav class="navigation">
                <ul class="nav-menu">
                    <li class="has-dropdown">
                        <a href="#">About</a>
                        <ul class="dropdown">
                            <li><a href="#">Leadership & Administration</a></li>
                            <li><a href="#">Vision & Mission</a></li>
                            <li><a href="#">Know CUTM</a></li>
                            <li><a href="#">Statutory Bodies</a></li>
                            <li><a href="#">Milestones</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Programs</a>
                        <ul class="dropdown">
                            <li><a href="#">Undergraduate</a></li>
                            <li><a href="#">Postgraduate</a></li>
                            <li><a href="#">Doctoral</a></li>
                            <li><a href="#">Diploma</a></li>
                            <li><a href="#">Certificate</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="/cutmodisha/public/Overview">R&D</a>
                        <ul class="dropdown">
                            <li><a href="/cutmodisha/public/Overview/">Ph.D Programme</a></li>
                            <li><a href="/cutmodisha/public/Overview/research/">Research</a></li>
                            <li><a href="/cutmodisha/public/Overview/Centurion-Journal-of-Multidisciplinary-Research/">Centurion Journal of Multidisciplinary Research</a></li>
                            <li><a href="https://cjbes.cutm.ac.in/" target="_blank">CJBES</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">SDG</a>
                        <ul class="dropdown">
                            <li><a href="/sdg-cares/">Centurion CARES</a></li>
                            <li><a href="/cutmodisha/public/sdg-1/">SDG-1</a></li>
                            <li><a href="/cutmodisha/public/sdg-2/">SDG-2</a></li>
                            <li><a href="/cutmodisha/public/sdg-3/">SDG-3</a></li>
                            <li><a href="/cutmodisha/public/sdg-4/">SDG-4</a></li>
                            <li><a href="/cutmodisha/public/sdg-5/">SDG-5</a></li>
                            <li><a href="/cutmodisha/public/sdg-6/">SDG-6</a></li>
                            <li><a href="/cutmodisha/public/sdg-7/">SDG-7</a></li>
                            <li><a href="/cutmodisha/public/sdg-8/">SDG-8</a></li>
                            <li><a href="/cutmodisha/public/sdg-9/">SDG-9</a></li>
                            <li><a href="/cutmodisha/public/sdg-10/">SDG-10</a></li>
                            <li><a href="/cutmodisha/public/sdg-11/">SDG-11</a></li>
                            <li><a href="/cutmodisha/public/sdg-12/">SDG-12</a></li>
                            <li><a href="/cutmodisha/public/sdg-13/">SDG-13</a></li>
                            <li><a href="/cutmodisha/public/sdg-14/">SDG-14</a></li>
                            <li><a href="/cutmodisha/public/sdg-15/">SDG-15</a></li>
                        </ul>
                    </li>
                    <li><a href="#">Micro Sites</a></li>
                    <li class="has-dropdown">
                        <a href="/cutmodisha/public/Placement/our_placement/">Placement</a>
                        <ul class="dropdown">
                            <li><a href="/cutmodisha/public/Placement/our_placement/">Our Placement</a></li>
                            <li><a href="/cutmodisha/public/Placement/training/">Training</a></li>
                            <li><a href="/cutmodisha/public/Placement/student_verification/">Student Verification</a></li>
                            <li><a href="/cutmodisha/public/Placement/job_readiness_training/">Job Readiness Training</a></li>
                            <li><a href="/cutmodisha/public/Placement/testimonials/">Testimonials</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Facilities</a>
                        <ul class="dropdown">
                            <li><a href="/cutmodisha/public/facility/our_school/">Our Schools</a></li>
                            <li><a href="/cutmodisha/public/facility/production_labs/">Production Labs</a></li>
                            <li><a href="/cutmodisha/public/facility/campus_facilities/">Campus Facilities</a></li>
                            <li><a href="/cutmodisha/public/facility/transportation_facilities/">Transportation Facilities</a></li>
                            <li><a href="/cutmodisha/public/facility/residential_facilities/">Residential Facilities</a></li>
                            <li><a href="/cutmodisha/public/facility/sports_facilities/">Sports Facilities</a></li>
                            <li><a href="/cutmodisha/public/facility/good_health/">Good Health and Wellbeing</a></li>
                            <li><a href="/cutmodisha/public/facility/culture_sports/">Culture Sports and Responsibility ( CSaR)</a></li>
                            <li><a href="/cutmodisha/public/facility/library_facilities/">Library Facilities</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Academics</a>
                        <ul class="dropdown">
                            <li><a href="#">Academic Calendar</a></li>
                            <li><a href="#">Course Catalog</a></li>
                            <li><a href="#">Examination</a></li>
                            <li><a href="#">Syllabus</a></li>
                            <li><a href="#">Departments</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Admissions</a>
                        <ul class="dropdown">
                            <li><a href="#">Process</a></li>
                            <li><a href="#">Eligibility</a></li>
                            <li><a href="admission.html">Apply Online</a></li>
                            <li><a href="#">Scholarships</a></li>
                            <li><a href="#">FAQ</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Campus</a>
                        <ul class="dropdown">
                            <li><a href="#">Paralakhemundi Campus</a></li>
                            <li><a href="#">Bhubaneswar Campus</a></li>
                            <li><a href="#">Balangir Campus</a></li>
                            <li><a href="#">Rayagada Campus</a></li>
                            <li><a href="#">Balasore Campus</a></li>
                            <li><a href="#">Chatrapur Campus</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">Entrepreneurship</a>
                        <ul class="dropdown">
                            <li><a href="#">Incubation Centre</a></li>
                            <li><a href="#">Startups</a></li>
                            <li><a href="#">Workshops</a></li>
                            <li><a href="http://localhost/event_caption_generator/approved_events.php">Events</a></li>
                            <li><a href="#">Funding</a></li>
                        </ul>
                    </li>
                    <li class="has-dropdown">
                        <a href="#">International</a>
                        <ul class="dropdown">
                            <li><a href="#">Overview</a></li>
                            <li><a href="#">MoU</a></li>
                            <li><a href="#">Exchange</a></li>
                            <li><a href="#">Partnerships</a></li>
                            <li><a href="#">Students</a></li>
                        </ul>
                    </li>


                    <li class="has-dropdown">
                        <a href="#">Happenings</a>
                        <ul class="dropdown">
                            <li><a href="Latest Announcement.html">News</a></li>
                            <li><a href="http://localhost/event_caption_generator/approved_events.php">Events</a></li>
                            <li><a href="http://localhost/event_caption_generator/index.php">Add Events</a></li>
                            <li><a href="#">Seminars</a></li>
                            <li><a href="#">Notices</a></li>
                        </ul>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Scripts -->
    <script src="js/script.js"></script>
    <script type="module">
        import { createChat } from 'https://cdn.jsdelivr.net/npm/@n8n/chat/dist/chat.bundle.es.js';

        createChat({
            webhookUrl: 'https://hacker1122.app.n8n.cloud/webhook/d8c09098-05fb-4113-a3ed-b5e821d5f087/chat',
            target: '#n8n-chat',
            mode: 'window',
            showWelcomeScreen: true,
            defaultLanguage: 'en',
            initialMessages: [
                'Good day! 👋 I\'m Pathik, your AI academic assistant from Centurion University. How may I help you today?'
            ],
            i18n: {
                en: {
                    title: '🤖 Pathik',
                    subtitle: 'Centurion University of Technology & Management',
                    footer: '',
                    getStarted: 'Get Started',
                    inputPlaceholder: 'Type your message...',
                    closeButtonTooltip: 'Close chat',
                },
            },
            chatInputKey: 'chatInput',
            chatSessionKey: 'sessionId',
            loadPreviousSession: true,
            metadata: {
                university: 'Centurion University',
                assistant: 'Pathik'
            },
            enableStreaming: false,
            allowFileUploads: false,
            allowedFilesMimeTypes: 'image/*,application/pdf',
            webhookConfig: {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            }
        });
    </script>
</body>

</html>