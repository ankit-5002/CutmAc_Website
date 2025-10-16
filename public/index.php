<?php
// Start session and include DB if needed
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// DB connection (only if needed for dynamic stuff; can be omitted otherwise):
// require_once("../config/db.php");

// Include header (navigation, menu, open <body>, etc.)
include_once("../includes/header.php");
?>

<!-- === Main Hero Section === -->
<section class="hero-banner">
    <div class="floating-elements">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>
    <div class="hero-content">
        <h1 class="hero-title">Shape Your Future</h1>
        <p class="hero-subtitle">India's Largest Skills University</p>
        <p class="hero-description">
            At Centurion University, we blend academic excellence with practical skills,
            preparing you for tomorrow's challenges. Join thousands of students who are
            building successful careers through our innovative programs.
        </p>
        <div class="hero-buttons">
            <a href="admission.html" class="hero-btn primary">Apply Now</a>
            <a href="#" class="hero-btn secondary">Explore Programs</a>
        </div>
    </div>
</section>

<section class="banner-buttons">
    <div class="button-container">
        <button class="btn learn">Learn the World</button>
        <button class="btn experience">Experience the World</button>
        <button class="btn change">Change the World</button>
    </div>
</section>
<hr class="animated-line">

<!-- === Statistics Section === -->
<section class="stats-section">
    <h2>Setting Benchmarks as India's Largest Skills University</h2>
    <div class="stats-container">
        <div class="stat-box">
            <img src="https://cdn-icons-png.flaticon.com/128/3135/3135768.png" alt="Students">
            <h3>20000+</h3>
            <p>Students</p>
        </div>
        <div class="stat-box">
            <img src="https://cdn-icons-png.flaticon.com/128/2933/2933245.png" alt="Courses">
            <h3>80+</h3>
            <p>Courses</p>
        </div>
        <div class="stat-box">
            <img src="https://cdn-icons-png.flaticon.com/128/4149/4149643.png" alt="Events">
            <h3>850+</h3>
            <p>Events</p>
        </div>
        <div class="stat-box">
            <img src="https://cdn-icons-png.flaticon.com/128/854/854894.png" alt="Skill Course Students">
            <h3>12000+</h3>
            <p>Skill Course Students</p>
        </div>
        <div class="stat-box">
            <img src="https://cdn-icons-png.flaticon.com/128/684/684908.png" alt="Placements">
            <h3>6000+</h3>
            <p>Placements</p>
        </div>
    </div>
</section>
<hr class="animated-line">

<!-- === Explore Our Schools Section === -->
<section class="explore-schools">
    <div class="container">
        <h2 class="section-title">Explore Our Schools</h2>
        <div class="content-wrapper">
            <!-- Left: Career Path Finder -->
            <div class="career-path-finder">
                <div class="form-container">
                    <h3>Find your Career Path</h3>
                    <form class="career-form">
                        <div class="form-group">
                            <select class="form-select">
                                <option>Select Level</option>
                                <option>Undergraduate</option>
                                <option>Postgraduate</option>
                                <option>Doctoral</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <select class="form-select">
                                <option>Select Campus</option>
                                <option>PKD Campus</option>
                                <option>BBSR Campus</option>
                                <option>VZM Campus</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <select class="form-select">
                                <option>Select School</option>
                                <option>Engineering</option>
                                <option>Medicine</option>
                                <option>Business</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <select class="form-select">
                                <option>Select Course</option>
                                <option>Computer Science</option>
                                <option>Mechanical Engineering</option>
                                <option>Business Administration</option>
                            </select>
                        </div>
                        <button type="submit" class="submit-btn">Submit</button>
                    </form>
                </div>
            </div>
            <!-- Right: Schools Grid -->
            <div class="schools-grid">
                <div class="school-card"><div class="school-icon">💻</div><h4>School of Engineering and Technology</h4></div>
                <div class="school-card"><div class="school-icon">🐟</div><h4>School of Fisheries</h4></div>
                <div class="school-card"><div class="school-icon">🏥</div><h4>School of Applied Healthcare Sciences</h4></div>
                <div class="school-card"><div class="school-icon">🌾</div><h4>School of Agriculture &amp; Bio-Engineering</h4></div>
                <div class="school-card"><div class="school-icon">📺</div><h4>School of Media &amp; Communication</h4></div>
                <div class="school-card"><div class="school-icon">🌱</div><h4>M.S. Swaminathan School of Agriculture</h4></div>
                <div class="school-card"><div class="school-icon">🔬</div><h4>School of Applied Sciences</h4></div>
                <div class="school-card"><div class="school-icon">⚖️</div><h4>School of Law</h4></div>
                <div class="school-card"><div class="school-icon">📊</div><h4>School of Management</h4></div>
                <div class="school-card"><div class="school-icon">💊</div><h4>School of Pharmacy and Life Sciences</h4></div>
                <div class="school-card"><div class="school-icon">🔍</div><h4>School of Forensic Sciences</h4></div>
                <div class="school-card"><div class="school-icon">📚</div><h4>School of Maritime Studies</h4></div>
                <div class="school-card"><div class="school-icon">🐕</div><h4>School of Veterinary and Animal Sciences</h4></div>
                <div class="school-card"><div class="school-icon">🧬</div><h4>School of Biotechnology</h4></div>
                <div class="school-card"><div class="school-icon">🏥</div><h4>School of Nursing</h4></div>
                <div class="school-card"><div class="school-icon">🎓</div><h4>School of Vocational Education and Training</h4></div>
            </div>
        </div>
    </div>
