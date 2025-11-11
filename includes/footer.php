    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-light py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold">SCRIBLEZ</h5>
                    <p class="text-muted">Wear Your Story</p>
                    <p>Premium streetwear clothing for the modern generation. Express yourself through our unique designs.</p>
                    <div class="social-links">
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold">Shop</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/shop.php?category=1" class="text-muted text-decoration-none">Hoodies</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/shop.php?category=2" class="text-muted text-decoration-none">Tees</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/shop.php?category=3" class="text-muted text-decoration-none">Oversized Fits</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/shop.php" class="text-muted text-decoration-none">All Products</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold">Support</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Size Guide</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Returns</a></li>
                    </ul>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h6 class="fw-bold">Newsletter</h6>
                    <p class="text-muted">Stay updated with our latest drops and exclusive offers.</p>
                    <form class="newsletter-form" method="POST" action="<?php echo SITE_URL; ?>/newsletter.php">
                        <div class="input-group">
                            <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
                            <button class="btn btn-light" type="submit">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Scriblez. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <img src="<?php echo ASSETS_PATH; ?>/images/payment-methods.png" alt="Payment Methods" class="img-fluid" style="max-height: 30px;">
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_PATH; ?>/js/script.js"></script>
</body>
</html>
