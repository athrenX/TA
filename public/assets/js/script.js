// Profile dropdown toggle
document.addEventListener('DOMContentLoaded', function() {
  var profileBtn = document.getElementById('profileBtn');
  var profileMenu = document.querySelector('.profile-menu');
  if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      profileMenu.classList.toggle('hidden');
    });
    document.addEventListener('click', function(e) {
      if (!profileMenu.contains(e.target) && e.target !== profileBtn) {
        profileMenu.classList.add('hidden');
      }
    });
  }
});
// JavaScript for Vulnerable Shop
// Basic functionality for the e-commerce website

// Hamburger Menu functionality
function initializeHamburgerMenu() {
  const hamburgerMenu = document.getElementById("hamburgerMenu");
  const navContainer = document.getElementById("navContainer");

  if (hamburgerMenu && navContainer) {
    hamburgerMenu.addEventListener("click", function () {
      hamburgerMenu.classList.toggle("active");
      navContainer.classList.toggle("active");
    });

    // Close menu when clicking outside
    document.addEventListener("click", function (event) {
      if (
        !hamburgerMenu.contains(event.target) &&
        !navContainer.contains(event.target)
      ) {
        hamburgerMenu.classList.remove("active");
        navContainer.classList.remove("active");
      }
    });

    // Close menu when clicking on a nav link
    const navLinks = navContainer.querySelectorAll("a");
    navLinks.forEach((link) => {
      link.addEventListener("click", function () {
        hamburgerMenu.classList.remove("active");
        navContainer.classList.remove("active");
      });
    });
  }
}

// Document ready function
document.addEventListener("DOMContentLoaded", function () {
  console.log("Vulnerable Shop JS loaded");

  // Initialize hamburger menu
  initializeHamburgerMenu();

  // Initialize cart functionality
  initializeCart();

  // Initialize product functionality
  initializeProducts();

  // Initialize admin functionality if on admin pages
  if (window.location.pathname.includes("/admin/")) {
    initializeAdmin();
  }
});

// Cart functionality
function initializeCart() {
  // Quantity controls in cart
  const quantityInputs = document.querySelectorAll(".quantity-input");
  quantityInputs.forEach((input) => {
    input.addEventListener("change", function () {
      updateCartItemTotal(this);
    });
  });

  // Quantity buttons
  const quantityBtns = document.querySelectorAll(".quantity-btn");
  quantityBtns.forEach((btn) => {
    btn.addEventListener("click", function () {
      const input = this.parentElement.querySelector(".quantity-input");
      const isIncrement = this.textContent === "+";
      let currentValue = parseInt(input.value) || 1;

      if (isIncrement) {
        currentValue++;
      } else if (currentValue > 1) {
        currentValue--;
      }

      input.value = currentValue;
      updateCartItemTotal(input);
    });
  });
}

// Update cart item total
function updateCartItemTotal(input) {
  const cartItem = input.closest(".cart-item");
  if (cartItem) {
    const price = parseFloat(cartItem.dataset.price) || 0;
    const quantity = parseInt(input.value) || 1;
    const total = price * quantity;

    const totalElement = cartItem.querySelector(".item-total");
    if (totalElement) {
      totalElement.textContent = "$" + total.toFixed(2);
    }

    updateCartTotal();
  }
}

// Update overall cart total
function updateCartTotal() {
  let subtotal = 0;
  const cartItems = document.querySelectorAll(".cart-item");

  cartItems.forEach((item) => {
    const price = parseFloat(item.dataset.price) || 0;
    const quantity = parseInt(item.querySelector(".quantity-input").value) || 1;
    subtotal += price * quantity;
  });

  const tax = subtotal * 0.1;
  const shipping = subtotal > 100 ? 0 : 9.99;
  const total = subtotal + tax + shipping;

  // Update display elements
  const subtotalElement = document.getElementById("cart-subtotal");
  const taxElement = document.getElementById("cart-tax");
  const shippingElement = document.getElementById("cart-shipping");
  const totalElement = document.getElementById("cart-total");

  if (subtotalElement) subtotalElement.textContent = "$" + subtotal.toFixed(2);
  if (taxElement) taxElement.textContent = "$" + tax.toFixed(2);
  if (shippingElement)
    shippingElement.textContent =
      shipping > 0 ? "$" + shipping.toFixed(2) : "FREE";
  if (totalElement) totalElement.textContent = "$" + total.toFixed(2);
}

// Product functionality
function initializeProducts() {
  // Product image hover effects
  const productCards = document.querySelectorAll(".product-card");
  productCards.forEach((card) => {
    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-5px)";
    });

    card.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0)";
    });
  });

  // Search form enhancements
  const searchForm = document.querySelector('form[method="GET"]');
  if (searchForm) {
    searchForm.addEventListener("submit", function (e) {
      const searchInput = this.querySelector('input[name="search"]');
      if (searchInput && searchInput.value.trim() === "") {
        e.preventDefault();
        alert("Please enter a search term");
      }
    });
  }
}

