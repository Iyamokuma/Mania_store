  <!-- 
    - #FOOTER
  -->

  <footer class="footer">

    <div class="footer-top">
      <div class="container">

        <div class="footer-brand">

          <a href="#" class="logo">
            <img src="./assets/images/logo.svg" alt="Maniafinds logo">
          </a>

          <p class="footer-text">
            Maniafinds is a fashion theme for presents a complete wardrobe of uniquely crafted Ethnic Wear, Casuals, Edgy
            Denims, &
            Accessories inspired from the most contemporary
          </p>

          <ul class="social-list">

            <li>
              <a href="#" class="social-link">
                <ion-icon name="logo-facebook"></ion-icon>
              </a>
            </li>

            <li>
              <a href="#" class="social-link">
                <ion-icon name="logo-twitter"></ion-icon>
              </a>
            </li>

            <li>
              <a href="#" class="social-link">
                <ion-icon name="logo-instagram"></ion-icon>
              </a>
            </li>

            <li>
              <a href="#" class="social-link">
                <ion-icon name="logo-pinterest"></ion-icon>
              </a>
            </li>

          </ul>

        </div>

        <ul class="footer-list">

          <li>
            <p class="footer-list-title">Information</p>
          </li>

          <li>
            <a href="#" class="footer-link">About Company</a>
          </li>

          <li>
            <a href="#" class="footer-link">Payment Type</a>
          </li>

          <li>
            <a href="#" class="footer-link">Awards Winning</a>
          </li>

          <li>
            <a href="#" class="footer-link">World Media Partner</a>
          </li>

          <li>
            <a href="#" class="footer-link">Become an Agent</a>
          </li>

          <li>
            <a href="#" class="footer-link">Refund Policy</a>
          </li>

        </ul>

        <ul class="footer-list">

          <li>
            <p class="footer-list-title">Categories</p>
          </li>

          <li>
            <a href="?category=Kids%20%26%20Baby" class="footer-link">Kids & Baby</a>
          </li>

          <li>
            <a href="?category=Tech%20%26%20Office" class="footer-link">Tech & Office</a>
          </li>

          <li>
            <a href="?category=Beauty%20%26%20Care" class="footer-link">Beauty & Care</a>
          </li>

          <li>
            <a href="?category=Health%20%26%20Wellness" class="footer-link">Health & Wellness</a>
          </li>

          <li>
            <a href="?category=Home%20%26%20Living" class="footer-link">Home & Living</a>
          </li>

          <li>
            <a href="?category=Electronics" class="footer-link">Electronics</a>
          </li>

          <li>
            <a href="?category=Fashion%20%26%20Style" class="footer-link">Fashion & Style</a>
          </li>

          <li>
            <a href="?category=Sports%20%26%20Travel" class="footer-link">Sports & Travel</a>
          </li>

          <li>
            <a href="?category=DIY%20%26%20Tools" class="footer-link">DIY & Tools</a>
          </li>

        </ul>

        <ul class="footer-list">

          <li>
            <p class="footer-list-title">Help & Support</p>
          </li>

          <li>
            <a href="#" class="footer-link">Dealers & Agents</a>
          </li>

          <li>
            <a href="#" class="footer-link">FAQ Information</a>
          </li>

          <li>
            <a href="#" class="footer-link">Return Policy</a>
          </li>

          <li>
            <a href="#" class="footer-link">Shipping & Delivery</a>
          </li>

          <li>
            <a href="#" class="footer-link">Order Tracking</a>
          </li>

          <li>
            <a href="#" class="footer-link">Customer Support</a>
          </li>

        </ul>

      </div>
    </div>

    <div class="footer-bottom">
      <div class="container">

        <p class="copyright">
          &copy; <?php echo date('Y'); ?> <a href="#">Maniafinds</a>. All Rights Reserved
        </p>

        <ul class="footer-bottom-list">

          <li>
            <a href="#" class="footer-bottom-link">Privacy Policy</a>
          </li>

          <li>
            <a href="#" class="footer-bottom-link">Terms & Conditions</a>
          </li>

          <li>
            <a href="#" class="footer-bottom-link">Sitemap</a>
          </li>

        </ul>

        <div class="payment">
          <p class="payment-title">We Support</p>

          <img src="./assets/images/payment-img.svg" alt="Paystack, Visa, and Mastercard payment methods" class="payment-img">
        </div>

      </div>
    </div>

  </footer>

  <!-- Cart Modal -->
  <div id="cartModal" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Shopping Cart</h3>
        <span class="close" onclick="closeCart()">&times;</span>
      </div>
      <div class="modal-body">
        <div id="cart-items">
          <!-- Cart items will be loaded here -->
        </div>
        <div class="cart-total">
          <h4>Total: ₦<span id="cart-total">0.00</span></h4>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeCart()">Continue Shopping</button>
        <button class="btn btn-primary" onclick="checkout()">Checkout</button>
      </div>
    </div>
  </div>

  <!-- Authentication Modal -->
  <div id="authModal" class="modal" style="display: none;">
    <div class="modal-content auth-modal">
      <div class="modal-header auth-header">
        <h3 id="authModalTitle">Welcome Back</h3>
        <span class="close" onclick="closeAuth()">&times;</span>
      </div>
      
      <div class="modal-body auth-body">
        <!-- Login Form -->
        <div id="loginForm" class="auth-form-container">
          <div class="auth-form-header">
            <div class="auth-icon">
              <ion-icon name="person-circle-outline"></ion-icon>
            </div>
            <h4>Sign In to Your Account</h4>
            <p>Enter your credentials to access your account</p>
          </div>
          
          <form id="login-form" class="auth-form">
            <div class="form-group">
              <div class="input-wrapper">
          
                <input type="email" id="login_email" name="email" placeholder="Enter your email" required>
              </div>
            </div>
            
            <div class="form-group">
              <div class="input-wrapper">
               
                <input type="password" id="login_password" name="password" placeholder="Enter your password" required>
              </div>
            </div>
            
            <div class="form-options">
              <label class="checkbox-wrapper">
                <input type="checkbox" id="remember_me">
                <span class="checkmark"></span>
                Remember me
              </label>
              <a href="#" class="forgot-password">Forgot Password?</a>
            </div>
            
            <button type="button" class="btn-auth btn-primary" onclick="loginUser()">
              <ion-icon name="log-in-outline"></ion-icon>
              Sign In
            </button>
          </form>
          
          <div class="auth-divider">
            <span>or</span>
          </div>
          
          <button type="button" class="btn-auth btn-secondary" onclick="showRegisterForm()" style="width: 100%;">
            <ion-icon name="person-add-outline"></ion-icon>
            Create New Account
          </button>
          
          <div class="auth-switch" style="margin-top: 20px;">
            <p>Don't have an account? <a href="#" onclick="showRegisterForm()">Sign up here</a></p>
          </div>
        </div>

        <!-- Register Form -->
        <div id="registerForm" class="auth-form-container" style="display: none;">
          <div class="auth-form-header">
            <div class="auth-icon">
          
            </div>
            <h4>Create Your Account</h4>
            <p>Join us and start shopping today</p>
          </div>
          
          <form id="register-form" class="auth-form">
            <div class="form-row">
              <div class="form-group">
                <div class="input-wrapper">
           <input type="text" id="reg_name" name="name" placeholder="Full Name" required>
                </div>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <div class="input-wrapper">
               
                  <input type="email" id="reg_email" name="email" placeholder="Email Address" required>
                </div>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <div class="input-wrapper">
                
                  <input type="tel" id="reg_phone" name="phone" placeholder="Phone Number" required>
                </div>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <div class="input-wrapper">
                
                  <input type="password" id="reg_password" name="password" placeholder="Create Password" required>
                </div>
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <div class="input-wrapper">
               
                  <textarea id="reg_address" name="address" placeholder="Delivery Address" required></textarea>
                </div>
              </div>
            </div>
            
            <div class="form-options">
              <label class="checkbox-wrapper">
                <input type="checkbox" id="terms_agree" required>
                <span class="checkmark"></span>
                I agree to the <a href="#">Terms & Conditions</a> and <a href="#">Privacy Policy</a>
              </label>
            </div>
            
            <button type="button" class="btn-auth btn-primary" onclick="registerUser()">
              
              Create Account
            </button>
          </form>
          
          <div class="auth-divider">
            <span>or</span>
          </div>
          
        
          
          <div class="auth-switch">
            <p>Already have an account? <a href="#" onclick="showLoginForm()">Sign In</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Checkout Modal -->
  <div id="checkoutModal" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Checkout</h3>
        <span class="close" onclick="closeCheckout()">&times;</span>
      </div>
      <div class="modal-body">
        <div id="userInfo" class="alert alert-info">
          <strong>Delivering to:</strong>
          <div id="userDetails"></div>
        </div>
        <div id="orderSummary">
          <!-- Order summary will be populated here -->
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeCheckout()">Cancel</button>
        <button class="btn btn-primary" onclick="submitOrder()">Place Order</button>
      </div>
    </div>
  </div>

  <!-- 
    - custom js link
  -->
  <script src="./assets/js/script.js"></script>
  <script src="./assets/js/cart.js"></script>

  <!-- 
    - ionicon link
  -->
  <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
  <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>

  <style>
    /* Authentication Modal Styles */
    .auth-modal {
      max-width: 500px;
      width: 90%;
      max-height: 90vh;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
    }

    .auth-header {
      text-align: center;
      border-bottom: none;
      padding-bottom: 0;
      flex-shrink: 0;
    }

    .auth-header h3 {
      color: #2c3e50;
      font-size: 1.8rem;
      margin-bottom: 10px;
    }

    .auth-body {
      padding: 30px;
      overflow-y: auto;
      flex: 1;
    }

    .auth-form-container {
      text-align: center;
    }

    .auth-form-header {
      margin-bottom: 30px;
    }

    .auth-icon {
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
    }

    .auth-icon ion-icon {
      font-size: 2.5rem;
      color: white;
    }

    .auth-form-header h4 {
      color: #2c3e50;
      font-size: 1.4rem;
      margin-bottom: 8px;
      font-weight: 600;
    }

    .auth-form-header p {
      color: #6c757d;
      font-size: 0.95rem;
      margin: 0;
    }

    .auth-form {
      text-align: left;
      margin-bottom: 25px;
    }

    .form-row {
      margin-bottom: 20px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }

    .input-icon {
      position: absolute;
      left: 18px;
      color: #6c757d;
      font-size: 1.2rem;
      z-index: 2;
      pointer-events: none;
    }

    .input-wrapper input,
    .input-wrapper textarea {
      width: 100%;
      padding: 15px 15px 15px 55px;
      border: 2px solid #e9ecef;
      border-radius: 10px;
      font-size: 1rem;
      transition: all 0.3s ease;
      background: #f8f9fa;
      box-sizing: border-box;
    }

    .input-wrapper textarea {
      min-height: 80px;
      resize: vertical;
      padding-top: 15px;
    }

    .input-wrapper input:focus,
    .input-wrapper textarea:focus {
      outline: none;
      border-color: #667eea;
      background: white;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .input-wrapper input::placeholder,
    .input-wrapper textarea::placeholder {
      color: #adb5bd;
      font-size: 0.95rem;
    }

    .input-wrapper input:focus::placeholder,
    .input-wrapper textarea:focus::placeholder {
      color: #6c757d;
    }

    .form-options {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin: 20px 0;
      flex-wrap: wrap;
      gap: 10px;
    }

    /* Responsive adjustments for form inputs */
    @media (max-width: 768px) {
      .input-wrapper input,
      .input-wrapper textarea {
        padding: 12px 12px 12px 50px;
        font-size: 0.95rem;
      }
      
      .input-icon {
        left: 16px;
        font-size: 1.1rem;
      }
    }

    @media (max-width: 480px) {
      .input-wrapper input,
      .input-wrapper textarea {
        padding: 10px 10px 10px 45px;
        font-size: 0.9rem;
      }
      
      .input-icon {
        left: 14px;
        font-size: 1rem;
      }
    }

    .checkbox-wrapper {
      display: flex;
      align-items: center;
      cursor: pointer;
      font-size: 0.9rem;
      color: #495057;
    }

    .checkbox-wrapper input[type="checkbox"] {
      display: none;
    }

    .checkmark {
      width: 18px;
      height: 18px;
      border: 2px solid #e9ecef;
      border-radius: 4px;
      margin-right: 8px;
      position: relative;
      transition: all 0.3s ease;
    }

    .checkbox-wrapper input[type="checkbox"]:checked + .checkmark {
      background: #667eea;
      border-color: #667eea;
    }

    .checkbox-wrapper input[type="checkbox"]:checked + .checkmark::after {
      content: '✓';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: white;
      font-size: 12px;
      font-weight: bold;
    }

    .forgot-password {
      color: #667eea;
      text-decoration: none;
      font-size: 0.9rem;
      transition: color 0.3s ease;
    }

    .forgot-password:hover {
      color: #5a6fd8;
      text-decoration: underline;
    }

    .btn-auth {
      width: 100%;
      padding: 15px;
      border: none;
      border-radius: 10px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin: 20px 0;
    }

    .btn-auth.btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .btn-auth.btn-secondary {
      background: white;
      color: #667eea;
      border: 2px solid #667eea;
      font-weight: 600;
    }

    .btn-auth.btn-secondary:hover {
      background: #667eea;
      color: white;
      border-color: #667eea;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .btn-auth:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .auth-divider {
      text-align: center;
      margin: 25px 0;
      position: relative;
    }

    .auth-divider::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 0;
      right: 0;
      height: 1px;
      background: #e9ecef;
    }

    .auth-divider span {
      background: white;
      padding: 0 15px;
      color: #6c757d;
      font-size: 0.9rem;
    }

    .social-login {
      display: flex;
      flex-direction: column;
      gap: 12px;
      margin-bottom: 25px;
    }

    .btn-social {
      width: 100%;
      padding: 12px;
      border: 2px solid #e9ecef;
      border-radius: 8px;
      background: white;
      color: #495057;
      font-size: 0.95rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }

    .btn-social:hover {
      border-color: #667eea;
      color: #667eea;
      transform: translateY(-1px);
    }

    .btn-social.btn-google:hover {
      border-color: #ea4335;
      color: #ea4335;
    }

    .btn-social.btn-facebook:hover {
      border-color: #1877f2;
      color: #1877f2;
    }

    .auth-switch {
      text-align: center;
      margin-top: 20px;
    }

    .auth-switch p {
      color: #6c757d;
      font-size: 0.9rem;
      margin: 0;
    }

    .auth-switch a {
      color: #667eea;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }

    .auth-switch a:hover {
      color: #5a6fd8;
      text-decoration: underline;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .auth-modal {
        width: 95%;
        margin: 20px;
        max-height: 85vh;
      }

      .auth-body {
        padding: 20px;
      }

      .form-options {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
      }

      .auth-icon {
        width: 60px;
        height: 60px;
      }

      .auth-icon ion-icon {
        font-size: 2rem;
      }
    }

    /* Custom Scrollbar for Auth Modal */
    .auth-modal::-webkit-scrollbar,
    .auth-body::-webkit-scrollbar {
      width: 8px;
    }

    .auth-modal::-webkit-scrollbar-track,
    .auth-body::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .auth-modal::-webkit-scrollbar-thumb,
    .auth-body::-webkit-scrollbar-thumb {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 10px;
    }

    .auth-modal::-webkit-scrollbar-thumb:hover,
    .auth-body::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(135deg, #5a6fd8 0%, #6a3f8f 100%);
    }

    /* Smooth scrolling */
    .auth-modal,
    .auth-body {
      scroll-behavior: smooth;
    }

    /* Modal Base Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(5px);
    }

    .modal-content {
      background-color: white;
      margin: 5% auto;
      border-radius: 15px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      animation: modalSlideIn 0.3s ease-out;
    }

    @keyframes modalSlideIn {
      from {
        opacity: 0;
        transform: translateY(-50px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .modal-header {
      padding: 25px 30px 20px;
      border-bottom: 1px solid #e9ecef;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .modal-header h3 {
      margin: 0;
      color: #2c3e50;
      font-size: 1.5rem;
      font-weight: 600;
    }

    .close {
      color: #aaa;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      transition: color 0.3s ease;
      line-height: 1;
    }

    .close:hover {
      color: #667eea;
    }

    .modal-body {
      padding: 20px 30px;
    }

    .modal-footer {
      padding: 20px 30px;
      border-top: 1px solid #e9ecef;
      display: flex;
      gap: 15px;
      justify-content: flex-end;
    }

    .btn {
      padding: 12px 24px;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-block;
    }

    .btn-primary {
      background: #667eea;
      color: white;
    }

    .btn-primary:hover {
      background: #5a6fd8;
      transform: translateY(-2px);
    }

    .btn-secondary {
      background: #6c757d;
      color: white;
    }

    .btn-secondary:hover {
      background: #5a6268;
      transform: translateY(-2px);
    }
  </style>

</body>
</html>
