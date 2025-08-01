<?php
session_start();
include("includes/db.php");
include("backup.php");

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();


}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- ✅ Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <style>
    .navbar-brand h3 {
        margin-bottom: 0;
        color: white;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.6);
        font-weight: 600;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .hamburger {
        font-size: 28px;
        cursor: pointer;
        display: none;
        color: white;
    }

    .bouncing-logo {
        height: 120px;
        width: 120px;
        animation: bounce 2s infinite;
    }

    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    .nav-links a {
        color: white;
        text-decoration: none;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        font-weight: 500;
        padding: 8px 12px;
        transition: color 0.3s ease;
    }

    .nav-links a:hover {
        color: #ffd700;
    }

    .nav-links a.active {
        color: #ffd700;
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .hamburger {
            display: block;
        }

        .nav-links {
            display: none;
            flex-direction: column;
            background-color: #222;
            position: absolute;
            top: 56px;
            left: 0;
            width: 100%;
            padding: 10px;
        }
         
        .nav-links a {
            margin: 10px 0;
        }
    }

.nav-link:hover,
.nav-link.active {
    background-color: rgba(13, 110, 253, 0.1);
    border-radius: 0.5rem;
    font-weight: 600;
}

button {
            margin-top: 15px;
            padding: 8px 16px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
        }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>

<?php
$id = $_SESSION["user"] ?? null;
$kendra_name = '';

if ($id) {
    $stmt = $conn->prepare("SELECT name FROM krishikendra WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($kendra_name);
    $stmt->fetch();
    $stmt->close();
}
?>
<nav class="navbar navbar-expand-lg navbar-light bg-light px-3">
  <div class="container-fluid">
    <a class="navbar-brand" href="#"><h3 class="mb-0"><?= htmlspecialchars($kendra_name)?></h3></a>

    <!-- Bootstrap Hamburger -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent"
      aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Collapsible Links -->
    <div class="collapse navbar-collapse" id="navbarContent" >
    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="home" href="#">
      <i class="fas fa-house text-primary me-1"></i> Home
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="customer" href="#">
      <i class="fas fa-user text-success me-1"></i> Customers
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="bill" href="#">
      <i class="fas fa-file-invoice-dollar text-success me-1"></i> Billing
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="stock" href="#">
      <i class="fas fa-boxes text-warning me-1"></i> Stock
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="supplier" href="#">
      <i class="fas fa-truck text-info me-1"></i> Supplier
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="udhari" href="#">
      <i class="fas fa-hand-holding-usd text-danger me-1"></i> Udhari
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="paid_list" href="#">
      <i class="fas fa-check-circle text-success me-1"></i> Paid
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="defaulter" href="#">
      <i class="fas fa-exclamation-triangle text-danger me-1"></i> Defaulter
    </a>
  </li>
    <li class="nav-item">
    <a class="nav-link nav-spa" data-section="analysis" href="#">
      <i class=""></i>📊 Analysis
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link nav-spa" data-section="myprofile" href="#">
      <i class="fas fa-user-circle text-secondary me-1"></i> My Profile
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link text-danger fw-bold" href="logout.php">
      <i class="fas fa-sign-out-alt text-danger me-1"></i> Logout
    </a>
  </li>
</ul>


    </div>
  </div>
</nav>



<!-- ✅ Marquee and Chat Module -->
<?php include 'marquee.php'; ?>
<?php include 'chat_module.php'; ?>

<!-- ✅ Main Content Container -->
<div class="container my-4" id="main-content">
<?php
$section = $_GET['section'] ?? null;
$search = $_GET['searche'] ?? null;

if ($search !== null) {
    include 'search_results.php';
} else {
    switch ($section) {
        case 'customer':
            include 'customer_list.php';
            break;

        case 'profit_analysis':
            include 'profit_analysis.php';
            break;
            
        case 'update_customer':
            include 'update_customer.php';
            break;    
        case 'add_customer':
            include 'add_customer.php';
            break;  
        case 'update_customer':
            include 'customer_list.php';
            break;        
        case 'bill':
            include 'billing.php';
            break; 
        case 'edit_bill':
            include 'edit_bill.php';
            break;     
            
        case 'create_bill':
              include 'create_bill.php';
              break;    
        case 'add_license':
                include 'add_license.php';
                break; 
        case 'update_information':
                  include 'update_information.php';
                  break;          

        case 'stock':
            include 'stock.php';
            break; 
        
        case 'receipt':
            include 'view_recepti.php';
            break; 
        case 'add_recepti':
            include 'add_recepti.php';
            break; 

         case 'update_recepti':
            include 'update_receipt.php';
            break;         
            
        case 'supplier':
            include 'supplier.php';
            break;
            
        case 'add_supplier':
                include 'add_supplier.php';
                break; 

        case 'add_product':
                  include 'add_product.php';
                  break;
         case 'view_supplier_purches':
                  include 'view_supplier_purches.php';
                  break;
        
        case 'view_stock_history':
                    include 'view_stock_history.php';
                    break;

        case 'add_stock':
                    include 'add_stock.php';
                    break;                  
        case 'update_product':
                      include 'update_product.php';
                      break;        
        case 'update_supplier':
                  include 'update_supplier.php';
                  break;         
        case 'udhari':
            include 'udhari.php';
            break;                  
        case 'paid_list':
            include 'paid_list.php';
            break;


        case 'defaulter':
            include 'defaulter.php';
            break;
        
        case 'analysis':
            include 'analysis.php';
            break;


        case 'myprofile':
            include 'myprofile.php';
            break;


        case 'home':
        default:
            include 'home.php';
            break;

    }
}
?>
</div>

<!-- ✅ Bouncing Logo -->

<!-- ✅ WhatsApp Reminder -->
<?php
include("includes/db.php");
$user_id = $_SESSION['user'];
$query = "
    SELECT id, customer_name, customer_mobile, udhari_amount, date_of_udhari
    FROM udhari_records
    WHERE krishikendra_id = ?
      AND status_udhari IN (1,3)
      AND date_of_udhari <= DATE_SUB(NOW(), INTERVAL 30 DAY)
      AND (remainder_update_date IS NULL OR remainder_update_date <= DATE_SUB(NOW(), INTERVAL 10 DAY))
    ORDER BY RAND()
    LIMIT 1;
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$randomWhatsApp = $result->fetch_assoc();
$stmt->close();

if ($randomWhatsApp) {
    $updateQuery = "UPDATE udhari_records SET remainder_update_date = CURDATE() WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("i", $randomWhatsApp['id']);
    $updateStmt->execute();
    $updateStmt->close();
}
?>

<?php if ($randomWhatsApp): ?>
<?php
    $name = htmlspecialchars($randomWhatsApp['customer_name']);
    $amount = number_format($randomWhatsApp['udhari_amount'], 2);
    $date = date("d-m-Y", strtotime($randomWhatsApp['date_of_udhari']));
    $mobile = htmlspecialchars($randomWhatsApp['customer_mobile']);

    $message = rawurlencode("🙏 नमस्कार $name,\n\nआपण $date रोजी ₹$amount चे उधार घेतले आहे. कृपया हे उधार लवकरात लवकर परत करा.\n\nउधारी वेळेत भरल्यास आपले आणि आमचे संबंध अधिक मजबूत राहतील.\n\n- Krishikendra");
    $waUrl = "https://wa.me/91$mobile?text=$message";
?>
<div class="fixed-bottom mb-4 text-right">
    <a href="<?= $waUrl ?>" target="_blank" class="btn btn-success btn-sm rounded-pill shadow" >
    💬 <?= htmlspecialchars($randomWhatsApp['customer_name']) ?> Send Udhari Reminder
    </a>
    <a href="tel:<?php $mobile?>" target="_blank" class="btn btn-primary btn-sm rounded-pill shadow">📞call 
    </a>

</div>
<?php endif; ?>

<!-- ✅ JavaScript -->


<script>
function toggleMenu() {
    const navLinks = document.getElementById("navLinks");
    navLinks.style.display = (navLinks.style.display === "flex") ? "none" : "flex";
}

function loadPage(section) {
    const url = `dashboard.php?section=${section}`;
    history.pushState(null, '', url);
    fetch(url)
        .then(res => res.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const content = doc.getElementById('main-content');
            document.getElementById('main-content').innerHTML = content.innerHTML;
        })
        .catch(err => {
            document.getElementById('main-content').innerHTML = "<p class='text-danger'>Failed to load content</p>";
            console.error(err);
        });
}

