<?php
require_once 'config/config.php';

$pageTitle = 'FAQ - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h2 class="text-center mb-5">Frequently Asked Questions</h2>
            
            <div class="accordion" id="faqAccordion">
                <!-- Shipping Questions -->
                <div class="mb-4">
                    <h4 class="text-accent mb-3">
                        <i class="fas fa-shipping-fast me-2"></i>Shipping & Delivery
                    </h4>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#shipping1">
                                What are your shipping charges?
                            </button>
                        </h2>
                        <div id="shipping1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We offer <strong>FREE shipping</strong> on all orders above ₹1999. For orders below ₹1999, we charge a flat shipping fee of ₹99 across India.
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#shipping2">
                                How long does delivery take?
                            </button>
                        </h2>
                        <div id="shipping2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ul>
                                    <li><strong>Metro Cities:</strong> 2-3 business days</li>
                                    <li><strong>Other Cities:</strong> 3-5 business days</li>
                                    <li><strong>Remote Areas:</strong> 5-7 business days</li>
                                </ul>
                                Orders placed before 2 PM are processed the same day.
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#shipping3">
                                How can I track my order?
                            </button>
                        </h2>
                        <div id="shipping3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Once your order is shipped, you'll receive:
                                <ul>
                                    <li>SMS with tracking number</li>
                                    <li>Email with tracking link</li>
                                    <li>Real-time updates in your account under "My Orders"</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Returns & Exchanges -->
                <div class="mb-4">
                    <h4 class="text-accent mb-3">
                        <i class="fas fa-undo-alt me-2"></i>Returns & Exchanges
                    </h4>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#returns1">
                                What is your return policy?
                            </button>
                        </h2>
                        <div id="returns1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We offer a <strong>30-day return policy</strong> from the date of delivery. Items must be:
                                <ul>
                                    <li>Unused and unwashed</li>
                                    <li>In original packaging with tags attached</li>
                                    <li>Accompanied by original invoice</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#returns2">
                                How do I initiate a return?
                            </button>
                        </h2>
                        <div id="returns2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ol>
                                    <li>Login to your account and go to "My Orders"</li>
                                    <li>Select the order and click "Return Item"</li>
                                    <li>Choose reason for return</li>
                                    <li>Schedule pickup or drop at nearest center</li>
                                    <li>Refund will be processed within 5-7 business days</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#returns3">
                                Can I exchange for a different size?
                            </button>
                        </h2>
                        <div id="returns3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes! We offer free size exchanges within 30 days. Simply return the item and place a new order for the correct size. We'll refund the original amount and you can use it for the new purchase.
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Size Guide -->
                <div class="mb-4">
                    <h4 class="text-accent mb-3">
                        <i class="fas fa-ruler me-2"></i>Size Guide
                    </h4>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#size1">
                                How do I find my perfect size?
                            </button>
                        </h2>
                        <div id="size1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Size</th>
                                                <th>Chest (inches)</th>
                                                <th>Length (inches)</th>
                                                <th>Shoulder (inches)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr><td>S</td><td>36-38</td><td>26</td><td>17</td></tr>
                                            <tr><td>M</td><td>38-40</td><td>27</td><td>18</td></tr>
                                            <tr><td>L</td><td>40-42</td><td>28</td><td>19</td></tr>
                                            <tr><td>XL</td><td>42-44</td><td>29</td><td>20</td></tr>
                                            <tr><td>XXL</td><td>44-46</td><td>30</td><td>21</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p><strong>Tip:</strong> Measure your best-fitting garment and compare with our size chart.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#size2">
                                What if I'm between sizes?
                            </button>
                        </h2>
                        <div id="size2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ul>
                                    <li><strong>For a fitted look:</strong> Choose the smaller size</li>
                                    <li><strong>For a relaxed fit:</strong> Choose the larger size</li>
                                    <li><strong>For oversized items:</strong> You can go with your regular size for an oversized look</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Payment & Orders -->
                <div class="mb-4">
                    <h4 class="text-accent mb-3">
                        <i class="fas fa-credit-card me-2"></i>Payment & Orders
                    </h4>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#payment1">
                                What payment methods do you accept?
                            </button>
                        </h2>
                        <div id="payment1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We accept:
                                <ul>
                                    <li><strong>Credit/Debit Cards:</strong> Visa, MasterCard, American Express</li>
                                    <li><strong>Digital Wallets:</strong> Paytm, PhonePe, Google Pay</li>
                                    <li><strong>Net Banking:</strong> All major banks</li>
                                    <li><strong>UPI:</strong> All UPI apps</li>
                                    <li><strong>Cash on Delivery (COD):</strong> Available for orders up to ₹5000</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#payment2">
                                Can I modify or cancel my order?
                            </button>
                        </h2>
                        <div id="payment2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ul>
                                    <li><strong>Modification:</strong> Orders can be modified within 1 hour of placement</li>
                                    <li><strong>Cancellation:</strong> Orders can be cancelled before they are shipped</li>
                                    <li>Contact us immediately at <strong><?php echo SITE_EMAIL; ?></strong> for urgent changes</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Care Instructions -->
                <div class="mb-4">
                    <h4 class="text-accent mb-3">
                        <i class="fas fa-tshirt me-2"></i>Care Instructions
                    </h4>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#care1">
                                How should I care for my Scriblez products?
                            </button>
                        </h2>
                        <div id="care1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ul>
                                    <li><strong>Washing:</strong> Machine wash cold (30°C) with similar colors</li>
                                    <li><strong>Detergent:</strong> Use mild detergent, avoid bleach</li>
                                    <li><strong>Drying:</strong> Tumble dry on low heat or air dry</li>
                                    <li><strong>Ironing:</strong> Iron on low temperature inside out</li>
                                    <li><strong>Storage:</strong> Fold and store in a cool, dry place</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5">
                <p class="text-muted">Still have questions?</p>
                <a href="contact.php" class="btn btn-dark">Contact Us</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