// Admin functionality
function initializeAdmin() {
  // Confirm delete actions
  const deleteButtons = document.querySelectorAll(".btn-danger");
  deleteButtons.forEach((btn) => {
    if (
      btn.textContent.toLowerCase().includes("delete") ||
      btn.textContent.toLowerCase().includes("remove")
    ) {
      btn.addEventListener("click", function (e) {
        if (!confirm("Are you sure you want to delete this item?")) {
          e.preventDefault();
        }
      });
    }
  });

  // Auto-refresh for dashboard stats (every 30 seconds)
  if (window.location.pathname.includes("admin/index.php")) {
    setInterval(function () {
      // You could implement AJAX refresh here
      console.log("Dashboard stats could be refreshed here");
    }, 30000);
  }
}

// Utility functions
function formatCurrency(amount) {
  return "$" + parseFloat(amount).toFixed(2);
}

function showAlert(message, type = "info") {
  const alertDiv = document.createElement("div");
  alertDiv.className = `alert alert-${type}`;
  alertDiv.textContent = message;

  const container = document.querySelector(".container");
  if (container) {
    container.insertBefore(alertDiv, container.firstChild);

    // Auto-hide after 5 seconds
    setTimeout(() => {
      alertDiv.remove();
    }, 5000);
  }
}

// VULNERABLE: XSS demonstration function
function displayUnsafeContent(content) {
  // This function intentionally doesn't escape HTML
  // DON'T USE IN PRODUCTION!
  const container = document.getElementById("unsafe-content");
  if (container) {
    container.innerHTML = content; // VULNERABLE: Direct HTML injection
  }
}

// VULNERABLE: Insecure AJAX function
function makeInsecureRequest(url, data) {
  // This function makes requests without CSRF protection
  // DON'T USE IN PRODUCTION!
  fetch(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: new URLSearchParams(data),
  })
    .then((response) => response.json())
    .then((data) => {
      console.log("Response:", data);
      // Handle response without proper validation
      if (data.html) {
        displayUnsafeContent(data.html); // VULNERABLE
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      // Expose error details to user (VULNERABLE)
      alert("Error: " + error.message);
    });
}

// VULNERABLE: Debug functions (exposed to production)
window.debugInfo = function () {
  console.log("Current user:", getCurrentUser());
  console.log("Cart contents:", getCartContents());
  console.log("Session data:", getSessionData());
};

window.getCurrentUser = function () {
  // This would normally make an API call
  return "Debug: Current user info would be shown here";
};

window.getCartContents = function () {
  return "Debug: Cart contents would be shown here";
};

window.getSessionData = function () {
  return "Debug: Session data would be shown here";
};

// Form validation (basic and bypassable)
function validateForm(formElement) {
  const requiredFields = formElement.querySelectorAll("[required]");
  let isValid = true;

  requiredFields.forEach((field) => {
    if (!field.value.trim()) {
      field.style.borderColor = "red";
      isValid = false;
    } else {
      field.style.borderColor = "";
    }
  });

  return isValid;
}

// Add event listeners for forms
document.addEventListener("DOMContentLoaded", function () {
  const forms = document.querySelectorAll("form");
  forms.forEach((form) => {
    form.addEventListener("submit", function (e) {
      if (!validateForm(this)) {
        e.preventDefault();
        showAlert("Please fill in all required fields", "danger");
      }
    });
  });
});

// VULNERABLE: localStorage usage without encryption
function saveToLocalStorage(key, value) {
  // Storing sensitive data in localStorage (VULNERABLE)
  localStorage.setItem(key, JSON.stringify(value));
}

function getFromLocalStorage(key) {
  const item = localStorage.getItem(key);
  return item ? JSON.parse(item) : null;
}

// Example of vulnerable usage
function rememberUser(userData) {
  // DON'T DO THIS IN PRODUCTION!
  saveToLocalStorage("user_data", userData);
  saveToLocalStorage("user_session", {
    id: userData.id,
    token: userData.session_token,
    permissions: userData.permissions,
  });
}

// Console warning for educational purposes
console.warn(`
⚠️  SECURITY WARNING ⚠️
This website is intentionally vulnerable and created for educational purposes.
It contains multiple security vulnerabilities including:
- SQL Injection
- Cross-Site Scripting (XSS)
- Cross-Site Request Forgery (CSRF)
- Insecure Direct Object References
- Security Misconfiguration
- Sensitive Data Exposure

DO NOT USE THIS CODE IN PRODUCTION ENVIRONMENTS!
`);

console.log("For vulnerability testing, try:");
console.log("- ?debug=1 on any page");
console.log("- ?show_query=1 on products page");
console.log("- SQL injection in search forms");
console.log("- XSS in input fields");
console.log("- debugInfo() function for system information");