window.onpopstate = function () {
    const params = new URLSearchParams(window.location.search);
    const section = params.get('section') || 'home';
    loadPage(section);
};
</script>

<!-- ✅ Bootstrap JS (optional for dropdowns, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function loadPage(section) {
  const url = `dashboard.php?section=${section}`;
  history.pushState(null, '', url);

  fetch(url)
    .then(res => res.text())
    .then(html => {
      const parser = new DOMParser();
      const doc = parser.parseFromString(html, 'text/html');
      const content = doc.getElementById('main-content');
      document.getElementById('main-content').innerHTML = content.innerHTML;

      // ✅ Auto-collapse navbar (only if open)
      const collapseEl = document.getElementById('navbarContent');
      if (collapseEl.classList.contains('show')) {
        const bsCollapse = bootstrap.Collapse.getInstance(collapseEl);
        if (bsCollapse) {
          bsCollapse.hide();
        } else {
          // fallback if instance is not found (shouldn’t happen usually)
          new bootstrap.Collapse(collapseEl, { toggle: false }).hide();
        }
      }
    })
    .catch(err => {
      document.getElementById('main-content').innerHTML = "<p class='text-danger'>Failed to load content</p>";
      console.error(err);
    });
}

// Attach click events for all SPA nav links
document.querySelectorAll('.nav-spa').forEach(link => {
  link.addEventListener('click', function (e) {
    e.preventDefault();
    const section = this.dataset.section;
    loadPage(section);
  });
});

// Handle browser back/forward buttons
window.onpopstate = function () {
  const params = new URLSearchParams(window.location.search);
  const section = params.get('section') || 'home';
  loadPage(section);
};
</script>

</body>
</html>
