<?php
session_start();
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Get cart count
    $cart_count = 0;
    if (isset($_SESSION['cart_session'])) {
        $db->query("SELECT COUNT(*) as count FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $_SESSION['cart_session']);
        $result = $db->single();
        $cart_count = $result['count'] ?? 0;
    }
    
} catch (Exception $e) {
    $cart_count = 0;
}

// Set page title for header
$page_title = 'About Us';
?>

<?php include 'header.php'; ?>

<main>
  <article>

    <!-- 
      - #HERO SECTION
    -->

    <section class="hero" id="about-hero" style="background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('./assets/images/hero-banner.jpg')">
      <div class="container">
        <div class="hero-content">
          <p class="hero-subtitle">Our Story</p>
          <h1 class="h1 hero-title">MANIAFINDS</h1>
          <p class="hero-description">Where shopping meets discovery</p>
        </div>
      </div>
    </section>

    <!-- 
      - #STORY SECTION
    -->

    <section class="section story-section">
      <div class="container">
        
        <div class="story-content">
          <div class="story-text">
            <h2 class="h2 section-title">Our Story</h2>
            <p class="story-intro">
              MANIAFINDS started with a simple idea: <strong>shopping should be exciting again</strong>.
            </p>
            
            <p class="story-paragraph">
              I've always loved the rush of discovering something new — that mania when you stumble across the perfect piece, 
              the gadget you didn't know you needed, or that style that feels 100% you. That's where the name comes from: 
              <em>mania + finds</em>.
            </p>

            <p class="story-paragraph">
              I didn't want to build just another store full of random products. I wanted to create a place where people 
              could come to discover — whether it's the latest tech, something fresh for your wardrobe, pieces to upgrade 
              your home, self-care essentials, or even stuff for your car, travels, or kids. Basically, everything that 
              makes up your lifestyle, but curated in a way that feels exciting, not overwhelming.
            </p>
          </div>

          <div class="story-image">
            <img src="./assets/images/beauty.jpg" alt="Discovering new products" class="story-img">
          </div>
        </div>

        <div class="story-mission">
          <div class="mission-content">
            <h3 class="h3">Our Mission</h3>
            <p>
              At MANIAFINDS, every category has a story. Every product is a little discovery. Some things you'll come 
              looking for, others you'll just stumble on and think: <strong>"Yeah, that's it. That's what I've been missing."</strong>
            </p>
          </div>
        </div>

        <div class="story-values">
          <div class="values-grid">
            <div class="value-item">
              <div class="value-icon">
                <ion-icon name="search-outline"></ion-icon>
              </div>
              <h4>Curiosity</h4>
              <p>We believe in the thrill of discovery and the joy of finding something unexpected.</p>
            </div>

            <div class="value-item">
              <div class="value-icon">
                <ion-icon name="compass-outline"></ion-icon>
              </div>
              <h4>Adventure</h4>
              <p>Every shopping experience should feel like an adventure, not just a transaction.</p>
            </div>

            <div class="value-item">
              <div class="value-icon">
                <ion-icon name="sparkles-outline"></ion-icon>
              </div>
              <h4>Excitement</h4>
              <p>We make the everyday feel less ordinary by curating products that spark joy.</p>
            </div>
          </div>
        </div>

        <div class="story-closing">
          <div class="closing-content">
            <p class="closing-text">
              This brand is about curiosity. About adventure. About making the everyday feel less ordinary.
            </p>
            
            <p class="closing-text">
              I didn't start MANIAFINDS to be the biggest. I started it to bring back the thrill of finding 
              something that actually matters to you.
            </p>

            <div class="closing-cta">
              <p class="closing-highlight">
                <strong>This isn't just shopping.<br>
                This is the mania of finding what's next.</strong>
              </p>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- 
      - #CTA SECTION
    -->

    <section class="section cta-section">
      <div class="container">
        <div class="cta-content">
          <h2 class="h2">Ready to Discover?</h2>
          <p>Join us on this journey of finding what's next</p>
          <a href="products.php" class="btn btn-primary">Start Shopping</a>
        </div>
      </div>
    </section>

  </article>
</main>

<?php include 'footer.php'; ?>

<style>
.story-section {
  padding: 80px 0;
}

.story-content {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 60px;
  align-items: center;
  margin-bottom: 80px;
}

.story-text {
  padding-right: 20px;
}

.story-intro {
  font-size: 1.2em;
  color: #666;
  margin-bottom: 30px;
  line-height: 1.6;
}

.story-paragraph {
  font-size: 1.1em;
  line-height: 1.8;
  margin-bottom: 25px;
  color: #333;
}

.story-image {
  text-align: center;
}

.story-img {
  max-width: 100%;
  height: auto;
  border-radius: 15px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.story-mission {
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  padding: 60px;
  border-radius: 20px;
  margin-bottom: 80px;
  text-align: center;
}

.mission-content h3 {
  color: #333;
  margin-bottom: 25px;
  font-size: 2em;
}

.mission-content p {
  font-size: 1.2em;
  line-height: 1.7;
  color: #555;
  max-width: 800px;
  margin: 0 auto;
}

.story-values {
  margin-bottom: 80px;
}

.values-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 40px;
}

.value-item {
  text-align: center;
  padding: 40px 20px;
  background: white;
  border-radius: 15px;
  box-shadow: 0 5px 20px rgba(0,0,0,0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.value-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.value-icon {
  font-size: 3em;
  color: #ff6b6b;
  margin-bottom: 20px;
}

.value-item h4 {
  font-size: 1.5em;
  color: #333;
  margin-bottom: 15px;
}

.value-item p {
  color: #666;
  line-height: 1.6;
}

.story-closing {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 80px 60px;
  border-radius: 20px;
  margin-bottom: 80px;
  text-align: center;
}

.closing-text {
  font-size: 1.3em;
  line-height: 1.7;
  margin-bottom: 30px;
  max-width: 900px;
  margin-left: auto;
  margin-right: auto;
}

.closing-highlight {
  font-size: 1.8em;
  line-height: 1.4;
  margin-top: 40px;
  padding: 30px;
  background: rgba(255,255,255,0.1);
  border-radius: 15px;
  backdrop-filter: blur(10px);
}

.cta-section {
  background: #f8f9fa;
  padding: 80px 0;
  text-align: center;
}

.cta-content h2 {
  color: #333;
  margin-bottom: 20px;
}

.cta-content p {
  font-size: 1.2em;
  color: #666;
  margin-bottom: 30px;
}

.btn-primary {
  background: #ff6b6b;
  color: white;
  padding: 15px 40px;
  border-radius: 50px;
  text-decoration: none;
  display: inline-block;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-primary:hover {
  background: #ff5252;
  transform: translateY(-2px);
  box-shadow: 0 10px 25px rgba(255,107,107,0.3);
}

@media (max-width: 768px) {
  .story-content {
    grid-template-columns: 1fr;
    gap: 40px;
  }
  
  .story-text {
    padding-right: 0;
  }
  
  .story-mission,
  .story-closing {
    padding: 40px 20px;
  }
  
  .values-grid {
    grid-template-columns: 1fr;
  }
  
  .closing-highlight {
    font-size: 1.4em;
    padding: 20px;
  }
}
</style>
