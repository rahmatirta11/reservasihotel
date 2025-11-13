    <!-- Footer -->
    <footer class="footer mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6 mb-4">
                    <h5><i class="fas fa-hotel me-2"></i>Hotel Panel</h5>
                    <p class="mb-3">Sistem informasi reservasi kamar hotel yang modern dan mudah digunakan. Nikmati pengalaman menginap yang nyaman dan pelayanan terbaik.</p>
                    <div class="social-links">
                        <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                            <li>
                                <a href="#" class="text-white d-flex align-items-center">
                                    <i class="fab fa-facebook-f me-2"></i>
                                    <span>Hotel Panel ID</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="text-white d-flex align-items-center">
                                    <i class="fab fa-twitter me-2"></i>
                                    <span>Hotel Panel</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="text-white d-flex align-items-center">
                                    <i class="fab fa-instagram me-2"></i>
                                    <span>Hotel Panel ID</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="text-white d-flex align-items-center">
                                    <i class="fab fa-youtube me-2"></i>
                                    <span>Hotel Panel</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i>Jl. Hotel No. 123, Jakarta Pusat</li>
                        <li><i class="fas fa-phone me-2"></i>+62 821 1234 5678</li>
                        <li><i class="fas fa-envelope me-2"></i>@hotelpanel.com</li>
                        <li><i class="fas fa-clock me-2"></i>24/7 Customer Service</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2025 Hotel Reservasi. All rights reserved.</p>
                </div>
                
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .alert-auto-hide {
            animation: fadeOut 0.5s ease-out forwards;
        }
        @keyframes fadeOut {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-10px);
            }
        }
    </style>
    <script>
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            
            alerts.forEach(function(alert) {
                // Set timeout to hide alert after 5 seconds
                setTimeout(function() {
                    // Add fade out animation class
                    alert.classList.add('alert-auto-hide');
                    
                    // Remove alert from DOM after animation completes
                    setTimeout(function() {
                        if (alert.parentNode) {
                            alert.remove();
                        }
                    }, 500); // Match animation duration
                }, 5000); // 5 seconds
            });
        });
    </script>
</body>
</html>
