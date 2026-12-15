<?php
// Get client information
$client_ip = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

// Log access for monitoring
error_log("Expired portal accessed by IP: " . $client_ip . " at " . date('Y-m-d H:i:s'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Expired - Renew Access</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #333;
      text-align: center;
      padding: 30px;
      min-height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .card {
      max-width: 500px;
      width: 100%;
      margin: auto;
      background: rgba(255, 255, 255, 0.95);
      padding: 40px;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      animation: fadeIn 0.6s ease-in-out;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255,255,255,0.2);
    }
    h1 {
      color: #e74c3c;
      font-size: 28px;
      margin-bottom: 20px;
    }
    p {
      margin: 15px 0;
      font-size: 18px;
      line-height: 1.6;
    }
    .contact {
      margin-top: 25px;
      font-weight: bold;
      color: #2c3e50;
    }
    .pay-logos {
      margin-top: 30px;
      display: flex;
      justify-content: center;
      gap: 25px;
      flex-wrap: wrap;
    }
    .pay-logos a {
      display: block;
      transition: transform 0.3s ease;
    }
    .pay-logos a:hover {
      transform: scale(1.05);
    }
    .pay-logos a img {
      width: 160px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .instructions {
      background: #f8f9fa;
      border-left: 4px solid #3498db;
      padding: 15px;
      margin: 25px 0;
      text-align: left;
      border-radius: 0 8px 8px 0;
    }
    .ip-address {
      background: #e3f2fd;
      padding: 8px 15px;
      border-radius: 20px;
      font-family: monospace;
      display: inline-block;
      margin: 10px 0;
    }
    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(-20px);}
      to {opacity: 1; transform: translateY(0);}
    }
    .btn {
      display: inline-block;
      padding: 12px 25px;
      background: linear-gradient(135deg, #3498db, #2980b9);
      color: white;
      text-decoration: none;
      border-radius: 30px;
      font-weight: bold;
      margin-top: 20px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
    }
    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
    }
  </style>
</head>
<body>
  <div class="card">
    <h1>⚠ Account Expired</h1>
    <p>Sorry, your internet access has expired.</p>
    
    <div class="instructions">
      <strong>To restore your connection:</strong>
      <ol>
        <li>Make a payment using one of the options below</li>
        <li>Wait 5-10 minutes for system to update</li>
        <li>If still not working, restart your device</li>
      </ol>
    </div>
    
    <p>Your IP address: <span class="ip-address"><?php echo htmlspecialchars($client_ip); ?></span></p>
    
    <div class="pay-logos">
      <!-- Replace href with your actual merchant payment links -->
      <a href="https://gcash.com/pay/yourmerchantlink" target="_blank">
        <img src="https://images.seeklogo.com/logo-png/52/2/gcash-logo-png_seeklogo-522261.png" alt="Pay with GCash">
      </a>
      <a href="https://www.maya.ph/your-payment-link" target="_blank">
        <img src="https://images.seeklogo.com/logo-png/53/1/maya-logo-png_seeklogo-534235.png" alt="Pay with PayMaya">
      </a>
    </div>

    <p class="contact">📞 Need help? Call/Text: <strong>+63XXXXXXXXXX</strong></p>
    
    <a href="http://<?php echo $_SERVER['HTTP_HOST']; ?>:8080/" class="btn">Refresh Connection</a>
  </div>
</body>
</html>