</section>
<hr class="animated-line">

<!-- ==="Why Centurion University" Section, Placement Highlights, SDG, Media, Learn by Doing, etc.=== -->
<!-- Place all those sections here as per your index.html (can be pasted directly) -->

<!-- For example, insert more sections as below -->
<!-- ... other content sections from your index.html ... -->
 <!-- Sustainable Goals Section -->
    <section class="sustainable-section">
        <div class="container sustainable-container">
            <!-- Image on the left -->
            <div class="sustainable-image">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/09/goals_img1.png"
                    alt="Sustainable Development Goals">
            </div>

            <!-- Text on the right -->
            <div class="sustainable-content">
                <h2>Building a Sustainable Tomorrow</h2>
                <p>
                    At Centurion University of Technology and Management, we are passionately committed to advancing the
                    United Nations’ Sustainable Development Goals (SDGs). Through innovation, education, and community
                    engagement, we strive to empower the next generation to create a more sustainable and inclusive
                    world.
                </p>
            </div>
        </div>
    </section>

    <hr class="animated-line">

    <!-- SDG Dedication Section -->
    <section class="sdg-dedication">
        <div class="container dedication-container">
            <div class="dedication-left">
                <h2>Catalyzing Change with SDG Dedication</h2>
                <p>
                    Centurion University of Technology and Management lays an unyielding focus on its dedication to
                    realising the SDGs.
                    This unshakeable commitment runs deep through the fabric of our school, beginning with the
                    President’s office
                    and permeating every level of administration, faculty, and support staff.
                </p>
            </div>

            <div class="dedication-right">
                <h3 class="centurion-title">CENTURION</h3>
                <div class="cares-blocks">
                    <div class="care-box pink">
                        <div class="letter">C</div>
                        <div class="desc">Community Engagement</div>
                    </div>
                    <div class="care-box red">
                        <div class="letter">A</div>
                        <div class="desc">Academics</div>
                    </div>
                    <div class="care-box orange">
                        <div class="letter">R</div>
                        <div class="desc">Research</div>
                    </div>
                    <div class="care-box dark-orange">
                        <div class="letter">E</div>
                        <div class="desc">Entrepreneurship</div>
                    </div>
                    <div class="care-box green">
                        <div class="letter">S</div>
                        <div class="desc">Social Impact</div>
                    </div>
                </div>
                <a href="#" class="learn-btn">Learn More</a>
            </div>
        </div>
    </section>

    <hr class="animated-line">

    <section class="media-coverage">
        <div class="section-header">
            <h2><span class="highlight">Event & Media</span> Coverage</h2>
            <a href="#" class="view-more">View More ></a>
        </div>

        <div class="coverage-grid">
            <!-- Item 1 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/11/events5.jpg" alt="Event 1">
                <span class="source">Suryapra</span>
                <div class="caption">
                    <h3>Dr. Pratyush Kumar Das clinched the 3rd prize</h3>
                    <p>28/09/2023</p>
                </div>
            </div>

            <!-- Item 2 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/07/26.09.2023-PBD.jpg" alt="Event 2">
                <span class="source">Sambad</span>
                <div class="caption">
                    <h3>Hands-on Training on “Pearl Culture” at CUTM</h3>
                    <p>01/10/2023</p>
                </div>
            </div>

            <!-- Item 3 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/07/28.09.2023-PBD-1.jpg" alt="Event 3">
                <span class="source">The Pioneer</span>
                <div class="caption">
                    <h3>Inauguration of Gajapati to Gabon Mission</h3>
                    <p>26/06/2023</p>
                </div>
            </div>

            <!-- Item 4 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/07/26.06.2023-The-Pioneer-.jpg" alt="Event 4">
                <span class="source">PBD</span>
                <div class="caption">
                    <h3>Dr. Pratyush Kumar Das clinched the 3rd prize at ILS Innovation Challenge</h3>
                    <p>28/09/2023</p>
                </div>
            </div>

            <!-- Item 5 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/07/28.09.2023-PBD-1.jpg" alt="Event 5">
                <span class="source">Suryapra</span>
                <div class="caption">
                    <h3>Centurion University Hosts Two Days Cyber Security Hackathon KAWACH</h3>
                    <p>25/08/2023</p>
                </div>
            </div>

            <!-- Item 6 -->
            <div class="coverage-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/07/28.09.2023-PBD-1.jpg" alt="Event 6">
                <span class="source">PBD</span>
                <div class="caption">
                    <h3>Centurion University invites applications for CUEE 2024</h3>
                    <p>26/09/2023</p>
                </div>
            </div>
        </div>
    </section>

    <hr class="animated-line">
    <section class="learn-by-doing">
        <div class="container">
            <h2 class="section-title">Learn by Doing</h2>

            <div class="activities-grid">
                <div class="activity-item">
                    <img src="https://cutm.ac.in/wp-content/uploads/2024/09/waste-2-1024x682-1.jpg"
                        alt="Cooking and Food Preparation" />
                </div>

                <div class="activity-item">
                    <img src="https://cutm.ac.in/wp-content/uploads/2024/09/MRC1.jpg" alt="Studio Recording Session" />
                </div>

                <div class="activity-item">
                    <img src="https://cutm.ac.in/wp-content/uploads/2024/09/MRC.jpg" alt="Computer Lab Training" />
                </div>

                <div class="activity-item">
                    <img src="https://cutm.ac.in/wp-content/uploads/2024/09/Chalk-Production-Unit1-768x480-1.jpg"
                        alt="Industrial Machinery Training" />
                </div>
            </div>

            <div class="section-description">
                <p>With 45 Production Labs, we provide the most comprehensive hands-on skills based pedagogy</p>
                <button class="learn-more-btn">Learn More</button>
            </div>
        </div>
    </section>






    <hr class="animated-line">


    <section class="campus-media">
        <div class="campus-header">
            <div class="categories">
                <span class="active">Campus</span>
                <span>Sports</span>
                <span>Gala Evening</span>
            </div>
            <a href="#" class="view-more">View More ></a>
        </div>

        <div class="campus-gallery">
            <div class="campus-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/09/para.jpeg" alt="Campus Image 1">
            </div>
            <div class="campus-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/09/2nd.jpeg" alt="Campus Image 2">
            </div>
            <div class="campus-item">
                <img src="https://cutm.ac.in/wp-content/uploads/2024/06/event-img-3-1.png" alt="Campus Image 3">
            </div>
        </div>
    </section>

    <hr class="animated-line">

    <script>
        function toggleChat() {
            const chatPopup = document.getElementById('chatPopup');
            chatPopup.classList.toggle('active');
        }

        // Close chat when clicking outside
        document.addEventListener('click', function (event) {
            const chatWidget = document.querySelector('.chat-widget');
            const chatPopup = document.getElementById('chatPopup');

            if (!chatWidget.contains(event.target)) {
                chatPopup.classList.remove('active');
            }
        });

        // Add scroll animation for stats
        window.addEventListener('scroll', function () {
            const statsSection = document.querySelector('.stats-section');
            const rect = statsSection.getBoundingClientRect();

            if (rect.top < window.innerHeight && rect.bottom > 0) {
                statsSection.style.opacity = '1';
                statsSection.style.transform = 'translateY(0)';
            }
        });

        // chat code

        // Chat Configuration
        const CHAT_API_URL = 'https://hacker1122.app.n8n.cloud/webhook/hyethere';
        let chatOpen = false;

        // Toggle Chat Window
        function toggleChat() {
            const popup = document.getElementById('chatPopup');
            chatOpen = !chatOpen;

            if (chatOpen) {
                popup.classList.add('active');
                document.getElementById('messageInput').focus();
            } else {
                popup.classList.remove('active');
            }
        }

        // Send Message Function
        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();

            if (!message) return;

            // Add user message to chat
            addMessageToChat(message, 'user');
            input.value = '';

            // Show typing indicator
            showTypingIndicator();

            try {
                // Send to N8N webhook
                const response = await fetch(CHAT_API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        message: message,
                        timestamp: new Date().toISOString(),
                        sessionId: getSessionId()
                    })
                });

                const data = await response.json();

                // Hide typing indicator
                hideTypingIndicator();

                // Add bot response
                addMessageToChat(data.response || 'Sorry, I couldn\'t process that request.', 'bot');

            } catch (error) {
                hideTypingIndicator();
                addMessageToChat('Sorry, I\'m having trouble connecting. Please try again.', 'bot');
                console.error('Chat error:', error);
            }
        }

        // Add Message to Chat
        function addMessageToChat(message, sender) {
            const messagesContainer = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}-message`;
            messageDiv.innerHTML = `<p>${message}</p>`;

            messagesContainer.appendChild(messageDiv);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        // Handle Enter Key
        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        // Typing Indicator
        function showTypingIndicator() {
            const indicator = document.createElement('div');
            indicator.className = 'typing-indicator';
            indicator.id = 'typingIndicator';
            indicator.innerHTML = '<div class="typing-dots"></div>';

            document.getElementById('chatMessages').appendChild(indicator);
            indicator.style.display = 'block';
        }

        function hideTypingIndicator() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.remove();
            }
        }

        // Generate Session ID
        function getSessionId() {
            let sessionId = localStorage.getItem('chatSessionId');
            if (!sessionId) {
                sessionId = 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem('chatSessionId', sessionId);
            }
            return sessionId;
        }

        // Initialize chat when page loads
        document.addEventListener('DOMContentLoaded', function () {
            // Optional: Add welcome message delay
            setTimeout(() => {
                if (!chatOpen) {
                    // Could add a subtle notification here
                }
            }, 3000);
        });

        document.querySelectorAll('.has-dropdown > a').forEach(link => {
            link.addEventListener('click', function (e) {
                if (this.getAttribute('href') === '#') {
                    e.preventDefault();
                    this.parentElement.classList.toggle('open');
                }
            });
        });


    </script>

    <elevenlabs-convai agent-id="agent_0801k2n2b5zde1cs41ysfqjj57km"></elevenlabs-convai><script src="https://unpkg.com/@elevenlabs/convai-widget-embed" async type="text/javascript"></script>

    <!-- <elevenlabs-convai agent-id="agent_5801k2p3bpzje3q9kze06vz0dme9"></elevenlabs-convai><script src="https://unpkg.com/@elevenlabs/convai-widget-embed" async type="text/javascript"></script> -->
</body>


<?php
// Include the footer at the end of the body
include_once("../includes/footer.php");
?>

<!-- Any scripts specific to this page can go here (otherwise in your js/script.js) -->

