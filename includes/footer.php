    <footer class="site-footer">
        <div class="footer-top">
            <div class="footer-column">
                <h4>Other Links</h4>
                <ul>
                    <li><a href="#">Public self-disclosure</a></li>
                    <li><a href="#">Recognition/Approval</a></li>
                    <li><a href="#">IQAC</a></li>
                    <li><a href="#">Annual Report</a></li>
                    <li><a href="#">Institute Strategic Plan</a></li>
                    <li><a href="#">Students Life</a></li>
                    <li><a href="#">NAAC</a></li>
                    <li><a href="#">Holiday List</a></li>
                    <li><a href="#">Leadership and administration</a></li>
                    <li><a href="#">Vision and mission</a></li>
                    <li><a href="#">Our Milestone</a></li>
                    <li><a href="#">Centurion at glimpse</a></li>
                </ul>
                <h4>Placement</h4>
                <ul>
                    <li><a href="#">Our Placements</a></li>
                    <li><a href="#">Training</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Facilities</h4>
                <ul>
                    <li><a href="#">Campus Facilities</a></li>
                    <li><a href="#">Residential Facilities</a></li>
                    <li><a href="#">Production Labs</a></li>
                    <li><a href="#">Paralakhemundi Weather</a></li>
                </ul>
                <h4>Admissions</h4>
                <ul>
                    <li><a href="#">Admission Process</a></li>
                    <li><a href="#">Scholarship & Loan</a></li>
                    <li><a href="#">Course Fee</a></li>
                </ul>
                <h4>CUTM App</h4>
                <ul>
                    <li><a href="#"><img src="https://img.icons8.com/?size=100&id=Qn4GH3u6CYo5&format=png&color=000000"
                                alt="CUTM App" width="24"></a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Campuses</h4>
                <ul>
                    <li><a href="#">Paralakhemundi</a></li>
                    <li><a href="#">Bhubaneswar</a></li>
                    <li><a href="#">Balangir</a></li>
                    <li><a href="#">Rayagada</a></li>
                    <li><a href="#">Balasore</a></li>
                    <li><a href="#">Chatrapur</a></li>
                </ul>
                <h4>Entrepreneurship</h4>
                <ul>
                    <li><a href="#">Entrepreneurship</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>International</h4>
                <ul>
                    <li><a href="#">International</a></li>
                    <li><a href="#">International outreach</a></li>
                    <li><a href="#">Fees</a></li>
                </ul>
                <h4>Online</h4>
                <ul>
                    <li><a href="admission.html">Apply Online</a></li>
                </ul>
                <h4>Others</h4>
                <ul>
                    <li><a href="#">Career</a></li>
                    <li><a href="#">Contact us</a></li>
                    <li><a href="#">Telephone Directory</a></li>
                </ul>
            </div>

            <div class="footer-column contact-column">
                <h4>Contact Us</h4>
                <p>
                    <strong>CENTURION UNIVERSITY OF TECHNOLOGY<br>AND MANAGEMENT (CUTM)</strong><br><br>
                    HIG-4, Floor 1 and 2, Jaydev Vihar, Opp Pal Heights,<br>
                    Bhubaneswar, Dist: Khurda, Odisha, India.
                </p>
                <div class="social-icons">
                    <a href="#"><img src="https://img.icons8.com/?size=100&id=z657ovoGgS2o&format=png&color=000000"
                            alt="Facebook"></a>
                    <a href="#"><img src="https://img.icons8.com/?size=100&id=bG29Ckcdp6YP&format=png&color=000000"
                            alt="Twitter"></a>
                    <a href="#"><img src="https://img.icons8.com/?size=100&id=9a46bTk3awwI&format=png&color=000000"
                            alt="YouTube"></a>
                    <a href="#"><img src="https://img.icons8.com/?size=100&id=32323&format=png&color=000000"
                            alt="Instagram"></a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© 2025 Centurion University &nbsp; | &nbsp;
                <a href="#">Privacy Policy</a> &nbsp; | &nbsp;
                <a href="#">Disclaimer</a> &nbsp; | &nbsp;
                <a href="#">Term of Use</a>
            </p>
        </div>
    </footer>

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
</body>
</html>